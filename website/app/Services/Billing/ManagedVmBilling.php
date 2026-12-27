<?php

namespace App\Services\Billing;

use App\Models\CloudInstance;
use App\Models\InfraAsset;
use App\Models\Service;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\ProxmoxClient;
use App\Services\Provisioning\ProvisionResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Billing-only association for manually managed guests. It intentionally does
 * not grant cloud controls, change the plan, publish a port or rewrite an IP.
 */
final class ManagedVmBilling
{
    /** No provider calls. Both sides must independently pin the same identity. */
    public static function owners(Collection $machines): Collection
    {
        $claims = $machines->filter(fn ($vm) => $vm->provider === 'proxmox'
            && $vm->service_id === null && is_int(data_get($vm->meta, 'billing_service_id')));
        if ($claims->isEmpty()) {
            return collect();
        }
        $services = Service::with('customer:id,code,status')->whereIn('id', $claims->pluck('meta.billing_service_id'))
            ->whereNull('cloud_plan_id')->whereNull('server_id')->whereDoesntHave('cloudInstance')->get()->keyBy('id');
        return $claims->mapWithKeys(function ($vm) use ($services) {
            $s = $services->get(data_get($vm->meta, 'billing_service_id'));
            $pin = data_get($s?->provision_meta, 'billing_vm');
            if (! $s || ! is_array($pin) || ! self::matches($vm, $s, $pin)) {
                return [];
            }
            return [$vm->id => $s];
        });
    }

    private static function matches(CloudInstance $vm, Service $s, array $pin): bool
    {
        return ($pin['version'] ?? null) === 1 && ($pin['instance'] ?? null) === $vm->id
            && ($pin['customer'] ?? null) === $s->customer_id && ($pin['service'] ?? null) === $s->id
            && ($pin['provider'] ?? null) === 'proxmox' && $vm->provider === 'proxmox'
            && filled($s->customer?->code) && $vm->hostname === $s->customer->code
            && ($pin['hostname'] ?? null) === $vm->hostname
            && ctype_digit((string) $vm->provider_ref) && ($pin['ref'] ?? null) === (string) $vm->provider_ref
            && filter_var($pin['address'] ?? null, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && ! $s->isInternalInfrastructure();
    }

    /** A late stop may be observed after the invoice was settled. */
    public static function pending(Service $service): bool
    {
        if (isset($service->provision_meta['managed_endpoint'], $service->provision_meta['endpoint_hold'])) {
            return true;
        }
        $pin = data_get($service->provision_meta, 'billing_vm');
        return is_array($pin) && is_int($pin['instance'] ?? null)
            && CloudInstance::whereKey($pin['instance'])->whereNull('service_id')
                ->where('meta->billing_service_id', $service->id)
                ->where('meta->billing_power->owner', $service->customer_id)
                ->where('meta->billing_power->service', $service->id)->exists();
    }

    private static function mark(CloudInstance $vm, Service $service, array $pin, ?string $target, ?string $task = null): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($vm, $service, $pin, $target, $task) {
            $locked = CloudInstance::whereKey($vm->id)->lockForUpdate()->firstOrFail();
            $meta = (array) $locked->meta;
            if ($locked->service_id !== null || ($meta['billing_service_id'] ?? null) !== $service->id
                || ! self::matches($locked, $service, $pin)
                || ($meta['billing_power'] ?? null) !== data_get($vm->meta, 'billing_power')) {
                throw new \RuntimeException('Billing VM changed during power reconciliation');
            }
            if ($target === null) {
                unset($meta['billing_power']);
            } else {
                $meta['billing_power'] = ['service'=>$service->id, 'owner'=>$service->customer_id,
                    'ref'=>$pin['ref'], 'target'=>$target, 'task'=>$task, 'requested_at'=>now()->toIso8601String()];
            }
            $locked->update(['meta'=>$meta]);
        });
        $vm->refresh();
    }

    public static function apply(Service $service, string $action): ProvisionResult
    {
        $fail = ProvisionResult::fail('هویت ماشین، وضعیت پرداخت یا نتیجهٔ عملیات تأیید نشد.');
        if (! in_array($action, ['suspend', 'unsuspend'], true)) {
            return $fail;
        }
        return Cache::lock('managed-billing-vm:'.$service->id, 180)->get(function () use ($service, $action, $fail) {
            $pin = data_get($service->provision_meta, 'billing_vm');
            if (! is_array($pin) || ! is_int($pin['instance'] ?? null)) {
                return $fail;
            }
            $vm = CloudInstance::find($pin['instance']);
            if (! $vm || ! self::eligible($vm, $service, $pin, $action)) {
                return $fail;
            }
            $driver = app(CloudManager::class)->forInstance($vm);
            $list = $driver?->listServers();
            if (! ($list['ok'] ?? false) || filled($list['message'] ?? null)) {
                return $fail;
            }
            $rows = collect($list['servers'] ?? []);
            $refs = $rows->filter(fn ($r) => (string) ($r['ref'] ?? '') === $pin['ref']);
            $row = $refs->first();
            if ($refs->count() !== 1 || ($row['kind'] ?? '') !== 'qemu'
                || ($row['name'] ?? '') !== $pin['hostname'] || ($row['ipv4'] ?? '') !== $pin['address']
                || $rows->whereStrict('name', $pin['hostname'])->count() !== 1
                || $rows->whereStrict('ipv4', $pin['address'])->count() !== 1
                || ! in_array($row['status'] ?? null, ['off', 'running'], true)) {
                return $fail;
            }
            $target = $action === 'suspend' ? 'off' : 'running';
            $read = fn () => $driver->serverStatus($pin['ref']);
            $observed = $read();
            if (! ($observed['ok'] ?? false) || ($observed['ipv4'] ?? null) !== $pin['address']
                || ($observed['status'] ?? null) !== $row['status']
                || ! self::eligible($vm->refresh(), $service->refresh(), $pin, $action)) {
                return $fail;
            }
            $pending = data_get($vm->meta, 'billing_power');
            if ($pending !== null && (! is_array($pending)
                || ($pending['owner'] ?? null) !== $service->customer_id
                || ($pending['service'] ?? null) !== $service->id || ($pending['ref'] ?? null) !== $pin['ref']
                || ! in_array($pending['target'] ?? null, ['off', 'running'], true))) {
                return $fail;
            }
            // Never resend an ambiguous request or clear it merely because
            // payment arrived while ACPI was still stopping the machine.
            if ($pending && $observed['status'] !== $pending['target']) {
                if (! $driver instanceof ProxmoxClient || ! is_string($pending['task'] ?? null)
                    || ! $driver->billingTaskFailed($pending['task'], $pin['ref'], $pending['target'] === 'off' ? 'off' : 'on')) {
                    return $fail;
                }
                // A failed start must preserve the evidence of a prior stop,
                // even if the payment callback ran before suspended_at was set.
                self::mark($vm, $service, $pin, $pending['target'] === 'running' ? 'off' : null);
                $pending = data_get($vm->meta, 'billing_power');
            }
            if ($observed['status'] !== $target) {
                self::mark($vm, $service, $pin, $target);
                if (! self::eligible($vm, $service->refresh(), $pin, $action)) {
                    self::mark($vm, $service, $pin, $pending['target'] ?? null);
                    return $fail;
                }
                $command = $target === 'off' ? 'off' : 'on';
                $sent = $driver instanceof ProxmoxClient
                    ? $driver->power($pin['ref'], $command, true)
                    : $driver->power($pin['ref'], $command);
                if (! ($sent['ok'] ?? false)) {
                    // Preserve a previously observed stop, including when a
                    // payment raced shutdown and suspended_at is still null.
                    if (($sent['rejected'] ?? false) === true) {
                        self::mark($vm, $service, $pin, $pending['target'] ?? null);
                    }
                    return $fail;
                }
                if (is_string($sent['billing_task'] ?? null)) {
                    self::mark($vm, $service, $pin, $target, $sent['billing_task']);
                }
                $observed = $read();
            }
            // An accepted ACPI shutdown is not a stop receipt. Let the existing
            // retry scheduler observe completion, never hard-stop the guest.
            if (! ($observed['ok'] ?? false) || ($observed['ipv4'] ?? null) !== $pin['address']
                || ($observed['status'] ?? null) !== $target) {
                return $fail;
            }
            $vm->update(['status' => $target, 'synced_at' => now()]);
            if ($target === 'running') {
                self::mark($vm, $service, $pin, null);
            }
            return ProvisionResult::success(null, null, null);
        }) ?: $fail;
    }

    private static function eligible(CloudInstance $vm, Service $s, array $pin, string $action): bool
    {
        $owner = self::owners(collect([$vm]))->get($vm->id);
        if (! $owner || $owner->id !== $s->id || data_get($owner->provision_meta, 'billing_vm') !== $pin
            || $owner->customer->status !== 'active' || $owner->billing_mode !== 'cycle'
            || $owner->hasUnverifiedBillingTerms() || ! $owner->isRecurring() || ! $owner->activated_at
            || ! in_array($owner->status, ['active', 'suspended'], true) || $owner->cancelled_at
            || $owner->pendingManualAction() || data_get($owner->provision_meta, 'staff_suspend')
            || app(ComplimentaryServices::class)->applies($owner)
            || ! in_array($vm->status, ['running', 'off'], true)
            || CloudInstance::where('provider', 'proxmox')->where('provider_ref', $pin['ref'])->count() !== 1
            || CloudInstance::where('meta->billing_service_id', $owner->id)->count() !== 1
            || ! InfraAsset::where('provider', 'proxmox')->where('provider_ref', $pin['ref'])
                ->where('role', 'customer')->where('name', $pin['hostname'])->where('ipv4', $pin['address'])
                ->where('customer_id', $owner->customer_id)->where('service_id', $owner->id)
                ->where('link_state', InfraAsset::STATE_ATTACHED)->whereNull('missing_since')->exists()) {
            return false;
        }
        $deadline = RenewalTerms::serviceDeadline($owner);
        $bill = RenewalTerms::openInvoice($owner);
        if ($action === 'unsuspend') {
            return $deadline?->isFuture() && ! $bill && (self::pending($owner)
                || ($owner->suspended_at && filled(data_get($owner->provision_meta, 'billing_suspend.confirmed_at'))));
        }
        return $deadline?->isPast() && $bill && $bill->kind === 'service' && in_array($bill->status, ['unpaid', 'partial', 'overdue'], true)
            && $bill->customer_id === $owner->customer_id && $bill->currency_code === $owner->currency_code
            && $bill->due() > 0 && $bill->due_at?->isPast()
            && $bill->due_at->copy()->setTimezone(RenewalTerms::timezone())->toDateString() === $owner->next_due_at->toDateString();
    }
}
