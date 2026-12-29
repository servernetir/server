<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\CloudImage;
use App\Models\CloudInstance;
use App\Models\CloudProviderOperation as Operation;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Customer\CloudPublicLabel;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\ArvanTrafficCreditGuard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One durable operation per existing VM. POST is sent exactly once per claim.
 * After a timeout, process death or unexpected response, only GET is allowed.
 * Never re-provision, change a plan, or use a different VM to recover a failure.
 */
final class ArvanReinstall
{
    private const BUSY = ['submitting', 'pending', 'uncertain', 'review'];
    private const ACTION = 'server_maintenance';
    private const LINUX = ['ubuntu', 'debian', 'centos', 'centos-stream', 'rocky', 'rocky-linux',
        'almalinux', 'alma-linux', 'fedora', 'alpine', 'arch', 'arch-linux', 'opensuse',
        'opensuse-leap', 'opensuse-tumbleweed', 'rhel', 'red-hat-enterprise-linux', 'oracle-linux', 'linux'];

    public function __construct(private ArvanClient $client, private CloudOperations $ops, private ArvanConsoleBroker $broker) {}

    private static function key(CloudInstance $vm): string
    {
        return hash('sha256', 'vm-maintenance-v1:'.$vm->id.':'.$vm->provider_ref);
    }

    private static function current(CloudInstance $vm, bool $lock = false): ?Operation
    {
        $q = Operation::where('provider', 'arvan')->where('action', self::ACTION)
            ->where('operation_key', self::key($vm));
        return ($lock ? $q->lockForUpdate() : $q)->first();
    }

    public static function inRescue(CloudInstance $vm): bool
    {
        return $vm->provider === 'arvan' && (bool) (self::current($vm)?->payload['rescue'] ?? false);
    }

    public static function busy(CloudInstance $vm): bool
    {
        return $vm->provider === 'arvan' && in_array(self::current($vm)?->state, self::BUSY, true);
    }

    /** Invalidate grants issued before a maintenance request, including a same-OS reinstall. */
    public static function consoleGeneration(CloudInstance $vm): ?string
    {
        $op = self::current($vm);
        if ($op && in_array($op->state, ['pending', 'submitting', 'uncertain'], true)) { return null; }
        return $op?->task_ref ?? 'initial';
    }

    public static function state(CloudInstance $vm): ?string
    {
        if ($vm->provider !== 'arvan') { return null; }
        $op = self::current($vm);
        if (! $op) { return null; }
        if ($op->state === 'review') { return 'review'; }
        if (in_array($op->state, self::BUSY, true)) { return 'pending'; }
        if ($op->state === 'access' && ! $vm->hasPassword()) { return 'access'; }
        return $op->state === 'rejected' ? null : 'done';
    }

    private function eligible(Service $s, CloudInstance $vm): bool
    {
        return $vm->provider === 'arvan' && $s->status === 'active' && $s->provision_status === 'done'
            && ! $s->hourlyBillingHeld() && ! $s->isDead() && (int) $vm->service_id === (int) $s->id
            && $vm->isDelivered() && $s->cloudPlan?->provider === 'arvan'
            && ! ManagedN8nCatalog::handles($s) && ! ManagedCommunityCatalog::handles($s)
            && preg_match('/\Air-[a-z0-9]+-[a-z0-9]+:[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/i', (string) $vm->provider_ref)
            && $this->client->isConfigured();
    }

    private static function token(Service $s, CloudInstance $vm, ?Operation $op, int $slot): string
    {
        $binding = [$s->id, $s->customer_id, self::key($vm), $vm->image_key, $vm->ipv4, $vm->specs,
            $s->cloud_plan_id, $s->cloud_ssh_key_id, $op?->task_ref, $slot];
        return hash_hmac('sha256', json_encode($binding, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private static function validToken(string $token, Service $s, CloudInstance $vm, ?Operation $op): bool
    {
        $slot = intdiv(now()->timestamp, 900);
        return hash_equals(self::token($s, $vm, $op, $slot), $token)
            || hash_equals(self::token($s, $vm, $op, $slot - 1), $token);
    }

    private function canEnter(Service $s): bool
    {
        $path = $this->broker->configuredSocketPath();
        $region = explode(':', (string) $s->cloudInstance?->provider_ref, 2)[0];
        return $this->broker->enabledFor($s) && $path && str_starts_with($path, '/'.$region.'/')
            && $this->broker->eligible($s);
    }

    /** Language policy is for new self-service actions. Existing access and observation continue independently. */
    private function ownerCanMaintain(Service $s): bool
    {
        return auth('customer')->id() === $s->customer_id && $s->customer?->isActive()
            && PersianCloudSales::allows($s->customer) && ! session()->has('impersonator_id')
            && ! $s->pendingManualAction()
            && ! (Schema::hasTable('iran_disk_orders') && DB::table('iran_disk_orders')->where('service_id', $s->id)
                ->whereIn('state', ['queued', 'creating', 'attaching', 'refunded_review'])->exists());
    }

    public static function linux(CloudInstance $vm): bool
    {
        $families = CloudImage::where('provider', 'arvan')->where('key', $vm->image_key)
            ->pluck('family')->unique();
        return $families->count() === 1 && in_array($families->first(), self::LINUX, true);
    }

    /** Local eligibility must hold, then exactly one matching, current AZ distribution is required. */
    private function targets(Service $s, CloudInstance $vm, ?string $selected = null): array
    {
        $plan = clone $s->cloudPlan;
        [$region] = explode(':', $vm->provider_ref, 2);
        // Live capability check returned a definitive regional denial. Do not offer
        // a destructive operation here or accept a forged/stale selection.
        if ($region === 'ir-tbz-sh1') { return []; }
        $plan->provider_location = $region;
        foreach (['vcpu', 'ram_mb', 'disk_gb', 'boot_disk_gb', 'arch'] as $field) {
            if (isset($vm->specs[$field])) { $plan->setAttribute($field, $vm->specs[$field]); }
        }
        $local = CloudImage::usable()->where('provider', 'arvan')->whereIn('kind', ['os', 'app'])
            ->when($selected !== null, fn ($q) => $q->where('key', $selected))->get();
        $available = [];
        foreach ($local->groupBy('kind') as $kind => $rows) {
            $candidates = collect($this->client->reinstallImages($vm->provider_ref, $kind, $selected !== null))->groupBy('key');
            foreach ($rows as $img) {
                if (CloudPublicLabel::safe($img->label, '') !== $img->label
                    || CloudPublicLabel::safe($img->key, '') !== $img->key || $img->label === $img->provider_ref
                    || CloudImage::compatibleRefFor($plan, $img->key, collect([$img])) === null) { continue; }
                $matches = $candidates->get($img->key);
                if (! $matches || $matches->count() !== 1) { continue; }
                $row = $matches->first();
                if ($row['family'] !== $img->family || strcasecmp(trim($row['label']), trim($img->label)) !== 0
                    || $row['min_ram_mb'] > (int) $plan->ram_mb
                    || $row['min_disk_gb'] > (int) ($plan->boot_disk_gb ?? $plan->disk_gb)) {
                    continue;
                }
                $id = $row['provider_ref'];
                if ($kind === 'app') {
                    if ($id !== $img->provider_ref) { continue; }
                    $id = ArvanApplicationImages::imageId($region, $id);
                } elseif ($img->family === 'windows') {
                    $regional = clone $img;
                    $regional->provider_ref = $id;
                    if (! CloudImage::providerAccessIsAutomated('arvan', $regional) || ! $this->canEnter($s)) { continue; }
                } elseif (! in_array($img->family, self::LINUX, true)) {
                    continue;
                }
                if ($id) { $available[$img->key] = ['id' => $id, 'windows' => $img->family === 'windows']; }
            }
        }
        return $available;
    }

    /** Only public catalogue keys and an opaque short-lived confirmation reach Blade. */
    public function panel(Service $s, CloudInstance $vm): array
    {
        $op = self::current($vm);
        $inRescue = (bool) ($op?->payload['rescue'] ?? false);
        $ready = $this->eligible($s, $vm) && ! in_array($op?->state, self::BUSY, true)
            && ! ArvanTrafficCreditGuard::active($s);
        $allowed = $ready && $this->ownerCanMaintain($s);
        return [
            'reinstallToken' => $allowed ? self::token($s, $vm, $op, intdiv(now()->timestamp, 900)) : null,
            'reinstallState' => self::state($vm),
            'inRescue' => $inRescue,
            'canReset' => $ready && ! $inRescue && ! $s->cloud_ssh_key_id && self::linux($vm),
            'canRescue' => $allowed && ($inRescue || ($vm->status === 'running' && $this->canEnter($s))),
            'keys' => $allowed && ! $inRescue && ! $s->cloud_ssh_key_id ? array_keys($this->targets($s, $vm)) : [],
        ];
    }

    /** All mutable state is re-read under the same lock order as billing. No network I/O in a transaction. */
    private function locked(Service $s, CloudInstance $vm, callable $work): mixed
    {
        return DB::transaction(function () use ($s, $vm, $work) {
            $owner = Customer::lockForUpdate()->find($s->customer_id);
            $current = Service::lockForUpdate()->find($s->id);
            $rows = CloudInstance::where('service_id', $s->id)->lockForUpdate()->limit(2)->get();
            $instance = $rows->first();
            if (! $owner || ! $current || $current->customer_id !== $s->customer_id
                || $rows->count() !== 1 || $instance->id !== $vm->id || $instance->provider !== 'arvan'
                || $instance->provider_ref !== $vm->provider_ref
                || CloudInstance::where('provider', 'arvan')->where('provider_ref', $vm->provider_ref)
                    ->lockForUpdate()->limit(2)->get(['id'])->count() !== 1) {
                return false;
            }
            return $work($current, $instance, self::current($instance, true));
        }, 3);
    }

    public function request(Service $s, CloudInstance $vm, string $token, string $mode, ?string $image = null): string
    {
        if (! in_array($mode, ['rebuild', 'enter', 'exit'], true) || ! $this->ownerCanMaintain($s)) { return 'invalid'; }
        $lock = Cache::lock('cloud-power:'.$s->id, 300);
        if (! $lock->get()) { return 'busy'; }
        try {
            $op = self::current($vm);
            if (! self::validToken($token, $s, $vm, $op) || ! $this->eligible($s, $vm)
                || in_array($op?->state, self::BUSY, true) || ArvanTrafficCreditGuard::active($s)) {
                return 'invalid';
            }
            $target = null;
            if ($mode === 'rebuild') {
                if (! $image || $s->cloud_ssh_key_id || ! $this->ops->rebuildImageRef($s, $image)) { return 'invalid'; }
                $target = $this->targets($s, $vm, $image)[$image] ?? null;
                if (! $target) { return 'image'; }
            } elseif ($mode === 'enter' && ! $this->canEnter($s)) { return 'invalid'; }

            $live = $this->client->serverStatus($vm->provider_ref);
            if (! $this->verified($live, $vm) || ($live['task_busy'] ?? false) || ($live['task_failed'] ?? false)
                || ($mode === 'rebuild' && ($live['has_key'] ?? false))
                || ($live['in_rescue'] ?? false) !== ($mode === 'exit')
                || ! ($live['status'] === 'running' || ($mode === 'rebuild' && ($live['confirmed_power_off'] ?? false)))) {
                return 'invalid';
            }

            $generation = bin2hex(random_bytes(24));
            $claimed = $this->locked($s, $vm, function ($current, $instance, $record) use ($token, $mode, $image, $target, $live, $generation) {
                if (! $this->eligible($current, $instance) || ! $this->ownerCanMaintain($current)
                    || ! $this->verified($live, $instance) || in_array($record?->state, self::BUSY, true)
                    || ! self::validToken($token, $current, $instance, $record) || ArvanTrafficCreditGuard::active($current)
                    || ($mode === 'rebuild' && ($current->cloud_ssh_key_id || ! $this->ops->rebuildImageRef($current, $image)))
                    || ($mode === 'enter' && ! $this->canEnter($current))
                    || (Schema::hasTable('customer_api_operations') && DB::table('customer_api_operations')
                        ->where('service_id', $current->id)->whereIn('state', ['processing', 'uncertain'])->exists())) {
                    return false;
                }
                $record ??= new Operation(['provider' => 'arvan', 'action' => self::ACTION, 'operation_key' => self::key($instance)]);
                $record->fill(['resource_ref' => $instance->provider_ref, 'task_ref' => $generation, 'state' => 'submitting',
                    'payload' => ['sid' => $current->id, 'owner' => $current->customer_id, 'vm' => $instance->id,
                        'mode' => $mode, 'key' => $image, 'image' => $target['id'] ?? null, 'windows' => $target['windows'] ?? false,
                        'previous' => $live['image_id'] ?? null, 'start' => now()->timestamp,
                        'rescue' => $live['in_rescue'] ?? false, 'access' => $record->state === 'access']]);
                $record->save();
                return true;
            });
            if (! $claimed) { return 'invalid'; }

            Cache::forget('cloud-st:'.$vm->id);
            $result = $mode === 'rebuild'
                ? $this->client->rebuild($vm->provider_ref, $target['id'])
                : $this->client->rescueMode($vm->provider_ref, $mode === 'enter');
            $saved = $this->locked($s, $vm, function ($current, $instance, $record) use ($generation, $result, $mode) {
                if (! $record || $record->task_ref !== $generation || $record->state !== 'submitting') { return false; }
                if (! $result['ok'] && ! ($result['uncertain'] ?? false)) {
                    $record->update(['state' => ($record->payload['access'] ?? false) ? 'access' : 'rejected']);
                    return 'invalid';
                }
                $payload = $record->payload;
                if ($mode === 'rebuild') {
                    $payload['transition'] = (bool) ($result['transition_seen'] ?? false);
                    $password = $result['root_password'] ?? null;
                    $payload['credential'] = $password !== $instance->password() ? $password : null;
                    $this->retire($current, $instance);
                }
                $record->update(['state' => $result['ok'] ? 'pending' : 'uncertain', 'payload' => $payload]);
                return 'pending';
            });
            return $saved ?: 'pending';
        } catch (\Throwable) {
            // A committed claim is retained, even if persisting the provider receipt failed.
            return self::busy($vm) ? 'pending' : 'invalid';
        } finally {
            Cache::forget('cloud-st:'.$vm->id);
            $lock->release();
        }
    }

    /** Never display a pre-reset password if a credential rotation might have gone through. */
    public function resetPassword(Service $s, CloudInstance $vm): string
    {
        if (auth('customer')->id() !== $s->customer_id || session()->has('impersonator_id')) { return 'invalid'; }
        $lock = Cache::lock('cloud-power:'.$s->id, 180);
        if (! $lock->get()) { return 'invalid'; }
        try {
            if (! $this->eligible($s, $vm) || self::busy($vm) || self::inRescue($vm) || $s->cloud_ssh_key_id || ! self::linux($vm)
                || ArvanTrafficCreditGuard::active($s)) { return 'invalid'; }
            $live = $this->client->serverStatus($vm->provider_ref);
            if (! $this->verified($live, $vm) || $live['status'] !== 'running' || $live['in_rescue']
                || $live['has_key'] || $live['task_busy'] || $live['task_failed']) { return 'invalid'; }
            $claim = bin2hex(random_bytes(24));
            $saved = $this->locked($s, $vm, function ($current, $instance, $record) use ($claim, $live) {
                if (! $this->eligible($current, $instance) || ! $this->verified($live, $instance) || $current->cloud_ssh_key_id
                    || ! $current->customer?->isActive() || in_array($record?->state, self::BUSY, true)
                    || ! self::linux($instance) || ArvanTrafficCreditGuard::active($current)) { return false; }
                $record ??= new Operation(['provider' => 'arvan', 'action' => self::ACTION, 'operation_key' => self::key($instance)]);
                $record->fill(['resource_ref' => $instance->provider_ref, 'task_ref' => $claim, 'state' => 'submitting',
                    'payload' => ['sid' => $current->id, 'owner' => $current->customer_id, 'vm' => $instance->id,
                        'mode' => 'password', 'start' => now()->timestamp, 'rescue' => false, 'access' => true]])->save();
                return true;
            });
            if (! $saved) { return 'invalid'; }
            $result = $this->client->resetPassword($vm->provider_ref);
            return $this->locked($s, $vm, function ($current, $instance, $record) use ($claim, $result) {
                if (! $record || $record->task_ref !== $claim || $record->state !== 'submitting') { return false; }
                if (! $result['ok'] && ! ($result['uncertain'] ?? false)) {
                    $record->update(['state' => $instance->hasPassword() ? 'rejected' : 'access']);
                    return 'invalid';
                }
                $password = $result['root_password'] ?? null;
                if ($password === $instance->password()) { $password = null; }
                $instance->setPassword($password);
                $instance->save();
                $current->forceFill(['password' => $password])->save();
                $state = $instance->hasPassword() ? 'done' : 'access';
                $record->update(['state' => $state]);
                return $state;
            }) ?: 'invalid';
        } catch (\Throwable) {
            return 'invalid';
        } finally {
            $lock->release();
        }
    }

    private function verified(array $live, CloudInstance $vm): bool
    {
        return ($live['ok'] ?? false) && ($live['provider_ref'] ?? null) === $vm->provider_ref
            && filled($vm->ipv4) && ($live['ipv4'] ?? null) === $vm->ipv4;
    }

    /** Credentials and observations from a previous disk generation cannot verify this installation. */
    private function retire(Service $s, CloudInstance $vm): void
    {
        $enrollment = json_decode((string) DB::table('settings')
            ->where('key', ArvanObservationRegistry::ENROLLMENT.$s->id)->lockForUpdate()->value('value'), true);
        $old = $enrollment['identity']['enrollment_id'] ?? null;
        $vm->setPassword(null);
        $vm->meta = [...(array) $vm->meta, 'guest_bootstrap' => [
            'version' => 1, 'state' => 'review_required', 'reason' => 'reinstall', 'billing' => 'not_performed',
            'old_enrollment_sha256' => is_string($old) ? hash('sha256', $old) : null,
            'central_enrollment' => 'unverified', 'execution' => 'unknown', 'requested_at' => now()->timestamp,
        ]];
        $vm->save();
        $s->forceFill(['password' => null])->save();
        $observer = Operation::where('provider', 'arvan')->where('action', 'interface_sample')
            ->where('operation_key', hash('sha256', 'arvan-interface-v1:'.$vm->id))
            ->where(fn ($q) => $q->whereNull('resource_ref')->orWhere('resource_ref', $vm->provider_ref))
            ->lockForUpdate()->first();
        if ($observer) {
            $evidence = $observer->payload;
            unset($evidence['secret']);
            $observer->update(['state' => 'retired', 'payload' => $evidence]);
        }
    }

    /** Reconciliation is read-only at the provider, including unknown submissions. */
    public function reconcilePending(int $limit = 10): void
    {
        $rows = Operation::where('provider', 'arvan')->where('action', self::ACTION)
            ->whereIn('state', ['submitting', 'pending', 'uncertain'])->orderBy('updated_at')->limit(max(1, min(20, $limit)))->get();
        foreach ($rows as $row) {
            try {
                $p = $row->payload;
                $s = Service::find($p['sid']);
                $vm = CloudInstance::find($p['vm']);
                if (! $s || ! $vm || $s->customer_id !== $p['owner'] || $vm->provider_ref !== $row->resource_ref
                    || $vm->service_id !== $s->id || $vm->provider !== 'arvan' || $s->isDead()) {
                    Operation::whereKey($row->id)->where('task_ref', $row->task_ref)->update(['state' => 'review']);
                    continue;
                }
                $this->poll($s, $vm);
            } catch (\Throwable) {
                // A failed observation cannot authorize a retry or stop the other polls.
            }
        }
    }

    public function poll(Service $s, CloudInstance $vm): void
    {
        $op = self::current($vm);
        if (! $op || ! in_array($op->state, ['submitting', 'pending', 'uncertain'], true)) { return; }
        $lock = Cache::lock('cloud-power:'.$s->id, 90);
        if (! $lock->get()) { return; }
        try {
            $p = $op->payload;
            if ($p['owner'] !== $s->customer_id || $p['sid'] !== $s->id || $p['vm'] !== $vm->id
                || $op->resource_ref !== $vm->provider_ref || $s->status !== 'active'
                || ! Cache::add('vm-poll:'.$op->task_ref, true, 15)) { return; }
            $live = $this->client->serverStatus($vm->provider_ref);
            $this->locked($s, $vm, function ($current, $instance, $record) use ($live, $op, $p) {
                if (! $record || $record->task_ref !== $op->task_ref || $record->state !== $op->state
                    || $current->status !== 'active' || $current->hourlyBillingHeld() || ArvanTrafficCreditGuard::active($current)) {
                    return;
                }
                if ($p['mode'] === 'password') {
                    // Lost credential response. GET must never resurrect the previous secret.
                    $instance->setPassword(null);
                    $instance->save();
                    $current->forceFill(['password' => null])->save();
                    $record->update(['state' => 'access']);
                    return;
                }
                $rebuild = $p['mode'] === 'rebuild';
                if ($record->state === 'submitting' && $rebuild) {
                    $this->retire($current, $instance);
                }
                $verified = $this->verified($live, $instance);
                $stable = $verified && ! $live['task_busy'] && ! $live['task_failed']
                    && ($live['status'] === 'running' || $live['confirmed_power_off']);
                if ($verified && $live['status'] === 'building') { $p['transition'] = true; }
                $matches = $stable && $live['in_rescue'] === ($p['mode'] === 'enter');
                if ($rebuild) {
                    $matches = $matches && $live['image_id'] === $p['image']
                        && ((! empty($p['previous']) && $p['previous'] !== $p['image']) || ! empty($p['transition']));
                }
                if (! $matches) {
                    $review = now()->timestamp - $p['start'] > 1800 || ($verified && $live['task_failed']);
                    $record->state = $review ? 'review' : ($op->state === 'submitting' ? 'uncertain' : $op->state);
                    $record->payload = $p;
                    $record->touch(); // Move this poll behind the other outstanding operations.
                    return;
                }
                $p['rescue'] = $live['in_rescue'];
                if ($rebuild) {
                    $instance->setPassword($p['credential'] ?? null);
                    $instance->fill(['image_key' => $p['key'], 'status' => $live['status'], 'last_error' => null, 'synced_at' => now()])->save();
                    $current->forceFill(['cloud_image_key' => $p['key'], 'username' => $p['windows'] ? 'Administrator' : 'root',
                        'password' => $p['credential'] ?? null])->save();
                    $p['access'] = ! $instance->hasPassword();
                    unset($p['credential']);
                } else {
                    $instance->update(['status' => $live['status'], 'synced_at' => now()]);
                }
                $record->update(['state' => $p['access'] ? 'access' : 'done', 'payload' => $p]);
                Cache::forget('cloud-st:'.$instance->id);
            });
        } finally {
            $lock->release();
        }
    }
}
