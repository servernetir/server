<?php

namespace App\Services\Cloud;

use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/** Independent commercial and export/end-user eligibility gate for new GPU sales. */
final class RobotGpuSales
{
    public const ENABLED = 'robot_gpu_sales_enabled';
    public const COUNTRIES = 'robot_gpu_allowed_countries';
    public const APPROVAL = 'robot_gpu_eligibility_approval';
    public const PROFILES = 'robot_gpu_reviewed_profiles';
    public const EXPIRY_MODE = 'robot_gpu_expiry_mode';
    public const DIRECT = 'robot_gpu_direct_check';
    public const CHECK_REVISION = 'direct-user-20261229-v1';
    public const ACCOUNT_REVISION = 'individual-account-20261230-v1';
    // Require individual review for these destinations. This is a conservative
    // self-service boundary, not a finding that every product is restricted.
    // https://www.hetzner.com/legal/export-controlled-and-sanctioned-countries/
    private const REVIEW_COUNTRIES = [
        'AF', 'BY', 'MM', 'CF', 'CN', 'CD', 'ER', 'HT', 'IR', 'IQ', 'KP',
        'LB', 'LY', 'NI', 'RU', 'SO', 'SS', 'SD', 'VE', 'ZW', 'CU', 'MO',
    ];
    public const MAX_QUOTE_AGE_MINUTES = 90;

    /** A reviewed, separate source release must precede any paid contract action. */
    public static function paidContractInstalled(): bool
    {
        return config('robot_gpu_launch.paid_contract_installed', false) === true;
    }

    public function countries(): array
    {
        $raw = strtoupper(trim((string) Setting::get(self::COUNTRIES, '')));
        if ($raw === '' || ! preg_match('/\A[A-Z]{2}(?:\s*,\s*[A-Z]{2})*\z/D', $raw)) {
            return [];
        }

        return array_values(array_unique(array_map('trim', explode(',', $raw))));
    }

    public function enabled(): bool
    {
        return self::paidContractInstalled()
            && Schema::hasTable('settings')
            && Schema::hasColumn('cloud_plans', 'network_terms')
            && Setting::get(self::ENABLED) === '1'
            && filled(Setting::get(self::APPROVAL))
            && ($this->directEnabled() || ($this->countries() !== [] && $this->reviewedProfiles() !== []))
            && $this->expiryMode() === 'terminate'
            && app(HetznerRobotClient::class)->isConfigured();
    }

    private function directBinding(): string
    {
        $driver = app(HetznerRobotClient::class);
        if (! self::paidContractInstalled() || ! $driver->isConfigured() || blank(Setting::get(self::APPROVAL))) {
            return '';
        }
        return hash_hmac('sha256', implode('|', [
            self::CHECK_REVISION, Setting::get(self::APPROVAL), $driver->accountFingerprint(),
        ]), (string) config('app.key'));
    }

    public function setDirectCheck(bool $allow): void
    {
        Setting::put(self::DIRECT, $allow ? $this->directBinding() : '');
    }

    public function directEnabled(): bool
    {
        $binding = (string) Setting::get(self::DIRECT, '');
        return $binding !== '' && hash_equals($this->directBinding(), $binding);
    }

    private function manuallyReviewed(\App\Models\CustomerProfile $profile): bool
    {
        return in_array(strtoupper((string) $profile->country), $this->countries(), true)
            && ($this->reviewedProfiles()[$profile->id] ?? null) === $this->reviewFingerprint($profile);
    }

    public function needsDeclaration(?Customer $customer): bool
    {
        $profile = $customer?->defaultProfile();
        return $this->accountCheckout($customer)
            || ($profile && ! $this->manuallyReviewed($profile) && $this->verifiedProfile($customer));
    }

    public function formProof(\App\Models\CustomerProfile $profile): string
    {
        return $this->declarationProof($profile, 'checkout-form');
    }

    public function declarationProof(\App\Models\CustomerProfile $profile, string $requestKey): string
    {
        return hash_hmac('sha256', implode('|', [
            self::CHECK_REVISION, $this->reviewFingerprint($profile), $requestKey,
        ]), (string) config('app.key'));
    }

    private function reviewValid(Service $service, \App\Models\CustomerProfile $profile): bool
    {
        $meta = (array) data_get($service->provision_meta, 'dedicated_gpu', []);
        if (! isset($meta['direct_review'])) {
            return $this->manuallyReviewed($profile);
        }
        return $this->directEnabled() && ($meta['direct_review'] ?? null) === self::CHECK_REVISION
            && filled($meta['accepted_at'] ?? null) && filled($meta['request_key'] ?? null)
            && hash_equals($this->declarationProof($profile, (string) $meta['request_key']),
                (string) ($meta['direct_proof'] ?? ''));
    }

    public function expiryMode(): string
    {
        return (string) Setting::get(self::EXPIRY_MODE, '');
    }

    public function reviewedProfiles(): array
    {
        $value = json_decode((string) Setting::get(self::PROFILES, '{}'), true);
        return is_array($value) ? $value : [];
    }

    /** Store only IDs and signed fingerprints of explicitly reviewed end users. */
    public function saveReviewedProfiles(array $ids, bool $confirmReview): void
    {
        // A public-price rollout must not stage new eligibility approvals.
        if (! self::paidContractInstalled()) {
            return;
        }
        $old = $this->reviewedProfiles();
        $new = [];
        foreach (array_unique($ids) as $id) {
            if (! ctype_digit((string) $id) || (int) $id < 1) {
                continue;
            }
            $id = (int) $id;
            if (! $confirmReview) {
                if (isset($old[$id])) {
                    $new[$id] = $old[$id];
                }
                continue;
            }
            $profile = \App\Models\CustomerProfile::find($id);
            if ($profile && $profile->status === 'verified' && $profile->verified_at
                && ($profile->expires_at === null || $profile->expires_at->isFuture())
                && in_array(strtoupper((string) $profile->country), $this->countries(), true)) {
                $new[$id] = $this->reviewFingerprint($profile);
            }
        }
        Setting::put(self::PROFILES, json_encode($new, JSON_THROW_ON_ERROR));
    }

    public function termsRevision(): string
    {
        return RobotGpuCatalog::CONTRACT.'-'.$this->expiryMode();
    }

    public function productSignature(CloudPlan $plan, string $imageRef): string
    {
        return hash_hmac('sha256', json_encode([
            $plan->id, $plan->provider_ref, $plan->provider_location,
            (int) $plan->vcpu, (int) $plan->ram_mb, (int) $plan->disk_gb,
            (string) $plan->gpu_model, (int) $plan->gpu_count, (int) $plan->gpu_vram_mb,
            $imageRef, data_get($plan->network_terms, 'description_fingerprint'),
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public static function operationKey(int $serviceId): string
    {
        return hash('sha256', 'hetzner-robot:dedicated-gpu:create:'.$serviceId);
    }

    public static function orderMayExist(Service $service): bool
    {
        return self::handles($service) && \App\Models\CloudProviderOperation::where(
            'operation_key', self::operationKey((int) $service->id)
        )->whereNotIn('state', ['cancelled_without_resource'])->exists();
    }

    /** An allowed country is not inferred from IP, language or phone prefix. */
    public function eligible(?Customer $customer): bool
    {
        return $this->enabled() && $this->activeBuyer($customer)
            && ($this->verifiedProfile($customer) || $this->accountCheckout($customer));
    }

    private function activeBuyer(?Customer $buyer): bool
    {
        return $buyer && $buyer->exists && $buyer->isActive()
            && filter_var($buyer->email, FILTER_VALIDATE_EMAIL)
            && blank(Setting::query()->whereKey('purchase_review_ticket_'.$buyer->id)->value('value'));
    }

    private function directCountry(string $code): bool
    {
        return isset(\App\Support\Countries::ALL[$code]) && ! in_array($code, self::REVIEW_COUNTRIES, true);
    }

    // A personal account may declare residence at checkout. Never turn missing
    // documents into a verified profile or override adverse/existing evidence.
    public function accountCheckout(?Customer $buyer, ?string $country = null, bool $existing = false): bool
    {
        if (! $this->activeBuyer($buyer) || ! $this->directEnabled()
            || ($country !== null && ! $this->directCountry($country))) {
            return false;
        }
        $known = null;
        $reviews = $this->reviewedProfiles();
        foreach ($buyer->profiles()->get() as $profile) {
            $code = strtoupper(trim((string) $profile->country));
            if ($profile->type !== 'individual' || array_key_exists($profile->id, $reviews)
                || (! in_array($profile->status, ['draft', 'pending'], true)
                    && ! ($existing && $profile->status === 'verified' && $profile->verified_at?->lte(now())))
                || ($profile->status !== 'verified' && $profile->verified_at !== null)
                || ($profile->expires_at && ! $profile->expires_at->isFuture())
                || ($code !== '' && (! $this->directCountry($code)
                    || ($known !== null && $code !== $known) || ($country !== null && $country !== $code)))) {
                return false;
            }
            if ($code !== '') { $known = $code; }
        }
        return true;
    }

    public function accountCountries(Customer $buyer): array
    {
        $country = strtoupper(trim((string) $buyer->profiles()->whereNotNull('country')->where('country','!=','')->value('country')));
        $options = [];
        foreach (\App\Support\Countries::options() as $code => $name) {
            if (! $this->directCountry($code) || ($country !== '' && $code !== $country)) { continue; }
            $translated = class_exists(\Locale::class) ? \Locale::getDisplayRegion('und_'.$code, app()->getLocale()) : null;
            $options[$code] = $translated ?: $name;
        }
        if (class_exists(\Collator::class)) { (new \Collator(app()->getLocale()))->asort($options); }
        return $options;
    }

    private function accountProof(Customer $buyer, string $kind, array $fields): string
    {
        return hash_hmac('sha256', json_encode([self::ACCOUNT_REVISION, $kind, $this->directBinding(),
            (int) $buyer->id, $buyer->email, $fields], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public function accountFormProof(Customer $buyer): string
    {
        return $this->accountProof($buyer, 'form', []);
    }

    // Rebuild these terms under the customer lock. Changing the country, buyer,
    // manual approval or provider between review and acceptance cannot silently pass.
    public function buyerTerms(Customer $buyer, array $data): ?array
    {
        if (! $this->eligible($buyer)) { return null; }
        $request = (string) ($data['robot_gpu_request_key'] ?? '');
        $country = (string) ($data['robot_gpu_country'] ?? '');
        $direct = ! empty($data['robot_gpu_direct']);
        $proof = (string) ($data['robot_gpu_form'] ?? '');
        if ($this->accountCheckout($buyer)) {
            if (! $direct || ! $this->accountCheckout($buyer, $country)
                || ! hash_equals($this->accountFormProof($buyer), $proof)) { return null; }
            return ['profile_id'=>null, 'country'=>$country, 'direct_review'=>self::ACCOUNT_REVISION,
                'eligibility_fingerprint'=>$this->accountProof($buyer, 'residence', [$country, $request])];
        }
        $profile = $buyer->defaultProfile();
        if (! $profile || ! $this->verifiedProfile($buyer)) { return null; }
        $declaration = ! $this->manuallyReviewed($profile);
        if ($declaration && (! $direct || ! hash_equals($this->formProof($profile), $proof))) { return null; }
        return ['profile_id'=>(int) $profile->id, 'country'=>strtoupper((string) $profile->country),
            'eligibility_fingerprint'=>$this->eligibilityFingerprint($profile),
            ...($declaration ? ['direct_review'=>self::CHECK_REVISION,
                'direct_proof'=>$this->declarationProof($profile, $request)] : [])];
    }

    public function acceptedAccountProof(Customer $buyer, Service $service, array $meta): string
    {
        return $this->accountProof($buyer, 'accepted', [
            (int) $service->id, (int) $service->cloud_plan_id, (int) ($meta['invoice_id'] ?? 0),
            $meta['country'] ?? null, $meta['request_key'] ?? null, $meta['eligibility_fingerprint'] ?? null,
            $meta['accepted_at'] ?? null, $meta['product_signature'] ?? null, $meta['terms'] ?? null,
            $meta['monthly_irt'] ?? null, $meta['setup_irt'] ?? null,
        ]);
    }

    private function acceptedAccount(Service $service, array $meta): bool
    {
        $buyer = $service->customer;
        $country = $meta['country'] ?? null;
        return self::handles($service) && $buyer && (int) $buyer->id === (int) $service->customer_id
            && is_string($country) && $this->accountCheckout($buyer, $country, true)
            && array_key_exists('profile_id', $meta) && $meta['profile_id'] === null
            && filled($meta['accepted_at'] ?? null) && filled($meta['request_key'] ?? null)
            && hash_equals($this->acceptedAccountProof($buyer, $service, $meta), (string) ($meta['direct_proof'] ?? ''));
    }

    private function verifiedProfile(?Customer $customer): bool
    {
        if (! $customer || blank(Setting::get(self::APPROVAL)) || $customer->status !== 'active'
            || ! filter_var($customer->email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $profile = $customer->defaultProfile();

        return $profile !== null && $profile->status === 'verified' && $profile->verified_at !== null
            && ($profile->expires_at === null || $profile->expires_at->isFuture())
            && (int) $profile->customer_id === (int) $customer->id
            && ($this->manuallyReviewed($profile) || (
                $this->directEnabled() && $profile->type === 'individual'
                && ! array_key_exists($profile->id, $this->reviewedProfiles())
                && filled($profile->first_name) && filled($profile->last_name)
                && isset(\App\Support\Countries::ALL[strtoupper((string) $profile->country)])
                && ! in_array(strtoupper((string) $profile->country), self::REVIEW_COUNTRIES, true)
            ));
    }

    public function eligibleForDelivery(Service $service): bool
    {
        // Closing the storefront need not strand a valid, already accepted
        // order. Revocation of the end-user approval does stop its delivery.
        if (! self::paidContractInstalled()) {
            return false;
        }
        $meta = (array) data_get($service->provision_meta, 'dedicated_gpu', []);
        if (($meta['direct_review'] ?? null) === self::ACCOUNT_REVISION) {
            return $this->acceptedAccount($service, $meta);
        }
        $customer = $service->customer;
        $profile = $customer?->defaultProfile();
        return self::handles($service) && $this->verifiedProfile($customer)
            && $profile !== null && $this->reviewValid($service, $profile)
            && (int) data_get($service->provision_meta, 'dedicated_gpu.profile_id') === (int) $profile->id
            && data_get($service->provision_meta, 'dedicated_gpu.country') === strtoupper((string) $profile->country)
            && data_get($service->provision_meta, 'dedicated_gpu.eligibility_fingerprint') === $this->eligibilityFingerprint($profile);
    }

    /** A completed customer's renewed and re-reviewed KYC may extend the same contract. */
    public function eligibleForRenewal(Service $service): bool
    {
        if (! self::paidContractInstalled()) {
            return false;
        }
        $meta = (array) data_get($service->provision_meta, 'dedicated_gpu', []);
        if (($meta['direct_review'] ?? null) === self::ACCOUNT_REVISION) {
            return $this->acceptedAccount($service, $meta);
        }
        $customer = $service->customer;
        $profile = $customer?->defaultProfile();
        return self::handles($service) && $this->verifiedProfile($customer)
            && $profile !== null && $this->reviewValid($service, $profile)
            && (int) data_get($service->provision_meta, 'dedicated_gpu.profile_id') === (int) $profile->id
            && data_get($service->provision_meta, 'dedicated_gpu.country') === strtoupper((string) $profile->country);
    }

    /** Block starting new payment for an initial quote that can no longer be fulfilled. */
    public function initialInvoiceClosed(\App\Models\Invoice $invoice, Service $service): bool
    {
        if (! self::handles($service) || (int) $invoice->id !== (int) data_get($service->provision_meta, 'dedicated_gpu.invoice_id')) {
            return false;
        }
        $plan = CloudPlan::find($service->cloud_plan_id);
        return $service->status !== 'pending' || ! $this->eligibleForDelivery($service)
            || ! $plan || $plan->blockedReason() !== null
            || (int) data_get($service->provision_meta, 'dedicated_gpu.monthly_irt') < (int) $plan->price_irt
            || (int) data_get($service->provision_meta, 'dedicated_gpu.setup_irt') < $plan->setupIrt()
            || (int) $invoice->subtotal - (int) $invoice->discount < (int) $plan->price_irt + $plan->setupIrt();
    }

    public function eligibilityFingerprint(\App\Models\CustomerProfile $profile): string
    {
        return hash_hmac('sha256', json_encode([
            (int) $profile->id, (int) $profile->customer_id, $profile->status,
            $profile->verified_at?->toIso8601String(), $profile->expires_at?->toIso8601String(),
            $profile->type, $profile->country, $profile->first_name, $profile->last_name, $profile->birth_date?->toDateString(),
            $profile->company_name, $profile->registration_number, $profile->rep_first_name, $profile->rep_last_name,
            $profile->economic_code, $profile->rep_position, $profile->mobile, $profile->email,
            $profile->address, $profile->province, $profile->city, $profile->postal_code, $profile->national_id_hash,
            $profile->company_national_id_hash, $profile->rep_national_id_hash,
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private function reviewFingerprint(\App\Models\CustomerProfile $profile): string
    {
        return hash_hmac('sha256', implode('|', [
            $this->eligibilityFingerprint($profile),
            (string) Setting::get(self::APPROVAL),
            app(HetznerRobotClient::class)->accountFingerprint(),
        ]), (string) config('app.key'));
    }

    public function pricingProof(): string
    {
        $driver = app(HetznerRobotClient::class);
        if (! $driver->isConfigured()) {
            return '';
        }
        $pricing = app(CloudPricing::class);

        return hash_hmac('sha256', implode('|', [
            RobotGpuCatalog::CONTRACT, $driver->accountFingerprint(),
            (int) round($pricing->fxFeePctFor('hetzner') * 100),
            (int) round($pricing->marginPct('hetzner-robot') * 100),
            RobotGpuCatalog::RESERVE_HOURS,
        ]), (string) config('app.key'));
    }

    public function freshQuote(CloudPlan $plan): bool
    {
        $proof = $this->pricingProof();

        return $plan->isRobotGpu() && $proof !== ''
            && $plan->synced_at !== null && $plan->synced_at->gte(now()->subMinutes(self::MAX_QUOTE_AGE_MINUTES))
            && data_get($plan->network_terms, 'contract') === RobotGpuCatalog::CONTRACT
            && data_get($plan->network_terms, 'pricing_proof') === $proof
            && filled(data_get($plan->network_terms, 'description_fingerprint'));
    }

    public function freshPlan(CloudPlan $plan): bool
    {
        return $this->freshQuote($plan) && data_get($plan->network_terms, 'delivery_ready') === true
            && is_array(data_get($plan->network_terms, 'os_refs')) && data_get($plan->network_terms, 'os_refs') !== [];
    }

    /** The customer's displayed first-payment quote, never a client price source. */
    public function offerToken(CloudPlan $plan): string
    {
        return hash_hmac('sha256', json_encode([
            $plan->getKey(), $plan->slug, (int) $plan->price_irt, $plan->setupIrt(),
            (int) $plan->price_eur_cents, $this->pricingProof(), $this->termsRevision(),
            $this->directEnabled() ? self::CHECK_REVISION : 'manual',
            \App\Http\Controllers\Account\CloudStoreController::taxPercent(),
            data_get($plan->network_terms, 'description_fingerprint'),
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    /** Read-only, exact live product review; any price/image drift requires a fresh quote. */
    public function review(CloudPlan $plan, string $imageKey): ?array
    {
        if (! self::paidContractInstalled() || ! $this->freshPlan($plan)) {
            return null;
        }
        $image = \App\Models\CloudImage::compatibleRefFor($plan, $imageKey);
        $quote = app(HetznerRobotClient::class)->dedicatedGpuQuote((string) $plan->provider_ref, (string) $plan->provider_location);
        if ($image === null || $quote === null
            || ! in_array($image, (array) data_get($quote, 'network_terms.os_refs', []), true)) {
            return null;
        }
        foreach (['vcpu', 'ram_mb', 'disk_gb', 'gpu_count', 'gpu_vram_mb', 'cost_eur_cents', 'cost_hour_eur_micro', 'setup_eur_cents'] as $field) {
            if ((int) $plan->{$field} !== (int) ($quote[$field] ?? -1)) {
                return null;
            }
        }
        if ($quote['gpu_model'] !== $plan->gpu_model
            || data_get($quote, 'network_terms.description_fingerprint') !== data_get($plan->network_terms, 'description_fingerprint')
            || data_get($quote, 'network_terms.pricing_proof') !== $this->pricingProof()) {
            return null;
        }
        $price = app(CloudPricing::class)->priceFor((int) $quote['cost_eur_cents'], 'hetzner-robot');
        if ($price['irt'] <= 0 || $price['irt'] !== (int) $plan->price_irt || $price['eur_cents'] !== (int) $plan->price_eur_cents) {
            return null;
        }

        return $quote + ['image_ref' => $image];
    }

    public static function handles(Service $service): bool
    {
        return data_get($service->provision_meta, 'dedicated_gpu.contract') === RobotGpuCatalog::CONTRACT;
    }

    /** Date-only renewals are inclusive. Start the paid period at actual delivery. */
    public static function firstDue(Carbon $delivered): Carbon
    {
        return $delivered->copy()->setTimezone(\App\Services\Billing\RenewalTerms::timezone())
            ->startOfDay()->addMonthNoOverflow()->subDay();
    }
}
