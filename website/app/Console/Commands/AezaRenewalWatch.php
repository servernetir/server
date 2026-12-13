<?php

namespace App\Console\Commands;

use App\Models\CloudInstance;
use App\Services\Billing\RenewalTerms;
use App\Services\Cloud\AezaClient;
use App\Services\Cloud\AezaLifecycleReview;
use App\Services\Notify\AdminNotifier;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * پایش تمدید سرورهای دوره‌ای Aeza نزد زیرساخت.
 *
 * ═══ رخداد واقعی (۶ تا ۱۱ دسامبر ۲۰۲۶) ═══
 *
 * مشتری فاکتور تمدید سرویس #769 را ۱۲ ساعت پیش از انقضای Aeza پرداخت کرد.
 * سفارش‌های دوره‌ای Aeza با `autoProlong: false` ساخته می‌شوند و API آن مسیر
 * تمدید ندارد؛ پس تمدید فقط دستی در پنل Aeza ممکن است. هیچ‌جای سامانه به مدیر
 * نمی‌گفت «این سرویس پرداخت شده، همین حالا نزد Aeza تمدیدش کن». سرور منقضی
 * شد و Aeza پنج روز بعد آن را با دیسکش حذف کرد.
 *
 * این فرمان هیچ خرید، تمدید، خاموشی یا تغییر مالی انجام نمی‌دهد. فقط:
 *   ۱) انقضای واقعی هر سرویس را از Aeza می‌خوانَد (GET) و همان مشاهدهٔ
 *      `AezaLifecycleReview` را به‌روز می‌کند؛
 *   ۲) اگر مشتری تا بعد از انقضای Aeza پرداخت کرده و انقضا نزدیک یا گذشته
 *      است، به مدیر هشدار فوری می‌دهد و تا تمدید واقعی تکرار می‌کند؛
 *   ۳) اگر بعد از تمدید دستی سرور دوباره سالم دیده شد، انتظار شش‌ساعتهٔ
 *      رفع تعلیق را کوتاه می‌کند تا مشتری زودتر برگردد.
 */
class AezaRenewalWatch extends Command
{
    protected $signature = 'aeza:renewal-watch {--dry : فقط گزارش؛ بدون هشدار و بدون نوشتن}';

    protected $description = 'هشدار تمدید دستی سرورهای پرداخت‌شدهٔ Aeza پیش از انقضا نزد زیرساخت';

    /** از چند ساعت مانده به انقضا هشدار شروع شود */
    public const WARN_HOURS = 72;

    /** Aeza سرور ماهانهٔ منقضی را حدود پنج روز بعد حذف می‌کند (مشاهدهٔ #769). */
    public const DELETE_AFTER_DAYS = 5;

    public function handle(AezaClient $aeza, AezaLifecycleReview $review, AdminNotifier $admin): int
    {
        $dry = (bool) $this->option('dry');
        $stats = ['checked' => 0, 'alerted' => 0, 'errors' => 0];

        $instances = CloudInstance::query()
            ->where('provider', 'aeza')->whereNotNull('service_id')
            ->whereNotIn('status', ['deleted'])
            ->with('service.customer')->get();

        foreach ($instances as $instance) {
            $service = $instance->service;
            if (! $service || ! in_array($service->status, ['active', 'suspended'], true)
                || $service->isHourly() || ! $service->isRecurring() || $service->next_due_at === null
                || blank($instance->provider_ref) || str_starts_with((string) $instance->provider_ref, 'order:')) {
                continue;
            }
            $stats['checked']++;

            try {
                if (! $dry && $this->stale($instance)) {
                    $review->observe($instance, $aeza->serverStatus((string) $instance->provider_ref));
                    $instance->refresh();
                }
                $expires = $this->expiresAt($instance);
                if ($expires === null) { continue; }

                if (! $dry) { $this->releaseResumeBackoff($service, $instance); }

                $paidThrough = RenewalTerms::serviceDeadline($service);
                if ($instance->status === 'deleted' || $paidThrough === null
                    || ! $paidThrough->gt($expires->copy()->addDay())) {
                    // دورهٔ پرداخت‌شده زیر پوشش Aeza است. سررسید ما تا پایان روز تهران
                    // است و انقضای Aeza ساعت دقیق ساخت؛ اختلاف چندساعتهٔ همان روز
                    // یعنی مشتری هنوز پرداخت نکرده و نباید به‌جایش تمدید کنیم.
                    continue;
                }
                $hoursLeft = (int) floor(now()->diffInHours($expires, false));
                if ($hoursLeft > self::WARN_HOURS) { continue; }

                // تکرار تا تمدید: نزدیک انقضا هر ۳ ساعت، دورتر هر ۱۲ ساعت.
                $every = $hoursLeft <= 24 ? 3 : 12;
                $slot = intdiv((int) now()->timestamp, $every * 3600);
                $key = 'aeza-renewal-watch:'.$service->id.':'.$expires->timestamp.':'.$every.':'.$slot;
                if ($dry) {
                    $this->line('#'.$service->id.' needs renewal at Aeza, expires '.$expires->toIso8601String());
                    $stats['alerted']++;
                    continue;
                }
                if (! Cache::add($key, 1, now()->addHours($every))) { continue; }

                $this->notifyAdmin($admin, $service, $instance, $expires, $paidThrough, $hoursLeft);
                $stats['alerted']++;
            } catch (\Throwable $e) {
                $stats['errors']++;
                ErrorTracker::noteOnce('provision', 'پایش تمدید Aeza برای سرویس #'.$service->id.' انجام نشد.', 3600,
                    ['service' => $service->id, 'error' => $e::class]);
            }
        }

        $this->info(sprintf('بررسی: %d · هشدار: %d · خطا: %d', $stats['checked'], $stats['alerted'], $stats['errors']));

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** مشاهدهٔ کهنه یا انقضای نزدیک ⇒ دوباره از Aeza بخوان. */
    private function stale(CloudInstance $instance): bool
    {
        $observed = data_get($instance->meta, 'provider_billing_observation.observed_at');
        $expires = $this->expiresAt($instance);
        if (! is_string($observed) || $expires === null) { return true; }
        $age = Carbon::parse($observed)->diffInMinutes(now());
        $near = now()->diffInHours($expires, false) <= self::WARN_HOURS + 24;

        return $near ? $age >= 25 : $age >= 20 * 60;
    }

    private function expiresAt(CloudInstance $instance): ?Carbon
    {
        $raw = data_get($instance->meta, 'provider_billing_observation.expires_at');
        try {
            return is_string($raw) && $raw !== '' ? Carbon::parse($raw)->utc() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * بعد از تمدید دستی، Aeza دوباره `running/off` است و `observe()` بررسی را
     * پاک کرده؛ ولی تلاش رفع تعلیق ممکن است تا شش ساعت عقب افتاده باشد.
     */
    private function releaseResumeBackoff($service, CloudInstance $instance): void
    {
        $state = (array) data_get($service->provision_meta, 'billing_resume', []);
        if (($state['review_required'] ?? false) !== true || empty($state['retry_at'])
            || AezaLifecycleReview::forService($service) !== null
            || ! in_array($instance->status, ['running', 'off'], true)) {
            return;
        }
        $meta = (array) $service->provision_meta;
        $meta['billing_resume']['retry_at'] = null;
        $service->forceFill(['provision_meta' => $meta])->save();
    }

    private function notifyAdmin(AdminNotifier $admin, $service, CloudInstance $instance, Carbon $expires, Carbon $paidThrough, int $hoursLeft): void
    {
        $tz = RenewalTerms::timezone();
        $expired = $hoursLeft < 0;
        $customer = $service->customer;
        $title = $expired ? 'سرور پرداخت‌شدهٔ Aeza منقضی شده؛ فوراً تمدید کنید' : 'سرور پرداخت‌شدهٔ Aeza را نزد Aeza تمدید کنید';
        $rows = [
            'سرویس' => '#'.$service->id.' '.$service->name,
            'مشتری' => trim(($customer?->displayName() ?? '—').' ('.($customer?->code ?? '—').')'),
            'شناسه در Aeza' => (string) $instance->provider_ref,
            'انقضا نزد Aeza' => $expires->copy()->setTimezone($tz)->format('Y-m-d H:i').' تهران',
            'زمان باقی‌مانده' => $expired ? 'گذشته' : fa_num($hoursLeft).' ساعت',
            'پرداخت مشتری تا' => $paidThrough->copy()->setTimezone($tz)->toDateString(),
            'اقدام' => $expired
                ? 'همین حالا در پنل Aeza تمدید کنید؛ Aeza حدود '.fa_num(self::DELETE_AFTER_DAYS).' روز بعد از انقضا سرور و دیسک را حذف می‌کند.'
                : 'در پنل Aeza تمدید کنید. API آن تمدید ندارد و این هشدار تا تمدید واقعی تکرار می‌شود.',
        ];
        $admin->event($title, $rows, url('/admin/services/'.$service->id), $expired ? '🔴' : '⏰');
    }
}
