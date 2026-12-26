<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\CdnZone;
use App\Models\CustomerApiToken;
use App\Models\Domain;
use App\Models\Service;
use App\Services\Ai\AiAdmission;
use App\Services\Cloud\CloudPower;
use App\Services\Cloud\HourlyGpuStart;
use App\Services\Cloud\ManagedN8nCatalog;
use App\Services\CustomerApi\Operations;
use App\Services\Dns\DnsConfig;
use App\Services\Studio\StudioAuthorization;
use App\Services\Studio\StudioHosting;
use App\Services\Studio\StudioPublisher;
use App\Services\Studio\StudioWork;
use App\Services\Studio\StudioWordPress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class StudioResourcesController extends Controller
{
    /** The only caller is the hosted Studio server. Neither a regular AI key nor the model can call this adapter. */
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(app(StudioAuthorization::class)->configured(), 404);
        if ($request->hasHeader('X-Studio-Worker')) {
            abort_unless($request->isJson() && !$request->bearerToken(),403);
            $result=app(\App\Services\Studio\StudioGuest::class)->exchange(
                $request->getContent(),(string)$request->header('X-Studio-Worker'));
            return response()->json($result,200,['Cache-Control'=>'private, no-store']);
        }
        $plain = (string) $request->bearerToken();
        $ts = (string) $request->header('X-Studio-Time');
        $nonce = (string) $request->header('X-Studio-Nonce');
        $raw = $request->getContent();
        abort_unless($request->isJson() && strlen($raw) < ($request->header('X-Studio-Archive')==='1'?5650000:400000)
            && preg_match('/\Asn_studio_[A-Za-z0-9_-]{43}\z/', $plain)
            && preg_match('/\A[0-9]{10}\z/', $ts) && abs(time() - (int) $ts) <= 90
            && preg_match('/\A[a-f0-9]{32}\z/', $nonce), 401);
        $signed = "studio-resources-v1\n".$ts."\n".$nonce."\n".hash('sha256', $plain)."\n".$raw;
        abort_unless(hash_equals(hash_hmac('sha256', $signed, (string) config('studio.client_secret')),
            (string) $request->header('X-Studio-Proof')), 401);
        $token = CustomerApiToken::findByPlain($plain);
        abort_unless($token && $token->expires_at && $token->name === 'ServerNet Studio', 401);
        $auth = AiAdmission::authorize($token, 'ai:studio:services', $request->ip());
        abort_unless($auth->ok && $auth->project->slug === 'servernet-studio', 403);
        $owner = $auth->customer->id;
        // Parse the exact signed bytes. Never merge query parameters, cookies or form overrides.
        $data = json_decode($raw, true, 12);
        abort_unless(is_array($data) && ($data['subject'] ?? null) === (string) $owner, 403);
        abort_unless(Cache::add('studio-resources:'.$nonce, true, 190), 409);
        $op = $data['op'] ?? '';
        $key = $data['key'] ?? '';
        abort_unless(($op==='wp_archive')===($request->header('X-Studio-Archive')==='1'),422);
        abort_unless(is_string($key) && (in_array($op, ['detail','power','read','write','build_check','build_publish','build_undo','dns_list','dns_apply','metrics','wp_apply','wp_archive','vps_read','vps_apply','laravel_read','laravel_apply'], true)
            ? preg_match('/\A(service|domain|dns)-[1-9][0-9]{0,17}\z/', $key)
            : $op === 'list' && $key === ''), 422);
        $result = $this->resolve($token, $data, $op, $key);
        return response()->json(['subject' => (string) $owner] + $result, 200, ['Cache-Control' => 'private, no-store']);
    }

    private function resolve(CustomerApiToken $token, array $data, string $op, string $key): array
    {
        $owner = $token->customer_id;
        [$type, $id] = $key === '' ? ['all', null] : explode('-', $key);
        $all = $type === 'all';
        $items = [];
        if ($all || $type === 'service') {
            $services = Service::where('customer_id', $owner)->whereIn('status', Service::PANEL_STATUSES)
                ->when(! $all, fn ($q) => $q->whereKey($id))
                ->with(['server', 'cloudInstance', 'cloudPlan'])->latest('id');
            foreach ($services->lazy(100) as $service) {
                if ($service->isInternalInfrastructure() || ($service->cloudInstance && is_array($token->cloud_service_ids)
                    && ! in_array((int) $service->id, array_map('intval', $token->cloud_service_ids), true))) {
                    continue;
                }
                $card = $this->card($service, ! $all);
                if (! $all && $op !== 'detail') {
                    abort_unless($service->status === 'active' && ($data['revision'] ?? null) === $card['revision'], 409);
                    if ($op === 'power') {
                        $action = $data['action'] ?? '';
                        $operation = $data['operation'] ?? '';
                        abort_unless(in_array($action, $card['actions'], true) && is_string($operation)
                            && preg_match('/\A[a-f0-9]{32}\z/', $operation), 409);
                        $reply = app(Operations::class)->execute($token, $service, 'studio-'.$operation, $action,
                            fn ($oid) => app(CloudPower::class)->execute($service, $action, $oid));
                        abort_unless($reply->isSuccessful() && ($reply->getData(true)['ok'] ?? false),
                            in_array($reply->status(), [404, 409, 422, 429], true) ? $reply->status() : 503);
                        return ['accepted' => true];
                    }
                    if (in_array($op,['vps_read','vps_apply'],true) && $card['kind'] === 'vps') {
                        return app(StudioWork::class)->cloud($service,$data);
                    }
                    if ($op === 'metrics' && $card['kind'] === 'vps') {
                        return app(StudioWork::class)->metrics($service);
                    }
                    abort_unless($card['website'], 404);
                    // Never execute customer jobs under this application's own hosting identity.
                    abort_if(strtolower((string)$service->username) === strtolower(basename(dirname(base_path())))
                        || in_array(strtolower((string)$service->domain), ['servernet.cloud','studio.servernet.cloud','console.servernet.cloud'], true), 403);
                    if ($op==='laravel_read' || $op==='laravel_apply') {
                        return app(\App\Services\Studio\StudioLaravel::class)->execute($service,$data);
                    }
                    if ($op === 'wp_apply' || $op==='wp_archive') {
                        return app(StudioWordPress::class)->execute($service, $data);
                    }
                    if (str_starts_with($op, 'build_')) {
                        return app(StudioPublisher::class)->handle($service, $op, $data);
                    }
                    return app(StudioHosting::class)->document($service, $op, $data);
                }
                $items[] = $card;
            }
        }
        if ($all || $type === 'domain') {
            abort_unless($op === 'list' || $op === 'detail', 404);
            $domains = Domain::where('customer_id', $owner)->whereNotIn('status', ['cancelled', 'transferred_away'])
                ->when(! $all, fn ($q) => $q->whereKey($id))->orderBy('expires_at')->orderBy('id');
            foreach ($domains->lazy(100) as $d) {
                $items[] = ['key' => 'domain-'.$d->id, 'kind' => 'domain', 'name' => $d->domain, 'status' => $d->status,
                    'due' => $d->expires_at?->toDateString(), 'renew' => (bool) $d->auto_renew, 'locked' => (bool) $d->is_locked]
                    + ($all ? [] : ['nameservers' => array_values(array_filter(array_slice((array) $d->name_servers, 0, 12),
                        fn ($v) => is_string($v) && preg_match('/\A[a-z0-9.-]{1,253}\z/i', $v)))]);
            }
        }
        if (($all || $type === 'dns') && Schema::hasTable('cdn_zones') && Schema::hasTable('dns_ownership_claims') && DnsConfig::enabled()) {
            if (!$all && in_array($op,['dns_list','dns_apply'],true)) {
                return app(StudioWork::class)->dns($owner, (int)$id, $data);
            }
            abort_unless($op === 'list' || $op === 'detail', 404);
            $zones = CdnZone::forCustomer($owner)->where('mode', 'ns')->when(! $all, fn ($q) => $q->whereKey($id))
                ->withCount('records')->latest('id');
            foreach ($zones->lazy(100) as $zone) {
                $items[] = ['key' => 'dns-'.$zone->id, 'kind' => 'dns', 'name' => $zone->domain, 'status' => $zone->status,
                    'count' => $zone->records_count, 'delegation' => $zone->delegation_state]
                    + ($all ? [] : ['types' => $zone->records()->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type')]);
            }
        }
        abort_unless($all || count($items) === 1, 404);
        return $all ? ['items' => $items] : ['item' => $items[0]];
    }

    private function card(Service $s, bool $detail): array
    {
        $i = $s->cloudInstance;
        $managed = ManagedN8nCatalog::handles($s);
        $kind = $managed ? 'n8n' : ($i ? ($i->isGpuApp() ? 'gpu' : 'vps') : $s->kind());
        $card = ['key' => 'service-'.$s->id, 'name' => mb_substr((string) $s->name, 0, 130),
            'kind' => $kind, 'status' => $s->status, 'due' => $s->next_due_at?->toDateString(),
            'domain' => $kind === 'hosting' ? $s->domain : null, 'panel' => $kind === 'hosting' ? $s->server?->type : null,
            'website' => $kind === 'hosting' && StudioHosting::eligible($s),
            'cycle' => $s->isHourly() ? 'hourly' : ($s->hasUnverifiedBillingTerms() ? null : $s->cycle),
            'power' => $i?->status, 'observed' => $i?->synced_at?->toIso8601String()];
        if (! $detail) {
            return $card;
        }
        $actions = $i && $s->isCloud() && ! $managed && filled($i->provider_ref) && $s->status === 'active'
            ? app(CloudPower::class)->actions($i) : [];
        if ($s->hourlyBillingHeld()) {
            $actions = array_values(array_intersect($actions, ['off']));
        }
        $card['actions'] = $actions;
        if ($kind === 'vps') {
            $card['commands']=\App\Services\Studio\StudioGuest::commands($s);
        }
        if ($kind === 'vps' && $s->cloudPlan) {
            $card['address'] = $s->status === 'active' ? $i->address() : null;
            $card['capacity'] = $s->cloudPlan->only(['vcpu','ram_mb','disk_gb']);
        }
        if ($i) {
            $card['off_billing'] = $s->isHourly() && $s->cloudPlan?->is_interruptible ? 'paused' : 'continues';
            $card['restart_irt'] = HourlyGpuStart::pending($s);
            $card['hourly_irt'] = $s->isHourly() ? (int) $s->hourly_rate_irt : null;
        }
        $identity = [$s->customer_id, $s->id, $s->server_id, $s->username, $s->domain, $i?->id, $i?->provider,
            $i?->provider_ref, $s->status, $s->name, $s->provision_status, $actions, $s->hourly_rate_irt, $card['restart_irt'] ?? 0,
            $card['off_billing'] ?? null, $i?->status];
        $card['revision'] = hash_hmac('sha256', json_encode($identity, JSON_THROW_ON_ERROR), (string) config('studio.client_secret'));
        return $card;
    }
}
