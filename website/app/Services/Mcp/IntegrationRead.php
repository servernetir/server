<?php

namespace App\Services\Mcp;

use App\Models\Setting;
use App\Services\Radar\Ledger;
use Illuminate\Support\Facades\Http;

final class IntegrationRead
{
    public function inventory(): array
    {
        $cf = (new ProviderLink('cloudflare'))->linked();
        $flow = (new ProviderLink('n8n'))->linked();
        return [
            ['id' => 'relay-de', 'configured' => RelayHop::config() !== null, 'transport' => 'ssh',
                'status' => 'observed HTTPS egress', 'diagnostic' => 'ssh_diagnostic'],
            ['id' => 'cloudflare', 'configured' => $cf || filled(Setting::getSecret('cloudflare_token')),
                'transport' => 'mcp', 'oauth' => $cf, 'command' => '{"method":"GET","path":"/zones","query":{"per_page":5}}',
                'format' => 'Cloudflare API object with method, path, optional query and body. No credentials.'],
            ['id' => 'n8n', 'configured' => $flow, 'transport' => 'mcp', 'oauth' => $flow,
                'command' => '{"tool":"search_workflows","arguments":{"limit":10}}',
                'format' => 'Use infrastructure_status n8n for tool names, n8n:<name> for inputs. Only enabled resources.'],
            ['id' => 'radar', 'configured' => is_file(storage_path('app/private/servernet-radar/snapshot.json')),
                'transport' => 'snapshot', 'read_only' => true],
        ];
    }

    public function status(string $id): array
    {
        try {
            return match ($id) {
                'relay-de' => $this->relay(),
                'radar' => $this->radar(),
                'cloudflare' => $this->cloudflare(),
                default => $this->n8n($id),
            };
        } catch (\Throwable $e) {
            $code = in_array($e->getMessage(), ['connection_required','provider_access_denied','provider_tool_error',
                'invalid_mcp_response','incompatible_protocol','invalid_catalog','response_too_large','unstructured_result'], true)
                ? $e->getMessage() : 'upstream_unavailable';
            return ['ok' => false, 'code' => $code];
        }
    }

    private function cloudflare(): array
    {
        $mcp = new UpstreamMcp('cloudflare');
        $tools = $mcp->tools();
        if (! isset($tools['execute'])) {
            return ['ok' => false, 'code' => 'execute_unavailable'];
        }
        $zone = Setting::get('cloudflare_zone_id');
        if (! is_string($zone) || ! preg_match('/\A[a-f0-9]{32}\z/', $zone)) {
            return ['ok' => false, 'code' => 'zone_required'];
        }
        $r = $mcp->call('execute', ['code' =>
            'async () => { const r = await cloudflare.request({method:"GET",path:"/zones/'.$zone.'/dns_records",query:{per_page:1}});'
            .' return {ok:r.success === true && Array.isArray(r.result),count:r.result_info?.total_count}; }']);
        $ok = ($r['ok'] ?? false) === true && is_int($r['count'] ?? null) && $r['count'] >= 0;
        return ['ok' => $ok, 'dns_records' => $ok ? $r['count'] : null, 'tools' => array_keys($tools),
            'connection' => (new ProviderLink('cloudflare'))->linked() ? 'oauth' : 'existing_zone_token'];
    }

    private function n8n(string $id): array
    {
        $r = Http::connectTimeout(3)->timeout(5)->withoutRedirecting()->acceptJson()
            ->withOptions(\App\Services\FlowRoute::options('https://flow.servernet.cloud/healthz/readiness'))
            ->get('https://flow.servernet.cloud/healthz/readiness');
        $ready = $r->ok() && $r->json('status') === 'ok';
        if (! (new ProviderLink('n8n'))->linked()) {
            return ['ok' => false, 'ready' => $ready, 'code' => 'oauth_required'];
        }
        $mcp = new UpstreamMcp('n8n');
        $tools = $mcp->tools();
        if ($id !== 'n8n') {
            $name = substr($id, 4);
            $schema = $tools[$name] ?? null;
            if (! is_array($schema)) {
                return ['ok' => false, 'code' => 'tool_unavailable'];
            }
            return ['ok' => true, 'tool' => $name, 'inputs' => array_keys((array) ($schema['properties'] ?? [])),
                'required' => array_values(array_filter((array) ($schema['required'] ?? []), 'is_string'))];
        }
        $result = ['ok' => $ready && count($tools) > 0, 'ready' => $ready, 'tools' => array_keys($tools)];
        if (isset($tools['search_workflows'])) {
            $data = $mcp->call('search_workflows', ['limit' => 100]);
            $rows = $data['data'] ?? $data['workflows'] ?? $data;
            if (! is_array($rows) || ! array_is_list($rows)) {
                return ['ok' => false, 'code' => 'invalid_workflow_list'] + $result;
            }
            $result['workflows_returned'] = count($rows);
            $result['total'] = is_int($data['count'] ?? null) ? $data['count'] : null;
        }
        return $result;
    }

    private function radar(): array
    {
        $data = Ledger::project(Ledger::read(Ledger::dir().'/snapshot.json'), time());
        $states = [];
        foreach ($data['rows'] as $row) {
            $id = $row['id'] ?? '';
            if (is_string($id) && preg_match('/\A[\w.-]{1,70}\z/', $id) && in_array($row['state'] ?? null, Ledger::STATES, true)) {
                $states[$id] = $data['stale'] ? 'unknown' : $row['state'];
            }
        }
        return ['ok' => ! $data['stale'] && $states !== [], 'at' => (int) $data['at'], 'states' => $states,
            'meaning' => 'Snapshot freshness only. Check each state separately.'];
    }

    public static function relayStatus(array $row, int $now): array
    {
        $at = $row['at'] ?? null;
        if (! is_int($at) || $at > $now+25 || $now-$at > 185) {
            return ['ok' => false, 'code' => 'observation_stale', 'state' => 'unknown'];
        }
        $state = static fn ($flag) => match ($flag) {1 => true, 0 => false, default => null};
        $up = $state($row['relay'] ?? null);
        $de = $state($row['exit_de'] ?? null);
        return ['ok' => $up === true && $de === true, 'https' => $up, 'exit_de' => $de, 'at' => $at,
            'latency_ms' => is_int($row['relay_ms'] ?? null) && $row['relay_ms'] >= 0 ? $row['relay_ms'] : null];
    }

    private function relay(): array
    {
        return self::relayStatus(Ledger::read(Ledger::dir().'/iran.json'), time());
    }
}
