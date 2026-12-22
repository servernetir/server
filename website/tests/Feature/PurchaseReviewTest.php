<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Services\Customer\PurchaseReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PurchaseReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_is_scoped_to_purchase_actions_and_customer(): void
    {
        $held = (new Customer)->forceFill(['id' => 999001]);
        $other = (new Customer)->forceFill(['id' => 999002]);
        Setting::put('purchase_review_ticket_999001', '77');
        foreach (['/account/cloud-store', '/en/account/gpu/continue', '/account/order/test',
                  '/account/builder-checkout', '/account/domains/order', '/account/domains/transfer',
                  '/api/v1/domains'] as $path) {
            $request = $this->routeRequest($path);
            $this->assertSame(403, PurchaseReview::denial($request, $held)?->getStatusCode(), $path);
            $this->assertNull(PurchaseReview::denial($request, $other));
        }
        foreach (['/account/tickets/77/reply', '/account/topup', '/account/services/1/renew'] as $path) {
            $this->assertNull(PurchaseReview::denial($this->routeRequest($path), $held));
        }
        Setting::put('purchase_review_ticket_999001', '');
        $this->assertNull(PurchaseReview::denial($this->routeRequest('/account/cloud-store'), $held));
    }

    private function routeRequest(string $path): Request
    {
        $request = Request::create('https://console.servernet.cloud'.$path, 'POST');
        $route = app('router')->getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
