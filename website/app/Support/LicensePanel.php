<?php

namespace App\Support;

use App\Models\Service;
use App\Services\Billing\RcOrders;

/** Read-only presentation of an owned order. Never pass the provider payload to JS. */
final class LicensePanel
{
    private const MARKS = 'cpanel cpanel-dedicated cloudlinux litespeed whm-reseller jetbackup imunify360 plesk-linux-vps plesk-linux-dedicated directadmin directadmin-reseller whmsonic osm softaculous virtualizor whmcs sitepad cpguard litespeed-4-core litespeed-8-core litespeed-x-core wp-squared kernelcare backuply webuzo virtfusion';

    public static function mark(string $sku): int
    {
        $row = LicenseDirectory::ITEMS[$sku];
        return (int) array_search($row[1] === 'bundle' ? $row[2] : $sku, explode(' ', self::MARKS), true);
    }

    public static function card(Service $service): ?array
    {
        if (!RcOrders::managed($service) || (int) $service->customer_id !== (int) auth('customer')->id()) {
            return null;
        }
        $job = RcOrders::job($service);
        $sku = $job['sku'] ?? '';
        if (!isset(LicenseDirectory::ITEMS[$sku], $job['invoice'], $job['ip'], $job['months'])
            || ($job['owner'] ?? null) !== (int) $service->customer_id
            || $service->plan !== 'rc-license-'.$sku || $job['ip'] !== $service->domain) {
            return null;
        }

        $state = $job['state'] ?? 'review';
        if (!in_array($state, ['invoice', 'paid', 'review', 'dispatching', 'active'], true)) {
            $state = 'review';
        }
        $due = $service->next_due_at?->copy()->startOfDay();
        $days = $due ? (int) today()->diffInDays($due, false) : null;
        $valid = $state === 'active' && $service->status === 'active' && $days !== null
            && $days >= 0 && $service->provision_status !== 'failed';
        if ($state === 'active' && !$valid) {
            $state = $service->status === 'suspended' ? 'suspended' : (($days !== null && $days < 0) ? 'expired' : 'review');
        }
        $soon = $valid && $days <= 7;
        // The supplier also checks the precise UTC expiry, not just the calendar date.
        $expiry = $job['remote']['expiry'] ?? null;
        $renew = $soon && is_string($expiry) && substr($expiry, 0, 10) === $due->toDateString()
            && $expiry <= now('UTC')->addDays(7)->toDateTimeString();
        $months = (int) $job['months'];
        $cycleDays = $due ? (int) $due->copy()->subMonthsNoOverflow($months)->diffInDays($due) : 0;
        $progress = $cycleDays > 0 ? min(100, max(0, round(100 * $days / $cycleDays))) : 0;
        $group = $valid ? ($soon ? 'due' : 'active') : 'attention';
        return compact('sku','state','months','days','valid','soon','renew','progress','group') + [
            'id' => (int) $service->id,
            'invoice' => (int) $job['invoice'],
            'ip' => $job['ip'],
            'amount' => (int) ($job['total'] ?? $service->total()),
            'currency' => $service->currency_code,
            'date' => $due?->toDateString(),
            'dueLabel' => $due ? sdate($due) : null,
        ];
    }
}
