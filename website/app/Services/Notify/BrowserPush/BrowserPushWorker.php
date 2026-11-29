<?php

namespace App\Services\Notify\BrowserPush;

use App\Models\BrowserPushDelivery;
use App\Models\BrowserPushSubscription;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\DB;

final class BrowserPushWorker
{
    public function __construct(private BrowserPushTransport $transport) {}

    public function run(int $limit = 10): array
    {
        $stats = ['accepted' => 0, 'retry' => 0, 'failed' => 0, 'unknown' => 0, 'suppressed' => 0, 'expired' => 0];
        if (! BrowserPushConfig::ready()) {
            return $stats;
        }
        $now = now();
        $cutoff = $now->copy()->subHours((int) config('browser-push.delivery_hours', 24));

        // Never resend an interrupted/ambiguous attempt automatically. A push
        // service may already have accepted it. Confirmed 429/5xx can retry.
        $stats['unknown'] += BrowserPushDelivery::query()->where('status', 'sending')
            ->where('claimed_at', '<=', $now->copy()->subMinutes(10))
            ->update(['status' => 'unknown', 'result' => 'interrupted', 'updated_at' => $now]);
        $stats['suppressed'] += BrowserPushDelivery::query()->where('status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->update(['status' => 'suppressed', 'result' => 'stale', 'updated_at' => $now]);
        BrowserPushSubscription::query()->where('expires_at', '<=', $now)->delete();
        BrowserPushDelivery::query()->whereIn('status', ['accepted', 'failed', 'unknown', 'suppressed'])
            ->where('created_at', '<', $now->copy()->subDays((int) config('browser-push.retention_days', 30)))->delete();

        $due = BrowserPushDelivery::query()->where('status', 'pending')->where('next_attempt_at', '<=', $now)
            ->orderBy('id')->limit(max(1, min($limit, 30)))->pluck('id');
        $started = hrtime(true);
        foreach ($due as $id) {
            if ((hrtime(true) - $started) / 1e9 > 40) {
                break;
            }
            // Conditional update is the claim, independent of scheduler locks.
            $claimed = BrowserPushDelivery::query()->whereKey($id)->where('status', 'pending')
                ->where('next_attempt_at', '<=', now())->update([
                    'status' => 'sending',
                    'attempts' => DB::raw('attempts + 1'),
                    'claimed_at' => now(),
                    'updated_at' => now(),
                ]);
            if ($claimed !== 1) {
                continue;
            }
            $delivery = BrowserPushDelivery::query()->find($id);
            if ($delivery === null) {
                continue;
            }
            try {
                $result = $this->deliver($delivery);
            } catch (\Throwable) {
                $result = $this->finish($delivery, 'unknown', 'transport_unknown');
            }
            $stats[$result]++;
        }

        if ($stats['failed'] > 0 || $stats['unknown'] > 0) {
            BrowserPushOutbox::note('browser_push_delivery_failed_or_unknown');
        }

        return $stats;
    }

    private function deliver(BrowserPushDelivery $delivery): string
    {
        if ($delivery->event !== BrowserPushOutbox::TICKET_REPLY || ! BrowserPushConfig::configured()) {
            return $this->finish($delivery, 'suppressed', 'unsupported_or_paused');
        }

        $subscription = BrowserPushSubscription::query()->find($delivery->subscription_id);
        $customer = $subscription === null ? null : Customer::query()->find($subscription->customer_id);
        if ($subscription === null || $customer === null || ! $customer->isActive()
            || $subscription->session_version !== (int) $customer->session_version
            || $subscription->expires_at->isPast()) {
            $subscription?->delete();

            return $this->finish($delivery, 'suppressed', 'revoked');
        }
        if (! BrowserPushConfig::allowsCustomer($customer->id)) {
            return $this->finish($delivery, 'suppressed', 'pilot_excluded');
        }

        // Revalidate the committed message and ownership at send time. We
        // deliberately never SELECT its body or the ticket subject.
        $message = TicketMessage::query()->select(['id', 'ticket_id', 'author_role', 'is_internal', 'created_at'])->find($delivery->event_id);
        $ticket = $message === null ? null : Ticket::query()
            ->select(['id', 'customer_id', 'number'])->find($message->ticket_id);
        if ($message === null || ! $message->fromStaff() || $message->is_internal
            || $ticket === null || (int) $ticket->customer_id !== (int) $customer->id
            || $subscription->consented_at->gt($message->created_at)
            || ! $ticket->visibleMessages()->where('author_role', 'customer')->where('id', '<', $message->id)->exists()) {
            return $this->finish($delivery, 'suppressed', 'not_eligible');
        }

        $payload = $this->payload($ticket, $message, $subscription->locale);
        $safe = WebPushEndpoint::normalize($subscription->subscription);
        if ($safe === null || ! hash_equals($subscription->endpoint_hash, hash('sha256', $safe['endpoint']))) {
            $subscription->delete();

            return 'suppressed';
        }
        $ttl = (int) (config('browser-push.delivery_hours', 24) * 3600
            - max(0, now()->timestamp - $message->created_at->timestamp));
        if ($ttl <= 0) {
            return $this->finish($delivery, 'suppressed', 'stale');
        }
        // Check the live row once more immediately before contacting the broker.
        if (! BrowserPushSubscription::query()->whereKey($subscription->id)
            ->where('endpoint_hash', $subscription->endpoint_hash)->exists()) {
            return 'suppressed';
        }

        $status = $this->transport->send($safe, $payload, substr(hash('sha256', $payload['tag']), 0, 32), $ttl);
        if ($status !== null && $status >= 200 && $status < 300) {
            return $this->finish($delivery, 'accepted', 'broker_accepted');
        }
        if ($status === 404 || $status === 410) {
            // Revoked/stale browser subscription; remove saved credentials and
            // other pending deliveries for this device, never another device.
            $subscription->delete();

            return 'expired';
        }
        if ($status === null) {
            return $this->finish($delivery, 'unknown', 'transport_unknown');
        }
        if (($status === 429 || ($status >= 500 && $status <= 599)) && $delivery->attempts < 3) {
            $delay = $delivery->attempts === 1 ? 60 : 300;
            BrowserPushDelivery::query()->whereKey($delivery->id)->where('status', 'sending')->update([
                'status' => 'pending', 'result' => 'http_'.$status,
                'next_attempt_at' => now()->addSeconds($delay), 'updated_at' => now(),
            ]);

            return 'retry';
        }

        return $this->finish($delivery, 'failed', 'http_'.$status);
    }

    private function payload(Ticket $ticket, TicketMessage $message, string $locale): array
    {
        $locale = BrowserPushConfig::locale($locale);
        // Future panel languages may be enabled later. Use a currently defined
        // localized route; non-panel languages safely fall back to English.
        $prefix = AppServiceProvider::LOCALES[$locale] ?? AppServiceProvider::LOCALES['en'];
        $number = (string) $ticket->number;
        $body = preg_match('/^[A-Za-z0-9-]{1,24}$/D', $number)
            ? trans('browser-push.notification_body', ['number' => $number], $locale)
            : trans('browser-push.notification_generic', [], $locale);

        return [
            'version' => 1,
            'event' => BrowserPushOutbox::TICKET_REPLY,
            'title' => trans('browser-push.notification_title', [], $locale),
            'body' => $body,
            'path' => route($prefix.'account.ticket', ['ticket' => $ticket->id], false),
            'tag' => 'sn-ticket-reply-'.(int) $message->id,
            'locale' => $locale,
        ];
    }

    private function finish(BrowserPushDelivery $delivery, string $status, string $result): string
    {
        BrowserPushDelivery::query()->whereKey($delivery->id)->where('status', 'sending')->update([
            'status' => $status,
            'result' => $result,
            'accepted_at' => $status === 'accepted' ? now() : null,
            'updated_at' => now(),
        ]);

        return $status;
    }

    public function summary(): array
    {
        $counts = BrowserPushDelivery::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')
            ->pluck('total', 'status')->map(fn ($count) => (int) $count)->all();
        $oldest = BrowserPushDelivery::query()->where('status', 'pending')->min('created_at');

        return [
            'subscriptions' => BrowserPushSubscription::query()->where('expires_at', '>', now())->count(),
            'deliveries' => $counts,
            'oldest_pending_seconds' => $oldest === null ? null : max(0, now()->timestamp - \Illuminate\Support\Carbon::parse($oldest)->timestamp),
        ];
    }
}
