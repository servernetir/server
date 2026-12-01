<?php

namespace App\Services\Mcp;

/** Read-only discovery of the host-provisioned owner policy; never grants an action. */
final class ReleaseAutomationStatus
{
    public function read(?string $home = null): array
    {
        $home ??= dirname(base_path());
        $off = ['enabled' => false, 'authorization_mode' => 'owner_signature'];
        $owner = @fileowner($home);
        if ($owner === false || is_link($home)) {
            return $off;
        }
        foreach (['.config', '.config/servernet', '.config/servernet/release',
            'deploy-backups', 'deploy-backups/web-release-executor',
            'deploy-backups/web-release-executor/operator'] as $directory) {
            $path = $home.'/'.$directory;
            $stat = @lstat($path);
            if (! $stat || is_link($path) || ! is_dir($path) || $stat['uid'] !== $owner || ($stat['mode'] & 0022)) {
                return $off;
            }
        }
        $file = $home.'/.config/servernet/release/automation.json';
        $stat = @lstat($file);
        if (! $stat || is_link($file) || ! is_file($file) || $stat['uid'] !== $owner
            || ($stat['mode'] & 0777) !== 0600 || $stat['nlink'] !== 1 || $stat['size'] > 8192) {
            return $off;
        }
        $raw = @file_get_contents($file);
        $policy = $raw === false ? null : json_decode($raw, true);
        if (! is_array($policy) || count($policy) !== 8
            || ($policy['schema'] ?? null) !== 'servernet-release-owner-delegation/v1'
            || ($policy['environment'] ?? null) !== 'production:servernet.cloud'
            || ($policy['enabled'] ?? null) !== true
            || ! is_string($policy['policy_id'] ?? null)
            || ! preg_match('/\A[a-f0-9]{32}\z/', $policy['policy_id'])
            || ! is_int($policy['issued_at'] ?? null) || $policy['issued_at'] < 1
            || ($policy['release_catalog'] ?? null) !== 'trusted_installed_profiles'
            || ($policy['actions'] ?? null) !== ['apply', 'rollback']
            || ($policy['authority'] ?? null) !== 'owner_standing_authorization') {
            return $off;
        }
        $operator = $home.'/deploy-backups/web-release-executor/operator/release_operator.py';
        $operatorStat = @lstat($operator);
        if (! $operatorStat || is_link($operator) || ! is_file($operator)
            || $operatorStat['uid'] !== $owner || ($operatorStat['mode'] & 0022)) {
            return $off;
        }

        return ['enabled' => true, 'authorization_mode' => 'owner_delegated',
            'requires_owner_signature' => false, 'scope' => 'trusted_installed_profiles',
            'operator_path' => $operator, 'activation_and_http_verification' => 'required',
            'policy_sha256' => hash('sha256', $raw)];
    }
}
