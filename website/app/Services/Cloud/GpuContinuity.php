<?php

namespace App\Services\Cloud;

use App\Models\{CloudImage, CloudPlan, Service};
use App\Services\Notify\AdminNotifier;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\{Cache, Http};

final class GpuContinuity
{
    /** No cookies, credentials, redirects or arbitrary domains. Only check notebook gateways. */
    public static function reachable(array $group, string $host): bool
    {
        if ((int) data_get($group, 'networking.port') !== 8888
            && data_get($group, 'readiness_probe.http.path') !== '/login') {
            return true;
        }
        if (! preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,59}[a-z0-9])?\.salad\.cloud\z/', $host)) {
            return false;
        }
        try {
            $r = Http::withoutRedirecting()->connectTimeout(2)->timeout(5)
                ->withOptions(['stream' => true, 'read_timeout' => 2])
                ->get('https://'.$host.'/login');
            $body = $r->toPsrResponse()->getBody();
            try {
                if ($r->status() !== 200 || ! str_starts_with(strtolower($r->header('Content-Type') ?? ''), 'text/html')) {
                    return false;
                }
                $html = '';
                while (! $body->eof() && strlen($html) < 65536) {
                    $chunk = $body->read(4096);
                    if ($chunk === '') { break; }
                    $html .= $chunk;
                    if (stripos($html, 'jupyter') !== false && preg_match('~<input\b[^>]*(?:type|name)\s*=\s*["\x27]?password\b~i', $html)) {
                        return true;
                    }
                }
                return false;
            } finally { $body->close(); }
        } catch (\Throwable) {
            return false;
        }
    }

    /** Only consecutive fresh observations qualify. Ignore intentional shutdowns. */
    public static function stage(string $status, int $age, int $elapsed): int
    {
        if (! in_array($status, ['building', 'error'], true) || $age < -5 || $age > 300) {
            return -1;
        }
        return $elapsed >= 1800 ? 30 : ($elapsed >= 900 ? 15 : 0);
    }

    public function monitor(bool $dry): int
    {
        $count = 0;
        $lookups = 0;
        $services = Service::where('status', 'active')->where('provision_status', 'done')
            ->whereHas('cloudInstance', fn ($q) => $q->where('provider', 'salad')
                ->where('image_key', 'like', 'gpu-%')->whereNotIn('status', ['deleted']))
            ->with(['cloudInstance', 'cloudPlan'])->orderBy('id')->get();
        foreach ($services as $s) {
            try {
                $c = $s->cloudInstance;
                if (! $c || $c->provider_ref !== 'sn-svc-'.$s->id) { continue; }
                $key = 'gpu-interruption:'.$c->id;
                $now = now()->timestamp;
                $age = $now - ($c->synced_at?->timestamp ?? 0);
                if ($s->hourlyBillingHeld() || GpuCapacityOrders::unpaid($s)
                    || (! $c->ready_notified_at && ! data_get($c->meta, 'gpu_first_ready_at') && ! data_get($s->provision_meta, 'gpu_first_ready_at'))
                    || self::stage($c->status, $age, 0) < 0) {
                    if (! $dry && Cache::has($key)) { Cache::forget($key); }
                    continue;
                }
                $count++;
                $state = Cache::get($key, []);
                $run = (string) data_get($s->provision_meta, 'hourly_power_at');
                if (($state['run'] ?? null) !== $run || $now - ($state['last'] ?? 0) > 300) {
                    $state = ['since' => $now, 'run' => $run];
                }
                $elapsed = max(0, $now - $state['since']);
                $stage = self::stage($c->status, $age, $elapsed);
                if ($dry) { continue; }
                $state['last'] = $now;
                Cache::put($key, $state, 7200);
                if ($stage < 15 || ($stage <= ($state['stage'] ?? 0) && $now - ($state['alert'] ?? 0) < 1800)) { continue; }
                if ($stage >= 30 && $lookups >= 2) { continue; }
                $rows = ['سرویس' => '#'.$s->id, 'مدت اختلال به دقیقه' => (string) intdiv($elapsed, 60)];
                if ($stage >= 30) {
                    $lookups++;
                    $rows['بررسی جایگزین'] = 'نیازمند بررسی دستی';
                    try { $rows['بررسی جایگزین'] = $this->alternative($s); } catch (\Throwable) { /* Keep alert active. */ }
                }
                if ($c->fresh()?->status !== $c->status || $s->fresh()?->status !== 'active') { continue; }
                $title = 'اختلال GPU پس از تحویل';
                ErrorTracker::note('provision', $title.' #'.$s->id.' ('.$stage.' min)', ['service' => $s->id]);
                app(AdminNotifier::class)->event($title, $rows, null, '🔴', [], key: 'admin.cloud_stuck');
                $state['stage'] = $stage;
                $state['alert'] = $now;
                Cache::put($key, $state, 7200);
            } catch (\Throwable $e) {
                ErrorTracker::noteOnce('provision', 'GPU continuity check failed #'.$s->id, 900, ['type' => $e::class]);
            }
        }
        return $count;
    }

    public static function memoryMb(CloudPlan $plan): int
    {
        if ((int) $plan->gpu_vram_mb > 0) { return (int) $plan->gpu_vram_mb; }
        return preg_match('/\(([1-9][0-9]*)\s*GB\)\s*$/iD', (string) $plan->gpu_model, $m) ? (int) $m[1] * 1024 : 0;
    }

    /** Read-only. Do not copy data, buy capacity or switch a customer's plan. */
    private function alternative(Service $s): string
    {
        $base = $s->cloudPlan;
        if (! $base || ! self::memoryMb($base)) { return 'نیازمند بررسی دستی حافظه کارت'; }
        $plans = CloudPlan::sellable()->hourlyCapable()->where('provider', 'salad')
            ->where('location_code', $base->location_code)->where('id', '!=', $base->id)
            ->where('vcpu', '>=', $base->vcpu)->where('ram_mb', '>=', $base->ram_mb)
            ->where('disk_gb', '>=', $base->disk_gb)
            ->get()->filter(fn ($p) => self::memoryMb($p) >= self::memoryMb($base) && $p->hourlyIrt() > 0 && $p->hourlyIrt() <= $s->hourly_rate_irt
                && CloudImage::compatibleRefFor($p, (string) $s->cloud_image_key) !== null)
            ->sortBy(fn ($p) => $p->hourlyIrt())->take(2);
        foreach ($plans as $plan) {
            try { $available = app(SaladClient::class)->capacityFor($plan, true)['available'] ?? false; }
            catch (\Throwable) { $available = false; }
            if ($available === true) {
                return 'ظرفیت لحظه‌ای پلن #'.$plan->id.'؛ نیازمند تأیید مشتری و بررسی حفظ داده';
            }
        }
        return 'جایگزین هم‌قیمت یا ارزان‌تر تأیید نشد';
    }
}
