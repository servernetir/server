<?php

namespace App\Services\Bale;

use App\Http\Controllers\ChatController;
use App\Models\Domain;
use App\Services\Bale\Admin\AdminBaleGate;
use App\Services\Bale\Admin\AdminBaleRouter;
use App\Services\Finance\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

final class StudioPortal
{
    public function __construct(private StudioLink $links, private AdminBaleGate $gate) {}

    public function dispatch(array $update, BaleSender $sender, AdminBaleRouter $console): bool
    {
        $m = $update['message'];
        $chat = (string) ($m['chat']['id'] ?? '');
        if (!preg_match('/\A[1-9][0-9]{0,18}\z/', $chat) || $chat !== (string) ($m['from']['id'] ?? '')
            || ($m['chat']['type'] ?? 'private') !== 'private' || ($m['from']['is_bot'] ?? false)
            || array_intersect(['forward_date','forward_from','forward_from_chat','forward_origin',
                'forward_sender_name','sender_chat','via_bot','contact','invoice'], array_keys($m))) {
            return true;
        }
        $text = is_string($m['text'] ?? null) ? trim($m['text']) : '';
        $command = strtolower(explode(' ', $text, 2)[0]);
        if (in_array($command, ['/pair', 'اتصال'], true) && $console->matches($update)) {
            return false;
        }
        if (isset($update['update_id']) && !Cache::add($this->links->key('update', $chat.'|'.$update['update_id']), true, 86400)) {
            return true;
        }
        if (in_array($text, ['/phone', 'پیوند شماره'], true)) {
            $sender->sendWithContactButton($chat, 'برای دریافت اعلان‌های سرورنت، شمارهٔ خودت را به اشتراک بگذار.');
            return true;
        }

        $owner = $this->gate->isBoundChat($chat) && $this->gate->enabled() && $this->gate->boundUser();
        if ($owner) {
            $key = $this->links->key('owner', json_encode($this->gate->binding()));
            if (in_array($text, ['/manage', '/admin'], true)) {
                $update['message']['text'] = '/panel';
                if ($console->matches($update)) {
                    $nonce = bin2hex(random_bytes(24));
                    Cache::put($key, $nonce, 1800);
                    $this->gate->clearFlow();
                    $console->handle($update);
                    $sender->studioMenu($chat, 'مدیریت برای ۳۰ دقیقه فعال است. برای برگشت به استودیو /exit را بزن.', $nonce);
                }
                return true;
            }
            if (in_array($command, ['/exit', '/start', '/unlink'], true)) {
                Cache::forget($key);
                $this->gate->clearFlow();
            } elseif ($text !== '' && !isset($m['web_app_data']) && $console->matches($update)
                && $console->handleExpenseInput($update)) {
                // A category button can be tapped without opening a Studio management session.
                return true;
            } elseif (Cache::has($key)) {
                return false;
            }
        }
        if (isset($m['web_app_data'])) {
            return true;
        }
        $link = $text === '/unlink' ? $this->links->binding($chat) : app(BaleAccount::class)->resolve($chat);
        if ($text === '/unlink') {
            if ($link) {
                $this->links->unlink($link);
            }
            $sender->send($chat, 'این گفت‌وگو به استودیوی سرورنت متصل نیست.');
            return true;
        }
        $action = match ($text) {
            '/services','سرویس‌های من','وضعیت سرویس‌ها','سرویس ها','هاست‌های من'=>'services',
            '/domains','دامنه‌ها','دامنه‌های من'=>'domains',
            '/tickets','تیکت‌ها','تیکت های من','تیکت‌هایم'=>'tickets',
            '/ticket','ثبت تیکت','تیکت جدید'=>'new',
            '/wallet','کیف پول','موجودی'=>'wallet',
            '/connect','اتصال بله'=>'account',
            default=>null,
        };
        if ($action) {
            app(CustomerMenu::class)->open($chat, $action, $sender);
            return true;
        }
        if (in_array($command, ['/start', '/help', '/exit', '/studio', '/status', '/cancel'], true)) {
            if ($link) {
                Cache::forget($this->links->key('ticket_flow', $link['version']));
            }
            $this->overview($chat, $link, $sender);
            return true;
        }
        if ($text === '' || str_starts_with($text, '/') || mb_strlen($text) > 1000) {
            $sender->studioMenu($chat, 'سؤالت را به صورت متن بنویس. برای مدیریت سایت «باز کردن» را بزن.');
            return true;
        }
        if (preg_match('~(?:رمز\s*(?:عبور|ورود|سرور|هاست)|پسورد|کد\s*تایید|password|passphrase|bearer\s+|private key|secret\s*[:=]|token\s*[:=]|sk-[A-Za-z0-9_-]{12,}|sn_studio_|^\d{4,9}$)~iu', $text)) {
            $sender->send($chat, 'رمز، کلید یا کد ورود نفرست. از اتصال‌های حساب خودت در استودیو استفاده کن.');
            return true;
        }
        if (!RateLimiter::attempt($this->links->key('support', $chat), 8, fn () => true, 60)) {
            $sender->send($chat, 'کمی صبر کن و یک دقیقهٔ دیگر دوباره پیام بده.');
            return true;
        }
        if ($link && app(CustomerMenu::class)->input($link, $text, $sender)) {
            return true;
        }
        if (preg_match('~(?:بساز|نصب کن|منتشر کن|پابلیش|تغییر بده|تغییر بدی|درست کن|ویرایش کن|اضافه کن|راه بنداز|ریستارت|اجرا کن|طراحی کن|بهینه کن|اصلاح کن|سایتم|deploy|install|restart|build my)~iu', $text)) {
            if ($link) {
                $this->links->customer($link);
                $this->links->draft($link, $text);
            }
            $sender->studioMenu($chat, $link
                ? 'درخواستت تا ۱۰ دقیقه به‌صورت پیش‌نویس آماده است. استودیو را باز کن، سرویس را انتخاب کن و متن را بفرست. هنوز تغییری انجام نشده.'
                : 'برای شروع «اتصال بله» را بزن و بعد استودیو را همین‌جا باز کن.');
            return true;
        }
        $session = 'bale-'.substr($this->links->key('support', $chat.'|'.($link['version'] ?? 'guest')), -48);
        app()->terminating(function () use ($sender, $chat, $text, $session) {
            $locale = app()->getLocale();
            try {
                app()->setLocale('fa');
                $query = Request::create('/chat', 'POST', ['message' => $text, 'session' => $session]);
                $reply = app(ChatController::class)($query)->getData(true)['reply'];
                $sender->send($chat, mb_substr($reply, 0, 3800));
            } catch (\Throwable) {
                $sender->send($chat, 'الان به پاسخ دسترسی ندارم. دوباره تلاش کن یا از /start تیکت بزن.');
            } finally {
                app()->setLocale($locale);
            }
        });
        return true;
    }

    public function overview(string $chat, ?array $link, BaleSender $sender): void
    {
        $intro = "سلام، من آرازم 👋\n";
        if (!$link) {
            $sender->studioMenu($chat, $intro."سؤالت را همین‌جا بپرس. سرویس‌ها، دامنه‌ها و تیکت‌ها همین‌جا مدیریت می‌شوند. برای شروع «اتصال بله» را بزن.\n\nدریافت کدهای ورود در بله با /phone\nهیچ‌وقت رمز یا کد ورودت را در چت نفرست.");
            return;
        }
        try {
            $customer = $this->links->customer($link);
            $services = $customer->services()->where('status', 'active');
            $count = (clone $services)->count();
            $soon = (clone $services)->whereBetween('next_due_at', [today(), today()->addDays(7)])->count();
            $domains = Domain::where('customer_id', $customer->id)->where('status', 'active')->count();
            $tickets = $customer->tickets()->where('status', '!=', 'closed')->count();
            $credit = number_format(app(Wallet::class)->availableOf($customer->id));
            $lines = ["سرویس فعال  ·  $count", "دامنهٔ فعال  ·  $domains", "تیکت بسته‌نشده  ·  $tickets",
                "اعتبار قابل استفاده  ·  $credit تومان", "سررسید هفت روز آینده  ·  $soon سرویس"];
            $sender->studioMenu($chat, $intro.implode("\n", $lines)."\n\nسؤالت را همین‌جا بپرس یا بنویس «صفحهٔ تماس سایتم را بساز». برای قطع اتصال /unlink را بفرست.");
        } catch (\Throwable) {
            $sender->studioMenu($chat, 'خلاصهٔ حساب در دسترس نیست. چند لحظهٔ دیگر /start را بزن.');
        }
    }
}
