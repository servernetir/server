<?php
declare(strict_types=1);

namespace App\Services\Messaging;

use Closure;
use DomainException;
use RuntimeException;

/**
 * Internal transport only. Only approved server-held credentials and destinations.
 * Supply one approved tenant's server-held channel configuration per instance.
 * The application must enforce opt-in, cost reservation and limits before send.
 */
final class VerifyNotify
{
    public function __construct(
        private readonly Closure $invoke,
        private readonly array $channels,
        private readonly string $tenant,
        #[\SensitiveParameter] private readonly string $bindingKey,
    ) {
        if (strlen($bindingKey)<32 || $tenant==='') throw new DomainException('unbound_tenant');
    }

    public static function forAws(\Aws\EndUserMessaging\EndUserMessagingClient $client, array $channels,
        string $tenant, #[\SensitiveParameter] string $key): self
    {
        return new self(static fn(string $method, array $args) => $client->$method($args)->toArray(),
            $channels, $tenant, $key);
    }

    private function payload(string $channel, string $recipient, string $challenge): array
    {
        if (!in_array($channel,['SMS','WhatsApp'],true) || !isset($this->channels[$channel])) {
            throw new DomainException('channel_unavailable');
        }
        if (!preg_match('/^\+[1-9][0-9]{6,14}$/D',$recipient)
            || !preg_match('/^[a-f0-9]{32}$/D',$challenge)) throw new DomainException('invalid_destination_or_id');
        $binding=json_encode([$this->tenant,$channel,$recipient,$challenge],JSON_THROW_ON_ERROR);
        return ['destinationIdentity'=>$recipient,'referenceId'=>hash_hmac('sha256',$binding,$this->bindingKey)];
    }

    public function send(string $channel, string $recipient, string $challenge): array
    {
        $base=$this->payload($channel,$recipient,$challenge);
        $route=$this->channels[$channel];
        if (empty($route['origin']) || empty($route['policy'])) throw new DomainException('route_incomplete');
        $out=($this->invoke)('sendNotifyCodeVerification',$base+[
            'channel'=>$channel==='SMS'?'TEXT':'WHATSAPP',
            'originationIdentity'=>$route['origin'], 'notifyCodeConfiguration'=>$route['policy'],
        ]);
        if (empty($out['messageId']) || empty($out['verificationId'])) throw new RuntimeException('unknown_send_state');
        return ['messageId'=>$out['messageId'],'verificationId'=>$out['verificationId']];
    }

    public function check(string $channel, string $recipient, string $challenge, #[\SensitiveParameter] string $code): bool
    {
        if (!preg_match('/^[A-Za-z0-9]{4,8}$/D',$code)) throw new DomainException('invalid_code');
        $out=($this->invoke)('validateNotifyCodeVerification',$this->payload($channel,$recipient,$challenge)+['code'=>$code]);
        return match($out['status'] ?? null) {
            'VALID'=>true, 'INVALID'=>false, default=>throw new RuntimeException('unknown_verification_state')
        };
    }
}
