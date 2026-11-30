<?php

namespace App\Services\Cloud;

use App\Mail\TemplateMail;
use App\Models\ActivityLog;
use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\Billing\ComplimentaryServices;
use App\Services\Finance\Wallet;
use App\Services\Notify\CustomerNotifier;
use App\Services\Provisioning\ProvisioningService;
use App\Support\ErrorTracker;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Seven continuous days of confirmed stopped, usage-based GPU retention.
 * Independent of the wallet/metered-at clock. An enrolled stopped run is
 * uniquely identified by its provider receipt and exact local resource.
 */
class GpuIdleRetention
{
    public const HOURS = 168;
    private const NOTICE_HOURS = 24;
    private const FRESH_MINUTES = 15;
    private const KEY = 'gpu_idle_retention';

    /** Reserved/monthly GPU machines and all ordinary VPS are out of scope. */
    public static function manages(Service $service, ?CloudInstance $instance = null): bool
    {
        return (bool) config('gpu_idle.enabled', false) && self::usageBasedGpu($service, $instance);
    }

    private static function usageBasedGpu(Service $service, ?CloudInstance $instance = null): bool
    {
        if (! $service->isHourly() || ! (bool) $service->cloudPlan?->is_interruptible) {
            return false;
        }
        $instance ??= $service->cloudInstance;

        return $instance?->provider === 'salad' && $instance->isGpuApp();
    }

    /** Disabling enforcement must never silently shorten an enrolled service's grace to 24h. */
    public static function protectsLegacyGrace(Service $service, ?CloudInstance $instance = null): bool
    {
        return self::manages($service, $instance)
            || (self::usageBasedGpu($service, $instance) && filled(data_get($service->provision_meta, self::KEY.'.run')));
    }

    /**
     * Only the scheduled billing worker calls this. Page/status reads never
     * send mail, claim termination, or authorize release.
     */
    public function consider(Service $service, CloudInstance $instance, array $live, CarbonInterface $observedAt): bool
    {
        if (! self::manages($service, $instance) || ! ($live['ok'] ?? false)
            || ($live['status'] ?? null) !== 'off' || ! is_array($live['gpu_idle_proof'] ?? null)) {
            return false;
        }
        $proof = $live['gpu_idle_proof'];
        // Share the same lock as the customer panel and API power actions.
        $lock = Cache::lock('cloud-power:'.$service->id, 300);
        if (! $lock->get()) {
            return false;
        }
        try {
            $decision = DB::transaction(function () use ($service, $instance, $proof, $observedAt): ?array {
                $rows = $this->lockedRows($service, $instance);
                if ($rows === null) {
                    return null;
                }
                [$current, $currentInstance] = $rows;
                $stopped = $this->confirmedStop($current, $currentInstance, $proof, $observedAt);
                if ($stopped === null) {
                    return null;
                }
                $meta = (array) $current->provision_meta;
                $state = (array) ($meta[self::KEY] ?? []);
                $key = $this->runKey($current, $currentInstance, $proof);
                if (($state['run'] ?? null) !== $key) {
                    $state = ['run' => $key, 'provider_run' => $proof['run'], 'stopped_at' => $stopped->toISOString()];
                }
                // Never move the same run's clock earlier, e.g. clock skew
                // between accepted power and the provider receipt.
                $stopped = max($stopped, SaladIdleProof::date($state['stopped_at'] ?? null) ?? $stopped);
                $state['stopped_at'] = $stopped->toISOString();
                $state['observed_at'] = CarbonImmutable::instance($observedAt)->toISOString();
                $deadline = $stopped->addHours(self::HOURS);
                $notified = SaladIdleProof::date($state['notified_at'] ?? null);
                if ($notified !== null) {
                    $deadline = max($deadline, $notified->addHours(self::NOTICE_HOURS),
                        SaladIdleProof::date($state['notice_deadline'] ?? null) ?? $deadline);
                }
                $state['deadline_at'] = $deadline->toISOString();
                $attempt = SaladIdleProof::date($state['notice_attempted_at'] ?? null);
                $notice = self::enforces() && $notified === null
                    && ($attempt === null || $attempt->lte(now()->subHour()));
                if ($notice) {
                    $state['notice_attempted_at'] = now()->toISOString();
                    $state['notice_deadline'] = max($deadline, CarbonImmutable::instance(now())->addHours(self::NOTICE_HOURS))->toISOString();
                }
                $meta[self::KEY] = $state;
                $current->update(['provision_meta' => $meta]);

                return [$current, $state, $notice];
            });
            if ($decision === null) {
                return false;
            }
            [$current, $state, $notice] = $decision;
            if ($notice) {
                $this->recordNotice($current, $instance, $state);

                return false; // never delete on the same tick as first notice
            }
            $deadline = SaladIdleProof::date($state['deadline_at'] ?? null);
            if (! self::enforces() || blank($state['notified_at'] ?? null)
                || $deadline === null || $deadline->gt(now())) {
                return false;
            }

            return $this->expire($current, $instance, $state);
        } finally {
            $lock->release();
        }
    }

    public function considerSuspended(Service $service): bool
    {
        $instance = $service->cloudInstance;
        if (! self::manages($service, $instance) || blank($instance?->provider_ref)) {
            return false;
        }
        $at = now();
        try {
            $live = app(SaladClient::class)->serverStatus((string) $instance->provider_ref);
        } catch (\Throwable) {
            return false;
        }

        return $this->consider($service, $instance, $live, $at);
    }

    private static function enforces(): bool
    {
        return (bool) config('gpu_idle.enabled', false) && (bool) config('gpu_idle.enforce', false);
    }

    /** Caller is inside a transaction; financial lock order is customer -> service -> resource. */
    private function lockedRows(Service $expected, CloudInstance $expectedInstance): ?array
    {
        $customer = Customer::whereKey($expected->customer_id)->lockForUpdate()->first();
        $service = Service::whereKey($expected->id)->lockForUpdate()->first();
        $instance = CloudInstance::whereKey($expectedInstance->id)->lockForUpdate()->first();
        if ($customer === null || $service === null || $instance === null
            || (int) $service->customer_id !== (int) $expected->customer_id
            || (int) $instance->service_id !== (int) $service->id
            || $instance->provider !== $expectedInstance->provider
            || $instance->provider_ref !== $expectedInstance->provider_ref) {
            return null;
        }
        $service->setRelation('customer', $customer);
        $service->setRelation('cloudInstance', $instance);
        if (! $this->eligible($service, $instance)) {
            return null;
        }

        return [$service, $instance];
    }

    private function eligible(Service $service, CloudInstance $instance): bool
    {
        if (! self::manages($service, $instance) || $service->hasUnverifiedBillingTerms()
            || $service->provision_status !== 'done' || $service->hourlyBillingHeld()
            || $service->isInternalInfrastructure() || app(ComplimentaryServices::class)->applies($service)
            || $service->pendingManualAction() !== null || (int) $service->hourly_rate_irt <= 0
            || (int) $service->hold_reserve_irt !== 0 || HourlyGpuStart::pending($service) > 0
            || $instance->provider_ref !== 'sn-svc-'.$service->id || $instance->status !== 'off'
            || (blank($instance->ready_notified_at) && blank(data_get($service->provision_meta, 'gpu_first_ready_at')))
            || filled(data_get($instance->meta, 'lifecycle_pending'))
            || filled(data_get($instance->meta, 'release_pending'))) {
            return false;
        }
        if ($service->status !== 'active' && $service->status !== 'suspended') {
            return false;
        }
        if ($service->status === 'suspended'
            && (blank(data_get($service->provision_meta, 'hourly_suspend.confirmed_at'))
                || $service->suspended_at === null
                // Wallet refill wins over expiration of a credit-out suspension.
                || app(Wallet::class)->availableOf((int) $service->customer_id) >= (int) $service->hourly_rate_irt)) {
            return false;
        }
        // Never act on an imported/replaced/duplicate provider identity.
        if (CloudInstance::where('service_id', $service->id)->count() !== 1
            || CloudInstance::where('provider', 'salad')->where('provider_ref', $instance->provider_ref)->count() !== 1) {
            return false;
        }
        if (Schema::hasTable('customer_api_operations') && DB::table('customer_api_operations')
            ->where('service_id', $service->id)->whereIn('state', ['processing', 'uncertain'])->exists()) {
            return false;
        }
        // A support case linked to the resource takes precedence over retention.
        return Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'subject_ref_id')
            && ! Ticket::where('customer_id', $service->customer_id)->where('subject_ref_id', $service->id)
                ->where('status', '!=', 'closed')->exists();
    }

    private function confirmedStop(Service $service, CloudInstance $instance, array $proof, CarbonInterface $observedAt): ?CarbonImmutable
    {
        $now = CarbonImmutable::instance(now());
        if ($observedAt->gt($now) || $observedAt->lt($now->subMinutes(2))
            || ! is_string($proof['run'] ?? null) || ! preg_match('/\A[0-9a-f]{64}\z/D', $proof['run'])) {
            return null;
        }
        $stopped = SaladIdleProof::date($proof['stopped_at'] ?? null);
        if ($stopped === null || $stopped->gt($now)) {
            return null;
        }
        foreach (['hourly_power_at', 'hourly_stop_requested_at'] as $field) {
            $raw = data_get($service->provision_meta, $field);
            if (blank($raw)) {
                continue;
            }
            $power = SaladIdleProof::date($raw);
            if ($power === null || $observedAt->lt($power)) {
                return null; // stale or in-flight observation before a power action
            }
            if ($field === 'hourly_power_at') {
                // Older code also recorded a stop at provider acceptance.
                // Permit only small clock skew, never a later start attempt.
                if ($power->gt($stopped->addSeconds(5))) {
                    return null;
                }
                $stopped = max($stopped, $power);
            }
        }

        return $stopped;
    }

    private function runKey(Service $service, CloudInstance $instance, array $proof): string
    {
        return hash('sha256', $service->id.'|'.$service->customer_id.'|'.$instance->id.'|'.$instance->provider_ref.'|'.$proof['run']);
    }

    private function recordNotice(Service $service, CloudInstance $instance, array $state): void
    {
        $deadline = SaladIdleProof::date($state['notice_deadline'] ?? null);
        if ($deadline === null || ! $this->sendNotice($service, $deadline)) {
            ErrorTracker::noteOnce('billing', 'GPU idle retention notice not accepted for service #'.$service->id, 3600, includeRequestContext: false);

            return;
        }
        DB::transaction(function () use ($service, $instance, $state, $deadline): void {
            $rows = $this->lockedRows($service, $instance);
            if ($rows === null) {
                return;
            }
            [$current] = $rows;
            $meta = (array) $current->provision_meta;
            if (data_get($meta, self::KEY.'.run') !== $state['run']
                || data_get($meta, self::KEY.'.notice_attempted_at') !== $state['notice_attempted_at']) {
                return;
            }
            $notifiedAt = CarbonImmutable::instance(now());
            $meta[self::KEY]['notified_at'] = $notifiedAt->toISOString();
            $meta[self::KEY]['deadline_at'] = max($deadline, $notifiedAt->addHours(self::NOTICE_HOURS))->toISOString();
            $current->update(['provision_meta' => $meta]);
        });
    }

    /** An accepted mail transport is required; missing/failed mail is not consent. */
    protected function sendNotice(Service $service, CarbonImmutable $deadline): bool
    {
        $customer = $service->customer;
        if ($customer === null || blank($customer->email)) {
            return false;
        }
        $locale = self::locale($customer);
        $vars = ['service' => (string) $service->name, 'deadline' => $deadline->utc()->format('Y-m-d H:i').' UTC'];
        try {
            return Mail::mailer('smtp')->to($customer->email)->send(new TemplateMail(
                trans('gpu-idle.email_subject', $vars, $locale),
                nl2br(e(trans('gpu-idle.email_body', $vars, $locale))),
                $locale,
            )) !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Credit-out is a separate event, not permission to delete at a guessed date. */
    public function notifyCreditOut(Service $service): void
    {
        $customer = $service->customer;
        if ($customer === null) {
            return;
        }
        $locale = self::locale($customer);
        $vars = ['service' => (string) $service->name];
        $body = trans('gpu-idle.credit_out_body', $vars, $locale);
        try {
            app(CustomerNotifier::class)->message($customer, $body);
        } catch (\Throwable) {
            // Email is independent of SMS/Bale.
        }
        try {
            if (filled($customer->email)) {
                Mail::mailer('smtp')->to($customer->email)->send(new TemplateMail(
                    trans('gpu-idle.credit_out_subject', $vars, $locale), e($body), $locale));
            }
        } catch (\Throwable) {
            ErrorTracker::noteOnce('billing', 'GPU credit-out notice failed for service #'.$service->id, 3600, includeRequestContext: false);
        }
    }

    private static function locale(Customer $customer): string
    {
        $locale = $customer->locale ?: 'fa';

        return in_array($locale, ['fa', 'en', 'tr', 'ar', 'az', 'fr', 'ru'], true) ? $locale : 'en';
    }

    /** Fresh, exact provider proof *again* under the power lock, then claim once. */
    private function expire(Service $expected, CloudInstance $instance, array $state): bool
    {
        $at = now();
        try {
            $live = app(SaladClient::class)->serverStatus((string) $instance->provider_ref);
        } catch (\Throwable) {
            return false;
        }
        if (! ($live['ok'] ?? false) || ($live['status'] ?? null) !== 'off'
            || ! is_array($live['gpu_idle_proof'] ?? null)) {
            return false;
        }
        $proof = $live['gpu_idle_proof'];
        $closed = DB::transaction(function () use ($expected, $instance, $state, $proof, $at): ?Service {
            $rows = $this->lockedRows($expected, $instance);
            if ($rows === null || ! self::enforces()) {
                return null;
            }
            [$service, $currentInstance] = $rows;
            $confirmed = $this->confirmedStop($service, $currentInstance, $proof, $at);
            $meta = (array) $service->provision_meta;
            $current = (array) ($meta[self::KEY] ?? []);
            $deadline = SaladIdleProof::date($current['deadline_at'] ?? null);
            $noticed = SaladIdleProof::date($current['notified_at'] ?? null);
            if ($confirmed === null || $deadline === null || $noticed === null
                || ($current['run'] ?? null) !== $state['run'] || $this->runKey($service, $currentInstance, $proof) !== $state['run']
                || $deadline->gt(now()) || $confirmed->addHours(self::HOURS)->gt(now())
                || $noticed->addHours(self::NOTICE_HOURS)->gt(now())) {
                return null;
            }
            $meta[self::KEY]['closed_at'] = now()->toISOString();
            $meta[self::KEY]['provider_run'] = $proof['run'];
            $meta[self::KEY]['closed_instance_id'] = (int) $currentInstance->id;
            $meta[self::KEY]['closed_customer_id'] = (int) $service->customer_id;
            $meta['released_from_done'] = true;
            // Closing and entering the durable release queue are one commit.
            // A process crash before the provider call cannot strand a group.
            $service->update(['status' => 'terminated', 'cancelled_at' => now(),
                'provision_status' => Service::PROVISION_RELEASING, 'provision_meta' => $meta]);

            return $service;
        });
        if ($closed === null) {
            return false;
        }
        ActivityLog::forService($closed, 'terminate', trans('gpu-idle.terminated', [], self::locale($closed->customer)), 'system');
        // Existing release/reconciliation path preserves financial history,
        // tracks provider failures and cannot charge this closed service.
        app(ProvisioningService::class)->releaseAndTrack($closed);

        return true;
    }

    /** Whitelist presentation only: never return run key, provider ref or private metadata. */
    public static function presentation(Service $service, ?CloudInstance $instance, bool $verified = true,
        ?array $liveProof = null, bool $liveChecked = false): ?array
    {
        if (! self::manages($service, $instance) || $instance === null || $service->isDead()
            || $service->provision_status !== 'done' || $service->isInternalInfrastructure()
            || app(ComplimentaryServices::class)->applies($service)
            || ($service->status !== 'active' && ($service->status !== 'suspended'
                || blank(data_get($service->provision_meta, 'hourly_suspend.confirmed_at'))))) {
            return null;
        }
        $result = ['phase' => 'checking', 'deadline' => null, 'server_now' => now()->timestamp, 'valid_until' => null];
        if ($verified && $instance->status === 'running') {
            return ['phase' => 'running'] + $result;
        }
        if (! $verified || $instance->status !== 'off' || $service->hourlyBillingHeld()
            || HourlyGpuStart::pending($service) > 0) {
            return $result;
        }
        $state = (array) data_get($service->provision_meta, self::KEY, []);
        if ($liveChecked && (($liveProof['run'] ?? null) === null
            || $liveProof['run'] !== ($state['provider_run'] ?? null))) {
            return $result;
        }
        $seen = SaladIdleProof::date($state['observed_at'] ?? null);
        $deadline = SaladIdleProof::date($state['deadline_at'] ?? null);
        if ($seen === null || $deadline === null || $seen->addMinutes(self::FRESH_MINUTES)->lte(now())
            || $seen->gt(now())) {
            return $result;
        }
        foreach (['hourly_power_at', 'hourly_stop_requested_at'] as $field) {
            $raw = data_get($service->provision_meta, $field);
            if (filled($raw) && (($power = SaladIdleProof::date($raw)) === null || $seen->lt($power))) {
                return $result;
            }
        }
        if (self::enforces() && blank($state['notified_at'] ?? null)) {
            return $result;
        }

        return [
            'phase' => self::enforces() ? 'countdown' : 'preview',
            'deadline' => $deadline->timestamp,
            'server_now' => now()->timestamp,
            'valid_until' => $seen->addMinutes(self::FRESH_MINUTES)->timestamp,
        ];
    }
}
