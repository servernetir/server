<?php

namespace App\Services\Bale;

use App\Models\Customer;
use App\Services\Studio\StudioAuthorization;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Signed Mini App identity and explicit account consent, independent of SMS contacts. */
final class StudioLink
{
    public function identity(mixed $raw): string
    {
        $bot = (string) config('services.bale.token');
        abort_unless($bot !== '' && is_string($raw) && strlen($raw) <= 16384, 403);
        $fields = [];
        foreach (explode('&', $raw) as $item) {
            [$k, $value] = array_pad(explode('=', $item, 2), 2, null);
            abort_unless(preg_match('/\A[a-zA-Z0-9_]+\z/', $k) && $value !== null
                && !isset($fields[$k]), 403);
            $fields[$k] = urldecode($value);
            abort_if(strpbrk($fields[$k], "\r\n\0") !== false, 403);
        }
        $hash = strtolower($fields['hash'] ?? '');
        unset($fields['hash']);
        ksort($fields, SORT_STRING);
        $pairs = [];
        foreach ($fields as $key => $value) {
            $pairs[] = $key.'='.$value;
        }
        $key = hash_hmac('sha256', $bot, 'WebAppData', true);
        abort_unless(hash_equals(hash_hmac('sha256', implode("\n", $pairs), $key), $hash), 403);
        $date = $fields['auth_date'] ?? '';
        $user = json_decode($fields['user'] ?? '', true, 8, JSON_BIGINT_AS_STRING);
        $id = $user['id'] ?? null;
        abort_unless(ctype_digit($date) && time() - (int) $date <= 300 && (int) $date <= time() + 30
            && (is_int($id) || is_string($id)) && preg_match('/\A[1-9][0-9]{0,18}\z/', (string) $id)
            && !($user['is_bot'] ?? false), 403);
        abort_unless(Cache::add('bs:seen:'.$hash, true, 360), 409);
        return (string) $id;
    }

    public function key(string $kind, string $id): string
    {
        return 'bs:'.$kind.':'.hash_hmac('sha256', $id, (string) config('app.key'));
    }

    private function read(string $kind, string $id): ?array
    {
        $payload = Cache::get($this->key($kind, $id));
        return $payload ? json_decode(Crypt::decryptString($payload), true, 8, JSON_THROW_ON_ERROR) : null;
    }

    public function binding(string $chat): ?array
    {
        $link = $this->read('chat', $chat);
        return $link && $link['chat'] === $chat && $this->read('account', $link['id']) === $link ? $link : null;
    }

    public function account(Customer $customer): ?array
    {
        $link = $this->read('account', (string) $customer->id);
        return $link && $link['id'] === (string) $customer->id && $this->binding($link['chat']) === $link ? $link : null;
    }

    public function customer(array $link): Customer
    {
        $customer = Customer::find($link['id']);
        // Neither a webhook nor a server-to-server exchange proves an end-user IP.
        abort_unless($customer && $customer->isActive() && $customer->ip_restriction_mode !== 'enforce', 403);
        if (isset($link['source'])) {
            abort_unless($customer->phone_verified_at && hash_equals($link['phone'], $this->key('number', (string) $customer->phone)), 403);
            if ($link['source'] === 'owner') {
                abort_unless(app(BaleAccount::class)->owner($link['chat'])?->id === $customer->id, 403);
            }
        }
        return $customer;
    }

    public function link(Customer $customer, string $chat, bool $notify, string $source = 'panel'): array
    {
        return Cache::lock('bs:pairing', 20)->block(3, function () use ($customer, $chat, $notify, $source) {
            $id = (string) $customer->id;
            $this->customer(['id' => $id]);
            abort_if($this->binding($chat) || $this->account($customer), 409);
            $link = compact('chat', 'id', 'notify') + ['version' => bin2hex(random_bytes(16))];
            if ($source !== 'panel') {
                $link['source'] = $source;
                $link['phone'] = $this->key('number', (string) $customer->phone);
            }
            $sealed = Crypt::encryptString(json_encode($link, JSON_THROW_ON_ERROR));
            foreach (['account' => $id, 'chat' => $chat] as $kind => $value) {
                abort_unless(Cache::forever($this->key($kind, $value), $sealed), 503);
            }
            return $link;
        });
    }

    public function unlink(array $link): void
    {
        Cache::lock('bs:pairing', 20)->block(3, function () use ($link) {
            abort_unless($this->binding($link['chat']) === $link, 409);
            $this->revoke($link);
            Cache::forever($this->key('disconnected', $link['chat']), true);
            Cache::forget($this->key('consent', $link['chat']));
            Cache::forget($this->key('ticket_flow', $link['version']));
            Cache::forget($this->key('draft', $link['version']));
            Cache::forget($this->key('chat', $link['chat']));
            Cache::forget($this->key('account', $link['id']));
        });
    }

    private function revoke(array $link): void
    {
        $customer = Customer::whereKey($link['id'])->firstOrFail();
        $hash = Cache::get($this->key('access', $link['version']));
        if (!$hash) {
            return;
        }
        $customer->apiTokens()->where('token_hash', $hash)->usable()
            ->update(['revoked_at' => now()]);
    }

    public function draft(array $link, string $text): void
    {
        Cache::put($this->key('draft', $link['version']), Crypt::encryptString($text), 600);
    }

    public function ticket(array $link): string
    {
        $this->customer($link);
        $ticket = bin2hex(random_bytes(32));
        abort_unless(Cache::put($this->key('ticket', $ticket),
            Crypt::encryptString(json_encode($link, JSON_THROW_ON_ERROR)), 60), 503);
        return $ticket;
    }

    public function exchange(string $ticket, StudioAuthorization $service): array
    {
        abort_unless(preg_match('/\A[0-9a-f]{64}\z/', $ticket), 400);
        return Cache::lock('bs:pairing', 20)->block(3, function () use ($ticket, $service) {
            $link = $this->read('ticket', $ticket);
            abort_unless($link && Cache::forget($this->key('ticket', $ticket))
                && $this->binding($link['chat']) === $link, 403);
            $customer = $this->customer($link);
            $payload = DB::transaction(function () use ($link, $customer, $service) {
                Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
                $this->revoke($link);
                $verifier = bin2hex(random_bytes(32));
                $params = ['client_id' => config('studio.client_id'), 'client_secret' => config('studio.client_secret'),
                    'redirect_uri' => config('studio.redirect_uri'), 'code_challenge' => StudioAuthorization::challenge($verifier)];
                $result = $service->exchange($params + ['code_verifier' => $verifier, 'code' => $service->issue($customer, $params)]);
                $result['expires_in'] = min(1800, $result['expires_in']);
                $customer->apiTokens()->where('token_hash', hash('sha256', $result['access_token']))
                    ->update(['expires_at' => now()->addSeconds($result['expires_in'])]);
                abort_unless(Cache::put($this->key('access', $link['version']), hash('sha256', $result['access_token']), $result['expires_in']), 503);
                return $result;
            });
            $draft = Cache::pull($this->key('draft', $link['version']));
            return $payload + ['draft' => $draft ? Crypt::decryptString($draft) : '', 'link' => $link['version']];
        });
    }

    public function active(string $id, string $version, string $digest): ?array
    {
        $customer = Customer::find($id);
        if (!$customer || !$customer->isActive() || $customer->ip_restriction_mode === 'enforce') {
            return null;
        }
        $link = $this->account($customer);
        if ($link) {
            $this->customer($link);
        }
        return $link && $link['version'] === $version
            && Cache::get($this->key('access', $version)) === $digest
            && $customer->apiTokens()->usable()->where('name', 'ServerNet Studio')
                ->where('token_hash', $digest)->exists() ? $link : null;
    }
}
