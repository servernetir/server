<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Opt-in, signed, monthly physical CPU orders. The generic provider create()
 * remains manual. Neither a slug nor a browser-supplied price selects hardware.
 */
final class RobotCpuOrders
{
    private const CONTRACT = 'robot-cpu-v1';
    private const PROVIDER = 'hetzner-robot';
    private const RESCUE = 'Rescue system';

    public function __construct(private HetznerRobotClient $driver) {}

    public static function handles(Service $service): bool
    {
        // Even a malformed marker must never fall back to generic provisioning.
        return array_key_exists('robot_cpu', (array) $service->provision_meta);
    }

    public static function signed(Service $s): bool
    {
        $m = data_get($s->provision_meta, 'robot_cpu');
        return is_array($m) && ($m['contract'] ?? null) === self::CONTRACT
            && ($m['service_id'] ?? null) === (int) $s->id
            && ($m['customer_id'] ?? null) === (int) $s->customer_id
            && ($m['plan_id'] ?? null) === (int) $s->cloud_plan_id
            && is_string($m['signature'] ?? null) && hash_equals(self::signature($m), $m['signature']);
    }

    /** Block cancellation and refund while any billable supplier outcome remains possible. */
    public static function orderMayExist(Service $s): bool
    {
        if (! self::handles($s)) {
            return false;
        }
        if (! self::signed($s)) {
            return true;
        }
        $op = CloudProviderOperation::where('operation_key', self::key((int) $s->id))->first();

        return $op && ! self::cancelledReceipt($s, $op);
    }

    public static function cancelledReceipt(Service $s, CloudProviderOperation $op): bool
    {
        $m = data_get($s->provision_meta, 'robot_cpu');
        return self::signed($s) && $op->provider === self::PROVIDER && $op->action === 'cpu_create'
            && $op->operation_key === self::key((int) $s->id)
            && $op->state === 'cancelled_without_resource' && blank($op->resource_ref)
            && filled($op->task_ref) && blank($op->payload['ip'] ?? null) && blank($op->payload['number'] ?? null)
            && ($op->payload['account'] ?? null) === $m['account']
            && ($op->payload['service_id'] ?? null) === $m['service_id']
            && ($op->payload['invoice_id'] ?? null) === $m['invoice_id']
            && ($op->payload['signature'] ?? null) === $m['signature'];
    }

    public static function supported(string $ref): bool
    {
        return preg_match('/\A(?:market-[1-9][0-9]{0,17}|(?:AX|EX|SX)[0-9]{2,4}(?:-[1-9][0-9]?)?)\z/D', $ref) === 1;
    }

    private static function validImage(string $image): bool
    {
        return $image === self::RESCUE || RobotGpuCatalog::allowedDistribution($image);
    }

    public function enabled(): bool
    {
        return Setting::get('robot_cpu_orders_enabled') === '1' && $this->driver->isConfigured()
            && ! CloudPlan::providerIsDisabled(self::PROVIDER) && Schema::hasTable('cloud_provider_operations');
    }

    public function eligible(?Customer $customer): bool
    {
        return $this->denial($customer) === null;
    }

    /** The supplier account belongs to ServerNet. A customer only needs their own active local account. */
    public function denial(?Customer $customer): ?string
    {
        if (! $customer?->exists || ! $customer->isActive()) { return 'inactive'; }
        if (! filter_var($customer->email, FILTER_VALIDATE_EMAIL)) { return 'email'; }
        if (! $this->enabled()) { return 'unavailable'; }
        return filled(Setting::query()->whereKey('purchase_review_ticket_'.$customer->id)->value('value'))
            ? 'blocked' : null;
    }

    private function buyerMatches(Service $service, array $terms): bool
    {
        $buyer = $service->customer;
        if (($terms['buyer'] ?? null) === 'servernet-account-v1') {
            return $buyer && $buyer->status === 'active' && (int) $buyer->id === ($terms['customer_id'] ?? null);
        }
        // Already issued contracts retain their original verification and fingerprint.
        return !isset($terms['buyer']) && $this->verified($buyer)
            && ($terms['profile'] ?? null) === app(RobotGpuSales::class)->eligibilityFingerprint($buyer->defaultProfile());
    }

    private function verified(?Customer $customer): bool
    {
        $profile = $customer?->defaultProfile();
        return $customer?->status === 'active'
            && filter_var($customer->email, FILTER_VALIDATE_EMAIL)
            && $profile && (int) $profile->customer_id === (int) $customer->id
            && $profile->status === 'verified' && $profile->verified_at && ! $profile->verified_at->isFuture()
            && (! $profile->expires_at || $profile->expires_at->isFuture())
            && preg_match('/\A[A-Z]{2}\z/D', strtoupper((string) $profile->country)) === 1;
    }

    public static function temporaryPassword(): string
    {
        do { $value=Str::random(15); } while (!preg_match('/[0-9]/',$value) || !preg_match('/[a-z]/',$value) || !preg_match('/[A-Z]/',$value));
        return substr_replace($value,'!',random_int(1,14),0);
    }

    /** Whitelist request fields, never attach customer data or supplier comments. */
    public static function requestFor(string $ref, string $location, string $dist, #[\SensitiveParameter] string $secret): array
    {
        $market = str_starts_with($ref, 'market-');
        if (! self::supported($ref) || ! self::validImage($dist)
            || ! preg_match('/\A(?:HEL1|FSN1|NBG1)(?:-DC[0-9]+)?\z/D', $location)
            || (! $market && str_contains($location, '-')) || strlen($secret) < 16) {
            throw new \InvalidArgumentException('Invalid physical server request.');
        }

        return [
            'product_id' => $market ? substr($ref, 7) : $ref,
            ...($market ? [] : ['location' => $location]),
            'dist' => $dist, 'addon' => ['primary_ipv4'], 'password' => $secret,
        ];
    }

    private function installImage(array $terms, array $live): ?string
    {
        $image = $terms['image_ref'] ?? '';
        if (! is_string($image) || ! self::validImage($image)
            || ($live['provider_ref'] ?? null) !== $terms['provider_ref']
            || ($live['provider_location'] ?? null) !== $terms['provider_location']
            || ! is_array($live['dist'] ?? null)) {
            return null;
        }
        if (in_array($image, $live['dist'], true)) {
            return $image;
        }
        // Some auctions only offer Rescue. The installer will check the exact
        // machine's advertised Linux images and verify its SSH identity first.
        return str_starts_with($terms['provider_ref'], 'market-') && in_array(self::RESCUE, $live['dist'], true)
            ? self::RESCUE : null;
    }

    /** Console-only test=true. Never creates a service, charge, key or journal. */
    public function simulate(array $terms): array
    {
        $stop = ['state' => 'hold', 'status' => 0, 'message' => 'Dry run unavailable.'];
        try {
            if (! app()->runningInConsole() || ! self::supported($terms['provider_ref'] ?? '')) {
                return $stop;
            }
            $live = app(RobotAuction::class)->review($terms['provider_ref'], $terms['provider_location']);
            if (! $live || ! ($distribution = $this->installImage($terms, $live))) {
                return $stop;
            }
            $r = $this->driver->testCpuOffer($terms['provider_ref'], $terms['provider_location'], $distribution);
            return ['state' => $r['ok'] ? 'tested' : 'hold', 'status' => $r['status'], 'message' => 'Test only.'];
        } catch (\Throwable) {
            return $stop;
        }
    }

    private static function signature(array $data): string
    {
        unset($data['signature']);
        ksort($data);
        return hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    /** Called with an authoritative reviewed offer inside the checkout transaction. */
    public function sign(Service $s, Invoice $i, array $terms): array
    {
        if (! $this->eligible($s->customer) || ! $s->id || ! $i->id || (int) $i->service_id !== (int) $s->id
            || (int) $s->customer_id !== (int) $i->customer_id || ! self::supported($terms['provider_ref'])
            || ! self::validImage($terms['image_ref']) || blank($terms['accepted_at'] ?? null)
            || blank($terms['fingerprint'] ?? null) || (int) $terms['monthly_irt'] <= 0
            || (int) $terms['setup_irt'] < 0 || ! $s->cloud_plan_id || blank($s->cloud_image_key)) {
            throw new \DomainException('Physical server contract is incomplete.');
        }
        $data = [
            'contract' => self::CONTRACT, 'account' => $this->driver->accountFingerprint(),
            'service_id' => (int) $s->id, 'customer_id' => (int) $s->customer_id,
            'invoice_id' => (int) $i->id, 'plan_id' => (int) $s->cloud_plan_id,
            'buyer' => 'servernet-account-v1',
            'image_key' => (string) $s->cloud_image_key, 'image_ref' => (string) $terms['image_ref'],
            'provider_ref' => (string) $terms['provider_ref'], 'provider_location' => (string) $terms['provider_location'],
            'fingerprint' => (string) $terms['fingerprint'], 'monthly_irt' => (int) $terms['monthly_irt'],
            'setup_irt' => (int) $terms['setup_irt'], 'accepted_at' => (string) $terms['accepted_at'],
        ];

        return $data + ['signature' => self::signature($data)];
    }

    private function paid(Service $s, Invoice $i, CloudPlan $plan, array $m, bool $beforePurchase): bool
    {
        if (($m['contract'] ?? null) !== self::CONTRACT
            || ! hash_equals(self::signature($m), (string) ($m['signature'] ?? ''))
            || $m['account'] !== $this->driver->accountFingerprint() || ! $this->buyerMatches($s, $m)
            || ($beforePurchase && ! $this->eligible($s->customer)) || CloudPlan::providerIsDisabled(self::PROVIDER)
            || $m['service_id'] !== (int) $s->id || $m['customer_id'] !== (int) $s->customer_id
            || $s->status !== 'awaiting_provision' || $s->activated_at || $s->provisioned_at || $s->cancelled_at
            || $s->isHourly() || $s->cycle !== 'monthly' || $s->currency_code !== 'IRT'
            || $s->cloud_ssh_key_id || (int) data_get($s->cloud_addons, 'extra_ipv4', 0) !== 0
            || $m['image_key'] !== (string) $s->cloud_image_key || $m['monthly_irt'] !== (int) $s->price
            || $m['invoice_id'] !== (int) $i->id || (int) $i->service_id !== (int) $s->id
            || (int) $i->customer_id !== (int) $s->customer_id || $i->kind !== 'service'
            || $i->currency_code !== 'IRT' || $i->status !== 'paid' || ! $i->paid_at
            || (int) $i->total <= 0 || (int) $i->paid < (int) $i->total
            || (int) $i->subtotal - (int) $i->discount !== $m['monthly_irt'] + $m['setup_irt']
            || (int) $i->total !== $m['monthly_irt'] + $m['setup_irt'] + (int) $i->tax
            || $m['plan_id'] !== (int) $s->cloud_plan_id || (int) $plan->id !== $m['plan_id']
            || $plan->provider !== self::PROVIDER || ! $plan->isMetal() || $plan->gpu_model || $plan->gpu_count
            || $m['provider_ref'] !== (string) $plan->provider_ref || $m['provider_location'] !== (string) $plan->provider_location
            || ! self::supported($m['provider_ref']) || $s->isInternalInfrastructure() || $s->hasUnverifiedBillingTerms()) {
            return false;
        }
        // Once the supplier accepts a unique machine it disappears from the market.
        // Never require stock for that machine during receipt reconciliation.
        return ! $beforePurchase || (! $plan->admin_disabled && $plan->is_active && $plan->in_stock
            && ! app(CloudFraudGuard::class)->check($s->customer)['hold']);
    }

    private static function key(int $id): string
    {
        return hash('sha256', self::PROVIDER.':cpu:create:'.$id);
    }

    public function operation(Service $s): ?CloudProviderOperation
    {
        return CloudProviderOperation::where('operation_key', self::key((int) $s->id))->first();
    }

    /** Recheck the locked customer contract immediately before each mutation. */
    public function authorized(CloudProviderOperation $op): bool
    {
        $p = $op->payload;
        $s = Service::find($p['service_id']);
        if (! $s || $s->provision_status !== 'running' || $op->operation_key !== self::key((int) $s->id)
            || $op->provider !== self::PROVIDER || $op->action !== 'cpu_create') {
            return false;
        }
        $m = data_get($s->provision_meta, 'robot_cpu', []);
        $i = Invoice::find($p['invoice_id']);
        $plan = CloudPlan::find($p['plan_id']);
        $purchase = $op->state === 'prepared';
        return $i && $plan && $this->paid($s, $i, $plan, $m, $purchase)
            && $p['signature'] === $m['signature'] && $p['ref'] === $m['provider_ref']
            && $p['location'] === $m['provider_location'] && $p['image_ref'] === $m['image_ref']
            && ($purchase
                ? blank($op->task_ref) && blank($op->resource_ref) && time() - $p['quoted_at'] <= 45
                : preg_match('/\A[1-9][0-9]{0,17}\z/D', (string) $op->resource_ref)
                    && ($p['number'] ?? '') === $op->resource_ref && filled($op->task_ref)
                    && $p['distribution'] === self::RESCUE && $p['image_ref'] !== self::RESCUE
                    && ! $this->alreadyAllocated((string) $op->resource_ref, $p['ip']));
    }

    private function alreadyAllocated(string $number, string $ip): bool
    {
        return CloudInstance::where('provider', self::PROVIDER)
            ->where(fn ($q) => $q->where('provider_ref', $number)->orWhere('ipv4', $ip))
            ->where('status', '!=', 'deleted')->exists();
    }

    private function result(string $state, string $message = ''): array
    {
        return compact('state', 'message');
    }

    private function hold(Service $s, string $message, string $state = 'hold'): array
    {
        Service::whereKey($s->id)->where('status', 'awaiting_provision')
            ->where(fn ($q) => $q->whereNull('provision_status')->orWhereIn('provision_status', ['pending', 'running']))
            ->update(['provision_status' => 'manual', 'provision_error' => $message]);
        return $this->result($state, $message);
    }

    public function advance(Service $service, bool $allowCreate = false): array
    {
        if (! self::handles($service) || DB::transactionLevel() !== 0) {
            return $this->result('no_order');
        }
        $lock = Cache::lock('robot-cpu-order:'.$service->id, 300);
        if (! $lock->get()) {
            return $this->result('waiting');
        }
        try {
            $s = $service->fresh();
            if (! $s || ! self::handles($s) || $s->status !== 'awaiting_provision'
                || ! in_array($s->provision_status, ['pending', 'running', null], true)) {
                return $this->result('no_order');
            }
            $op = $this->operation($s);
            if (! $op && ! $allowCreate) {
                return $this->result('no_order');
            }
            $m = data_get($s->provision_meta, 'robot_cpu', []);
            $invoice = Invoice::find($m['invoice_id'] ?? 0);
            $plan = CloudPlan::find($s->cloud_plan_id);
            if (! $invoice || ! $plan || ! $this->paid($s, $invoice, $plan, $m, ! $op)) {
                return $this->hold($s, 'پرداخت، هویت یا شرایط قرارداد سرور اختصاصی نیاز به بررسی دارد.');
            }
            if (! $op) {
                $live = app(RobotAuction::class)->review($m['provider_ref'], $m['provider_location']);
                if (! $live || ! ($distribution = $this->installImage($m, $live))
                    || $m['fingerprint'] !== ($live['fingerprint'] ?? null)
                    || $m['monthly_irt'] !== ($live['monthly_irt'] ?? null)
                    || $m['setup_irt'] !== ($live['setup_irt'] ?? null)) {
                    return $this->hold($s, 'قیمت یا موجودی تغییر کرد. خریدی انجام نشده است.', 'cancelled');
                }
                $op = $this->prepare($s, $m, $distribution);
                if (! $op) {
                    return $this->hold($s, 'وضعیت سفارش تغییر کرد. خرید تکرار نشد.');
                }
                $task = $this->driver->submitCpuOffer($op);
                if ($task === null) {
                    $op->update(['state' => 'outcome_unknown']);
                    return $this->hold($s, 'نتیجهٔ سفارش زیرساخت نامشخص است. تا تطبیق تراکنش، ارسال مجدد ممنوع است.');
                }
                $op->update(['task_ref' => $task, 'state' => 'pending']);
                return $this->result('waiting');
            }
            return $this->observe($s, $op, $plan, $m);
        } catch (\Throwable) {
            // No exception text or provider body may reach logs or the client.
            return $this->hold($service, 'وضعیت سفارش سرور اختصاصی نیاز به بررسی دارد. خرید تکرار نشد.');
        } finally {
            $lock->release();
        }
    }

    private function prepare(Service $s, array $m, string $distribution): ?CloudProviderOperation
    {
        $quotedAt = time();
        return DB::transaction(function () use ($s, $m, $distribution, $quotedAt) {
            $invoice = Invoice::whereKey($m['invoice_id'])->lockForUpdate()->first();
            $current = Service::whereKey($s->id)->lockForUpdate()->first();
            $plan = CloudPlan::whereKey($m['plan_id'])->lockForUpdate()->first();
            if (! $invoice || ! $current || ! $plan || ! $this->paid($current, $invoice, $plan, $m, true)
                || data_get($current->provision_meta, 'robot_cpu.signature') !== $m['signature']
                || ! in_array($current->provision_status, ['pending', 'running', null], true)
                || $this->operation($current) || CloudInstance::where('service_id', $current->id)->exists()) {
                return null;
            }
            $current->update(['provision_status' => 'running', 'provision_error' => null]);
            if (str_starts_with($m['provider_ref'], 'market-')) {
                // A second service, even with a second paid invoice, cannot
                // submit another order for this one-of-one auction item.
                CloudProviderOperation::create([
                    'operation_key' => hash('sha256', 'robot-cpu:claim:'.$m['provider_ref']),
                    'provider' => self::PROVIDER, 'action' => 'cpu_claim', 'state' => 'reserved',
                    'payload' => ['service_id' => $m['service_id'], 'ref' => $m['provider_ref']],
                ]);
            }
            return CloudProviderOperation::create([
                'operation_key' => self::key((int) $current->id),
                'provider' => self::PROVIDER, 'action' => 'cpu_create', 'state' => 'prepared',
                'payload' => [
                    'service_id' => $m['service_id'], 'invoice_id' => $m['invoice_id'], 'plan_id' => $m['plan_id'],
                    'account' => $m['account'], 'signature' => $m['signature'], 'quoted_at' => $quotedAt,
                    'ref' => $m['provider_ref'], 'location' => $m['provider_location'], 'image_ref' => $m['image_ref'],
                    'distribution' => $distribution, 'secret' => self::temporaryPassword(),
                ],
            ]);
        });
    }

    private function receiptMatches(array $p, array $tx, string $task): bool
    {
        $market = str_starts_with($p['ref'], 'market-');
        $product = $tx['product'] ?? [];
        return ($tx['id'] ?? '') === $task
            && (string) ($product['id'] ?? '') === ($market ? substr($p['ref'], 7) : $p['ref'])
            && ($product[$market ? 'datacenter' : 'location'] ?? '') === $p['location']
            && ($product['dist'] ?? '') === $p['distribution']
            && ($tx['addons'] ?? null) === ['primary_ipv4'] && ($tx['authorized_key'] ?? null) === []
            && blank($tx['comment'] ?? null) && in_array($tx['status'] ?? '', ['ready', 'in process', 'cancelled'], true);
    }

    private function observe(Service $s, CloudProviderOperation $op, CloudPlan $plan, array $m): array
    {
        $p = $op->payload;
        if ($op->action !== 'cpu_create' || $op->provider !== self::PROVIDER || $p['signature'] !== $m['signature']
            || $p['account'] !== $m['account'] || $p['ref'] !== $m['provider_ref'] || $p['location'] !== $m['provider_location']
            || $p['image_ref'] !== $m['image_ref'] || $p['service_id'] !== (int) $s->id
            || ! in_array($op->state, ['pending', 'installing'], true) || blank($op->task_ref)) {
            return $this->hold($s, 'تطبیق رسید لازم است. درخواست دیگری ارسال نشد.');
        }
        // Stop automatic action on a long-unresolved purchase. A slow or absent
        // receipt does not prove that the supplier declined the order.
        if (time() - (int)($p['quoted_at'] ?? 0) > 86400) {
            return $this->hold($s, 'رسید خرید سرور اختصاصی پس از ۲۴ ساعت هنوز به تحویل نرسیده است. تطبیق دستی لازم است.');
        }
        $tx = $this->driver->cpuReceipt($p['ref'], $op->task_ref);
        if (! $tx) {
            return $this->result('waiting');
        }
        if (! $this->receiptMatches($p, $tx, $op->task_ref)) {
            return $this->hold($s, 'رسید زیرساخت با مشخصات سفارش تطابق ندارد.');
        }
        if ($tx['status'] === 'cancelled') {
            if (filled($op->resource_ref) || filled($tx['server_number'] ?? null) || filled($tx['server_ip'] ?? null)) {
                return $this->hold($s, 'وضعیت لغو و تخصیص متناقض است.');
            }
            unset($p['secret']);
            $op->update(['state' => 'cancelled_without_resource', 'payload' => $p]);
            return $this->hold($s, 'سفارش در زیرساخت بدون تخصیص سرور لغو شد.', 'cancelled');
        }
        if ($tx['status'] === 'in process') {
            return $this->result('waiting');
        }
        $number = (string) ($tx['server_number'] ?? '');
        $ip = (string) ($tx['server_ip'] ?? '');
        if (! preg_match('/\A[1-9][0-9]{0,17}\z/D', $number)
            || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            || (filled($op->resource_ref) && ($op->resource_ref !== $number || $p['ip'] !== $ip))
            || $this->alreadyAllocated($number, $ip)) {
            return $this->hold($s, 'شناسه یا نشانی سرور با تخصیص جدید تطابق ندارد.');
        }
        $server = $this->driver->dedicatedGpuServer($number)['server'] ?? null;
        if (! $server || ($server['status'] ?? '') !== 'ready') {
            return $this->result('waiting');
        }
        $dc = (string) ($server['dc'] ?? '');
        if (($server['server_ip'] ?? '') !== $ip || ($server['cancelled'] ?? null) !== false
            || ($dc !== $p['location'] && ! str_starts_with($dc, $p['location'].'-DC'))) {
            return $this->hold($s, 'وضعیت سرور، محل یا نشانی آن تغییر کرده است.');
        }
        if (! $op->resource_ref) {
            $p += ['ip' => $ip, 'number' => $number, 'allocated_at' => time()];
            $op->update(['payload' => $p, 'resource_ref' => $number]);
        }
        if (time() - $p['allocated_at'] > 3600) {
            return $this->hold($s, 'آماده‌سازی سرور طولانی شده است. وضعیت نصب را بررسی کنید.');
        }
        $keys = $tx['host_key'] ?? [];
        $image = $p['distribution'];
        if (! $keys && $op->state === 'pending') {
            $last = $this->driver->cpuBootLast($number, $image === self::RESCUE);
            if ($last && $this->bootMatches($p, $last)
                && ($image === self::RESCUE || ($last['dist'] ?? '') === $image)
                && hash_equals($p['secret'], (string) ($last['password'] ?? ''))) {
                $keys = $last['host_key'] ?? [];
            }
        }
        if ($op->state === 'installing') {
            $last = $this->driver->cpuLinux($number, true);
            if (! $last || ($last['active'] ?? null) !== false) {
                return $this->result('waiting');
            }
            if (! $this->bootMatches($p, $last) || ($last['dist'] ?? '') !== $p['image_ref']
                || ($last['password'] ?? null) !== $p['secret']) {
                return $this->hold($s, 'تأیید نهایی نصب سیستم‌عامل انجام نشد.');
            }
            $keys = $last['host_key'] ?? [];
            $image = $p['image_ref'];
        }

        // Do not hand over Rescue for an OS purchase, or mark an unverified SSH
        // host as delivered. Never install on a previously allocated machine.
        if (! $this->verifiedSsh($ip, $keys, $p['secret'], $image)) {
            return $this->result('waiting');
        }
        if ($image !== $p['image_ref']) {
            return $this->install($s, $op);
        }
        return $this->deliver($s, $op, $plan);
    }

    private function bootMatches(array $p, array $boot): bool
    {
        return (string) ($boot['server_number'] ?? '') === $p['number']
            && ($boot['server_ip'] ?? '') === $p['ip'] && ($boot['authorized_key'] ?? null) === [];
    }

    private function install(Service $s, CloudProviderOperation $op): array
    {
        $p = $op->payload;
        $boot = $this->driver->cpuLinux($p['number'], false);
        if ($p['distribution'] !== self::RESCUE || $op->state !== 'pending'
            || ! $boot || ! $this->bootMatches($p, $boot) || ($boot['active'] ?? null) !== false
            || ! in_array($p['image_ref'], (array) ($boot['dist'] ?? []), true)
            || ! in_array('en', (array) ($boot['lang'] ?? []), true)) {
            return $this->hold($s, 'نصب خودکار سیستم‌عامل انتخاب‌شده برای این سخت‌افزار تأیید نشد.');
        }
        if (CloudProviderOperation::whereKey($op->id)->where('state', 'pending')->update(['state' => 'install_prepared']) !== 1) {
            return $this->result('waiting');
        }
        $activated = $this->driver->installCpuLinux($op);
        if (! $activated || ! $this->bootMatches($p, $activated) || ($activated['active'] ?? null) !== true
            || ($activated['dist'] ?? null) !== $p['image_ref'] || ! is_string($activated['password'] ?? null)
            || strlen($activated['password']) < 12) {
            return $this->hold($s, 'رسید فعال‌سازی نصب قابل تأیید نیست. درخواست دیگری ارسال نشد.');
        }
        $p['secret'] = $activated['password'];
        $op->update(['state' => 'reset_prepared', 'payload' => $p]);
        if (! $this->driver->startCpuLinux($op)) {
            return $this->hold($s, 'وضعیت راه‌اندازی مجدد نامشخص است. درخواست تکرار نشد.');
        }
        $op->update(['state' => 'installing']);
        return $this->result('waiting');
    }

    /** Pin Robot's host fingerprint before presenting any root credential. */
    private function verifiedSsh(string $ip, array $keys, #[\SensitiveParameter] string $secret, string $image): bool
    {
        if (! $keys) {
            return false;
        }
        try {
            $ssh = new \phpseclib4\Net\SFTP($ip, 22, 8);
            $ssh->setTimeout(12);
            $raw = $ssh->getServerPublicHostKey();
            if (! is_string($raw)) {
                return false;
            }
            $bytes = base64_decode(explode(' ', $raw)[1] ?? '', true);
            if (! is_string($bytes) || strlen($bytes) < 16) {
                return false;
            }
            $sha256 = 'SHA256:'.rtrim(base64_encode(hash('sha256', $bytes, true)), '=');
            // Robot's documented legacy host-key fingerprint notation.
            $legacy = implode(':', str_split(md5($bytes), 2));
            $pinned = false;
            foreach ($keys as $row) {
                $fp = $row['fingerprint'] ?? $row['key']['fingerprint'] ?? '';
                if (in_array($fp, [$sha256, $legacy, 'MD5:'.$legacy], true)) {
                    $pinned = true;
                    break;
                }
            }
            if (! $pinned || ! $ssh->login('root', $secret)) {
                return false;
            }
            $probe = trim((string) $ssh->exec('if [ "$(hostname -s)" = rescue ] && findmnt -rn -o FSTYPE / | grep -Eq "^(tmpfs|rootfs|overlay)$"; then echo rescue; else . /etc/os-release && echo "$ID $VERSION_ID"; fi'));
            if ($image === self::RESCUE) {
                return $probe === 'rescue';
            }
            if (! preg_match('/\A(ubuntu|debian)\s+(\d+)(?:\.(\d+))?/i', $image, $parts)) {
                return false;
            }
            $os = strtolower($parts[1]);
            $version = $parts[2].($os === 'ubuntu' ? '.'.$parts[3] : '');
            return strtolower($probe) === $os.' '.$version;
        } catch (\Throwable) {
            return false;
        }
    }

    private function deliver(Service $service, CloudProviderOperation $order, CloudPlan $selected): array
    {
        return DB::transaction(function () use ($service, $order, $selected) {
            $invoice = Invoice::whereKey($order->payload['invoice_id'])->lockForUpdate()->first();
            $s = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $plan = CloudPlan::whereKey($selected->id)->lockForUpdate()->first();
            $op = CloudProviderOperation::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $p = $op->payload;
            $m = data_get($s->provision_meta, 'robot_cpu', []);
            if (! $invoice || ! $plan || ! $this->paid($s, $invoice, $plan, $m, false)
                || $s->provision_status !== 'running' || $p['signature'] !== $m['signature']
                || $op->state !== $order->state || $op->resource_ref !== $order->resource_ref
                || $op->task_ref !== $order->task_ref || $p['ip'] !== $order->payload['ip']
                || ! hash_equals($p['secret'], $order->payload['secret'])
                || CloudInstance::where('service_id', $s->id)->exists()
                || $this->alreadyAllocated($p['number'], $p['ip'])) {
                return $this->hold($s, 'تأیید مالکیت و تحویل سرور اختصاصی نیاز به بررسی دارد.');
            }
            $instance = new CloudInstance([
                'service_id' => $s->id, 'provider' => self::PROVIDER, 'provider_ref' => $p['number'],
                'location_code' => $plan->location_code, 'hostname' => 'sn-svc-'.$s->id,
                'image_key' => $s->cloud_image_key, 'ipv4' => $p['ip'], 'status' => 'running',
                'specs' => $plan->only(['vcpu', 'ram_mb', 'disk_gb', 'disk_type', 'traffic_gb', 'cpu_kind'])
                    + ['plan_name' => $plan->public_name],
                'meta' => ['robot_cpu_access_verified' => true], 'synced_at' => now(),
            ]);
            $instance->setPassword($p['secret']);
            $instance->save();
            unset($p['secret']);
            $op->update(['state' => 'success', 'payload' => $p]);
            $s->forceFill([
                'status' => 'active', 'activated_at' => now(), 'provisioned_at' => now(),
                'provision_status' => 'done', 'provision_error' => null, 'username' => 'root',
                'server_ip' => $p['ip'], 'domain' => $s->domain ?: $p['ip'],
                'next_due_at' => RobotGpuSales::firstDue(now()), 'panel_url' => url('/account/cloud/'.$s->id),
                'provision_meta' => [
                    ...(array) $s->provision_meta, 'kind' => 'cloud', 'ip' => $p['ip'],
                    'plan' => $plan->public_name, 'location' => $plan->location_code,
                ],
            ])->save();

            return $this->result('ready');
        });
    }
}
