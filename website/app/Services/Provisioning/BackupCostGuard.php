<?php

namespace App\Services\Provisioning;

use App\Models\Invoice;
use App\Models\Service;
use App\Support\ErrorTracker;
use Illuminate\Validation\ValidationException;

/** Storage Box and the older backup SKUs that use the same upstream resources. */
final class BackupCostGuard
{
    public function __construct(private HetznerStorageCosts $costs) {}

    public function applies(Service $s): bool
    {
        $plan = (string) $s->plan;

        return $this->costs->isCatalogPlan($plan) || $this->costs->typeFor($plan) !== null
            || (str_starts_with($plan, 'sn_backup_') && $s->server?->type === 'hetzner_storage');
    }

    public function required(Service $s, bool $initial): array
    {
        $plan = (string) $s->plan;
        $months = Service::monthsIn((string) $s->cycle);
        $offer = $this->costs->offerForBilling($plan);
        if ($s->server?->type !== 'hetzner_storage' || $s->currency_code !== 'IRT' || $months < 1 || ! $offer
            || ! $s->server_id || (int) ($offer['server_id'] ?? 0) !== (int) $s->server_id) {
            $this->stop($s);
        }
        $floor = $this->costs->floorToman($plan, $months);
        $setup = $initial ? $this->costs->quoteNetCents($offer['net_setup_cents']) : ['irt' => 0];
        if ($floor <= 0 || ! $setup || ($initial && $offer['net_setup_cents'] > 0 && $setup['irt'] <= 0)) {
            $this->stop($s);
        }

        return [$floor, $setup['irt']];
    }

    public function beforeIssue(Service $s, int $setup): void
    {
        if (! $this->applies($s)) {
            return;
        }
        [$floor, $once] = $this->required($s, true);
        if ($s->price < $floor || $setup < $once) {
            $this->stop($s);
        }
    }

    /** The service line is issued first. Tax, setup, domains and unrelated lines cannot cover it. */
    public function checkNet(Service $s, Invoice $invoice, bool $initial): void
    {
        [$floor, $setup] = $this->required($s, $initial);
        $lines = $invoice->items()->oldest('id')->get();
        $line = $lines->first();
        $discount = max(0, (int) $invoice->discount - (int) $lines->sum('discount'));
        if ($invoice->tax < 0 || $invoice->discount < 0 || $invoice->kind !== 'service' || $invoice->currency_code !== 'IRT'
            || (int) $invoice->customer_id !== (int) $s->customer_id || (int) $invoice->service_id !== (int) $s->id
            || ! $line || $s->price < $floor || $line->quantity !== 1
            || min($line->netTotal(), (int) $line->unit_price) - $discount < $floor
            || min($invoice->subtotal - $invoice->discount, $invoice->total - $invoice->tax) < $floor + $setup
            || ($setup > 0 && ($lines->get(1)?->netTotal() ?? 0) < $setup)) {
            $this->stop($s);
        }
    }

    private function stop(Service $s): never
    {
        ErrorTracker::noteOnce('pricing', 'بهای معتبر بکاپ یا پوشش هزینه پس از تخفیف تأیید نشد. بررسی مالی لازم است.',
            900, ['service' => $s->id]);
        throw ValidationException::withMessages(['storage' => __('ui.cvb_e_price')]);
    }
}
