<?php

namespace App\Services\Domain;

use App\Models\Customer;
use App\Models\DomainSupplierAccount;
use App\Models\DomainSupplierContact;

/** A known contact blocker must be resolved before collecting customer money. */
class DomainRegistrationReadiness
{
    public function ready(Customer $customer, int $accountId, ?string $tld = null, bool $forRegistration = true): bool
    {
        $contacts = app(DomainSupplierContactProvisioner::class);
        if ($forRegistration && app(DomainRegistrar::class)->companyRegistrantConfigured()) {
            $account = DomainSupplierAccount::find($accountId);
            return $account !== null && $tld !== null && $contacts->ensureCompany($customer, $account, $tld);
        }

        $profile = $customer->defaultProfile();
        $mapped = $profile !== null && DomainSupplierContact::where('supplier_account_id', $accountId)
            ->where('customer_profile_id', $profile->id)->where('role', 'registrant')
            ->where('status', 'active')->whereNotNull('verified_at')->where('verified_at', '<=', now())
            ->whereNotNull('handle')->where('handle', '!=', '')->exists();
        if ($mapped) return true;
        $account = DomainSupplierAccount::find($accountId);
        return $account && $tld !== null
            && $contacts->ensure($customer, $account, $tld);
    }
}
