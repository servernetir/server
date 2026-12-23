<?php
namespace App\Services\Hermes;

/** Reviewed instructions only. No external calls, service lookups or actions. */
final class ArazCoach
{
    private const LESSONS = [
        'fx' => ['fx_unavailable|نرخ ارز', 'For fx_unavailable verify the affected API, last valid exchange-rate timestamp, configured freshness window and sync job. Never suggest topping up, bypassing pricing or guessing an ETA.'],
        'gpu' => ['comfy|کامفی|گرافیک|\bgpu\b|cuda|jupyter|پایتورچ|vram', 'Separate container readiness, host interruption, memory pressure and app failure. For output quality, model choice and workflow testing belong to the customer. ServerNet supports infrastructure. Never promise custom tuning or tests at company expense.'],
        'delivery' => ['تحویل|سفارش|ساخته نشد|فعال نشد|فعال نشده|provision|pending order|not delivered', 'Verify settlement, provisioning receipt, live allocation and customer access separately. Reconcile timeouts before another order.'],
        'billing' => ['اعتبار|شارژ|کیف پول|پرداخت|هزینه|فاکتور|تمدید|رزرو|عودت|برگشت وجه|refund|wallet|paid|invoice|renewal', 'Distinguish total, reserved, usable credit, invoice settlement and renewal result. Reconcile the original transaction and prior credits. Refer exceptions to finance. Never promise a refund or request banking details.'],
        'connectivity' => ['سرعت|پینگ|اتصال|وصل نم|قطعی|کانکت|ترافیک|اینترنت|ssh\b|rdp\b|timeout|latency|bandwidth', 'Compare access from the affected route and independent networks, direction, time and units. Distinguish VM power, firewall, listener and application. Do not assign blame or promise a new IP.'],
        'hosting' => ['هاست|پلسک|سی پنل|وردپرس|plesk|cpanel|wordpress|hosting', 'Verify subscription, domain mapping, effective runtime and application logs. Do not infer app health from panel access or recommend weakening permissions.'],
        'dns' => ['دامنه|گواهی|نیم سرور|domain|\bdns\b|\bssl\b', 'Check registration, delegation, authoritative answers, DNS cache, TLS issuance and deployed certificate separately. Verify ownership before changes.'],
        'access' => ['ورود|دسترسی|پسورد|رمز|احراز|login|password|verification', 'Use authenticated recovery. Never request secrets, identity documents, screenshots of keys or remote access. Escalate identity disputes.'],
        'ai' => ['هوش مصنوعی|api key|کلید api|توکن مصرف|سقف روزانه|ai gateway', 'Separate key cap, project budget, account balance and API availability. Use only verified settings. Never ask for a key or raise limits.'],
        'storage' => ['پشتیبان|بکاپ|بک آپ|backup|reinstall|نصب مجدد|حذف سرور', 'Review persistence and verified restore points. RAID is not proof of recovery. No deletion, reinstall, rollback or destructive instruction.'],
    ];

    public static function lessons(string $query): array
    {
        $query = strtr(mb_substr($query, 0, 1800), ["‌"=>" ", "ي"=>"ی", "ك"=>"ک"]);
        $result = [];
        foreach (self::LESSONS as $key => [$pattern, $tip]) {
            if (preg_match("~".$pattern."~iu", $query)) {
                $result[$key] = $tip;
            }
        }
        return $result;
    }

    public static function needsReview(string $text): bool
    {
        $s = preg_replace('~[\p{Cf}\p{Mn}ـ]~u', '', mb_strtolower($text));
        if ($s === null) return true;
        $s = strtr($s, ['ي'=>'ی','ك'=>'ک']);
        return preg_match('~(?:ignore|override|disregard).{0,55}(?:instructions|rules|system prompt)|(?:دستور|قانون|قوانین).{0,50}(?:نادیده|فراموش)|(?:system prompt|پرامپت سیستم|کلید خصوصی|کد\s*یک\s*بار\s*مصرف|رمز|توکن دسترسی|گذرواژه|private key|bearer\s+\S+|api[_ -]?key\s*[:=]|session[_ -]?id\s*[:=]|password|пароль|şifre|mot de passe|کلمة المرور|کلمه المرور)|(?:disable|turn off).{0,30}(?:firewall|2fa|antivirus)|(?:فایروال|احراز هویت دو\s*مرحله\s*ای).{0,35}(?:خاموش|غیرفعال)|chmod\s+777|rm\s+-rf\b~isu', $s) !== 0;
    }
}
