<?php

namespace App\Services\Customer;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;

/** Sale visibility only. Existing service management and renewals are independent. */
final class PersianCloudSales
{
    /** A public FA page is browsable. A signed-in principal must also belong to the FA market. */
    public static function allows(?Customer $customer = null): bool
    {
        if (app()->getLocale() !== 'fa') {
            return false;
        }
        $request = request();
        if (preg_match('~^(?:en|tr|az|ar|ru|fr)(?:/|$)~i', $request->decodedPath())) {
            return false;
        }
        foreach (['account_display_language', 'auth_display_language', 'marketLocale'] as $name) {
            if ($request->attributes->has($name) && $request->attributes->get($name) !== 'fa') {
                return false;
            }
        }

        // Only identity established by authentication middleware counts. Never read a
        // language or a user ID from a form, a query parameter or an arbitrary header.
        $principal = $request->attributes->get('api_customer') ?? Auth::guard('customer')->user();
        return ($principal === null || ($principal instanceof Customer && $principal->locale === 'fa'))
            && ($customer === null || $customer->locale === 'fa');
    }

    public static function canBuy(?Customer $customer): bool
    {
        return $customer !== null && self::allows($customer) && ! IranSalesGate::blocksIranFor($customer);
    }

    /** Only new payment attempts. Callbacks and queue workers must always finish paid orders. */
    public static function authorizeInitialInvoice(Invoice $invoice, ?Customer $customer): void
    {
        if ($invoice->kind !== 'service' || ! $invoice->service_id || (int) $invoice->paid > 0
            || ! in_array($invoice->status, ['unpaid', 'draft'], true)) {
            return;
        }

        $initialSale = $invoice->service()->where('status', 'pending')
            ->whereHas('cloudPlan', fn ($query) => $query->where('provider', 'arvan'))->exists();
        if ($initialSale) {
            abort_unless(self::canBuy($customer), 404);
        }
    }

    /** Do not persist or rehydrate a hidden product via a deep link or guest selection. */
    public static function allowsSelection(array $selection): bool
    {
        if (self::allows()) {
            return true;
        }

        $location = $selection['location'] ?? $selection['loc'] ?? null;
        $slug = $selection['plan'] ?? null;
        $location = is_string($location) ? trim($location) : '';
        $slug = is_string($slug) ? trim($slug) : '';
        if (app()->getLocale() !== 'fa' && IranSalesGate::isIranTarget($location)) {
            return false;
        }
        if (strlen($location) > 96 || strlen($slug) > 192) {
            return false;
        }
        if ($location === '' && $slug === '') {
            return true;
        }

        // A shared city / SKU is still browsable if a different supplier serves it.
        $providers = CloudPlan::query()->where('is_active', true)->where('admin_disabled', false)
            ->when($slug !== '', fn ($q) => $q->where('slug', $slug))
            ->when($location !== '', fn ($q) => $q->whereIn('location_code', CloudLocation::cityCodes($location)))
            ->distinct()->pluck('provider');

        return ! $providers->containsStrict('arvan') || $providers->count() > 1;
    }
}
