<?php

namespace App\Services\Cloud;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Service;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class ManagedCommunityCatalog
{
    public const APPLICATION = 'community';
    public const IMAGE = 'community';

    public const CYCLES = ['monthly', 'quarterly', 'semiannual', 'yearly'];

    public static function handles(Service $service): bool
    {
        return data_get($service->provision_meta, 'application') === self::APPLICATION;
    }

    public function enabled(): bool
    {
        $template = (int) config('community.template_vmid');
        $base = (int) config('community.media_port_base');
        $subnet = (string) config('community.private_subnet');
        $network = explode('/', $subnet)[0];
        $private = filter_var($network, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && (str_starts_with($network, '10.') || str_starts_with($network, '192.168.')
                || preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./D', $network));

        return config('community.sales_enabled') === true
            && $template >= 100 && ! in_array($template, [9001, 9002], true)
            && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._+-]{0,80}$/D', (string) config('community.release_version'))
            && ! in_array(strtolower((string) config('community.release_version')), ['main', 'latest', 'canary', 'stable'], true)
            && filter_var(config('community.media_public_ip'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            && preg_match('~^[a-zA-Z0-9_-]+:snippets/servernet-community-media$~D', (string) config('community.media_hook'))
            && $base >= 1024 && $base <= 65280 && $private && str_ends_with($network, '.0') && $subnet === $network.'/24'
            && config('community.plan_ids', []) !== [];
    }

    /** Only explicitly selected, priced Iranian plans, independent of the general VPS shop switch. */
    public function plans(): Collection
    {
        if (! $this->enabled() || ! app(CloudPricingSnapshot::class)->current('proxmox')) {
            return collect();
        }

        return CloudPlan::whereIn('id', (array) config('community.plan_ids'))
            ->where('provider', 'proxmox')->where('arch', 'x86')
            ->where('location_code', 'like', 'ir-%')
            ->whereIn('location_code', CloudLocation::select('code')->where('country', 'IR')->where('is_active', true))
            ->where('is_active', true)->where('in_stock', true)->where('admin_disabled', false)
            ->where('vcpu', '>=', 2)->where('ram_mb', '>=', 2048)->where('disk_gb', '>=', 32)
            ->where('price_irt', '>', 0)->where('cost_eur_cents', '>', 0)
            ->where(fn ($q) => $q->whereNull('setup_eur_cents')->orWhere('setup_eur_cents', 0))
            ->whereNotIn('id', CloudPricingSnapshot::excludedPlanIds())
            ->orderBy('price_irt')->orderBy('id')->get()->reject(fn ($plan) => $plan->isMetal())
            ->unique(fn ($plan) => $plan->location_code.'|'.$plan->slug)->values();
    }

    public function cards(): array
    {
        $plans = $this->plans();
        if ($plans->isEmpty()) { return []; }
        $free = Cache::remember('community:node-capacity', 20, fn () => app(ProxmoxClient::class)->availableManagedRamMb());
        $available = $free - $this->pendingRamMb();
        return $plans->filter(fn ($plan) => $plan->ram_mb <= $available)->map(fn (CloudPlan $plan) => [
            'slug' => $plan->slug, 'location' => $plan->location_code, 'name' => $plan->public_name,
            'cpu' => (int) $plan->vcpu, 'ram' => $plan->ramLabel(), 'disk' => $plan->diskLabel(),
            'monthly' => CloudStoreController::priceForCycle($plan, 'monthly'),
            'prices' => collect(self::CYCLES)->mapWithKeys(fn ($cycle) => [
                $cycle => CloudStoreController::priceForCycle($plan, $cycle),
            ])->all(),
        ])->values()->all();
    }

    private function pendingRamMb(bool $lock = false): int
    {
        $pending = Service::where('services.status', 'awaiting_provision')
            ->where('services.cloud_image_key', self::IMAGE)
            ->where('services.provision_meta->application', self::APPLICATION)
            ->whereDoesntHave('cloudInstance', fn ($query) => $query->where('status', 'running'))
            ->join('cloud_plans', 'cloud_plans.id', '=', 'services.cloud_plan_id');
        if ($lock) { $pending->sharedLock(); }
        return (int) $pending->pluck('cloud_plans.ram_mb')->sum();
    }

    public function find(string $slug, string $location): ?CloudPlan
    {
        return $this->plans()->first(fn ($plan) => $plan->slug === $slug && $plan->location_code === $location);
    }

    /** Recheck the vetted plan and displayed price before committing a term invoice. */
    public function assertQuote(CloudPlan $plan, array $data, int $charge): void
    {
        // All approved sizes share the Iran node. Serialize admission on one plan, including orders for different sizes.
        CloudPlan::whereIn('id', (array) config('community.plan_ids'))->orderBy('id')->lockForUpdate()->firstOrFail(['id']);
        $fresh = CloudPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
        $available = $this->find($data['plan'], $data['location']);
        $cycle = $data['cycle'] ?? '';
        if (($data['billing_mode'] ?? 'cycle') !== 'cycle' || ! in_array($cycle, self::CYCLES, true)) {
            throw ValidationException::withMessages(['cycle' => 'حداقل دورهٔ خرید یک ماه است.']);
        }
        $current = CloudStoreController::priceForCycle($fresh, $cycle);
        $quoted = $data['quoted_terms'][$cycle] ?? ($cycle === 'monthly' ? ($data['quoted_monthly_irt'] ?? null) : null);
        $room = app(ProxmoxClient::class)->availableManagedRamMb() - $this->pendingRamMb(true);
        if (! $available || $available->id !== $fresh->id || $charge <= 0 || $fresh->ram_mb > $room
            || $current !== $charge || $quoted === null || (int) $quoted !== $charge) {
            throw ValidationException::withMessages(['plan' => 'قیمت یا ظرفیت این پلن تغییر کرده است. گزینه‌های تازه را بررسی کنید.']);
        }
    }

    /** Caller holds the customer's row lock for both invoice and wallet orders. */
    public function previousOrder(int $customerId, array $data, CloudPlan $plan): ?Service
    {
        $previous = Service::where('customer_id', $customerId)
            ->where('provision_meta->application', self::APPLICATION)
            ->where('provision_meta->community_request_key', $data['community_request_key'])->first();
        if ($previous && ((int) $previous->cloud_plan_id !== (int) $plan->id
            || $previous->isHourly() || $previous->cycle !== $data['cycle'])) {
            throw ValidationException::withMessages(['plan' => 'این درخواست قبلاً با گزینه‌های دیگری ثبت شده است. صفحهٔ سفارش را دوباره باز کنید.']);
        }

        return $previous;
    }
}
