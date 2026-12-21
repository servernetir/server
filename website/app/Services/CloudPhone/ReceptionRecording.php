<?php

namespace App\Services\CloudPhone;

use App\Models\PhoneCall;
use App\Support\IranianPhone;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class ReceptionRecording
{
    private function provider(): PendingRequest
    {
        $token = trim((string) config('services.cloud_phone.token'));
        abort_if($token === '', 503, 'دسترسی به ضبط مکالمه تنظیم نشده است.');
        $auth = preg_match('/^[A-Za-z][A-Za-z0-9_-]*\s+\S/', $token) ? $token : 'Bearer '.$token;
        return Http::baseUrl('https://coreapi.daftareshoma.com/api/Customize')->acceptJson()
            ->withHeaders(['Authorization' => $auth])->withoutRedirecting()->connectTimeout(3)->timeout(9);
    }

    private function query(string $endpoint, array $parameters): array
    {
        try {
            $response = $this->provider()->post($endpoint, $parameters);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(15, 'ارتباط با دفترشما برقرار نشد.');
        }
        abort_unless($response->successful() && is_array($response->json()), 503, 'دریافت ضبط از دفترشما فعلاً ممکن نیست.');
        return $response->json();
    }

    /** Read only the original inbound call. Recording legs are not whole-call reports. */
    public function rootReport(PhoneCall $call): ?array
    {
        $ref = (string) $call->call_reference_id;
        if ($ref === '' || !$call->started_at || !$call->callee_extension || $call->direction !== 'incoming') {
            return null;
        }
        $report = $this->query('CustomerCallSearch', [
            'fromDate' => $call->started_at->copy()->subDay()->format('Y-m-d'),
            'toDate' => $call->started_at->copy()->addDay()->format('Y-m-d'),
            'extention' => $call->callee_extension,
            'directionType' => 'Incoming', 'recordName' => $ref, 'limit' => 80, 'pagination' => 1,
        ]);
        if (!is_array($report['data'] ?? null) || ($report['success'] ?? true) !== true
            || !is_int($report['totalCount'] ?? null) || !is_int($report['pageSize'] ?? null)
            || $report['totalCount'] < 1 || $report['totalCount'] > min(80, $report['pageSize'])) {
            return null;
        }
        $matches = $this->matchingRows($call, $report['data'], [$ref]);
        return count($matches) === 1 ? reset($matches) : null;
    }

    public function recordingId(PhoneCall $call): ?string
    {
        if (Str::isUuid($call->recording_id)) {
            return $call->recording_id;
        }
        if ($call->recording_checked_at?->gt(now()->subMinute())) {
            return null;
        }
        $filters = [
            'fromDate' => $call->started_at->copy()->subDay()->format('Y-m-d'),
            'toDate' => $call->ended_at->copy()->addDay()->format('Y-m-d'),
            'extention' => $call->callee_extension, // Spelling in the provider's API.
            'directionType' => 'Incoming', 'limit' => 80, 'pagination' => 1,
        ];
        $root = (string) $call->call_reference_id;
        $matches = $this->matches($call, $filters + ['recordName' => $root], [$root]);
        // A transfer can have a recording on a leg instead of the aggregate call.
        if (!$matches && $call->caller_number) {
            $legs = $call->events()->where('call_id', '!=', $root)->distinct()->limit(30)->pluck('call_id')->all();
            if ($legs) {
                $matches = $this->matches($call, $filters + ['from' => $call->caller_number], $legs);
            }
        }
        $recording = count($matches) === 1 ? $matches[0] : null;
        $values = ['recording_checked_at' => now()];
        if ($recording) {
            $values['recording_id'] = $recording;
        }
        PhoneCall::whereKey($call->getKey())->whereNull('recording_id')->update($values);
        return $recording;
    }

    public static function availability(PhoneCall $call): string
    {
        if (Str::isUuid($call->recording_id)) {
            return 'available';
        }
        $freshSince = $call->ended_at?->gt(now()->subDay()) ? now()->subMinutes(2) : now()->subDay();
        return $call->recording_checked_at?->gt($freshSince) ? 'unavailable' : 'unchecked';
    }

    /** Resolve one page of scoped history without delaying incoming-call polling. */
    public function refreshHistory(Collection $calls): void
    {
        $pending = $calls->filter(fn (PhoneCall $call) => $call->ended_at && self::availability($call) === 'unchecked');
        $pending->loadMissing('events:call_reference_id,call_id');
        foreach ($pending->groupBy('callee_extension') as $group) {
            $line = (string) $group->first()->callee_extension;
            $report = $this->query('CustomerCallSearch', [
                'fromDate' => $group->min('started_at')->copy()->subDay()->format('Y-m-d'),
                'toDate' => $group->max('ended_at')->copy()->addDay()->format('Y-m-d'),
                'extention' => $line, 'directionType' => 'Incoming', 'limit' => 200, 'pagination' => 1,
            ]);
            $rows = $report['data'] ?? null;
            abort_unless(is_array($rows), 503);
            // The provider counts calls before applying its line filter. A full
            // range fits on page one even when the filtered row count is smaller.
            $pageSize = min(200, (int) ($report['pageSize'] ?? count($rows)));
            if (!isset($report['totalCount']) || (int) $report['totalCount'] > $pageSize) {
                continue;
            }
            foreach ($group as $call) {
                $ids = $call->events->pluck('call_id')->push($call->call_reference_id)->unique()->all();
                $matched = $this->matchingRows($call, $rows, $ids);
                if (!$matched) continue;
                $root = array_filter($matched, fn ($row) => $row['recordName'] === $call->call_reference_id);
                $recordings = $this->ids($root) ?: $this->ids($matched);
                if (count($recordings) > 1) continue;
                $values = ['recording_checked_at' => now()];
                if ($recordings) $values['recording_id'] = $recordings[0];
                PhoneCall::whereKey($call->getKey())->whereNull('recording_id')->update($values);
            }
        }
    }

    private function matches(PhoneCall $call, array $filters, array $ids): array
    {
        $report = $this->query('CustomerCallSearch', $filters);
        abort_unless(is_array($report['data'] ?? null), 503);
        return $this->ids($this->matchingRows($call, $report['data'], $ids));
    }

    private function ids(array $rows): array
    {
        return array_values(array_unique(array_filter(array_column($rows, 'recordingId'), fn ($id) => Str::isUuid($id))));
    }

    private function matchingRows(PhoneCall $call, array $rows, array $ids): array
    {
        $line = IranianPhone::normalize((string) $call->callee_extension);
        $lines = [$line];
        if (strlen((string) $line) === 8) {
            $lines[] = '21'.$line; // Our Tehran lines omit 021 in incoming webhooks.
        }
        return array_filter($rows, fn ($row) => ($row['direction'] ?? null) === 'Incoming'
            && is_string($row['recordName'] ?? null) && in_array($row['recordName'], $ids, true)
            && in_array(IranianPhone::normalize((string) ($row['extension'] ?? '')), $lines, true));
    }

    private function fetchRecording(string $id, ?string $range): \Illuminate\Http\Client\Response
    {
        abort_if($range !== null && !preg_match('/\Abytes=(?:\d{1,15}-\d{0,15}|-\d{1,15})\z/', $range), 416);
        $record = $this->query('RecordUrlList?RecordingId='.rawurlencode($id), []);
        $url = $record['url'] ?? null;
        abort_unless(($record['success'] ?? false) === true && is_string($url)
            && preg_match('~\Ahttps://cdn\.daftareshoma\.com/[^\s\\\\]+\z~i', $url), 503);

        try {
            // The signed CDN URL is short-lived. Only the authenticated desk ever receives audio.
            $upstream = Http::withoutRedirecting()->connectTimeout(4)->timeout(60)
                ->withOptions(['stream' => true, 'read_timeout' => 12])
                ->withHeaders($range === null ? [] : ['Range' => $range])->get($url);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(15);
        }
        return $upstream;
    }

    /** Fetch an entire original recording only from the same verified CDN. */
    public function recordingBytes(string $id): array
    {
        $response = $this->fetchRecording($id,null);
        $stream = $response->toPsrResponse()->getBody();
        try {
            $length = (int)$response->header('Content-Length');
            abort_unless($response->status()===200 && $length>0 && $length<=12_000_000,422);
            $buf = '';
            while (strlen($buf)<$length && !$stream->eof()) {
                $block = $stream->read(min(65536,$length-strlen($buf)));
                if ($block==='') break;
                $buf .= $block;
            }
            abort_unless(strlen($buf)===$length,502);
            return [strtolower(trim(explode(';',$response->header('Content-Type'))[0])),$buf];
        } finally {
            $stream->close();
        }
    }

    public function audio(string $id, ?string $range): Response
    {
        $upstream = $this->fetchRecording($id,$range);
        if ($upstream->status() === 416) {
            return response('', 416);
        }
        $type = strtolower(trim(explode(';', $upstream->header('Content-Type'))[0]));
        abort_unless(in_array($upstream->status(), [200, 206], true)
            && in_array($type, ['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'audio/mp4'], true), 502);
        $stream = $upstream->toPsrResponse()->getBody();
        $headers = ['Content-Type' => $type, 'X-Content-Type-Options' => 'nosniff', 'X-Accel-Buffering' => 'no'];
        foreach (['Content-Length', 'Content-Range', 'Accept-Ranges'] as $header) {
            if ($upstream->header($header) !== '') {
                $headers[$header] = $upstream->header($header);
            }
        }
        return response()->stream(static function () use ($stream) {
            try {
                while (!$stream->eof() && !connection_aborted()) {
                    $chunk = $stream->read(65536);
                    if ($chunk === '') break;
                    echo $chunk;
                    flush();
                }
            } finally {
                $stream->close();
            }
        }, $upstream->status(), $headers);
    }
}
