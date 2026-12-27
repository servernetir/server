<?php

namespace App\Services\Licenses;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class RcGateway
{
    private function call(string $endpoint, #[\SensitiveParameter] ?string $token = null): array
    {
        $token ??= Setting::getSecret('rclicense_token');
        RcCatalog::check(is_string($token) && preg_match('/^[A-Za-z0-9_-]{32}$/D', $token) === 1);
        $url = 'https://rclicense.net/api/v1/';
        try {
            $client = Http::acceptJson()->withHeaders(['X-API-Key'=>$token])
                ->withoutRedirecting()->connectTimeout(3)->timeout(8);
            $response = $client->get($url, ['endpoint'=>$endpoint]);
            $body = $response->json();
            RcCatalog::check($response->ok() && ($body['success'] ?? false) === true
                && ($body['currency'] ?? 'USD') === 'USD' && ($body['data']['currency'] ?? 'USD') === 'USD');
            return $body;
        } catch (Throwable) {
            throw new RuntimeException('Supplier response could not be verified');
        }
    }

    public function inspect(#[\SensitiveParameter] ?string $token = null): int
    {
        return RcCatalog::verify($this->call('products', token: $token), $this->call('bundles', token: $token),
            $this->call('balance', token: $token));
    }

}
