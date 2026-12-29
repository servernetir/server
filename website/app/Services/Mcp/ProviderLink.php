<?php

namespace App\Services\Mcp;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** An owner-bound public client. Credentials never cross the ServerNet MCP connection. */
final class ProviderLink
{
    private const SERVERS = [
        'cloudflare' => ['https://mcp.cloudflare.com', ''],
        'n8n' => ['https://flow.servernet.cloud', '/mcp-oauth'],
    ];
    private string $key;
    private string $pending;
    private string $issuer;
    private string $base;
    private string $callback;

    public function __construct(private string $service)
    {
        if (! isset(self::SERVERS[$service])) {
            throw new RuntimeException('provider_unknown');
        }
        [$this->issuer, $prefix] = self::SERVERS[$service];
        $this->key = 'mcp_admin_'.$service.'_oauth';
        $this->pending = $this->key.'_handshake';
        $this->base = $this->issuer.$prefix;
        $this->callback = 'https://console.servernet.cloud/admin/mcp/'.$service.'/callback';
    }

    private function http()
    {
        return Http::connectTimeout(3)->timeout(8)->withoutRedirecting()->acceptJson()
            ->withOptions(\App\Services\FlowRoute::options($this->base));
    }

    private function owner(): int
    {
        $id = (int) Setting::get('mcp_admin_owner_user_id', '0');
        if ($id < 1) {
            throw new RuntimeException('owner_required');
        }
        return $id;
    }

    public function begin(Request $request): string
    {
        $scope = $this->service === 'n8n'
            ? ['scope' => 'tool:listWorkflows tool:getWorkflowDetails']
            : []; // Cloudflare lets the owner select account, zones and permissions in its own consent UI.
        $client = $this->http()->post($this->base.'/register', [
            'client_name' => 'ServerNet Console',
            'redirect_uris' => [$this->callback],
            'token_endpoint_auth_method' => 'none',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            ...$scope,
        ]);
        $id = $client->json('client_id');
        if (! $client->successful() || ! is_string($id) || ! preg_match('/\A[\w.:-]{1,200}\z/', $id)) {
            throw new RuntimeException('registration_failed');
        }
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(48));
        $request->session()->put($this->pending, [
            'owner' => $this->owner(), 'client_id' => $id, 'state' => $state,
            'verifier' => $verifier, 'expires' => time()+600,
        ]);
        return $this->base.'/authorize?'.http_build_query([
            'client_id' => $id, 'redirect_uri' => $this->callback, 'response_type' => 'code',
            ...$scope, 'state' => $state, 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function complete(Request $request): void
    {
        $pending = $request->session()->pull($this->pending);
        $state = $request->query('state');
        $code = $request->query('code');
        if (! is_array($pending) || $pending['owner'] !== $this->owner()
            || $pending['expires'] <= time() || ! is_string($state) || ! hash_equals($pending['state'], $state)
            || ! is_string($code) || $code === '' || strlen($code) > 4096 || $request->has('error')
            || ($request->has('iss') && $request->query('iss') !== $this->issuer)) {
            throw new RuntimeException('authorization_failed');
        }
        Cache::lock($this->key, 25)->block(3, fn () => $this->exchange([
            'grant_type' => 'authorization_code', 'client_id' => $pending['client_id'],
            'redirect_uri' => $this->callback, 'code' => $code, 'code_verifier' => $pending['verifier'],
        ]));
    }

    private function exchange(array $form): string
    {
        $response = $this->http()->asForm()->post($this->base.'/token', $form);
        $access = $response->json('access_token');
        $refresh = $response->json('refresh_token', $form['refresh_token'] ?? null);
        $ttl = filter_var($response->json('expires_in', 3600), FILTER_VALIDATE_INT);
        if (! $response->ok() || ! is_string($access) || ! preg_match('/\A[!-~]{1,8192}\z/', $access)
            || strtolower((string) $response->json('token_type', 'bearer')) !== 'bearer'
            || ($refresh !== null && (! is_string($refresh) || strlen($refresh) > 8192)) || $ttl < 30) {
            throw new RuntimeException('connection_required');
        }
        Setting::putSecret($this->key, json_encode([
            'owner' => $this->owner(), 'client_id' => $form['client_id'],
            'binding' => $form['grant_type'] === 'refresh_token' ? $this->binding() : bin2hex(random_bytes(16)),
            'access' => $access, 'refresh' => $refresh, 'expires' => time()+min($ttl, 31536000),
        ], JSON_THROW_ON_ERROR));
        return $access;
    }

    private function current(): ?array
    {
        // Read after acquiring the lock, bypassing the request memo for rotating refresh tokens.
        $cipher = Setting::query()->where('key', $this->key)->value('value');
        if (! filled($cipher)) {
            return null;
        }
        $data = json_decode(Crypt::decryptString($cipher), true, 6, JSON_THROW_ON_ERROR);
        return ($data['owner'] ?? null) === $this->owner() ? $data : null;
    }

    public function binding(): ?string
    {
        return $this->current()['binding'] ?? null;
    }

    public function linked(): bool
    {
        try {
            $data = $this->current();
            return $data && ($data['expires'] > time() || filled($data['refresh']));
        } catch (\Throwable) {
            return false;
        }
    }

    public function access(): string
    {
        return Cache::lock($this->key, 25)->block(4, function () {
            $data = $this->current();
            if ($data && $data['expires'] > time()+20) {
                return $data['access'];
            }
            if (! filled($data['refresh'] ?? null)) {
                throw new RuntimeException('connection_required');
            }
            return $this->exchange(['grant_type' => 'refresh_token', 'client_id' => $data['client_id'],
                'refresh_token' => $data['refresh']]);
        });
    }

    public function forget(Request $request): void
    {
        $request->session()->forget($this->pending);
        Cache::lock($this->key, 25)->block(4, fn () => Setting::putSecret($this->key, null));
    }
}
