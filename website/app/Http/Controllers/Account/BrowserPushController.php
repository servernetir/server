<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Notify\BrowserPush\BrowserPushConfig;
use App\Services\Notify\BrowserPush\BrowserPushOutbox;
use App\Services\Notify\BrowserPush\BrowserPushSubscriptions;
use App\Services\Notify\BrowserPush\WebPushEndpoint;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BrowserPushController extends Controller
{
    public function settings(Request $request): View
    {
        abort_unless(BrowserPushConfig::show($request), 404);

        return view('account.notifications', AccountController::shell('profile'));
    }

    public function status(Request $request, BrowserPushSubscriptions $subscriptions): JsonResponse
    {
        $customer = $this->customer($request);
        try {
            return $this->json(['ok' => true] + $subscriptions->status($customer, $subscriptions->deviceToken($request)));
        } catch (\Throwable) {
            return $this->unavailable();
        }
    }

    public function subscribe(Request $request, BrowserPushSubscriptions $subscriptions): JsonResponse
    {
        $customer = $this->customer($request);
        // Require an explicit opt-in to this event category, never an implicit
        // enrollment from simply loading a page or creating a ticket.
        $input = $request->input('subscription');
        if ($request->input('consent') !== true || $request->input('category') !== 'ticket_reply'
            || ! is_array($input) || ($safe = WebPushEndpoint::normalize($input)) === null) {
            return $this->json(['ok' => false, 'code' => 'invalid_subscription'], 422);
        }
        $expiration = $input['expirationTime'] ?? null;
        if ($expiration !== null && (! is_int($expiration) || $expiration <= 0 || $expiration > 4102444800000)) {
            return $this->json(['ok' => false, 'code' => 'invalid_subscription'], 422);
        }

        try {
            $token = $subscriptions->deviceToken($request) ?? bin2hex(random_bytes(32));
            $subscriptions->enroll($customer, $safe, $token, app()->getLocale(), $expiration);

            return $this->json(['ok' => true] + $subscriptions->status($customer, $token))
                ->withCookie($subscriptions->cookie($token));
        } catch (DomainException $e) {
            $code = in_array($e->getMessage(), ['subscription_conflict', 'device_limit', 'expired', 'session_revoked'], true)
                ? $e->getMessage() : 'unavailable';

            return $this->json(['ok' => false, 'code' => $code], 409);
        } catch (\Throwable) {
            // Do not report the raw SQL, request, endpoint or encryption keys.
            return $this->unavailable();
        }
    }

    public function disable(Request $request, BrowserPushSubscriptions $subscriptions): JsonResponse
    {
        return $this->revoke($request, $subscriptions, false);
    }

    public function disableAll(Request $request, BrowserPushSubscriptions $subscriptions): JsonResponse
    {
        return $this->revoke($request, $subscriptions, true);
    }

    private function revoke(Request $request, BrowserPushSubscriptions $subscriptions, bool $all): JsonResponse
    {
        $customer = $this->customer($request, false);
        try {
            $token = $subscriptions->deviceToken($request);
            $subscriptions->revoke($customer, $token, $all);

            return $this->json(['ok' => true] + $subscriptions->status($customer, $token));
        } catch (\Throwable) {
            return $this->unavailable();
        }
    }

    private function customer(Request $request, bool $requireFeature = true): Customer
    {
        // Existing auth:customer, CSRF, active-account and IP controls are in
        // the route group. Never accept a customer identifier in the payload or
        // enable subscriptions while a staff member impersonates a customer.
        abort_unless($request->expectsJson() && BrowserPushConfig::permitted($request), 404);
        abort_unless($requireFeature ? BrowserPushConfig::show($request) : BrowserPushConfig::installed(), 404);
        $customer = Auth::guard('customer')->user();
        abort_unless($customer instanceof Customer, 404);

        return $customer;
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function unavailable(): JsonResponse
    {
        BrowserPushOutbox::note('browser_push_subscription_unavailable');

        return $this->json(['ok' => false, 'code' => 'unavailable'], 503);
    }
}
