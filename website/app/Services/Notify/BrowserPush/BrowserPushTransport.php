<?php

namespace App\Services\Notify\BrowserPush;

interface BrowserPushTransport
{
    /** A confirmed push-service HTTP status; null means the outcome is unknown. */
    public function send(array $subscription, array $payload, string $topic, int $ttl): ?int;
}
