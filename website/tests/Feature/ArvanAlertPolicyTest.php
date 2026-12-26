<?php

namespace Tests\Feature;

use App\Console\Commands\ArvanMonitoringWatch;
use PHPUnit\Framework\TestCase;

final class ArvanAlertPolicyTest extends TestCase
{
    public function test_flapping_peers_never_restart_an_open_alarm(): void
    {
        $at = 1800000000;
        $old = ['bad' => true, 'affected' => [1], 'attempted_at' => $at];
        for ($i = 1; $i <= 360; ++$i) {
            $issues = [1 => 'missing_enrollment'];
            if ($i % 3 === 1) { $issues[2] = 'guest_pair_unverified'; }
            if ($i % 3 === 2) { $issues[3] = 'missing_or_stale_observation'; }
            [$send, $ok, $old] = ArvanMonitoringWatch::decide(
                ['issues' => $issues, 'checked_ids' => [1,2,3], 'central_status' => 'current'], $old, $at + 60 * $i);
            self::assertSame($i === 360, $send);
            self::assertFalse($ok);
        }
    }

    public function test_persistent_peer_escalates_and_central_failure_cannot_be_hidden(): void
    {
        $state = [];
        $report = ['issues' => [1 => 'missing_enrollment'], 'checked_ids' => [1,2], 'central_status' => 'current'];
        foreach ([true,false,false,true,false,true,false] as $i => $expected) {
            if ($i === 1) { $report['issues'][2] = 'guest_pair_unverified'; }
            if ($i === 5) { $report['central_status'] = 'unverified'; }
            [$due, $ok, $state] = ArvanMonitoringWatch::decide($report, $state, 1800000000 + 60 * $i);
            self::assertSame($expected, $due);
            self::assertFalse($ok);
        }
        foreach ([[1], [1,2], [1,2], [1,2]] as $i => $checked) {
            [$due, $ok, $state] = ArvanMonitoringWatch::decide(
                ['issues' => [], 'checked_ids' => $checked], $state, 1800000500 + 60 * $i);
            self::assertSame($i === 2, $ok);
            self::assertFalse($due);
        }
    }
}
