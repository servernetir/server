<?php

namespace App\Console\Commands;

use App\Services\Cloud\ArvanMonitoringHealth;
use App\Services\Notify\AdminNotifier;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Watches persisted evidence only: never polls a guest, bills or changes power. */
final class ArvanMonitoringWatch extends Command
{
    protected $signature = 'cloud:watch-arvan-monitoring';
    protected $description = 'Alert the owner on missing or stale Arvan monitoring, independently of the meter';

    /** An omitted ID is not evidence of recovery. Retire only an exact,
     * verified deletion or an off machine with a matching fresh power receipt.
     * Never send a recovery just because a guest left the monitored set. */
    public static function prune(array $state, array $report): array
    {
        $prior = $state['affected'] ?? [];
        $outside = array_diff($prior, $report['checked_ids']);
        if (!$outside) { return $state; }
        $receipts = app(\App\Services\Cloud\CloudSuspensionAudit::class)->receipts();
        $groups = \App\Models\CloudInstance::whereIn('service_id', $outside)
            ->with('service')->get()->groupBy('service_id');
        foreach ($outside as $id) {
            $rows = $groups->get($id);
            if (!$rows || $rows->count() !== 1) { continue; }
            $vm = $rows->first();
            if ($vm->provider !== 'arvan' || !$vm->service || blank($vm->provider_ref)) { continue; }
            $deleted = $vm->status === 'deleted' && in_array($vm->service->status, ['cancelled','terminated'], true)
                && filled(data_get($vm->meta, 'provider_absence_verified_at'));
            $off = in_array($vm->status, ['stopped','off'], true)
                && ($receipts[$vm->id]['power'] ?? null) === 'off'
                && ($receipts[$vm->id]['issues'] ?? null) === [];
            if (!$deleted && !$off) { continue; }
            $prior = array_diff($prior, [$id]);
            unset($state['pending'][$id], $state['urgent'][$id], $state['sent'][$id]);
        }
        $state['affected'] = array_values($prior);
        if (!$prior) { $state['bad'] = $state['clear'] = false; }
        return $state;
    }

    /** Per-service incident clocks. Transient changes stay visible in the dashboard. */
    public static function decide(array $report, array $old, int $now): array
    {
        $issues = $report['issues'];
        $central = $issues && ($report['central_status'] ?? null) === 'unverified';
        $checked = array_fill_keys($report['checked_ids'], true);
        $prior = array_fill_keys($old['affected'] ?? [], true);
        $open = array_diff_key($prior, $checked) + array_fill_keys(array_keys($issues), true);
        $sent = $old['sent'] ?? [];
        if (!isset($old['sent']) && ($old['bad'] ?? false)) {
            foreach ($prior as $id => $_) { $sent[$id] = (int) ($old['attempted_at'] ?? 0); }
        }
        $recent = static fn (int $at, int $period) => $at > 0 && $now >= $at && $now - $at < $period;
        $sent = array_filter($sent, fn ($at) => $recent((int) $at, 21600));
        $centralAt = (int) ($old['central_at'] ?? 0);
        $urgent = array_filter($old['urgent'] ?? [], fn ($at) => $recent((int) $at, 1800));
        $due = $central && !$recent($centralAt, 1800);
        $pending = [];
        if ($due) { $centralAt = $now; }
        if (!$central) {
            foreach ($issues as $id => $reason) {
                if (in_array($reason, ['identity_changed', 'invalid_monitoring_record',
                    'source_identity_mismatch', 'observation_predates_transport_approval'], true)) {
                    if (!isset($urgent[$id])) { $due = true; $urgent[$id] = $now; }
                    continue;
                }
                $seen = $old['pending'][$id] ?? [];
                $since = $recent((int) ($seen['last'] ?? 0), 151) ? (int) $seen['since'] : $now;
                $pending[$id] = ['since' => $since, 'last' => $now];
                if (!isset($sent[$id]) && ($reason === 'missing_enrollment' || $now - $since >= 120)) {
                    $due = true;
                }
            }
        }
        if ($due && !$central) {
            foreach ($issues as $id => $_) { $sent[$id] ??= $now; }
        }
        $announced = ($old['bad'] ?? false) || $due;
        $clear = $announced && !$issues && $checked && !$open && $prior;
        $recovered = $clear && ($old['clear'] ?? false);
        // Keep every unavailable guest in scope until an actual healthy read.
        if ($clear && !$recovered) { $open = $prior; }
        $state = ['bad' => $announced && !$recovered, 'affected' => array_keys($open),
            'clear' => $clear && !$recovered, 'pending' => $pending,
            'sent' => $recovered ? [] : $sent, 'urgent' => $recovered ? [] : $urgent,
            'central_at' => $recovered ? 0 : $centralAt,
            'attempted_at' => ($due || $recovered) ? $now : ($old['attempted_at'] ?? 0)];
        return [$due, $recovered, $state];
    }

    public function handle(ArvanMonitoringHealth $health, AdminNotifier $notify): int
    {
        $directory = storage_path('app/private/arvan-monitoring-watch');
        File::ensureDirectoryExists($directory, 0700);
        $lock = fopen($directory.'/watch.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { return self::SUCCESS; }
        try {
            $report = $health->inspect();
            $path = $directory.'/last-attempt.json';
            $old = is_file($path) ? json_decode(file_get_contents($path), true) : [];
            $bad = $report['issues'] !== [];
            $centralUnavailable = $bad && ($report['central_status'] ?? null) === 'unverified';
            [$due, $recovered, $state] = self::decide($report, self::prune(is_array($old) ? $old : [], $report), time());
            $enrollmentOnly = $bad && ($report['central_status'] ?? null) === 'current'
                && !array_diff($report['issues'], ['missing_enrollment']);
            if ($due || $recovered) {
                $title = $centralUnavailable ? '⚠️ اتصال مرکزی پایش ترافیک آروان تأیید نشد'
                    : ($bad ? '⚠️ پایش ترافیک آروان ناقص است' : '✅ پایش ترافیک آروان دوباره برقرار شد');
                $rows = $centralUnavailable
                    ? ['علت' => $report['central_summary'], 'دامنه' => $report['checked'].' سرویس فعال',
                        'وضعیت' => 'قطع مسیر مرکزی، نبودن عامل روی سرورها یا مصرف صفر را ثابت نمی‌کند.',
                        'اقدام' => 'اتصال خصوصی و اجرای دقیقه‌ای پایش مرکزی را بررسی کنید.']
                    : ($bad ? ['سرویس‌ها' => $report['summary'],
                        'وضعیت' => 'ثبت‌نشدن پایش مرکزی، نبودن Node Exporter را ثابت نمی‌کند؛ مصرف نامعلوم صفر نیست.',
                        'اقدام' => 'ثبت پایش مرکزی، اتصال جمع‌آورنده و سپس عامل همان سرور را بررسی کنید.']
                        : ['وضعیت' => 'برای تمام سرورهای در حال اجرا، دادهٔ تازه و منطبق با همان سرور ثبت شده است.']);
                if ($enrollmentOnly) {
                    $rows['مرکز'] = 'اجرای مرکزی به‌روز است. '.($report['checked'] - count($report['issues'])).' از '.$report['checked'].' سرور در حال بررسی دادهٔ معتبر دارند.';
                    $rows['اقدام'] = 'ثبت هویت همین سرور و مسیر خصوصی آن تا جمع‌آورنده را بررسی کنید. بازیابی به دو نمونهٔ تازه نیاز دارد.';
                }
                $notify->baleEvent($title, $rows,
                    'https://console.servernet.cloud/admin/errors');
            }
            // Persist quiet passes too. A notification attempt is not a delivery receipt.
            File::replace($path, json_encode($state, JSON_THROW_ON_ERROR), 0600);
            if ($bad && $due) {
                ErrorTracker::note('monitoring', 'Arvan traffic monitoring is missing or stale',
                    ['affected_count' => count($report['issues']),
                        'reasons' => array_count_values($report['issues']),
                        'central' => $report['central_status'] ?? 'unverified']);
            }
            $this->line(json_encode(['checked' => $report['checked'], 'affected' => count($report['issues']),
                'notification_attempted' => $due || $recovered], JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } finally {
            flock($lock, LOCK_UN); fclose($lock);
        }
    }
}
