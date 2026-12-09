<?php

namespace App\Services\Cloud;

use App\Models\CloudPlan;
use App\Models\Service;

/** Initial funding only: 1 hour for a VPS, 24 hours for GPU. Running servers never need to restore it. */
class HourlyStartCredit
{
    /**
     * Existing hourly commitments use their locked service rate. An interruptible
     * instance confirmed off costs no running hours; an unknown or provisioning
     * instance remains in the total until its state is known.
     */
    public function existingRate(int $customerId, ?int $exceptServiceId = null): int
    {
        return (int) Service::query()
            ->where('customer_id', $customerId)
            ->where('billing_mode', 'hourly')
            ->whereNotIn('status', Service::DEAD_STATUSES)
            ->where('hourly_rate_irt', '>', 0)
            ->when($exceptServiceId !== null, fn ($q) => $q->where('id', '!=', $exceptServiceId))
            ->with(['cloudPlan', 'cloudInstance'])
            ->get()
            ->sum(fn (Service $service) => $this->countsTowardMinimum($service)
                ? (int) $service->hourly_rate_irt : 0);
    }

    /**
     * Start-hours of credit still owed to the customer's other hourly servers:
     * each server's locked rate times its plan's start window (GPU 24, VPS 1).
     */
    public function existingMinimum(int $customerId, ?int $exceptServiceId = null): int
    {
        return (int) Service::query()
            ->where('customer_id', $customerId)
            ->where('billing_mode', 'hourly')
            ->whereNotIn('status', Service::DEAD_STATUSES)
            ->where('hourly_rate_irt', '>', 0)
            ->when($exceptServiceId !== null, fn ($q) => $q->where('id', '!=', $exceptServiceId))
            ->with(['cloudPlan', 'cloudInstance'])
            ->get()
            ->sum(fn (Service $service) => $this->countsTowardMinimum($service)
                ? (int) $service->hourly_rate_irt * self::startHours($service->cloudPlan) : 0);
    }

    /**
     * Credit needed to start a new hourly server. `$newHours` is the new plan's
     * start window (`CloudPlan::hourlyStartHours()`); GPU callers keep 24.
     */
    public function minimum(int $customerId, int $newRate, ?int $exceptServiceId = null,
        int $newHours = CloudPlan::HOURLY_START_MIN_HOURS): int
    {
        return $newRate * max(1, $newHours) + $this->existingMinimum($customerId, $exceptServiceId);
    }

    /** A service without a plan is unknown: keep the conservative GPU window. */
    public static function startHours(?CloudPlan $plan): int
    {
        return $plan?->hourlyStartHours() ?? CloudPlan::HOURLY_START_MIN_HOURS;
    }

    private function countsTowardMinimum(Service $service): bool
    {
        if (GpuCapacityOrders::managed($service) && $service->provision_status === GpuCapacityOrders::WAIT) {
            return false;
        }
        return ! ((bool) $service->cloudPlan?->is_interruptible
            && $service->cloudInstance?->status === 'off');
    }
}
