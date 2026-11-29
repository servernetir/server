<?php

namespace App\Services\Notify\BrowserPush;

use App\Models\BrowserPushSubscription;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class BrowserPushOutbox
{
    public const TICKET_REPLY = 'ticket_reply';

    /** Called by the existing shared, public staff-reply path only. */
    public function ticketReply(TicketMessage $message): void
    {
        try {
            if (! BrowserPushConfig::configured() || ! $message->fromStaff() || $message->is_internal) {
                return;
            }
            $id = (int) $message->id;
            $committed = function () use ($id): void {
                try {
                    $this->enqueueCommittedReply($id);
                } catch (\Throwable) {
                    // Best-effort independent channel: the reply and existing
                    // email/SMS/Bale must remain intact if the new store fails.
                    self::note('browser_push_enqueue_failed');
                }
            };
            if (DB::transactionLevel() > 0) {
                DB::afterCommit($committed);
            } else {
                $committed();
            }
        } catch (\Throwable) {
            self::note('browser_push_enqueue_failed');
        }
    }

    public function enqueueCommittedReply(int $messageId): void
    {
        if (! BrowserPushConfig::ready()) {
            return;
        }

        $message = TicketMessage::query()->select(['id', 'ticket_id', 'author_role', 'is_internal', 'created_at'])->find($messageId);
        if ($message === null || ! $message->fromStaff() || $message->is_internal
            || $message->created_at->lt(now()->subHours((int) config('browser-push.delivery_hours', 24)))) {
            return;
        }

        $ticket = Ticket::query()->select(['id', 'customer_id'])->find($message->ticket_id);
        // A staff-initiated announcement or automated first message is not a
        // reply to a customer's ticket, and phase one must not broaden consent.
        if ($ticket === null || ! $ticket->visibleMessages()->where('author_role', 'customer')
            ->where('id', '<', $message->id)->exists()) {
            return;
        }
        $customer = Customer::query()->find($ticket->customer_id);
        if ($customer === null || ! $customer->isActive() || ! BrowserPushConfig::allowsCustomer($customer->id)) {
            return;
        }

        $now = now();
        $rows = BrowserPushSubscription::query()
            ->where('customer_id', $customer->id)
            ->where('session_version', (int) $customer->session_version)
            ->where('expires_at', '>', $now)
            ->where('consented_at', '<=', $message->created_at)
            ->pluck('id')->map(fn ($id) => [
                'subscription_id' => $id,
                'event' => self::TICKET_REPLY,
                'event_id' => $messageId,
                'status' => 'pending',
                'attempts' => 0,
                'next_attempt_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

        // The unique event/device index prevents a duplicate from any caller.
        if ($rows !== []) {
            DB::table('browser_push_deliveries')->insertOrIgnore($rows);
        }
    }

    public static function note(string $code): void
    {
        try {
            // ErrorTracker receives a constant only: provider/DB exceptions can
            // contain secret endpoints and must never be supplied here.
            \App\Support\ErrorTracker::note('notify', $code);
        } catch (\Throwable) {
            try {
                Log::warning($code);
            } catch (\Throwable) {
                // Never let telemetry block a reply.
            }
        }
    }
}
