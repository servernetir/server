<?php

namespace Tests\Feature;

use App\Services\Mcp\ReleaseAutomationStatus;
use Tests\TestCase;

class ReleaseAutomationStatusTest extends TestCase
{
    private string $home;

    protected function setUp(): void
    {
        parent::setUp();
        $this->home = sys_get_temp_dir().'/release-discovery-'.bin2hex(random_bytes(8));
        mkdir($this->home, 0700);
        foreach (['.config/servernet/release', 'deploy-backups/web-release-executor/operator'] as $dir) {
            mkdir($this->home.'/'.$dir, 0700, true);
        }
        file_put_contents($this->home.'/deploy-backups/web-release-executor/operator/release_operator.py', '# fixture');
    }

    protected function tearDown(): void
    {
        (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->home);
        parent::tearDown();
    }

    private function policy(array $changes = []): string
    {
        $file = $this->home.'/.config/servernet/release/automation.json';
        file_put_contents($file, json_encode(array_replace([
            'schema' => 'servernet-release-owner-delegation/v1', 'environment' => 'production:servernet.cloud',
            'enabled' => true, 'policy_id' => str_repeat('a', 32), 'issued_at' => time(),
            'release_catalog' => 'trusted_installed_profiles', 'actions' => ['apply', 'rollback'],
            'authority' => 'owner_standing_authorization',
        ], $changes)));
        chmod($file, 0600);
        clearstatcache();

        return $file;
    }

    public function test_missing_policy_is_not_reported_as_automatic(): void
    {
        $this->assertFalse((new ReleaseAutomationStatus)->read($this->home)['enabled']);
    }

    public function test_enabled_policy_exposes_the_canonical_operator_without_secrets_or_granting_actions(): void
    {
        $this->policy();
        $status = (new ReleaseAutomationStatus)->read($this->home);
        $this->assertTrue($status['enabled']);
        $this->assertFalse($status['requires_owner_signature']);
        $this->assertSame('owner_delegated', $status['authorization_mode']);
        $this->assertSame('required', $status['activation_and_http_verification']);
        $this->assertSame($this->home.'/deploy-backups/web-release-executor/operator/release_operator.py', $status['operator_path']);
        $this->assertArrayNotHasKey('policy_id', $status);
    }

    public function test_revoked_overbroad_or_unsafe_policy_is_not_reported_as_authorized(): void
    {
        foreach ([['enabled' => false], ['actions' => ['apply', 'migrate']], ['environment' => 'other']] as $change) {
            $this->policy($change);
            $this->assertFalse((new ReleaseAutomationStatus)->read($this->home)['enabled']);
        }
        $file = $this->policy();
        chmod($file, 0644); clearstatcache();
        $this->assertFalse((new ReleaseAutomationStatus)->read($this->home)['enabled']);
    }
}
