<?php

namespace App\Services\Mcp;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Short-lived Streamable HTTP sessions with fixed TLS origins. Never follow a provider redirect with credentials. */
final class UpstreamMcp
{
    private const ENDPOINTS = [
        'cloudflare' => 'https://mcp.cloudflare.com/mcp',
        'n8n' => 'https://flow.servernet.cloud/mcp-server/http',
    ];
    private string $session = '';
    private string $version = '2025-06-18';
    private int $id = 0;
    private string $access;

    public function __construct(private string $service, ?string $expected = null)
    {
        $link = new ProviderLink($service);
        $binding = $link->binding();
        if ($binding !== null) {
            $this->access = $link->access();
            if ($binding !== $link->binding()) {
                throw new RuntimeException('link_changed');
            }
        } elseif ($service === 'cloudflare') {
            $this->access = (string) Setting::getSecret('cloudflare_token');
            $binding = hash('sha256', $this->access);
        } else {
            throw new RuntimeException('connection_required');
        }
        if ($this->access === '' || ($expected !== null && ! hash_equals($expected, self::hash($service, $binding)))) {
            throw new RuntimeException('connection_required');
        }
    }

    private static function hash(string $service, string $binding): string
    {
        return hash('sha256', self::ENDPOINTS[$service].'|'.$binding.'|'.Setting::get('mcp_admin_owner_user_id'));
    }

    public static function fingerprint(string $service): string
    {
        $binding = (new ProviderLink($service))->binding();
        if ($binding === null && $service === 'cloudflare' && filled($credential = Setting::getSecret('cloudflare_token'))) {
            $binding = hash('sha256', $credential);
        }
        abort_unless(is_string($binding) && $binding !== '', 422);
        return self::hash($service, $binding);
    }

    private function send(string $method, array $params = [], bool $notify = false): array
    {
        $headers = ['MCP-Protocol-Version' => $this->version];
        if ($this->session !== '') {
            $headers['Mcp-Session-Id'] = $this->session;
        }
        $payload = ['jsonrpc' => '2.0', 'method' => $method, 'params' => (object) $params];
        if (! $notify) {
            $payload['id'] = ++$this->id;
        }
        $r = Http::connectTimeout(3)->timeout($method === 'tools/call' ? 15 : 6)
            ->withoutRedirecting()->withToken($this->access)->withHeaders($headers)
            ->withOptions(\App\Services\FlowRoute::options(self::ENDPOINTS[$this->service]))
            ->accept('application/json, text/event-stream')
            ->withOptions(['verify' => true, 'progress' => static function ($total, $received) {
                if (max($total, $received) > 2097152) {
                    throw new RuntimeException('response_too_large');
                }
            }])->post(self::ENDPOINTS[$this->service], $payload);
        if (! $r->successful()) {
            throw new RuntimeException(in_array($r->status(), [401,403], true) ? 'provider_access_denied' : 'upstream_unavailable');
        }
        if ($notify) {
            return [];
        }
        if ($method === 'initialize') {
            $this->session = (string) $r->header('Mcp-Session-Id');
            if ($this->session !== '' && ! preg_match('/\A[!-~]{1,512}\z/', $this->session)) {
                throw new RuntimeException('invalid_session');
            }
        }
        $body = $r->body();
        if (strlen($body) > 2097152) {
            throw new RuntimeException('response_too_large');
        }
        $json = null;
        if (str_starts_with(strtolower($r->header('Content-Type') ?? ''), 'text/event-stream')) {
            foreach (preg_split('/\r?\n\r?\n/', $body) as $event) {
                preg_match_all('/^data: ?(.*)$/m', $event, $lines);
                $part = json_decode(implode("\n", $lines[1]), true, 64);
                if (($part['id'] ?? null) === $this->id) {
                    $json = $part;
                    break;
                }
            }
        } else {
            $json = json_decode($body, true, 64);
        }
        if (($json['jsonrpc'] ?? null) !== '2.0' || ($json['id'] ?? null) !== $this->id
            || isset($json['error']) || ! is_array($json['result'] ?? null)) {
            throw new RuntimeException('invalid_mcp_response');
        }
        if (($json['result']['isError'] ?? false) !== false) {
            throw new RuntimeException('provider_tool_error');
        }
        return $json['result'];
    }

    public function tools(): array
    {
        $result = $this->send('initialize', ['protocolVersion' => $this->version, 'capabilities' => (object) [],
            'clientInfo' => ['name' => 'ServerNet Console', 'version' => '1.0']]);
        $version = $result['protocolVersion'] ?? '';
        if (! in_array($version, ['2025-03-26','2025-06-18','2025-11-25'], true) || ! isset($result['capabilities']['tools'])) {
            throw new RuntimeException('incompatible_protocol');
        }
        $this->version = $version;
        $this->send('notifications/initialized', [], true);
        $tools = [];
        $cursor = null;
        for ($i = 0; $i < 6; $i++) {
            $catalog = $this->send('tools/list', $cursor ? ['cursor' => $cursor] : []);
            if (! is_array($catalog['tools'] ?? null) || ! array_is_list($catalog['tools'])) {
                throw new RuntimeException('invalid_catalog');
            }
            foreach ($catalog['tools'] as $entry) {
                $name = $entry['name'] ?? null;
                if (is_string($name) && preg_match('/\A[a-zA-Z0-9_.-]{1,100}\z/', $name)) {
                    $tools[$name] = $entry['inputSchema'] ?? [];
                }
            }
            $cursor = $catalog['nextCursor'] ?? null;
            if (! is_string($cursor) || $cursor === '') {
                return $tools;
            }
        }
        throw new RuntimeException('incomplete_catalog');
    }

    public function call(string $tool, array|object $arguments): mixed
    {
        $result = $this->send('tools/call', ['name' => $tool, 'arguments' => (object) $arguments]);
        if (isset($result['structuredContent']) && is_array($result['structuredContent'])) {
            return $result['structuredContent'];
        }
        $text = $result['content'][0]['text'] ?? null;
        if (! is_string($text)) {
            throw new RuntimeException('missing_provider_result');
        }
        $data = json_decode($text, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('unstructured_result');
        }
        return $data;
    }
}
