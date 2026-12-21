<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\InfraAsset;
use App\Services\Finance\CloudCostWatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloudCostWatchInternalOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicitly_owned_infrastructure_is_separated_from_customer_exposure(): void
    {
        CloudInstance::create([
            'service_id' => null,
            'provider' => 'proxmox',
            'provider_ref' => '119',
            'hostname' => 'SN-810532',
            'ipv4' => '10.10.10.65',
            'status' => 'running',
        ]);

        InfraAsset::create([
            'provider' => 'proxmox',
            'provider_ref' => '119',
            'name' => 'SN-810532',
            'provider_status' => 'running',
            'link_state' => InfraAsset::STATE_ZOMBIE,
            'role' => 'internal',
            'note' => 'Internal n8n host behind NPM.',
            'cost_eur_cents' => 500,
            'cost_source' => 'manual',
        ]);

        $report = app(CloudCostWatch::class)->report();

        $this->assertSame(0, count($report['rows']));
        $this->assertSame(1, $report['internal_count']);
        $this->assertSame(500, $report['internalMonthly']);
        $this->assertSame(0, $report['exposed']);
        $this->assertSame(0, $report['monthly']);
    }

    public function test_customer_orphan_without_an_owned_role_remains_in_the_action_queue(): void
    {
        CloudInstance::create([
            'service_id' => null,
            'provider' => 'proxmox',
            'provider_ref' => '120',
            'hostname' => 'unmatched-vm',
            'ipv4' => '10.10.10.66',
            'status' => 'running',
        ]);

        $report = app(CloudCostWatch::class)->report();

        $this->assertCount(1, $report['rows']);
        $this->assertContains('orphan', $report['rows'][0]['codes']);
        $this->assertSame(0, $report['internal_count']);
    }
}
