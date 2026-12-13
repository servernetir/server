<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use Tests\TestCase;

class MenuCpuLabelTest extends TestCase
{
    public function test_cpu_labels_distinguish_all_three_offers_in_each_language(): void
    {
        $shared = new CloudPlan(['slug' => 'vps-test', 'cpu_kind' => 'shared']);
        $dedicated = new CloudPlan(['slug' => 'vps-test', 'cpu_kind' => 'dedicated']);
        $metal = new CloudPlan(['slug' => 'cbm-test', 'cpu_kind' => 'dedicated']);
        foreach (['fa', 'en', 'tr', 'fr', 'ru', 'az', 'ar'] as $locale) {
            app()->setLocale($locale);
            $labels = [];
            foreach ([$shared, $dedicated, $metal] as $plan) {
                $labels[] = $plan->cpuKindLabel();
                self::assertSame($plan->cpuKindLabel($locale), $plan->cpuKindLabel());
                if ($locale !== 'fa') {
                    self::assertNotSame($plan->cpuKindLabel('fa'), $plan->cpuKindLabel());
                }
            }
            self::assertCount(3, array_unique($labels));
        }
    }
}
