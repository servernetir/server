<?php

namespace App\Services\Billing;

use App\Models\{CloudInstance, Invoice, Service};
use App\Services\Cloud\ProxmoxClient;
use App\Services\Mcp\UpstreamMcp;
use App\Services\Provisioning\ProvisionResult;
use Illuminate\Support\Facades\{Cache, DB};

/** Owner-enrolled billing controls. Never grant a customer VM or workflow access. */
class ManagedEndpoint
{
    public static function owner(array $row): ?Service
    {
        if (($row['kind'] ?? '') !== 'lxc' || empty($row['ref']) || empty($row['name'])) { return null; }
        $matches = Service::where('provision_meta->managed_endpoint->kind', 'lxc')
            ->where('provision_meta->managed_endpoint->ref', (string) $row['ref'])->limit(2)->get();
        if ($matches->count() !== 1) { return null; }
        $s = $matches->first();
        $pin = $s->provision_meta['managed_endpoint'];
        return self::bound($s, $pin) && $pin['name'] === $row['name']
            && $pin['node'] === ($row['node'] ?? null) && $pin['address'] === ($row['ipv4'] ?? null) ? $s : null;
    }

    private static function bound(Service $s, array $pin): bool
    {
        if (($pin['service'] ?? null) !== $s->id || ($pin['customer'] ?? null) !== $s->customer_id
            || empty($pin['code']) || $pin['code'] !== $s->customer?->code || $s->server_id || $s->cloud_plan_id
            || $s->cloudInstance || isset($s->provision_meta['billing_vm']) || $s->isInternalInfrastructure()
            || empty($pin['name']) || ! is_string($pin['ref'] ?? null) || empty($pin['ref'])
            || ! preg_match('/^[a-f0-9]{64}$/D', $pin['identity'] ?? '')) { return false; }
        if (($pin['kind'] ?? null) === 'lxc') {
            return ctype_digit($pin['ref']) && ! empty($pin['node']) && ! empty($pin['address'])
                && $pin['name'] === 'backup-'.strtolower(str_replace('-', '', $pin['code']))
                && ! CloudInstance::where('provider', 'proxmox')->where('provider_ref', $pin['ref'])->exists();
        }
        return ($pin['kind'] ?? null) === 'workflow' && ! empty($pin['version']);
    }

    private function eligible(Service $s, array $pin, bool $stop): ?Invoice
    {
        if (($s->provision_meta['managed_endpoint'] ?? null) !== $pin || ! self::bound($s, $pin)
            || $s->customer->status !== 'active' || ! in_array($s->status, ['active', 'suspended'], true)
            || $s->isHourly() || ! $s->isRecurring() || $s->cancelled_at || $s->pendingManualAction()
            || ! empty($s->provision_meta['staff_suspend']) || ! ($deadline = RenewalTerms::serviceDeadline($s))
            || Service::where('provision_meta->managed_endpoint->kind', $pin['kind'])
                ->where('provision_meta->managed_endpoint->ref', $pin['ref'])->count() !== 1) { return null; }
        $hold = $s->provision_meta['endpoint_hold'] ?? null;
        if ($hold && ($hold['pin'] ?? null) !== hash('sha256', json_encode($pin))) { return null; }
        if ($stop) {
            $invoice = RenewalTerms::openInvoice($s);
            if (! $invoice || ! $deadline->isPast() || ! $invoice->due_at?->isPast()
                || ! in_array($invoice->status, ['unpaid', 'overdue'], true)
                || $invoice->paid != 0 || $invoice->paid_at || $s->invoices()->outstanding()->count() !== 1
                || ($hold && $invoice->id !== $hold['invoice'])
                || $invoice->payments()->whereNotIn('status', ['failed','cancelled','expired'])->exists()) { return null; }
        } else {
            if (! $hold || ! $deadline->isFuture() || RenewalTerms::openInvoice($s)) { return null; }
            $invoice = $s->invoices()->whereKey($hold['invoice'])->first();
            if (! $invoice || $invoice->status !== 'paid' || ! $invoice->paid_at || $invoice->due() !== 0
                || $invoice->paid < $invoice->total) { return null; }
        }
        return $invoice->kind === 'service' && $invoice->customer_id === $s->customer_id
            && $invoice->currency_code === $s->currency_code && $invoice->total > 0 ? $invoice : null;
    }

    public function apply(Service $service, string $action): ProvisionResult
    {
        $fail = ProvisionResult::fail('Managed endpoint state is unconfirmed.');
        if (! in_array($action, ['suspend','unsuspend'], true)) { return $fail; }
        $stop = $action === 'suspend';
        return Cache::lock('managed-endpoint:'.$service->id, 180)->get(function () use ($service, $stop, $fail) {
            $pin = $service->provision_meta['managed_endpoint'] ?? null;
            if (! is_array($pin) || ! $this->eligible($service->refresh(), $pin, $stop)) { return $fail; }
            $desired = $stop ? 'stopped' : 'running';
            $before = $this->observe($pin);
            if (! in_array($before, ['running','stopped'], true)) { return $fail; }
            $hold = $service->provision_meta['endpoint_hold'] ?? null;
            // Never adopt an unrelated staff or customer stop.
            if ($stop && ! $hold && $before === 'stopped') { return $fail; }
            if ($before !== $desired) {
                $claimed = DB::transaction(function () use ($service, $pin, $stop, $hold, $desired) {
                    $s = Service::lockForUpdate()->findOrFail($service->id);
                    $invoice = $this->eligible($s, $pin, $stop);
                    if (! $invoice || ($s->provision_meta['endpoint_hold'] ?? null) !== $hold) { return false; }
                    if ($hold && $hold['target'] === $desired && $hold['at'] > now()->subMinutes(10)->timestamp) {
                        return false;
                    }
                    $meta = $s->provision_meta;
                    $meta['endpoint_hold'] = ['invoice' => $invoice->id, 'pin' => hash('sha256', json_encode($pin)),
                        'target' => $desired, 'at' => now()->timestamp];
                    $s->update(['provision_meta' => $meta]);
                    return true;
                });
                if (! $claimed || ! $this->eligible($service->refresh(), $pin, $stop)) { return $fail; }
                $this->change($pin, $desired);
                if ($this->observe($pin) !== $desired) { return $fail; }
            } elseif (! $stop && ($hold['target'] ?? '') === 'stopped'
                && empty($service->provision_meta['billing_suspend']['confirmed_at'])
                && $hold['at'] > now()->subMinutes(10)->timestamp) {
                return $fail; // An asynchronous stop might still be in flight.
            }
            if (! $this->eligible($service->refresh(), $pin, $stop)) { return $fail; }
            if (! $stop) {
                $meta = $service->provision_meta;
                unset($meta['endpoint_hold']);
                $service->update(['provision_meta' => $meta]);
            }
            return ProvisionResult::success(null, null, null);
        }) ?: $fail;
    }

    public function observe(array $pin): string
    {
        if ($pin['kind'] === 'lxc') { return app(ProxmoxClient::class)->billingContainer($pin); }
        $workflow = (new UpstreamMcp('n8n', $pin['identity']))
            ->call('get_workflow_details', ['workflowId' => $pin['ref']])['workflow'] ?? [];
        if (($workflow['id'] ?? null) !== $pin['ref'] || ($workflow['name'] ?? null) !== $pin['name']
            || ($workflow['isArchived'] ?? null) !== false || ($workflow['versionId'] ?? null) !== $pin['version']
            || ! is_bool($workflow['active'] ?? null)) { return 'unknown'; }
        if (! $workflow['active']) { return empty($workflow['activeVersionId']) ? 'stopped' : 'unknown'; }
        return ($workflow['activeVersionId'] ?? null) === $pin['version'] ? 'running' : 'unknown';
    }

    protected function change(array $pin, string $desired): void
    {
        if ($pin['kind'] === 'lxc') {
            app(ProxmoxClient::class)->billingContainer($pin, $desired);
            return;
        }
        $mcp = new UpstreamMcp('n8n', $pin['identity']);
        $args = ['workflowId' => $pin['ref']];
        if ($desired === 'running') { $mcp->call('publish_workflow', $args + ['versionId' => $pin['version']]); }
        else { $mcp->call('unpublish_workflow', $args); }
    }
}
