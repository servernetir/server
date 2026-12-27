<?php

namespace App\Services\Billing;

use App\Models\{Customer, Invoice, InvoiceItem, Service, Setting};
use App\Support\LicenseDirectory;
use Illuminate\Support\Facades\DB;

final class RcOrders
{
    public static function managed(?Service $service): bool
    {
        return $service && str_starts_with((string) $service->plan, 'rc-license-');
    }

    public static function services()
    {
        return Service::where('plan', 'like', 'rc-license-%')->whereNotIn('status', Service::DEAD_STATUSES);
    }

    public static function job(Service $service): array
    {
        return $service->provision_meta['rc'] ?? [];
    }

    public static function save(Service $service, array $job, array $attributes = []): void
    {
        $service->forceFill(['provision_meta'=>array_replace($service->provision_meta ?? [], ['rc'=>$job])] + $attributes)->save();
    }

    public static function pending(Service $service): bool
    {
        return self::managed($service) && in_array(self::job($service)['state'] ?? '', ['paid','dispatching','review'], true);
    }

    /** All writers serialize reservations on the single existing reseller credential row. */
    private static function reserve(array &$job, ?Service $renew = null): void
    {
        RcCatalog::check(Setting::whereKey('rclicense_token')->lockForUpdate()->first() !== null);
        $remaining = RcCatalog::available();
        RcCatalog::check($remaining !== null);
        foreach (self::services()->get() as $service) {
            if ($renew && $service->is($renew)) continue;
            $other = self::job($service);
            if (!$other) continue;
            $open = $other['state'] === 'invoice'
                && Invoice::whereKey($other['invoice'])->whereIn('status', [...Invoice::OPEN_STATUSES, 'paid'])->exists();
            if (!$open && !isset($other['remote']) && !self::pending($service)) continue;
            if ($other['ip'] === $job['ip']) {
                RcCatalog::check(!array_intersect(RcCatalog::members($job['sku']), RcCatalog::members($other['sku'])));
            }
            if (($open || self::pending($service)) && !($other['assisted'] ?? false)) $remaining -= $other['cost'];
        }
        // Accept the order for staff fulfilment if confirmed supplier credit is already reserved.
        $job['assisted'] = $remaining < $job['cost'];
    }

    public static function create(Customer $customer, array $quote, string $ip): Invoice
    {
        return DB::transaction(function () use ($customer, $quote, $ip) {
            RcCatalog::check(LicenseDirectory::isPublicV4($ip)
                && $quote === RcCatalog::quote($quote['sku'], $quote['months'], $quote['language']));
            $job = $quote + ['ip'=>$ip, 'owner'=>(int) $customer->id];
            self::reserve($job);
            $row = LicenseDirectory::ITEMS[$job['sku']];
            $service = Service::create([
                'name'=>$row[0].($row[1] === 'bundle' ? ' · Bundle' : ' · License'),
                'customer_id'=>$customer->id, 'currency_code'=>'IRT', 'price'=>$job['total'],
                'tax_percent'=>0, 'cycle'=>$job['months'] === 1 ? 'monthly' : 'quarterly',
                'status'=>'pending', 'plan'=>'rc-license-'.$job['sku'], 'domain'=>$ip,
            ]);
            return self::invoice($service, $job);
        });
    }

    /** Called in RenewalTerms only while holding the service row lock. */
    public static function renewLocked(Service $service): ?Invoice
    {
        $old = self::job($service);
        if (!isset($old['remote']) || self::pending($service) || !RcCatalog::enabled()
            || $old['owner'] !== (int) $service->customer_id || $old['ip'] !== $service->domain
            || !$service->next_due_at || $service->next_due_at->gt(now()->addDays(7))
            || $old['remote']['expiry'] > now('UTC')->addDays(7)->toDateTimeString()
            || substr($old['remote']['expiry'], 0, 10) !== $service->next_due_at->toDateString()) return null;
        if ($existing = RenewalTerms::openInvoice($service)) return $existing;
        try {
            $job = RcCatalog::quote($old['sku'], $old['months'], $old['language'])
                + ['ip'=>$old['ip'], 'owner'=>$old['owner'], 'remote'=>$old['remote']];
            self::reserve($job, $service);
        } catch (\RuntimeException) {
            return null;
        }
        return self::invoice($service, $job);
    }

    private static function invoice(Service $service, array $job): Invoice
    {
        $total = $job['total'];
        $cycle = trans('license-guide.'.($job['months'] === 1 ? 'one' : 'three'), [], $job['language']);
        $title = $service->name.' · '.$cycle;
        $invoice = Invoice::create([
            'customer_id'=>$service->customer_id, 'service_id'=>$service->id, 'kind'=>'service',
            'currency_code'=>'IRT', 'subtotal'=>$total, 'tax'=>0, 'total'=>$total,
            'paid'=>0, 'status'=>'unpaid', 'issued_at'=>now(), 'note'=>$title."\n".trans('rc-license.manual', [], $job['language']),
            'due_at'=>isset($job['remote']) ? max(now()->addDay(), $service->next_due_at->copy()->endOfDay()) : now()->addDay(),
        ]);
        InvoiceItem::create(['invoice_id'=>$invoice->id, 'title'=>$title, 'description'=>$job['ip'],
            'quantity'=>1, 'unit_price'=>$total, 'line_total'=>$total, 'tax_rate_bp'=>0, 'tax_amount'=>0]);
        self::save($service, $job + ['invoice'=>(int) $invoice->id, 'state'=>'invoice']);
        return $invoice;
    }

    public static function matches(Service $service, Invoice $invoice): bool
    {
        $job = self::job($service);
        return isset($job['invoice']) && !$service->isDead()
            && $job['invoice'] === (int) $invoice->id && $job['owner'] === (int) $service->customer_id
            && $job['owner'] === (int) $invoice->customer_id && (int) $invoice->service_id === (int) $service->id
            && $job['total'] === (int) $invoice->total && $job['ip'] === $service->domain
            && $service->plan === 'rc-license-'.$job['sku'] && $invoice->currency_code === 'IRT'
            && $invoice->kind === 'service' && $service->server_id === null
            && $service->cycle === ($job['months'] === 1 ? 'monthly' : 'quarterly')
            && $service->next_due_at?->toDateString() === (isset($job['remote']) ? substr($job['remote']['expiry'],0,10) : null)
            && $job['cost'] === RcCatalog::OFFERS[$job['sku']][1] * $job['months'];
    }

    public static function blocked(Invoice $invoice): bool
    {
        if (!$invoice->service_id || !self::managed($service = Service::find($invoice->service_id))) return false;
        $job = self::job($service);
        return !self::matches($service, $invoice) || $job['state'] !== 'invoice'
            || !$invoice->due_at?->isFuture() || RcCatalog::available() === null;
    }

    public static function paid(Service $service, Invoice $invoice): void
    {
        $job = self::job($service);
        if (($job['invoice'] ?? null) !== (int) $invoice->id || $job['state'] !== 'invoice') return;
        $job['state'] = self::matches($service, $invoice) && $invoice->status === 'paid'
            && $invoice->due() === 0 && (int) $invoice->paid === $job['total'] ? (($job['assisted'] ?? false) ? 'review' : 'paid') : 'review';
        if ($job['state'] === 'review') $job['reason'] = ($job['assisted'] ?? false) ? 'capacity' : 'payment';
        self::save($service, $job, isset($job['remote']) ? [] : ['status'=>'awaiting_provision','provision_status'=>'manual']);
    }
}
