<?php

namespace App\Services\Bale;

use App\Models\BaleContact;
use App\Models\Customer;
use App\Services\Bale\Admin\AdminBaleGate;
use Illuminate\Support\Facades\Cache;

/** Only the signed Mini App user or a private bot update can reach this resolver. */
final class BaleAccount
{
    public function __construct(private StudioLink $links, private AdminBaleGate $gate) {}

    public function direct(array $m): ?string
    {
        $id = (string) ($m['from']['id'] ?? '');
        if (!preg_match('/\A[1-9][0-9]{0,18}\z/', $id) || ($m['from']['is_bot'] ?? false)
            || $id !== (string) ($m['chat']['id'] ?? '') || ($m['chat']['type'] ?? 'private') !== 'private'
            || array_intersect(['forward_date','forward_from','forward_from_chat','forward_origin',
                'forward_sender_name','sender_chat','via_bot'], array_keys($m))) {
            return null;
        }
        return $id;
    }

    public function matching(string $phone): ?Customer
    {
        if (!preg_match('/\A09[0-9]{9}\z/', $phone)) {
            return null;
        }
        $matches = Customer::whereIn('phone', [$phone, '+98'.substr($phone,1), '98'.substr($phone,1)])->limit(2)->get();
        $customer = $matches->count() === 1 ? $matches->first() : null;
        return $customer && $customer->isActive() && $customer->phone_verified_at
            && $customer->ip_restriction_mode !== 'enforce' ? $customer : null;
    }

    public function owner(string $chat): ?Customer
    {
        if (!$this->gate->isBoundChat($chat) || !$this->gate->enabled()) {
            return null;
        }
        $owner = $this->gate->boundUser();
        if (!$owner || !$owner->login_sms_confirmed_at || !$owner->email) {
            return null;
        }
        $phone = (string) $owner->login_sms_phone;
        $c = $this->matching($phone);
        return $c && $c->email_verified_at && strcasecmp($c->email, $owner->email) === 0
            && hash_equals($chat, (string) BaleContact::chatIdFor($phone)) ? $c : null;
    }

    public function resolve(string $chat): ?array
    {
        $link = $this->links->binding($chat);
        if (!$link && !Cache::has($this->links->key('disconnected', $chat))) {
            $owner = $this->owner($chat);
            if ($owner && !$this->links->account($owner)) {
                $link = $this->links->link($owner, $chat, false, 'owner');
            }
        }
        if ($link) {
            $this->links->customer($link);
        }
        return $link;
    }

    public function request(string $chat): void
    {
        Cache::put($this->links->key('consent', $chat), true, 300);
    }

    public function contact(array $message, string $phone, BaleSender $sender): void
    {
        $chat = $this->direct($message);
        if (!$chat || !$phone || $chat !== (string) ($message['contact']['user_id'] ?? '')) {
            if ($chat) {
                $sender->send($chat, 'این مخاطب تأیید نشد. از دکمهٔ اشتراک شمارهٔ خودت استفاده کن.');
            }
            return;
        }
        $intent = Cache::pull($this->links->key('consent', $chat));
        $c = $this->matching($phone);
        $existing = $this->links->binding($chat);
        if ($existing && (!$c || $existing['id'] !== (string) $c->id)) {
            $sender->send($chat, 'این گفت‌وگو به حساب دیگری متصل است. برای قطع اتصال از /unlink استفاده کن.');
            return;
        }
        if (!$intent) {
            BaleContact::updateOrCreate(['mobile' => $phone], ['chat_id' => $chat, 'linked_at' => now()]);
            $sender->send($chat, 'شماره برای دریافت اعلان‌های سرورنت تأیید شد.');
            return;
        }
        if (!$c || (!$existing && $this->links->account($c))) {
            Cache::put($this->links->key('unmatched', $chat), true, 120);
            $sender->send($chat, 'حساب فعال و یکتای تأییدشده با این شماره پیدا نشد یا اتصال دیگری فعال است. برای راهنمایی همین‌جا پیام بده.');
            return;
        }
        if (!$existing) {
            $this->links->link($c, $chat, false, 'phone');
        }
        Cache::forget($this->links->key('unmatched', $chat));
        $sender->studioMenu($chat, 'اتصال برقرار شد. برای دیدن وضعیت حسابت /start را بزن یا همین‌جا استودیو را باز کن.');
    }
}
