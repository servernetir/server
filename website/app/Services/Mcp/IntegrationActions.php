<?php

namespace App\Services\Mcp;

use App\Models\Setting;
use App\Models\User;
use Laravel\Passport\Token;

/** Provider commands share the exact-command approval, encryption and replay ledger. */
final class IntegrationActions
{
    public const PROVIDERS = ['cloudflare', 'n8n'];

    public static function permitted(?User $user): bool
    {
        if (! AdminAccess::allowed($user) || ! $user->currentAccessToken() || ! $user->tokenCan(AdminAccess::EXECUTE)) {
            return false;
        }
        $client = Token::query()->whereKey($user->currentAccessToken()->id)->where('user_id', $user->id)
            ->where('revoked', false)->where('expires_at', '>', now())->value('client_id');
        if (! filled($client)) {
            return false;
        }
        // Separate, independently revocable owner/client bindings. No fallback by display name.
        $binding = hash('sha256', $user->id.'|'.$client);
        return hash_equals((string) Setting::get('mcp_admin_integrations_client'), $binding)
            || hash_equals((string) Setting::get('mcp_admin_araz_integrations_client', ''), $binding);
    }

    public static function parse(string $service, string $command): object
    {
        $op = json_decode($command, false, 32, JSON_THROW_ON_ERROR);
        abort_unless(is_object($op), 422);
        if ($service === 'n8n') {
            abort_unless(! array_diff(array_keys((array) $op), ['tool','arguments'])
                && is_string($op->tool ?? null) && preg_match('/\A[\w.-]{1,100}\z/', $op->tool)
                && (! property_exists($op, 'arguments') || is_object($op->arguments)), 422);
            return $op;
        }
        abort_unless($service === 'cloudflare' && ! array_diff(array_keys((array) $op), ['method','path','query','body'])
            && in_array($op->method ?? null, ['GET','PUT','PATCH','POST','DELETE'], true)
            && is_string($op->path ?? null) && strlen($op->path) <= 1024
            && preg_match('~\A/(?:accounts|zones|ips|user|memberships|radar|certificates)(?:/[a-zA-Z0-9._:@*-]+)*\z~', $op->path)
            && ! preg_match('~/(?:\.\.?|tokens|api_tokens|secrets|credentials|token|private_key)(?:/|$)~i', $op->path)
            && (! property_exists($op, 'query') || is_object($op->query)), 422);
        return $op;
    }

    public static function cloudflare(UpstreamMcp $mcp, object $op): array
    {
        // Encode the request as data. Never take a function, host or HTTP headers from a tool caller.
        $data = json_encode(json_encode($op, JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR);
        $reply = $mcp->call('execute', ['code' =>
            'async () => { const r = await cloudflare.request(JSON.parse('.$data.'));'
            .' return {success:r.success === true,result:r.result,info:r.result_info,errors:r.errors?.map(e=>e.code)}; }']);
        if (! is_array($reply) || ! is_bool($reply['success'] ?? null)) {
            throw new \RuntimeException('invalid_cloudflare_response');
        }
        return $reply;
    }

    public static function run(string $service, string $command, string $fingerprint): array
    {
        $op = self::parse($service, $command);
        $mcp = new UpstreamMcp($service, $fingerprint);
        $tools = $mcp->tools();
        $name = $service === 'cloudflare' ? 'execute' : $op->tool;
        if (! isset($tools[$name])) {
            return ['ok' => false, 'code' => 'tool_unavailable'];
        }
        if ($service === 'cloudflare') {
            $r = self::cloudflare($mcp, $op);
            if (! $r['success']) {
                return ['ok' => false, 'code' => 'cloudflare_rejected',
                    'errors' => array_values(array_filter((array) ($r['errors'] ?? []), 'is_int'))];
            }
            $data = ['result' => $r['result'] ?? null, 'page' => $r['info'] ?? null];
        } else {
            $data = $mcp->call($name, $op->arguments ?? []);
            if (is_array($data) && (($data['success'] ?? null) === false || isset($data['error']))) {
                return ['ok' => false, 'code' => 'n8n_rejected'];
            }
        }
        $safe = self::project($data);
        if (strlen(json_encode($safe, JSON_THROW_ON_ERROR)) > 15000) {
            return ['ok' => true, 'truncated' => true, 'code' => 'result_omitted_use_pagination'];
        }
        return ['ok' => true, 'data' => $safe];
    }

    private static function project(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 10) {
            return '[omitted]';
        }
        if (is_string($value)) {
            return SshGateway::redact($value);
        }
        if (! is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $key => $item) {
            if (preg_match('/password|passwd|secret|token|credential|authorization|cookie|headers|private.?key|api.?key|pinData|staticData|parameters|webhook|executionData|^binary$/i', (string) $key)
                || ($key === 'content' && in_array($value['type'] ?? '', ['TXT','CERT','OPENPGPKEY'], true))) {
                continue;
            }
            $out[$key] = self::project($item, $depth+1);
        }
        return $out;
    }
}
