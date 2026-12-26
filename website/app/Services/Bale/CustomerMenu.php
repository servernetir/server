<?php

namespace App\Services\Bale;

use App\Models\Customer;
use App\Models\Domain;
use App\Models\Ticket;
use App\Services\Finance\Wallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/** Chat actions always re-query the sender's current account, including old buttons. */
final class CustomerMenu
{
    public function __construct(private StudioLink $links, private BaleAccount $accounts) {}

    public function callback(array $query, BaleSender $sender): void
    {
        $id = (string) ($query['id'] ?? '');
        $msg = $query['message'] ?? [];
        $msg['from'] = $query['from'] ?? [];
        $chat = $this->accounts->direct($msg);
        if (!$chat || $id === '' || !Cache::add($this->links->key('tap', $chat.'|'.$id), true, 7200)) {
            return;
        }
        $sender->answerCallback($id);
        try {
            $this->open($chat, substr($query['data'], 3), $sender);
        } catch (\Throwable) {
            $sender->send($chat, 'این گزینه در دسترس نیست. برای دریافت منوی تازه /start را بزن.');
        }
    }

    private function button(string $text, string $key): array
    {
        return ['text' => mb_substr($text, 0, 60), 'data' => 'sn:'.$key];
    }

    private function menu(BaleSender $sender, string $chat, string $text, array $rows): void
    {
        $rows[] = [$this->button('برگشت به منوی من', 'home')];
        $sender->sendButtons($chat, mb_substr($text, 0, 3900), $rows);
    }

    public function open(string $chat, string $action, BaleSender $sender): void
    {
        if (!preg_match('~\A[a-z]+(?::[a-z0-9]{1,24}){0,3}\z~', $action)
            || !RateLimiter::attempt($this->links->key('menu', $chat), 40, fn () => true, 60)) {
            return;
        }
        $link = $this->accounts->resolve($chat);
        if ($action === 'home') {
            if ($link) {
                Cache::forget($this->links->key('ticket_flow', $link['version']));
            }
            app(StudioPortal::class)->overview($chat, $link, $sender);
            return;
        }
        if (!$link) {
            $this->accounts->request($chat);
            $sender->sendWithContactButton($chat, 'برای دسترسی به تیکت‌ها، سرویس‌ها و استودیو، شمارهٔ خودت را یک‌بار با دکمهٔ بله تأیید کن. رمز و کد لازم نیست.');
            return;
        }
        $c = $this->links->customer($link);
        $key = $this->links->key('ticket_flow', $link['version']);
        [$verb,$arg,$page,$piece] = array_pad(explode(':', $action), 4, '0');
        if ($verb === 'confirm') {
            $this->commit($link, $key, $arg, $sender);
            return;
        }
        if ($verb === 'account') {
            $this->menu($sender, $chat, 'حساب سرورنت متصل است. با قطع اتصال، دسترسی به استودیو و تیکت‌ها در بله متوقف می‌شود.', [
                [$this->button('قطع اتصال این حساب', 'disconnect')],
            ]);
            return;
        }
        if ($verb === 'disconnect') {
            $this->stage($link, ['op'=>'unlink'], $sender, 'اتصال حسابت به بله قطع شود؟');
            return;
        }
        if ($verb === 'wallet') {
            $credit = number_format(app(Wallet::class)->availableOf($c->id));
            $this->menu($sender, $chat, "کیف پول سرورنت\nاعتبار قابل استفاده  ·  $credit تومان", [
                [$this->button('به‌روزرسانی موجودی', 'wallet'), $this->button('تیکت مالی', 'new:billing')],
            ]);
            return;
        }
        if (in_array($verb, ['services','domains','tickets'], true)) {
            Cache::forget($key);
            $this->listing($sender, $chat, $c, $verb, min(10000, (int) $arg));
            return;
        }
        if (in_array($verb, ['service', 'domain','editservice','editdomain'], true)) {
            $domain = str_ends_with($verb, 'domain');
            $item = $domain ? Domain::where('customer_id', $c->id)->whereNotIn('status', Domain::DEAD_STATUSES)->findOrFail((int) $arg)
                : $c->services()->whereNotIn('id', (array) config('billing.internal_service_ids', []))
                    ->whereNotIn('status', ['cancelled','terminated'])->findOrFail((int) $arg);
            $name = $domain ? $item->domain : $item->name;
            $target = mb_substr((string) $name, 0, 128);
            if (str_starts_with($verb, 'edit')) {
                $this->flow($link, ['op'=>'edit', 'target'=>$target, 'kind'=>$domain?'دامنه':'سرویس', 'id'=>$item->id]);
                $this->menu($sender, $chat, "برای «$target» چه کاری انجام بدهم؟ درخواست را بنویس تا در استودیو بررسی کنی.", []);
                return;
            }
            $date = ($domain ? $item->expires_at : $item->next_due_at)?->format('Y/m/d') ?? 'ثبت نشده';
            $label = $this->status($item->status);
            $this->menu($sender, $chat, "$target\nشناسهٔ سرویس  ·  $item->id\nوضعیت  ·  $label\nسررسید  ·  $date", [
                [$this->button($domain ? 'مدیریت دامنه و DNS' : 'درخواست تغییر در استودیو', 'edit'.$verb.':'.$item->id)],
                [$this->button('تیکت فنی', 'new:technical'), $this->button('بازگشت به فهرست', $verb.'s')],
            ]);
            return;
        }
        if ($verb === 'new') {
            if (!in_array($arg, ['technical','billing','sales'], true)) {
                $this->menu($sender, $chat, 'تیکت برای کدام بخش است؟', [[
                    $this->button('فنی','new:technical'), $this->button('مالی','new:billing'), $this->button('فروش','new:sales'),
                ]]);
                return;
            }
            $this->flow($link, ['op'=>'new','dept'=>$arg]);
            $this->menu($sender, $chat, 'عنوان کوتاه تیکت را بنویس. پیام بعد از آن متن تیکت خواهد بود.', []);
            return;
        }
        if (in_array($verb, ['show','reply','close'], true)) {
            $ticket = $c->tickets()->findOrFail((int) $arg);
            if ($verb === 'show') {
                Cache::forget($key);
                $this->thread($sender, $chat, $ticket, min(10000, (int) $page), min(100, (int) $piece));
                return;
            }
            $data = ['op'=>$verb, 'ticket'=>$ticket->id, 'last'=>$ticket->visibleMessages()->max('id')];
            if ($verb === 'close') {
                $this->stage($link, $data, $sender, "تیکت شمارهٔ $ticket->number بسته شود؟");
                return;
            }
            $this->flow($link, $data);
            $this->menu($sender, $chat, "متن پاسخ به تیکت شمارهٔ $ticket->number را بنویس. قبل از ثبت، پیش‌نمایش را می‌بینی.", []);
        }
    }

    private function status(string $status): string
    {
        return ['active'=>'فعال', 'pending'=>'در انتظار', 'suspended'=>'تعلیق', 'closed'=>'بسته', 'open'=>'باز',
            'answered'=>'پاسخ داده شده', 'held'=>'در بررسی', 'expired'=>'منقضی'][$status] ?? $status;
    }

    private function listing(BaleSender $sender, string $chat, Customer $c, string $kind, int $page): void
    {
        $query = match ($kind) {
            'services' => $c->services()->whereNotIn('id', (array) config('billing.internal_service_ids', []))
                ->whereNotIn('status',['cancelled','terminated']),
            'domains' => Domain::where('customer_id', $c->id)->whereNotIn('status', Domain::DEAD_STATUSES),
            default => $c->tickets()->orderByDesc('last_reply_at'),
        };
        $items = $query->orderByDesc('id')->skip($page * 5)->take(6)->get();
        $title = ['tickets'=>'تیکت‌های من','domains'=>'دامنه‌های من','services'=>'سرویس‌های من'][$kind];
        $rows = [];
        foreach ($items->take(5) as $item) {
            [$name,$op] = match ($kind) {
                'services'=>[$item->name,'service'], 'domains'=>[$item->domain,'domain'],
                default=>['#'.$item->number.' '.$item->subject,'show'],
            };
            $rows[] = [$this->button(mb_substr((string) $name,0,39).' · '.$this->status($item->status), $op.':'.$item->id)];
        }
        $nav = [];
        if ($page > 0) $nav[] = $this->button('قبلی',$kind.':'.($page-1));
        if ($items->count() > 5) $nav[] = $this->button('بعدی',$kind.':'.($page+1));
        if ($nav) $rows[] = $nav;
        if ($kind === 'tickets') $rows[] = [$this->button('＋ ثبت تیکت جدید','new')];
        $this->menu($sender, $chat, $title.($items->isEmpty() ? "\nموردی برای نمایش نیست." : ' · صفحهٔ '.($page+1)), $rows);
    }

    private function thread(BaleSender $sender, string $chat, Ticket $ticket, int $page, int $piece): void
    {
        $messages = $ticket->visibleMessages()->orderByDesc('id')->skip($page)->take(2)->get();
        $message = $messages->first();
        $body = $message ? (string) $message->body : 'پیامی ثبت نشده است.';
        $who = $message?->author_role === 'customer' ? 'شما' : 'پشتیبانی';
        $head = '#'.$ticket->number.' · '.$ticket->subject."\n".$this->status($ticket->status)."\n\n".$who."\n";
        $id = $ticket->id;
        $nav = [];
        if ($piece) $nav[] = $this->button('بخش قبلی',"show:$id:$page:".($piece-1));
        if (mb_strlen($body)>($piece+1)*2900) $nav[] = $this->button('ادامهٔ متن',"show:$id:$page:".($piece+1));
        $rows = $nav ? [$nav] : [];
        $nav = [];
        if (isset($messages[1])) $nav[] = $this->button('پیام قبلی',"show:$id:".($page+1));
        if ($page) $nav[] = $this->button('پیام بعدی',"show:$id:".($page-1));
        if ($nav) $rows[] = $nav;
        $buttons = [$this->button($ticket->isOpen() ? 'پاسخ' : 'پاسخ و بازگشایی',"reply:$id")];
        if ($ticket->isOpen()) $buttons[] = $this->button('بستن تیکت',"close:$id");
        $rows[] = $buttons;
        $rows[] = [$this->button('همهٔ تیکت‌ها','tickets')];
        $this->menu($sender,$chat,$head.mb_substr($body,$piece*2900,2900),$rows);
    }

    private function flow(array $link, array $data): void
    {
        Cache::put($this->links->key('ticket_flow', $link['version']), encrypt($data), 600);
    }

    private function stage(array $link, array $data, BaleSender $sender, string $title): void
    {
        $nonce = bin2hex(random_bytes(10));
        $this->flow($link, $data + ['nonce'=>$nonce]);
        $this->menu($sender, $link['chat'], $title, [[
            $this->button('تأیید', 'confirm:'.$nonce), $this->button('لغو', 'home'),
        ]]);
    }

    public function input(array $link, string $text, BaleSender $sender): bool
    {
        $key = $this->links->key('ticket_flow', $link['version']);
        $sealed = Cache::get($key);
        if (!$sealed) return false;
        $data = decrypt($sealed);
        $chat = $link['chat'];
        if (isset($data['nonce'])) {
            $sender->send($chat, 'ابتدا تأیید یا لغو را بزن. برای بازگشت /start را بفرست.');
            return true;
        }
        if ($data['op'] === 'edit') {
            Cache::forget($key);
            $this->links->draft($link, mb_substr($data['kind'].' '.$data['target'].' (#'.$data['id'].")\n".$text, 0, 1000));
            $sender->studioMenu($chat, 'درخواست آماده است. در استودیو بررسی و ارسال کن. هنوز تغییری انجام نشده است.');
            return true;
        }
        if ($data['op'] === 'new' && !isset($data['subject'])) {
            if (mb_strlen($text) > 200) {
                $sender->send($chat, 'عنوان را در حداکثر ۲۰۰ نویسه بنویس.');
                return true;
            }
            $this->flow($link, $data + ['subject'=>$text]);
            $this->menu($sender,$chat,'حالا متن تیکت را بنویس. اطلاعات ورود و رمز نفرست.',[]);
            return true;
        }
        $label = $data['subject'] ?? 'پاسخ به تیکت';
        $this->stage($link, $data + ['body'=>$text], $sender, "$label\n\n$text\n\nاین متن ثبت شود؟");
        return true;
    }

    private function commit(array $link, string $key, string $nonce, BaleSender $sender): void
    {
        $data = Cache::lock($key.':lock',10)->block(2,function () use ($key,$nonce) {
            $payload = Cache::get($key);
            $data = $payload ? decrypt($payload) : [];
            abort_unless(isset($data['nonce']) && hash_equals($data['nonce'],$nonce) && Cache::forget($key),409);
            return $data;
        });
        if ($data['op'] === 'unlink') {
            $this->links->unlink($link);
            $sender->send($link['chat'], 'اتصال قطع شد. برای اتصال دوباره /start را بزن.');
            return;
        }
        $c = $this->links->customer($link);
        abort_unless(RateLimiter::attempt($this->links->key('write', $link['id']), 8, fn () => true, 60),429);
        $ticket = DB::transaction(function () use ($link,$c,$data) {
            abort_unless($this->links->binding($link['chat']) === $link,403);
            if ($data['op'] === 'new') {
                $ticket = $c->tickets()->create(['subject'=>$data['subject'], 'department'=>$data['dept'],
                    'priority'=>'normal','status'=>'open','last_reply_role'=>'customer','last_reply_at'=>now()]);
            } else {
                $ticket = $c->tickets()->lockForUpdate()->findOrFail($data['ticket']);
                abort_unless($ticket->visibleMessages()->max('id') === $data['last'],409);
            }
            if ($data['op'] === 'close') {
                $ticket->forceFill(['status'=>'closed','closed_at'=>now()])->save();
            } else {
                $ticket->addMessage('customer', $c->id, $c->displayName(), $data['body']);
            }
            return $ticket;
        });
        if ($data['op'] !== 'close') {
            app(\App\Services\Notify\Notifier::class)->fire(
                $data['op'] === 'new' ? 'ticket_new' : 'ticket_customer_reply', $c,
                ['number'=>(string) $ticket->number,'subject'=>$ticket->subject],
                'تیکت شمارهٔ '.$ticket->number.' ثبت شد. برای پیگیری در بله /tickets را بزن.',
                ['مبدأ'=>'بله'],url('/admin/tickets/'.$ticket->id),'🎫'
            );
        }
        $this->thread($sender, $link['chat'], $ticket->fresh(), 0, 0);
    }
}
