<?php

namespace App\Services\Notify\BrowserPush;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

final class StandardWebPushTransport implements BrowserPushTransport
{
    public function __construct(private ?ClientInterface $client = null) {}

    public function send(array $subscription, array $payload, string $topic, int $ttl): ?int
    {
        $safe = WebPushEndpoint::normalize($subscription);
        if ($safe === null) {
            throw new RuntimeException('Invalid browser push subscription');
        }

        // Use the standards-based library for encryption and VAPID. No
        // redirects or arbitrary callbacks, bounded TLS transport, no raw logs.
        $client = $this->client ?? new Client([
            'timeout' => 8,
            'connect_timeout' => 4,
            'allow_redirects' => false,
            'verify' => true,
        ]);
        $factory = new HttpFactory;
        $push = new WebPush([
            'VAPID' => [
                'subject' => config('browser-push.subject'),
                'publicKey' => rtrim((string) config('browser-push.public_key'), '='),
                'privateKey' => rtrim((string) config('browser-push.private_key'), '='),
            ],
        ], [
            'TTL' => $ttl,
            'urgency' => 'normal',
            'topic' => $topic,
        ], $client, $factory, $factory);

        $report = $push->sendOneNotification(
            Subscription::create($safe),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        return $report->getResponse()?->getStatusCode();
    }
}
