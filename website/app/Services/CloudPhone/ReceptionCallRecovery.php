<?php

namespace App\Services\CloudPhone;

use App\Models\PhoneCall;
use App\Support\IranianPhone;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Throwable;

use function Illuminate\Support\defer;

/** Reception-only fallback. Never write a synthetic event or persist the projected model. */
final class ReceptionCallRecovery
{
    public function __construct(private readonly ReceptionRecording $reports) {}

    public function forDesk(PhoneCall $call): PhoneCall
    {
        return $this->project($call, (array) config('reception.extensions'), true);
    }

    /** Never schedule provider requests while browsing a page of admin history. */
    public function forHistory(PhoneCall $call, array $verifiedLines): PhoneCall
    {
        return $this->project($call, $verifiedLines, false);
    }

    private function project(PhoneCall $call, array $lines, bool $refresh): PhoneCall
    {
        if ($call->ended_at || !$call->started_at || $call->direction !== 'incoming'
            || !$call->caller_number || !$call->call_reference_id
            || !in_array($call->callee_extension, $lines, true)) {
            return $call;
        }
        $last = $call->last_event_at ?? $call->started_at;
        if ($last->gt(now()->subSeconds(30))) {
            return $call;
        }

        // A later webhook invalidates even a lookup that was already in flight.
        $key = 'reception:cdr:v1:'.hash('sha256', serialize([
            $call->call_reference_id, $call->callee_extension, $call->caller_number,
            $call->started_at->timestamp, $last->timestamp, $call->event_count,
        ]));
        try {
            $result = Cache::get($key);
            if ($result !== null) {
                $view = clone $call;
                $view->ended_at = $call->started_at->copy()->addSeconds($result['seconds']);
                $view->duration_seconds = $result['seconds'];
                $view->answered = $result['answered'];
                return $view;
            }

            // Defer provider I/O until the response is sent. Throttle across all open desks.
            if ($refresh && !Cache::has($key.':retry')) {
                defer(fn () => $this->check($call, $key));
            }
        } catch (Throwable) {
            // Cache unavailability must not interrupt the webhook-based desk.
        }
        return $call;
    }

    private function check(PhoneCall $call, string $key): void
    {
        try {
            if (Cache::has($key) || Cache::has($key.':retry')
                || !Cache::add('reception:cdr:lookup', true, 10)) {
                return;
            }
            $old = $call->started_at->lt(now()->subHours(2));
            Cache::put($key.':retry', true, $old ? 3600 : 25);
            $row = $this->reports->rootReport($call);
            $result = $row ? $this->outcome($call, $row) : null;
            if ($result === null) {
                Cache::forget($key.':sample');
                return;
            }

            // An IVR leg can be closed while a transfer is still talking. Require two
            // stable, terminal observations, including the full elapsed duration.
            if (Cache::get($key.':sample') === $result) {
                Cache::put($key, $result, now()->addDays(31));
                Cache::forget($key.':sample');
                return;
            }
            Cache::put($key.':sample', $result, 300);
            Cache::put($key.':retry', true, 20);
        } catch (Throwable) {
            // A timeout, malformed report or provider outage is never a hangup.
        }
    }

    private function outcome(PhoneCall $call, array $row): ?array
    {
        $number = IranianPhone::normalize((string) $call->caller_number);
        if (!$number || !is_string($row['fromNumber'] ?? null)
            || IranianPhone::normalize($row['fromNumber']) !== $number) {
            return null;
        }
        $answered = match ($row['reportDispositionType'] ?? null) {
            'Answered' => true,
            'MissedCalls', 'NoAnswered' => false,
            default => null,
        };
        $total = $row['totalCallTime'] ?? null;
        if ($answered === null || ($call->answered !== null && $call->answered !== $answered)
            || !is_string($total) || !preg_match('/\A([01]\d|2[0-3]):([0-5]\d):([0-5]\d)\z/', $total, $parts)) {
            return null;
        }

        // The provider's endTime/duration can be just the IVR. totalCallTime spans all legs.
        $start = $this->utc($row['startTime'] ?? null);
        $legEnd = $this->utc($row['endTime'] ?? null);
        $seconds = (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) $parts[3];
        $end = $call->started_at->timestamp + $seconds;
        $last = ($call->last_event_at ?? $call->started_at)->timestamp;
        if (!$start || !$legEnd || abs($start - $call->started_at->timestamp) > 2
            || $legEnd < $start || $legEnd > $start + $seconds + 2
            || $end <= $last + 2 || $end > now()->timestamp - 5) {
            return null;
        }
        return ['seconds' => $seconds, 'answered' => $answered];
    }

    private function utc(mixed $value): ?int
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $value, new DateTimeZone('UTC'));
        return $date && $date->format('Y-m-d\TH:i:s') === $value ? $date->getTimestamp() : null;
    }
}
