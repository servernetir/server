<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BankTransferReceipt;
use App\Models\CreditEntry;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\PhoneCall;
use App\Models\Server;
use App\Models\Service;
use App\Services\Domain\Reseller\ResellerProgram;
use App\Services\Notify\CustomerNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * مدیریت مشتریان — سمت کارکنان (جایگزین این بخش از WHMCS).
 *
 * روی گارد «web» می‌نشیند. این‌جا مدیر همهٔ مشتریان را می‌بیند، پروندهٔ کامل
 * هرکدام (هویت، بانک، فاکتور، پرداخت، اعتبار، تیکت) را باز می‌کند و وضعیت
 * حساب را عوض می‌کند. هیچ داده‌ی حساسی (کد ملی، شمارهٔ کامل کارت) این‌جا خام
 * نشان داده نمی‌شود — همان سیاست ذخیره‌سازیِ رمزنگاری‌شده.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        // نگهبان: تا جدول customers روی سرور ساخته نشده، پنل نباید ۵۰۰ شود
        if (! Schema::hasTable('customers')) {
            return view('admin.customers', [
                'customers' => collect()->paginate(30),
                'q' => '',
                'status' => 'all',
                'counts' => ['all' => 0, 'active' => 0, 'pending' => 0, 'suspended' => 0],
                'notReady' => true,
                'filters' => ['service' => '', 'verified' => '', 'reseller' => '', 'sort' => 'newest', 'from' => '', 'to' => ''],
            ]);
        }

        /*
        | 🔴 نرمال‌سازیِ ارقام پیش از هر چیز.
        |
        | مدیر شماره را با صفحه‌کلیدِ فارسی می‌زند: «۰۹۱۲…». ستونِ phone لاتین
        | است، پس LIKE هیچ‌وقت نمی‌گرفت و جستجو «خراب» به نظر می‌رسید — بی‌هیچ
        | خطایی، فقط نتیجهٔ خالی.
        */
        $q = self::normalizeDigits((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        // ── فیلترهای پیشرفته — مقدارِ نامعتبر بی‌اثر است، نه خطا ──
        $fService  = in_array($request->query('service'),  ['with', 'without'], true) ? $request->query('service') : '';
        $fVerified = in_array($request->query('verified'), ['yes', 'no'], true) ? $request->query('verified') : '';
        $fReseller = in_array($request->query('reseller'), ['yes', 'no'], true) ? $request->query('reseller') : '';
        $fSort     = in_array($request->query('sort'), ['newest', 'oldest', 'services', 'invoices'], true)
            ? $request->query('sort') : 'newest';
        $fFrom = $this->validDate($request->query('from'));
        $fTo   = $this->validDate($request->query('to'));

        $query = Customer::query()
            // ⚠️ صریح لازم است: با addSelectِ زیرپرس‌وجو و بدونِ این، ستون‌ها فقط
            // همان زیرپرس‌وجو می‌شد و بقیهٔ فیلدهای مشتری از دست می‌رفت.
            ->select('customers.*')
            ->withCount([
                'invoices as paid_invoices_count' => fn ($q) => $q->where('status', 'paid'),
                'invoices as unpaid_invoices_count' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue']),
                'tickets',
                'tickets as open_tickets_count' => fn ($q) => $q->where('status', 'open'),
                'services as active_services_count' => fn ($q) => $q->customerFacing()->where('status', 'active'),
            ])
            ->with('identityVerification')
            ->orderByDesc('id');

        // تعدادِ دامنه: فعلاً دامنه جدولِ مستقل ندارد و روی خودِ سرویس می‌نشیند،
        // پس دامنه‌های **یکتا**ی سرویس‌های فعال شمرده می‌شود (یک مشتری ممکن است
        // دو سرویس روی یک دامنه داشته باشد).
        if (Schema::hasTable('services')) {
            $query->addSelect([
                'active_domains_count' => Domain::selectRaw('COUNT(*)')
                    ->whereColumn('domains.customer_id', 'customers.id')
                    ->where('status', 'active'),
            ]);
        }

        self::applySearch($query, $q);

        if ($fService === 'with') {
            $query->whereHas('services', fn ($s) => $s->whereIn('status', ['active', 'awaiting_provision']));
        } elseif ($fService === 'without') {
            $query->whereDoesntHave('services', fn ($s) => $s->whereIn('status', ['active', 'awaiting_provision']));
        }

        if ($fVerified === 'yes') {
            // ⚠️ وضعیتِ تأیید در این جدول `verified` است نه `approved` — با
            //    مقدارِ اشتباه، فیلتر همیشه خالی برمی‌گشت و «کار می‌کرد».
            $query->whereHas('identityVerification', fn ($iv) => $iv->where('status', 'verified'));
        } elseif ($fVerified === 'no') {
            $query->whereDoesntHave('identityVerification', fn ($iv) => $iv->where('status', 'verified'));
        }

        if ($fReseller !== '' && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'is_reseller')) {
            $query->where('is_reseller', $fReseller === 'yes');
        }

        if ($fFrom !== null) {
            $query->where('customers.created_at', '>=', $fFrom.' 00:00:00');
        }
        if ($fTo !== null) {
            $query->where('customers.created_at', '<=', $fTo.' 23:59:59');
        }

        // مرتب‌سازی — پیشِ‌فرضِ orderByDesc('id') بالاتر خورده؛ این بازنویسی‌اش می‌کند
        match ($fSort) {
            'oldest'   => $query->reorder('customers.id'),
            'services' => $query->reorder('active_services_count', 'desc'),
            'invoices' => $query->reorder('invoices_count', 'desc'),
            default    => null,
        };

        if (in_array($status, ['active', 'pending', 'suspended', 'closed'], true)) {
            $query->where('status', $status);
        }

        return view('admin.customers', [
            'customers' => $query->paginate(30)->withQueryString(),
            'q' => $q,
            'status' => $status,
            'counts' => [
                'all' => Customer::count(),
                'active' => Customer::where('status', 'active')->count(),
                'pending' => Customer::where('status', 'pending')->count(),
                'suspended' => Customer::where('status', 'suspended')->count(),
            ],
            'notReady' => false,
            'filters'  => [
                'service' => $fService, 'verified' => $fVerified, 'reseller' => $fReseller,
                'sort' => $fSort, 'from' => (string) $request->query('from', ''), 'to' => (string) $request->query('to', ''),
            ],
        ]);
    }

    /** تاریخِ معتبرِ Y-m-d یا null — ورودیِ خراب بی‌صدا نادیده. */
    private function validDate(mixed $v): ?string
    {
        return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null;
    }

    /**
     * ارقامِ فارسی/عربی → لاتین.
     *
     * 🔴 مدیر شماره را با صفحه‌کلیدِ فارسی می‌زند («۰۹۱۲…») ولی ستونِ phone
     * لاتین است، پس LIKE هیچ‌وقت نمی‌گرفت: نتیجهٔ خالی، بی‌هیچ خطایی.
     */
    public static function normalizeDigits(string $raw): string
    {
        return trim(strtr($raw, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));
    }

    /**
     * شرطِ جستجوی مشتری روی یک پرس‌وجو — **یک** پیاده‌سازی برای صفحه و AJAX.
     *
     * 🔴 چندواژه‌ای: هر واژه باید **جایی** بخورد، نه کلِ عبارت به یک ستون.
     * «علی رضایی» با LIKEِ تک‌عبارتی هیچ‌وقت پیدا نمی‌شد (نام در `first_name`
     * است و فامیل در `last_name`) — همان «جستجو درست نیست»ی که گزارش شد.
     *
     * ⚠️ چرا استخراج شد: نقطهٔ AJAX همین منطق را می‌خواهد. دو نسخهٔ موازی یعنی
     * روزی که یکی ستونِ تازه‌ای بگیرد، آن‌یکی بی‌صدا کهنه می‌شود و کاربر
     * می‌بیند «زنده چیزی پیدا می‌کند که صفحه نمی‌کند» — یا برعکس.
     */
    public static function applySearch($query, string $q): void
    {
        if ($q === '') {
            return;
        }

        foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $variants = [$term];
            foreach ([['ی', 'ي'], ['ک', 'ك']] as [$persian, $arabic]) {
                $next = [];
                foreach ($variants as $variant) {
                    $next[] = $variant;
                    if (str_contains($variant, $persian)) $next[] = str_replace($persian, $arabic, $variant);
                    if (str_contains($variant, $arabic)) $next[] = str_replace($arabic, $persian, $variant);
                }
                $variants = array_values(array_unique($next));
            }
            $query->where(function ($w) use ($variants) {
                foreach ($variants as $index => $variant) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $w->{$method}(function ($part) use ($variant) {
                        $part->where('code', 'like', "%{$variant}%")
                            ->orWhere('email', 'like', "%{$variant}%")
                            ->orWhere('phone', 'like', "%{$variant}%")
                            ->orWhereHas('identityVerification', function ($iv) use ($variant) {
                                $iv->where('first_name', 'like', "%{$variant}%")
                                    ->orWhere('last_name', 'like', "%{$variant}%");
                            });
                    });
                }
            });
        }
    }

    /**
     * جستجوی زندهٔ مشتری — JSON برای کادرِ جستجوی فهرست.
     *
     * ⚠️ اعتبارسنجیِ **صریح**، نه `$request->validate()`: تلهٔ ثبت‌شدهٔ پروژه —
     * `shouldRenderJsonWhen(api/*)` یعنی روی مسیرهای `/admin/*` شکستِ
     * اعتبارسنجی یک ریدایرکتِ ۳۰۲ HTML برمی‌گرداند، نه ۴۲۲ JSON؛ و جاوااسکریپت
     * روبه‌رو `r.json()` می‌زند و روی HTML می‌شکند.
     *
     * ⚠️ سقفِ نتایج ثابت است و از ورودی نمی‌آید: `?limit=100000` روی جدولِ
     * مشتریان یعنی یک DoSِ رایگان از راهِ یک پارامترِ نمایشی.
     */
    public function search(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isStaff(), 403);

        if (! Schema::hasTable('customers')) {
            return response()->json(['ok' => true, 'results' => [], 'total' => 0]);
        }

        $q = self::normalizeDigits((string) $request->query('q', ''));

        // کمتر از دو نویسه یعنی هنوز دارد تایپ می‌کند — کلِ جدول را نمی‌کِشیم
        if (mb_strlen($q) < 2) {
            return response()->json(['ok' => true, 'results' => [], 'total' => 0, 'short' => true]);
        }

        $query = Customer::query()
            ->select('customers.*')
            ->withCount([
                'services as active_services_count' => fn ($s) => $s->customerFacing()->where('status', 'active'),
            ])
            ->with('identityVerification')
            ->orderByDesc('id');

        self::applySearch($query, $q);

        $total = (clone $query)->count();
        $rows = $query->limit(self::SEARCH_LIMIT)->get();

        return response()->json([
            'ok'      => true,
            'total'   => $total,
            'results' => $rows->map(fn (Customer $c) => [
                'id'       => $c->id,
                'code'     => (string) $c->code,
                'name'     => trim((string) ($c->identityVerification?->first_name.' '.$c->identityVerification?->last_name)),
                'email'    => (string) $c->email,
                'phone'    => (string) $c->phone,
                'status'   => (string) $c->status,
                'services' => (int) ($c->active_services_count ?? 0),
                'url'      => '/admin/customers/'.$c->id,
            ])->all(),
        ]);
    }

    /** سقفِ نتایجِ جستجوی زنده — عمداً ثابت، نه از ورودی */
    private const SEARCH_LIMIT = 12;

    /**
     * تاریخچهٔ فعالیتِ مشتری، فیلترشده و صفحه‌بندی‌شده.
     *
     * ⚠️ اعتبارسنجیِ دستی و بی‌استثنا. این یک روتِ **نمایشی** است؛ ورودیِ
     * نامعتبر (تاریخِ بی‌معنی، اکشنِ ناموجود) نباید صفحهٔ پروندهٔ مشتری را
     * بخواباند — فقط نادیده گرفته می‌شود.
     *
     * ⚠️ `whereDate` و نه مقایسهٔ رشته‌ای: ستون `datetime` است و مقایسهٔ
     * رشته‌ایِ «تا فلان روز» آخرین روزِ بازه را می‌انداخت — همان باگِ ثبت‌شدهٔ
     * تقویم که فقط روی **مرزِ** بازه دیده می‌شد.
     */
    private function activityQuery(Request $request, Customer $customer)
    {
        if (! Schema::hasTable('activity_logs')) {
            return new LengthAwarePaginator([], 0, 25);
        }

        $q = ActivityLog::where('customer_id', $customer->id);

        if (($a = trim((string) $request->query('act', ''))) !== '') {
            $q->where('action', $a);
   