<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\CloudSshKey;
use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Paid, single-resource GPU orders. A journal is committed before any server
 * POST; losing a receipt can never authorize another purchase. Normal orders
 * are not commented (Robot would process them manually). An uncorrelated
 * timeout is quarantined for management instead of guessing an order ID.
 */
final class RobotGpuOrders
{
    public function __construct(
        private HetznerRobotClient $driver,
        private RobotGpuSales $sales,
    ) {}

    public function operation(Service $service): ?CloudProviderOperation
    {
        return CloudProviderOperation::where('operation_key', RobotGpuSales::operationKey((int) $service->id))
            ->where('provider', 'hetzner-robot')->where('action', 'create')->first();
    }

    private function lock(Service $service)
    {
        return Cache::lock('dedicated-gpu-order:'.(int) $service->id, 300);
    }

    private function result(string $state, string $message = '', array $extra = []): array
    {
        return ['state' => $state, 'message' => $message] + $extra;
    }

    private function held(string $message): array
    {
        return $this->result('hold', $message);
    }

    public function progress(Service $service, CloudPlan $plan, bool $allowCreate): array
    {
        if (DB::transactionLevel() !== 0 || ! RobotGpuSales::paidContractInstalled() || ! RobotGpuSales::handles($service) || ! $plan->isRobotGpu()) {
            return $this->held('Dedicated GPU contract not verified.');
        }
        $lock = $this->lock($service);
        if (! $lock->get()) {
            return $this->result('waiting', 'Order reconciliation already running.');
        }
        try {
            $service->refresh();
            $existing = $this->operation($service);
            if ($existing) {
                return $this->observe($service, $existing);
            }
            // All scheduled status reads and accepted-order retries stop here.
            if (! $allowCreate || $service->isDead()) {
                return $this->result('no_order');
            }
            if (! $this->purchaseEligible($service, $plan)) {
                return $this->held('Paid order or customer eligibility requires review.');
            }
            $quote = $this->sales->review($plan, (string) $service->cloud_image_key);
            if ($quote === null || ! $this->paidTermsMatch($service, $plan, $quote)) {
                return $this->held('Current price, hardware, image or paid amount requires review; no supplier order sent.');
            }

            $request = [
                'product_id' => (string) $plan->provider_ref,
                'location' => (string) $plan->provider_location,
                'dist' => $quote['image_ref'],
                'addon' => ['primary_ipv4'],
            ];
            if ($service->cloud_ssh_key_id) {
                $key = CloudSshKey::whereKey($service->cloud_ssh_key_id)->where('customer_id', $service->customer_id)->first();
                if (! $key) {
                    return $this->held('The selected SSH public key is no longer available.');
                }
                $uploaded = $this->driver->uploadSshKey('snet-'.(int) $key->customer_id.'-'.(int) $key->id, (string) $key->public_key);
                if (! ($uploaded['ok'] ?? false) || blank($uploaded['ref'] ?? null)) {
                    return $this->held('The selected SSH public key could not be verified; no supplier order sent.');
                }
                $request['authorized_key'] = [$uploaded['ref']];
            } else {
                // Robot accepts a supplied root password instead of a key.
                // The encrypted journal and CloudInstance are its only storage.
                $request['password'] = RobotCpuOrders::temporaryPassword();
            }

            $op = DB::transaction(function () use ($service, $plan, $quote, $request): ?CloudProviderOperation {
                $invoiceId = (int) data_get($service->provision_meta, 'dedicated_gpu.invoice_id');
                $invoice = Invoice::whereKey($invoiceId)->lockForUpdate()->first();
                $current = Service::whereKey($service->id)->lockForUpdate()->first();
                if (! $current || ! $invoice || ! $this->purchaseEligible($current, $plan)
                    || ! $this->paidTermsMatch($current, $plan, $quote, $invoice) || $this->operation($current)) {
                    return null;
                }
                $instance = CloudInstance::where('service_id', $current->id)->lockForUpdate()->first();
                if ($instance && ($instance->provider !== 'hetzner-robot' || filled($instance->provider_ref))) {
                    return null;
                }
                $instance ??= new CloudInstance(['service_id' => $current->id]);
                $instance->fill([
                    'provider' => 'hetzner-robot', 'location_code' => $plan->location_code,
                    'image_key' => $current->cloud_image_key, 'hostname' => 'sn-svc-'.$current->id,
                    'status' => 'building', 'specs' => [
                        'dedicated_gpu_contract' => RobotGpuCatalog::CONTRACT,
                        'vcpu' => $plan->vcpu, 'ram_mb' => $plan->ram_mb, 'disk_gb' => $plan->disk_gb,
                        'disk_type' => $plan->disk_type, 'traffic_gb' => $plan->traffic_gb,
                        'cpu_kind' => $plan->cpu_kind, 'plan_name' => $plan->public_name,
                        'gpu_model' => $plan->gpu_model, 'gpu_count' => (int) $plan->gpu_count,
                        'gpu_vram_mb' => (int) $plan->gpu_vram_mb,
                    ],
                    'synced_at' => now(),
                ])->save();
                return CloudProviderOperation::create([
                    'operation_key' => RobotGpuSales::operationKey((int) $current->id),
                    'provider' => 'hetzner-robot', 'action' => 'create', 'state' => 'prepared',
                    'payload' => [
                        'account' => $this->driver->accountFingerprint(),
                        'service_id' => (int) $current->id,
                        'plan_id' => (int) $plan->id,
                        'invoice_id' => (int) $invoice->id,
                        'product_signature' => data_get($current->provision_meta, 'dedicated_gpu.product_signature'),
                        'request' => $request,
                    ],
                ]);
            });
            if ($op === null) {
                return $this->held('Order claim changed before purchase; no supplier order sent.');
            }
            $current = $service->fresh();
            if (! $current || ! $this->purchaseEligible($current, $plan) || ! $this->stillPaid($current, $op, $plan)) {
                $op->update(['state' => 'cancelled_without_resource']);
                return $this->result('cancelled');
            }
            // This is the ONE potentially chargeable POST for the service.
            $response = $this->driver->submitDedicatedGpuOrder($request, $op);
            $tx = $response['transaction'] ?? null;
            $task = is_array($tx) ? (string) ($tx['id'] ?? '') : '';
            if (($response['ok'] ?? false) && $this->validTask($task)) {
                // Even an incomplete receipt with a valid transaction ID can
                // be verified by a later exact transaction read, never a POST.
                $op->update(['task_ref' => $task, 'state' => 'pending']);
                return $this->observe($service, $op, is_array($tx) ? $tx : null);
            }
            $op->update(['state' => 'outcome_unknown']);
            return $this->held('Supplier order outcome is unknown; purchase retry is prohibited.');
        } catch (\Throwable) {
            // An exception after journal commit still owns the attempt.
            // Do not leak request/response bodies (they may contain credentials).
            return $this->held('Dedicated GPU order requires reconciliation; no blind retry.');
        } finally {
            $lock->release();
        }
    }

    private function purchaseEligible(Service $service, CloudPlan $plan): bool
    {
        $meta = (array) data_get($service->provision_meta, 'dedicated_gpu', []);
        $profile = $service->customer?->defaultProfile();
        return RobotGpuSales::handles($service) && ! $service->isDead()
            && $service->status === 'awaiting_provision' && $service->provision_status === 'running'
            && ! $service->isHourly() && $service->cycle === 'monthly'
            && (int) $service->cloud_plan_id === (int) $plan->id && $plan->isRobotGpu()
            && $plan->blockedReason() === null && (int) data_get($service->cloud_addons, 'extra_ipv4', 0) === 0
            && ($meta['terms'] ?? null) === RobotGpuCatalog::CONTRACT.'-terminate'
            && ($meta['expiry_mode'] ?? null) === 'terminate' && filled($meta['accepted_at'] ?? null)
            && $this->sales->eligible($service->customer) && $this->sales->eligibleForDelivery($service) && $profile
            && (int) ($meta['profile_id'] ?? 0) === (int) $profile->id
            && ($meta['country'] ?? null) === strtoupper((string) $profile->country)
            && $this->settledInvoice($service) !== null;
    }

    private function settledInvoice(Service $service, ?Invoice $invoice = null): ?Invoice
    {
        $id = (int) data_get($service->provision_meta, 'dedicated_gpu.invoice_id');
        $invoice ??= $id > 0 ? Invoice::find($id) : null;
        return $invoice && (int) $invoice->id === $id && (int) $invoice->service_id === (int) $service->id
            && (int) $invoice->customer_id === (int) $service->customer_id && $invoice->kind === 'service'
            && $invoice->currency_code === 'IRT' && $invoice->status === 'paid' && (int) $invoice->total > 0
            && $invoice->paid_at && (int) $invoice->paid === (int) $invoice->total ? $invoice : null;
    }

    public function stillPaid(Service $service, CloudProviderOperation $op, CloudPlan $plan, bool $lock = false): bool
    {
        $request = $op->payload['request'] ?? [];
        $invoice = Invoice::whereKey((int) ($op->payload['invoice_id'] ?? 0))->when($lock, fn ($q) => $q->lockForUpdate())->first();
        $terms = $service->provision_meta['dedicated_gpu'] ?? [];
        return $this->operationMatches($service, $op) && $this->sales->eligibleForDelivery($service)
            && $invoice && $this->settledInvoice($service, $invoice) !== null
            && $service->status === 'awaiting_provision' && ! $service->activated_at && ! $service->provisioned_at
            && $service->cycle === 'monthly' && $service->cloud_plan_id == $plan->id
            && ($request['product_id'] ?? '') === $plan->provider_ref && ($request['location'] ?? '') === $plan->provider_location
            && ($terms['product_signature'] ?? null) === $this->sales->productSignature($plan, $request['dist'] ?? '')
            && (int) $service->price > 0 && (int) $service->price >= (int) ($terms['monthly_irt'] ?? PHP_INT_MAX)
            && (int) $invoice->total === (int) $invoice->tax + (int) $service->price + (int) ($terms['setup_irt'] ?? -1);
    }

    public function duplicate(Service $service, string $number, string $ip): bool
    {
        return CloudInstance::where('provider', 'hetzner-robot')->where('service_id', '!=', $service->id)
            ->where('status', '!=', 'deleted')
            ->where(fn ($q) => $q->where('provider_ref', $number)->orWhere('ipv4', $ip))->exists();
    }

    private function paidTermsMatch(Service $service, CloudPlan $plan, array $quote, ?Invoice $invoice = null): bool
    {
        $meta = (array) data_get($service->provision_meta, 'dedicated_gpu', []);
        $invoice = $this->settledInvoice($service, $invoice);
        $currentMonth = app(CloudPricing::class)->priceFor((int) $quote['cost_eur_cents'], 'hetzner-robot')['irt'];
        $currentSetup = app(CloudPricing::class)->priceFor((int) $quote['setup_eur_cents'], 'hetzner-robot')['irt'];
        return $invoice !== null && $currentMonth > 0
            && hash_equals((string) ($meta['product_signature'] ?? ''), $this->sales->productSignature($plan, $quote['image_ref']))
            && data_get($quote, 'network_terms.pricing_proof') === $this->sales->pricingProof()
            && (int) ($meta['monthly_irt'] ?? 0) >= $currentMonth
            && (int) ($meta['setup_irt'] ?? -1) >= $currentSetup
            && (int) $service->price >= $currentMonth
            && (int) $invoice->subtotal - (int) $invoice->discount >= $currentMonth + $currentSetup;
    }

    private function validTask(string $id): bool
    {
        return preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{4,100}\z/D', $id) === 1;
    }

    private function numericId(string $id): bool
    {
        return preg_match('/\A[1-9][0-9]{0,17}\z/D', $id) === 1;
    }

    private function correctDc(array $server, string $location): bool
    {
        $dc = (string) ($server['dc'] ?? '');
        return $dc === $location || str_starts_with($dc, $location.'-');
    }

    private function operationMatches(Service $service, CloudProviderOperation $op): bool
    {
        return $op->provider === 'hetzner-robot' && ($op->payload['account'] ?? null) === $this->driver->accountFingerprint()
            && (int) ($op->payload['service_id'] ?? 0) === (int) $service->id
            && (int) ($op->payload['plan_id'] ?? 0) === (int) $service->cloud_plan_id
            && ($op->payload['product_signature'] ?? null) === data_get($service->provision_meta, 'dedicated_gpu.product_signature')
            && RobotGpuCatalog::supported((string) data_get($op->payload, 'request.product_id'));
    }

    private function receiptMatches(CloudProviderOperation $op, array $tx): bool
    {
        $request = $op->payload['request'];
        $keys = $tx['authorized_key'] ?? null;
        $addons = $tx['addons'] ?? null;
        if (! is_array($keys) || ! is_array($addons) || array_values($addons) !== ['primary_ipv4']) {
            return false;
        }
        $fingerprints = array_map(fn ($row) => data_get($row, 'key.fingerprint'), $keys);
        return (string) ($tx['id'] ?? '') === (string) $op->task_ref
            && data_get($tx, 'product.id') === $request['product_id']
            && data_get($tx, 'product.location') === $request['location']
            && data_get($tx, 'product.dist') === $request['dist']
            && array_values($fingerprints) === ($request['authorized_key'] ?? [])
            && blank($tx['comment'] ?? null)
            && in_array($tx['status'] ?? '', ['in process', 'ready', 'cancelled'], true);
    }

    private function observe(Service $service, CloudProviderOperation $op, ?array $receipt = null): array
    {
        if (! $this->operationMatches($service, $op)) {
            return $this->held('Supplier account or saved order identity changed; no new purchase.');
        }
        if ($op->state === 'cancelled_without_resource') {
            return $this->result('cancelled');
        }
        if (! $this->validTask((string) $op->task_ref)) {
            return $this->held('Order submitted without a provable transaction ID; no new purchase.');
        }
        if ($receipt === null || ! $this->receiptMatches($op, $receipt)) {
            $receipt = $this->driver->dedicatedGpuTransaction((string) $op->task_ref);
        }
        $orderRef = 'order:'.$op->task_ref;
        if ($op->created_at && $op->created_at->lt(now()->subDays(3)) && ($receipt['status'] ?? '') !== 'ready') {
            return $this->held('Dedicated order requires manual receipt reconciliation.');
        }
        if ($receipt === null) {
            return $this->result('waiting', 'Supplier transaction is not yet readable.', ['ref' => $orderRef]);
        }
        if (! $this->receiptMatches($op, $receipt)) {
            return $this->held('Supplier transaction identity does not match the paid order.');
        }
        if ($receipt['status'] === 'cancelled') {
            if (filled($op->resource_ref) || filled($receipt['server_number'] ?? null) || filled($receipt['server_ip'] ?? null)
                || $op->state !== 'pending') {
                return $this->held('Conflicting cancellation and allocation evidence.');
            }
            $op->update(['state' => 'cancelled_without_resource']);
            return $this->result('cancelled');
        }
        if ($receipt['status'] !== 'ready') {
            return $this->result('waiting', 'Supplier is preparing the physical server.', ['ref' => $orderRef]);
        }
        $id = (string) ($receipt['server_number'] ?? '');
        $ip = (string) ($receipt['server_ip'] ?? '');
        if (! $this->numericId($id) || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            || $this->duplicate($service, $id, $ip)
            || (filled($op->resource_ref) && ((string) $op->resource_ref !== $id || ($op->payload['server_ip'] ?? null) !== $ip))) {
            return $this->held('Ready receipt does not identify one valid server.');
        }
        $remote = $this->driver->dedicatedGpuServer($id);
        $server = $remote['server'];
        if (! $server || ($server['server_ip'] ?? null) !== $ip || ($server['status'] ?? null) !== 'ready'
            || ($server['cancelled'] ?? null) !== false
            || ! $this->correctDc($server, (string) $op->payload['request']['location'])) {
            return $this->result('waiting', 'Ready server identity is not yet confirmed.', ['ref' => $orderRef]);
        }
        $payload = $op->payload;
        if (! $service->isDead()) {
            $plan = CloudPlan::find($service->cloud_plan_id);
            if (! $plan || ! $this->stillPaid($service, $op, $plan)) {
                return $this->held('Payment or user eligibility changed before handover.');
            }
            if (! app(RobotGpuAccess::class)->verify($ip, (array) ($receipt['host_key'] ?? []), $payload['request'])) {
                if ($op->created_at && $op->created_at->lt(now()->subDays(3))) {
                    return $this->held('Server access requires verification.');
                }
                return $this->result('waiting', 'Waiting for verified access.', ['ref' => $orderRef]);
            }
        }
        $payload['server_ip'] = $ip;
        $op->update(['state' => 'success', 'resource_ref' => $id, 'payload' => $payload]);
        return $this->result('ready', '', [
            'ref' => $id, 'ipv4' => $ip, 'ipv6' => $server['server_ipv6_net'] ?? null,
            'password' => $payload['request']['password'] ?? null,
        ]);
    }

    /**
     * Release only a dead service's exact accepted resource. Pending orders
     * are never mistaken for absence; an ambiguous cancel is never repeated.
     */
    public function release(Service $service): bool
    {
        if (DB::transactionLevel() !== 0 || ! RobotGpuSales::paidContractInstalled() || ! RobotGpuSales::handles($service) || ! $service->fresh()?->isDead()) {
            return false;
        }
        $lock = $this->lock($service);
        if (! $lock->get()) {
            return false;
        }
        try {
            $op = $this->operation($service);
            $instance = CloudInstance::where('service_id', $service->id)->first();
            if (! $op) {
                if ($instance && filled($instance->provider_ref)) {
                    return false;
                }
                $instance?->update(['status' => 'deleted', 'last_error' => null]);
                return true;
            }
            if (! $this->operationMatches($service, $op)) {
                return false;
            }
            if ($op->state === 'cancelled_without_resource') {
                $instance?->update(['status' => 'deleted', 'last_error' => null]);
                return true;
            }
            if (blank($op->resource_ref)) {
                $result = $this->observe($service, $op);
                if ($result['state'] === 'cancelled') {
                    $instance?->update(['status' => 'deleted', 'last_error' => null]);
                    return true;
                }
                if ($result['state'] !== 'ready') {
                    return false;
                }
                $op->refresh();
            }
            $id = (string) $op->resource_ref;
            if (! $this->numericId($id) || blank($op->payload['server_ip'] ?? null) || $this->duplicate($service, $id, $op->payload['server_ip'])) {
                return false;
            }
            if ($instance && ($instance->provider !== 'hetzner-robot'
                || (filled($instance->provider_ref) && ! in_array((string) $instance->provider_ref,
                    [$id, 'order:'.$op->task_ref], true)))) {
                return false;
            }
            $remote = $this->driver->dedicatedGpuServer($id);
            $cancelKey = hash('sha256', 'hetzner-robot:dedicated-gpu:cancel:'.$service->id.':'.$id);
            $cancel = CloudProviderOperation::where('operation_key', $cancelKey)->first();
            if ($remote['absent']) {
                $cancel?->update(['state' => 'success']);
                $instance?->update(['provider_ref' => $id, 'status' => 'deleted', 'last_error' => null,
                    'meta' => [...(array) $instance?->meta, 'provider_absence_verified_at' => now()->toIso8601String()]]);
                return true;
            }
            $server = $remote['server'];
            if (! $server || ($server['server_ip'] ?? null) !== $op->payload['server_ip']
                || ! $this->correctDc($server, (string) $op->payload['request']['location'])) {
                return false;
            }
            if (! $cancel && ($server['cancelled'] ?? null) === false) {
                $cancel = CloudProviderOperation::create([
                    'operation_key' => $cancelKey, 'provider' => 'hetzner-robot', 'action' => 'cancel',
                    'state' => 'prepared', 'resource_ref' => $id,
                    'payload' => ['account' => $this->driver->accountFingerprint(), 'create' => $op->id, 'service_id' => (int) $service->id],
                ]);
                $accepted = $this->driver->cancelDedicatedGpuServer($id, $cancel);
                $cancel->update(['state' => $accepted ? 'pending' : 'outcome_unknown']);
                $remote = $this->driver->dedicatedGpuServer($id);
                if ($remote['absent']) {
                    $cancel->update(['state' => 'success']);
                    $instance?->update(['provider_ref' => $id, 'status' => 'deleted', 'last_error' => null,
                        'meta' => [...(array) $instance?->meta, 'provider_absence_verified_at' => now()->toIso8601String()]]);
                    return true;
                }
            }
            return false;
        } catch (\Throwable) {
            return false;
        } finally {
            $lock->release();
        }
    }
}
