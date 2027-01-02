<?php
/**
 * Second way into the SMS webhook of n8n, for a web host inside Iran.
 *
 * The site runs in Germany and n8n runs in Iran. When the international path to n8n fails after TLS,
 * the site can hand the same signed envelope to this file, which passes it on over the domestic path.
 *
 *   site (DE) --HTTPS--> this file (IR) --HTTPS--> flow.servernet.cloud webhook
 *
 * It is deliberately narrow:
 *   - both destinations are constants; nothing in a request can choose where it goes
 *   - it accepts one JSON field, `envelope`, of the known shape and size, and forwards nothing else
 *   - it holds no secret: n8n verifies the HMAC and the 180 second window exactly as before
 *   - it sends once, follows no redirect, and writes nothing to disk or to a log
 *
 * The envelope holds a mobile number and sometimes a login code, signed but not encrypted. Serve this
 * file only over HTTPS, on a host we administer, without a CDN and without request body logging.
 *
 * GET  -> n8n readiness, {"status":"ok"} or {"status":"unavailable"}
 * POST -> the webhook's own status and body
 */

declare(strict_types=1);

const FLOW_RELAY_READY = 'https://flow.servernet.cloud/healthz/readiness';
const FLOW_RELAY_WEBHOOK = 'https://flow.servernet.cloud/webhook/servernet-sms-relay';
const FLOW_RELAY_MAX_BODY = 8192;

/**
 * @param  callable(string, ?string, int): array{0: int, 1: string}  $send  url, JSON body or null, timeout in seconds
 * @return array{0: int, 1: string}
 */
function flowRelay(string $method, bool $https, string $raw, callable $send): array
{
    $answer = static fn (int $status, array $body): array => [$status, (string) json_encode($body)];

    if (! $https) {
        return $answer(400, ['status' => 'failed', 'reason' => 'https_required']);
    }
    if ($method === 'GET') {
        [$status, $body] = $send(FLOW_RELAY_READY, null, 3);
        $ready = $status === 200 && (json_decode($body, true)['status'] ?? null) === 'ok';

        return $answer($ready ? 200 : 503, ['status' => $ready ? 'ok' : 'unavailable']);
    }
    if ($method !== 'POST') {
        return $answer(405, ['status' => 'failed', 'reason' => 'method_not_allowed']);
    }

    $data = strlen($raw) <= FLOW_RELAY_MAX_BODY ? json_decode($raw, true) : null;
    if (! is_array($data) || array_keys($data) !== ['envelope'] || ! is_string($data['envelope'])
        || preg_match('/^SMS_RELAY_V1:[A-Za-z0-9_-]+\.[a-f0-9]{64}$/D', $data['envelope']) !== 1) {
        return $answer(400, ['status' => 'failed', 'reason' => 'invalid_envelope']);
    }

    [$status, $body] = $send(FLOW_RELAY_WEBHOOK, (string) json_encode($data), 11);

    // Status 0 means no answer. The message may still have been sent, so say only what is known.
    return $status === 0 ? $answer(504, ['status' => 'failed', 'reason' => 'no_answer']) : [$status, $body];
}

/** @return array{0: int, 1: string} */
function flowRelaySend(string $url, ?string $json, int $timeout): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
    ] + ($json === null ? [] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json]));
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    return $body === false ? [0, ''] : [$status, (string) $body];
}

if (! defined('FLOW_RELAY_TEST')) {
    [$status, $body] = flowRelay(
        (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
        ! in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['', 'off'], true),
        (string) file_get_contents('php://input', false, null, 0, FLOW_RELAY_MAX_BODY + 1),
        'flowRelaySend',
    );
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    echo $body;
}
