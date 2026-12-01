<?php

namespace App\Services\Cloud;

use Carbon\CarbonImmutable;

/**
 * A stopped group status alone is not evidence of continuous idle time.
 * Use the exact group's completed run, the counters and a valid empty
 * instance list from the same fresh provider observation. Never use create
 * time, a local sync timestamp, or a missing field as an idle timestamp.
 */
final class SaladIdleProof
{
    public static function fromGroup(string $ref, array $group, mixed $instances): ?array
    {
        $state = $group['current_state'] ?? null;
        $counts = is_array($state) ? ($state['instance_status_counts'] ?? null) : null;
        if ($ref === '' || ($group['name'] ?? null) !== $ref
            || ! is_string($group['id'] ?? null)
            || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $group['id'])
            || ($state['status'] ?? null) !== 'stopped'
            || ($group['pending_change'] ?? null) !== false
            || ($group['scheduled-scaling-enabled'] ?? $group['scheduled_scaling_enabled'] ?? null) !== false
            || (array_key_exists('scheduled-scaling-enabled', $group) && $group['scheduled-scaling-enabled'] !== false)
            || (array_key_exists('scheduled_scaling_enabled', $group) && $group['scheduled_scaling_enabled'] !== false)
            || ($group['scaling-actions'] ?? $group['scaling_actions'] ?? null) !== []
            || (array_key_exists('scaling-actions', $group) && $group['scaling-actions'] !== [])
            || (array_key_exists('scaling_actions', $group) && $group['scaling_actions'] !== [])
            || $instances !== [] || ! is_array($counts)) {
            return null;
        }
        foreach (['allocating_count', 'creating_count', 'running_count', 'stopping_count'] as $required) {
            if (! array_key_exists($required, $counts)) {
                return null;
            }
        }
        foreach ($counts as $count) {
            if (! is_int($count) || $count !== 0) {
                return null;
            }
        }

        $created = self::date($group['create_time'] ?? null);
        $start = self::date($state['start_time'] ?? null);
        $finish = self::date($state['finish_time'] ?? null);
        if (! $created || ! $start || ! $finish || $created->year < 2020 || $created->gt($start)
            || $start->gte($finish) || $finish->gt(now())) {
            return null;
        }

        return [
            // Unique even if a new group later reuses the same provider name.
            'run' => hash('sha256', $group['id'].'|'.$ref.'|'.$start->toISOString().'|'.$finish->toISOString()),
            'stopped_at' => $finish->toISOString(),
        ];
    }

    /** Provider/local power timestamps, not Carbon's relative-date grammar. */
    public static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match(
            '/\A(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.(\d{1,7}))?(?:Z|\+00:00)\z/D',
            $value, $parts
        ) || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            || (int) $parts[4] > 23 || (int) $parts[5] > 59 || (int) $parts[6] > 59) {
            return null;
        }
        try {
            // The provider emits seven fractional digits; PHP uses six.
            $normalized = substr($value, 0, 19).'.'.str_pad(substr($parts[7] ?? '', 0, 6), 6, '0').'Z';

            return CarbonImmutable::parse($normalized)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
