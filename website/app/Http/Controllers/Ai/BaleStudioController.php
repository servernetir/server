<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\HermesMiniAppController;
use App\Services\Bale\Admin\AdminBaleGate;
use App\Services\Bale\BaleSender;
use App\Services\Bale\StudioLink;
use App\Services\Studio\StudioAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class BaleStudioController
{
    private const PANEL = 'https://console.servernet.cloud';
    private const SETTINGS = self::PANEL.'/account/bale-studio';

    public function __construct(private StudioLink $links, private StudioAuthorization $studio) {}

    public function home(Request $request, AdminBaleGate $gate)
    {
        $nonce = $request->query('manage');
        if (is_string($nonce) && preg_match('/\A[a-f0-9]{48}\z/', $nonce) && $gate->enabled() && $gate->boundUser()
            && Cache::get($this->links->key('owner', json_encode($gate->binding()))) === $nonce
            && class_exists(HermesMiniAppController::class)) {
            return app(HermesMiniAppController::class)->index($request);
        }
        return $this->launch();
    }

    private function launch(?string $ticket = null)
    {
        $nonce = bin2hex(random_bytes(16));
        $scripts = $ticket ? '' : ' https://tapi.bale.ai';
        return response()->view('studio.bale-launch', compact('ticket', 'nonce'))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'origin')->header('Content-Security-Policy',
                "default-src 'none'; style-src 'unsafe-inline'; script-src 'nonce-$nonce'$scripts; ".
                "connect-src 'self' https://servernet.cloud; frame-src https://studio.servernet.cloud; form-action https://studio.servernet.cloud; ".
                "frame-ancestors https://web.bale.ai https://*.bale.ai https://bale.ai; base-uri 'none'");
    }

    /** No panel cookies or redirects. The signed Bale user is the only authority. */
    public function inline(Request $request, \App\Services\Bale\BaleAccount $accounts)
    {
        // The .ir gateway only proxies the legacy admin API allowlist. Only the
        // registered launcher may deliver a cookie-free form to the exact cloud host.
        if ($request->is('bale/hermes/inline') && $request->getHost() === 'servernet.cloud'
            && $request->header('Origin') === 'https://servernet.ir') {
            abort_unless($this->studio->configured() && $request->secure() && !$request->getQueryString()
                && strtolower(trim(explode(';', (string) $request->header('Content-Type'))[0])) === 'application/x-www-form-urlencoded', 403);
            try {
                $response = $this->signedLaunch($request, $accounts);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
                $response = response()->json(['ok'=>false], $error->getStatusCode());
            }
            return $response->withHeaders([
                'Access-Control-Allow-Origin' => 'https://servernet.ir',
                'Vary' => 'Origin', 'Cache-Control' => 'private, no-store',
            ]);
        }
        abort_unless($this->studio->configured() && in_array($request->header('Origin'),
            ['https://servernet.cloud', 'https://servernet.ir'], true) && $request->isJson(), 403);
        if ($request->is('bale/hermes/inline')) {
            abort_unless($request->header('Origin') === 'https://'.$request->getHost(), 403);
        }
        return $this->signedLaunch($request, $accounts);
    }

    private function signedLaunch(Request $request, \App\Services\Bale\BaleAccount $accounts)
    {
        $proof = $request->input('pending');
        $json = fn (array $data) => response()->json($data)->header('Cache-Control', 'private, no-store');
        if ($proof === null) {
            $raw = $request->input('initData');
            $tab = $request->input('tab');
            $first = function (?string $key) use ($raw, $accounts, $json) {
                $chat = $this->links->identity($raw);
                $link = $accounts->resolve($chat);
                $pending = null;
                if (!$link) {
                    $pending = bin2hex(random_bytes(32));
                    Cache::put($this->links->key('mini', $pending), encrypt($chat), 180);
                }
                // Bind only on the original signed, single-use authorization. Nothing
                // supplied by the client can select a customer or increase its scope.
                if ($key) {
                    parse_str($raw, $fields);
                    $until = min(time() + 300, (int) ($fields['auth_date'] ?? 0) + 300);
                    if ($until > time()) {
                        Cache::put($key, encrypt(['chat'=>$chat, 'version'=>$link['version'] ?? null,
                            'pending'=>$pending, 'until'=>$until, 'left'=>4]), $until - time());
                    }
                }
                return $json($link ? ['ticket'=>$this->links->ticket($link)] : ['pending'=>$pending]);
            };
            if ($tab === null) {
                return $first(null);
            }
            abort_unless($request->is('bale/hermes/inline') && !$request->getQueryString()
                && is_string($raw) && strlen($raw) <= 16384 && is_string($tab)
                && preg_match('/\A[a-f0-9]{64}\z/', $tab), 403);
            $key = $this->links->key('reload', $request->header('Origin')."\0".$tab."\0".$raw);
            return Cache::lock($key.':lock', 10)->block(2, function () use ($key, $first, $json) {
                $sealed = Cache::get($key);
                if (!$sealed) {
                    return $first($key);
                }
                $state = decrypt($sealed);
                $ttl = $state['until'] - time();
                abort_unless($ttl > 0 && $state['left'] > 0, 409);
                $link = $this->links->binding($state['chat']);
                abort_unless(($link['version'] ?? null) === $state['version'], 403);
                if (!$link) {
                    abort_unless(Cache::has($this->links->key('mini', $state['pending'])), 409);
                }
                --$state['left'];
                abort_unless(Cache::put($key, encrypt($state), $ttl), 503);
                // Each reload still needs a new one-time exchange and a live binding.
                return $json($link ? ['ticket'=>$this->links->ticket($link)] : ['pending'=>$state['pending']]);
            });
        }
        abort_unless(is_string($proof) && preg_match('/\A[a-f0-9]{64}\z/', $proof), 400);
        $key = $this->links->key('mini', $proof);
        return Cache::lock($key.':lock', 10)->block(2, function () use ($key, $accounts, $request, $json) {
            $sealed = Cache::get($key);
            abort_unless($sealed, 403);
            $chat = decrypt($sealed);
            if ($link = $accounts->resolve($chat)) {
                Cache::forget($key);
                return $json(['ticket' => $this->links->ticket($link)]);
            }
            if ($request->input('action') === 'contact') {
                Cache::forget($this->links->key('unmatched', $chat));
                $accounts->request($chat);
            }
            return $json(['waiting' => !Cache::has($this->links->key('unmatched', $chat))]);
        });
    }

    public function entry(Request $request)
    {
        abort_unless($this->studio->configured() && in_array($request->header('Origin'),
            ['https://servernet.cloud', 'https://www.servernet.cloud', self::PANEL], true), 403);
        $chat = $this->links->identity($request->post('initData'));
        $request->session()->forget('studio_bale_pair');
        if ($link = $this->links->binding($chat)) {
            return $this->launch($this->links->ticket($link));
        }
        $request->session()->put('studio_bale_pair', [
            'chat' => $chat, 'nonce' => bin2hex(random_bytes(24)), 'until' => time() + 600,
        ]);
        $request->session()->put('url.intended', '/account/bale-studio');
        return redirect()->away(self::SETTINGS, 303);
    }

    public function settings(Request $request)
    {
        $customer = $request->user('customer');
        $link = $this->links->account($customer);
        $pending = $request->session()->get('studio_bale_pair');
        if (($pending['until'] ?? 0) < time()) {
            $pending = null;
        }
        return response()->view('studio.bale', compact('link', 'pending', 'customer'))
            ->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'DENY')
            ->header('Content-Security-Policy', "frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    }

    public function save(Request $request)
    {
        $customer = $request->user('customer');
        $pending = $request->session()->pull('studio_bale_pair');
        if ($request->post('action') === 'unlink') {
            $link = $this->links->account($customer);
            abort_unless($link && $link['version'] === $request->post('version'), 409);
            $this->links->unlink($link);
            return redirect()->away(self::SETTINGS, 303);
        }
        abort_unless($this->studio->configured() && $request->post('action') === 'allow' && $pending
            && $pending['until'] >= time() && $pending['nonce'] === $request->post('nonce'), 403);
        $link = $this->links->link($customer, $pending['chat'], $request->boolean('notify'));
        return $this->launch($this->links->ticket($link));
    }

    public function exchange(Request $request)
    {
        $this->verifyServer($request);
        $ticket = $request->input('ticket');
        abort_unless(is_string($ticket), 400);
        return response()->json($this->links->exchange($ticket, $this->studio))->header('Cache-Control', 'no-store');
    }

    public function check(Request $request, BaleSender $sender)
    {
        $this->verifyServer($request);
        $link = $this->links->active($request->string('subject')->toString(),
            $request->string('link')->toString(), $request->string('digest')->toString());
        abort_unless($link, 403);
        if ($link['notify'] && in_array($request->input('event'), ['publish', 'work'], true)
            && Cache::add($this->links->key('notice', $link['version']), true, 30)) {
            $message = $request->input('event') === 'publish' ? 'درخواست انتشار بررسی شد.' : 'پردازش درخواست تغییر به پایان رسید.';
            app()->terminating(function () use ($link, $sender, $message) {
                if ($this->links->binding($link['chat']) === $link) {
                    $sender->studioMenu($link['chat'], "آراز | $message\nبرای دیدن نتیجه و وضعیت نهایی، استودیو را باز کن.");
                }
            });
        }
        return response()->json(['active' => true])->header('Cache-Control', 'no-store');
    }

    private function verifyServer(Request $request): void
    {
        abort_unless($this->studio->configured() && is_string($request->input('client_secret'))
            && hash_equals((string) config('studio.client_secret'), $request->input('client_secret')), 401);
    }
}
