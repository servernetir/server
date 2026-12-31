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
use App\Support\PhoneCountry;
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
                'customers' => new LengthAwarePaginator([], 0, 30),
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
                // Keep the legacy total alias: the invoice sort still orders by invoices_count.
                'invoices',
                'invoices as paid_invoices_count' => fn ($q) => $q->where('status', 'paid'),
                'invoices as unpaid_invoices_count' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue']),
                'tickets',
                'tickets as open_tickets_count' => fn ($q) => $q->where('status', 'open'),
                'services as active_services_count' => fn ($q) => $q->where('status', 'active')->whereNotIn('id', (array) config('billing.internal_service_ids', [])),
            ])
            ->with('identityVerification')
            ->orderByDesc('id');

        $hasDomains = Schema::hasTable('domains');
        if ($hasDomains) {
            $query->addSelect([
                'active_domains_count' => Domain::selectRaw('COUNT(*)')
                    ->whereColumn('domains.customer_id', 'customers.id')
                    ->where('status', 'active'),
            ]);
        }

        self::applySearch($query, $q);

        if ($fService === 'with') {
            $query->whereHas('services', fn ($s) => $s->where('status', 'active')->whereNotIn('id', (array) config('billing.internal_service_ids', [])));
        } elseif ($fService === 'without') {
            $query->whereDoesntHave('services', fn ($s) => $s->where('status', 'active')->whereNotIn('id', (array) config('billing.internal_service_ids', [])));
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

        $customers = $query->paginate(30)->withQueryString();
        $customers->getCollection()->each(fn ($customer) => $customer->phone_country = PhoneCountry::detect($customer->phone));
        $statusCounts = Customer::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $countryCounts = Customer::query()->whereNotNull('phone')->select('phone')->cursor()
            ->map(fn (Customer $customer) => PhoneCountry::detect($customer->phone)['iso'] ?? null)->filter()->countBy()->collect();
        $countryStats = $countryCounts->map(fn ($count, $iso) => ['iso' => $iso, 'name' => PhoneCountry::label($iso), 'count' => $count])
            ->sortByDesc('count')->take(8)->values();

        return view('admin.customers', [
            'customers' => $customers,
            'overview' => [
                'customers' => (int) $statusCounts->sum(),
                'active_services' => Service::where('status', 'active')->whereNotIn('id', (array) config('billing.internal_service_ids', []))->count(),
                'active_domains' => $hasDomains ? Domain::where('status', 'active')->count() : 0,
                'paid_invoices' => Invoice::where('status', 'paid')->count(),
                'unpaid_invoices' => Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
                'open_tickets' => DB::table('tickets')->where('status', 'open')->count(),
                'total_tickets' => DB::table('tickets')->count(),
                'countries' => $countryStats,
            ],
            'q' => $q,
            'status' => $status,
            'counts' => [
                'all' => (int) $statusCounts->sum(),
                'active' => (int) ($statusCounts['active'] ?? 0),
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'suspended' => (int) ($statusCounts['suspended'] ?? 0),
            ],
            'notReady' => false,
            'filters'  => [
                'service' => $fService, 'verified' => $fVerified, 'reseller' => $fReseller,
                'sort' => $fSort, 'from' => $fFrom ?? '', 'to' => $fTo ?? '',
            ],
        ]);
    }

    /** تاریخِ معتبرِ Y-m-d یا null — ورودیِ خراب بی‌صدا نادیده. */
    private function validDate(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $v : null;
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
                'services as active_services_count' => fn ($s) => $s->where('status', 'active')->whereNotIn('id', (array) config('billing.internal_service_ids', [])),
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
        }

        if (($w = trim((string) $request->query('who', ''))) !== '') {
            $q->where('actor', $w);
        }

        if (($t = trim((string) $request->query('q', ''))) !== '') {
            // ⚠️ `like` روی توضیح و IP — همان دو چیزی که مدیر واقعاً دنبالشان می‌گردد
            $q->where(fn ($w2) => $w2->where('description', 'like', '%'.$t.'%')
                ->orWhere('ip', 'like', '%'.$t.'%'));
        }

        foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
            $raw = trim((string) $request->query($key, ''));

            if ($raw === '') {
                continue;
            }

            try {
                $q->whereDate('created_at', $op, Carbon::parse($raw)->toDateString());
            } catch (\Throwable) {
                // تاریخِ نامعتبر = بی‌فیلتر، نه خطا
            }
        }

        return $q->latest('id')->paginate(self::activityPerPage($request))->withQueryString();
    }

    /**
     * اندازهٔ صفحهٔ تاریخچه.
     *
     * ⚠️ فهرستِ سفید، نه هر عددی از URL. `?per=100000` یعنی کلِ تاریخچهٔ یک
     * مشتریِ قدیمی در یک درخواست از دیتابیس بیرون بیاید و حافظهٔ PHP را پر کند
     * — یک DoSِ رایگان از راهِ یک پارامترِ نمایشی.
     */
    public const ACTIVITY_SIZES = [50, 100, 200];

    private static function activityPerPage(Request $request): int
    {
        $per = (int) $request->query('per', 100);

        return in_array($per, self::ACTIVITY_SIZES, true) ? $per : 100;
    }

    public function evidence(Request $request, Customer $customer): View
    {
        abort_unless($request->user()?->isAdmin() && \App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1', 403);
        return view('admin.customer-evidence', [
            'c' => $customer,
            'documents' => \App\Models\CustomerDocument::whereHas('profile', fn ($q) => $q->where('customer_id', $customer->id))
                ->with('profile')->orderByDesc('id')->paginate(30, ['*'], 'documents_page')->withQueryString(),
            'receipts' => Schema::hasColumn('bank_transfer_receipts', 'evidence_path')
                ? \App\Models\BankTransferReceipt::where('customer_id', $customer->id)->whereNotNull('evidence_path')
                    ->orderByDesc('id')->paginate(30, ['*'], 'receipts_page')->withQueryString() : null,
        ]);
    }

    public function show(Request $request, Customer $customer): View
    {
        $load = [
            'identityVerification',
            'bankAccounts',
            'profiles',
            'ipRules',
            'invoices' => fn ($q) => $q->with('items')->orderByDesc('id')->limit(50),
            'payments' => fn ($q) => $q->orderByDesc('id')->limit(50),
            'creditEntries' => fn ($q) => $q->orderByDesc('id')->limit(50),
            'tickets' => fn ($q) => $q->orderByDesc('last_reply_at')->limit(50),
        ];

        // نگهبان: جدول services تازه اضافه شده؛ روی سروری که هنوز مهاجرت
        // نکرده نباید پرونده ۵۰۰ شود
        if (Schema::hasTable('services')) {
            // invoices و مقصدِ تحویل را با هم می‌آوریم: صفحه برای هر سرویس
            // «آخرین پرداخت»، IP/DNS، نامِ زیرساختِ هاست و شناسهٔ GPU نزدِ
            // Salad را نشان می‌دهد. بی‌این eager-loadها هر ردیف چند پرس‌وجوی
            // جدا می‌زد و پروندهٔ مشتریانِ پرسرویس کند می‌شد.
            $load['services'] = fn ($q) => $q
                ->with(['invoices', 'server', 'cloudPlan', 'cloudInstance'])
                ->orderByDesc('id');
        }

        $customer->load($load);

        return view('admin.customer', [
            'c' => $customer,
            'managerEvidenceProfiles' => \App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1'
                ? \App\Models\CustomerProfile::where('customer_id', $customer->id)->orderByDesc('id')->limit(20)->get()->map(function ($profile) {
                    $profile->setRelation('dossierDocuments', \App\Models\CustomerDocument::where('customer_profile_id', $profile->id)->orderByDesc('id')->limit(30)->get());
                    return $profile;
                }) : collect(),
            'managerEvidenceReceipts' => \App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1' && Schema::hasColumn('bank_transfer_receipts', 'evidence_path')
                ? \App\Models\BankTransferReceipt::where('customer_id', $customer->id)->whereNotNull('evidence_path')->orderByDesc('id')->limit(30)->get() : collect(),
            'walletRefundHistory' => app(\App\Services\Finance\WalletRefunds::class)->hasHistory($customer->id),
            'statusChanges' => $customer->statusChanges()->limit(25)->get(),
            'creditBalance' => $customer->creditBalance(),
            'services' => $customer->relationLoaded('services') ? $customer->services : collect(),
            /*
            | دامنه‌های همین مشتری — کنارِ سرویس‌ها، چون از دیدِ پشتیبانی هر دو
            | «چیزی که این آدم خریده» هستند و تبِ جدا یعنی جایی که کسی بازش
            | نمی‌کند.
            |
            | ⚠️ نامش `customerDomains` است نه `domains`: خودِ ویو در `@php` یک
            | `$domains` می‌سازد (سرویس‌هایی که فیلدِ دامنه دارند) و متغیرِ
            | کنترلر را **سایه می‌زند**. با نامِ `domains` بلوک بی‌صدا خالی
            | رندر می‌شد — نه خطایی، نه هشداری.
            */
            'customerDomains' => Schema::hasTable('domains')
                ? Domain::where('customer_id', $customer->id)
                    ->orderByDesc('id')->limit(50)->get()
                : collect(),
            /*
            | فعالیت حالا تبِ خودش را دارد: جدول + فیلتر + صفحه‌بندی.
            |
            | ⚠️ فیلتر **سمتِ سرور** است نه مرورگر. تاریخچهٔ یک مشتریِ قدیمی
            | هزاران ردیف می‌شود؛ فرستادنِ همه به مرورگر برای فیلترِ محلی یعنی
            | صفحه‌ای که بارگذاری‌اش دقیقه‌ای طول می‌کشد و حافظه را می‌خورد.
            |
            | ⚠️ `withQueryString()` اجباری است، وگرنه صفحهٔ دومِ نتیجهٔ فیلترشده
            | فیلترها را گم می‌کند و کلِ تاریخچه را نشان می‌دهد — خرابیِ خاموشی
            | که مدیر آن را «فیلتر کار نمی‌کند» می‌بیند.
            */
            'activity' => $this->activityQuery($request, $customer),
            /*
            | 🔴 شمارشِ **کل**، جدا از نتیجهٔ فیلترشده.
            |
            | بجِ کنارِ تب باید همیشه کلِ تاریخچه را بگوید. اگر از `total()`ِ
            | نتیجهٔ فیلترشده بیاید، مدیر فیلتر می‌زند و عددِ تب هم عوض می‌شود —
            | یعنی «این مشتری ۳ رویداد دارد» در حالی که هزار تا دارد.
            */
            'activityTotal' => Schema::hasTable('activity_logs')
                ? ActivityLog::where('customer_id', $customer->id)->count()
                : 0,
            'activityFacets' => Schema::hasTable('activity_logs')
                ? [
                    'actions' => ActivityLog::where('customer_id', $customer->id)
                        ->distinct()->orderBy('action')->pluck('action')->filter()->values(),
                    'actors' => ActivityLog::where('customer_id', $customer->id)
                        ->distinct()->orderBy('actor')->pluck('actor')->filter()->values(),
                ]
                : ['actions' => collect(), 'actors' => collect()],
            'servers' => Schema::hasTable('servers')
                ? Server::where('status', 'active')->orderBy('name')->get()
                : collect(),
            'invoiceTotals' => [
                'count' => $customer->invoices->count(),
                'unpaid' => $customer->invoices->whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
                'paid' => $customer->invoices->where('status', 'paid')->sum('total'),
            ],
            /*
            | تماس‌های تلفن ابری.
            |
            | ⚠️ نگهبانِ `hasTable` مثلِ بقیهٔ بلوک‌های این صفحه: جدول تازه است و
            | روی سروری که هنوز مهاجرت نکرده، پروندهٔ مشتری نباید ۵۰۰ شود.
            |
            | ⚠️ سقفِ ۵۰ ردیف — یک مشتریِ پرتماس می‌تواند هزاران ردیف داشته باشد
            | و این صفحه از قبل سنگین است.
            */
            'calls' => Schema::hasTable('phone_calls')
                ? PhoneCall::where('customer_id', $customer->id)
                    ->orderByDesc('started_at')->orderByDesc('id')->limit(50)->get()
                : collect(),
            /*
            | 🔴 `answered = false` صریح، نه `!answered`.
            | تماسِ در جریان (`null`) از‌دست‌رفته نیست و نباید بجِ قرمز بگیرد.
            */
            'canAttachNotes' => (bool) $request->user('web')?->isStaff(),
            'notes' => Schema::hasTable('customer_notes')
                ? \App\Models\CustomerNote::where('customer_id', $customer->id)->with(['author', 'attachments'])->latest('id')->get()
                : collect(),
            'callsMissed' => Schema::hasTable('phone_calls')
                ? PhoneCall::where('customer_id', $customer->id)
                    ->where('answered', false)->count()
                : 0,
        ]);
    }

    /**
     * تغییر وضعیت حساب مشتری — فعال / معلق / بسته.
     *
     * معلق‌سازی سرویس را قطع نمی‌کند (آن جای دیگری است)، فقط دسترسیِ ورود و
     * خریدِ تازه را می‌بندد. عمل برگشت‌پذیر است، پس تأیید کافی است نه بیشتر.
     */
    public function status(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:active,pending,suspended,closed'],
            'expected_status' => ['required', 'in:active,pending,suspended,closed'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'reason.required' => 'دلیل تغییر وضعیت حساب را وارد کنید.',
            'reason.min' => 'دلیل باید حداقل ۳ نویسه باشد.',
            'reason.max' => 'دلیل نباید بیشتر از ۲۰۰۰ نویسه باشد.',
        ]);

        DB::transaction(function () use ($request, $customer, $data) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== $data['expected_status']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => 'وضعیت حساب هم‌زمان تغییر کرده است؛ صفحه را تازه کنید و دوباره بررسی کنید.',
                ]);
            }
            if ($locked->status === $data['status']) {
                return;
            }

            \App\Models\CustomerStatusChange::create([
                'customer_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'actor_name' => $request->user()->name,
                'from_status' => $locked->status,
                'to_status' => $data['status'],
                'reason' => $data['reason'],
            ]);

            $locked->forceFill([
                'status' => $data['status'],
                'session_version' => (int) $locked->session_version + 1,
                // Old remember-me cookies must not revive after an unban.
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();

            ActivityLog::record($locked->id, 'account_status',
                'تغییر وضعیت حساب از '.$data['expected_status'].' به '.$data['status']
                    .' توسط '.$request->user()->name.' — '.$data['reason'],
                $request, 'staff');
        });

        $labels = [
            'active' => 'فعال', 'pending' => 'در انتظار',
            'suspended' => 'معلق', 'closed' => 'بسته',
        ];

        return back()->with('ok', 'وضعیت مشتری به «'.$labels[$data['status']].'» تغییر کرد.');
    }

    /**
     * تنظیمِ دستیِ کیفِ پولِ مشتری — افزایش یا کاهش، با توضیحِ اجباری.
     *
     * 🔴 دفترِ اعتبار **افزودنی** است: موجودی جمعِ سطرهاست، نه یک ستونِ
     * قابلِ‌ویرایش (`Customer::creditBalance()` یک SUM است). پس «صفر کردن»
     * یعنی یک سطرِ منفی، نه پاک‌کردنِ سطرهای قبلی. تاریخچه دستکاری نمی‌شود —
     * همان چیزی که یک ماه بعد باید بشود توضیحش داد.
     *
     * 🔴 توضیح **اجباری** است. یک جابه‌جاییِ پولِ بی‌دلیل، ماه‌ها بعد قابلِ
     * بازسازی نیست: نه معلوم است بابتِ چه بوده، نه اینکه اصلاً درست بوده.
     * تنها کسی که می‌داند، همان لحظه می‌داند.
     *
     * ⚠️ موجودی منفی نمی‌شود. هیچ‌جای این سیستم موجودیِ منفی را نمی‌فهمد
     * (پرداختِ فاکتور از کیفِ پول، مترِ ساعتیِ سرورِ ابری، و APIِ مشتری همه
     * فرض می‌کنند موجودی ≥ صفر است). اجازه‌دادنش یعنی بدهیِ خاموشی که هیچ
     * صورت‌حسابی نشانش نمی‌دهد.
     *
     * ⚠️ فقط تومان. کلِ دفترِ اعتبار در این پروژه IRT است؛ ساختنِ سطرِ یورویی
     * موجودی‌ای می‌سازد که هیچ مسیرِ خرجی برایش وجود ندارد.
     */
    public function credit(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'direction' => ['required', 'in:add,subtract'],
            'amount'    => ['required', 'integer', 'min:1', 'max:100000000000'],
            'note'      => ['required', 'string', 'max:200'],
        ], [
            'note.required' => 'توضیح اجباری است — بی‌آن، این تغییر بعداً قابلِ توضیح نیست.',
            'amount.min'    => 'مبلغ باید بزرگ‌تر از صفر باشد.',
        ], ['amount' => 'مبلغ', 'note' => 'توضیح']);

        $delta = (int) $data['amount'] * ($data['direction'] === 'add' ? 1 : -1);
        $wallet = app(\App\Services\Finance\Wallet::class);
        $balance = $customer->creditBalance('IRT');

        if ($delta < 0) {
            /*
            | 🔴 M3-correct: کسرِ دستیِ مدیر هم رزروآگاه است — پولِ رزروشدهٔ
            | زندهٔ AI متعلق به درخواستِ صاحبش است و تنظیمِ دستی نبایدش بخورد.
            | گاردِ نهایی (داخلِ قفل) را Wallet می‌گیرد؛ این فقط پیامِ
            | کاربرپسند است.
            */
            $available = $wallet->availableOf($customer->id);

            if ($available + $delta < 0) {
                return back()->withErrors(
                    'موجودی منفی نمی‌شود'.($available < $balance
                        ? ' (بخشی از موجودی نزد رزروِ زنده قفل است؛ در دسترس: '.number_format($available).' تومان)'
                        : '').'. حداکثرِ قابلِ کسر: '.number_format($available).' تومان.'
                );
            }
        }

        /*
        | ⚠️ `balance_after` عکسِ لحظه‌ای است، نه منبعِ حقیقت. اگر دو مدیر
        | هم‌زمان تنظیم کنند این عدد ممکن است گمراه باشد، ولی موجودیِ واقعی
        | (SUM) درست می‌مانَد. برای همین هیچ‌جا از این ستون تصمیم گرفته نمی‌شود.
        | 🔴 M3-correct: نوشتن از Wallet می‌گذرد (قفلِ مشتری + گاردِ رزروآگاه).
        */
        try {
            if ($delta > 0) {
                $wallet->credit($customer->id, 'IRT', $delta, 'adjustment', null, $data['note']);
            } else {
                $wallet->debit($customer->id, 'IRT', -$delta, 'adjustment', null, $data['note']);
            }
        } catch (\App\Services\Finance\WalletException) {
            return back()->withErrors(
                'موجودی منفی نمی‌شود (موجودی هم‌زمان تغییر کرد یا نزد رزروِ زنده قفل است).'
            );
        }

        \App\Models\ActivityLog::record(
            $customer->id,
            'credit_adjust',
            ($delta > 0 ? 'افزایشِ ' : 'کاهشِ ').number_format(abs($delta)).' تومان اعتبار توسط «'
                .($request->user()->name ?: 'مدیر').'» — '.$data['note'],
            $request,
            'staff',
        );

        return back()->with('ok',
            ($delta > 0 ? 'افزایشِ ' : 'کاهشِ ').number_format(abs($delta))
            .' تومان ثبت شد. موجودیِ جدید: '.number_format($balance + $delta).' تومان.');
    }

    /**
     * فعال/غیرفعال کردنِ نمایندگیِ دامنه + تنظیم‌های اختصاصیِ آن مشتری.
     *
     * 🔴 چرا مدیر روشنش می‌کند و نه خودِ مشتری: نمایندگی یک **قرارداد** است.
     * حسابِ نماینده با یک درخواستِ HTTP از اعتبارش دامنهٔ واقعی می‌خرد، و
     * مسئولیتِ سوءاستفاده (فیشینگ/اسپم روی دامنه‌ای که نماینده ثبت کرده) در
     * برابرِ رجیسترار پای ماست. چک‌باکسِ خودسرویس یعنی این مسئولیت را کسی
     * می‌پذیرد که هیچ توافقی امضا نکرده.
     *
     * ⚠️ `reseller_bonus_pct` از **کفِ حاشیه** عبور نمی‌کند — همان گیتی که
     * تخفیفِ سطح را می‌گیرد این را هم می‌گیرد (`ResellerPricing`). پس یک
     * «۴۰٪ به این آقا بده»ی شفاهی نمی‌تواند پسوندِ کم‌حاشیه را زیرِ قیمتِ خرید
     * بفروشد. سقفِ ۵۰ این‌جا فقط محافظِ اشتباهِ تایپی است.
     */
    public function reseller(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'is_reseller' => ['nullable', 'boolean'],
            'level' => ['nullable', 'string', 'max:24'],
            'bonus_pct' => ['nullable', 'integer', 'min:0', 'max:50'],
            'daily_cap_irt' => ['nullable', 'integer', 'min:0'],
        ]);

        $program = app(ResellerProgram::class);
        $on = (bool) ($data['is_reseller'] ?? false);

        $customer->forceFill([
            'is_reseller' => $on,
            'reseller_joined_at' => $on ? ($customer->reseller_joined_at ?? now()) : null,
            'reseller_bonus_pct' => (int) ($data['bonus_pct'] ?? 0),
            'reseller_daily_cap_irt' => (int) ($data['daily_cap_irt'] ?? 0),
        ])->save();

        if (! $on) {
            return back()->with('ok', 'نمایندگیِ دامنه برای این مشتری غیرفعال شد.');
        }

        /*
        | سطحِ دستیِ مدیر مقدم است؛ وگرنه سطح از روی حجمِ واقعی حساب می‌شود.
        |
        | ⚠️ بدونِ این محاسبه، نمایندهٔ تازه‌فعال‌شده با `reseller_level = null`
        | می‌مانَد و `levelByKey(null)` او را روی پلهٔ پایه می‌گذارد — یعنی
        | مشتری‌ای که سال‌ها با ما کار کرده، روزِ اولِ نمایندگی صفر تخفیف
        | می‌گیرد و ما را بدقول می‌داند.
        */
        if (filled($data['level'] ?? null)) {
            $customer->forceFill([
                'reseller_level' => $program->levelByKey($data['level'])['key'],
                'reseller_level_reviewed_at' => now(),
                'reseller_level_locked_until' => null,
            ])->save();
        } else {
            $program->review($customer->refresh());
        }

        $level = $program->currentLevel($customer->refresh());

        return back()->with('ok', 'نمایندگیِ دامنه فعال شد — سطح: '
            .(lc($level['name'] ?? []) ?: $level['key'])
            .' · تخفیف: '.$program->discountPct($customer).'٪');
    }

    /**
     * تغییر رمز عبور مشتری توسط مدیر.
     *
     * رمز به‌صورت متن وارد فرم می‌شود ولی هرگز خام ذخیره نمی‌شود — cast مدل
     * (password => hashed) آن را هش می‌کند. مشتری با پیامک و بله خبردار می‌شود
     * که رمزش عوض شده؛ اگر کار خودش نبوده، فوراً می‌فهمد.
     */
    public function password(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:200'],
        ], [], ['password' => 'رمز عبور']);

        $customer->password = $data['password'];   // cast خودش hash می‌کند
        $customer->save();

        try {
            app(CustomerNotifier::class)->event(
                $customer,
                'password_changed',
                [],
                'رمز عبور حساب سرورنت شما توسط پشتیبانی تغییر کرد. اگر این کار را درخواست نکرده‌اید، فوراً با ما تماس بگیرید.',
            );
        } catch (\Throwable) {
            // اعلان نباید تغییر رمز را بشکند
        }

        ActivityLog::record($customer->id, 'password',
            __('ui.act_pw_staff', [], $customer->locale ?: 'fa'), $request, 'staff');

        return back()->with('ok', 'رمز عبور مشتری تغییر کرد و به او اطلاع داده شد.');
    }

    /** Values never enter the profile HTML, a redirect or the session. */
    public function revealNationalId(Request $request, Customer $customer): JsonResponse
    {
        abort_unless(\App\Services\Mcp\AdminAccess::owner($request->user('web')), 403);

        return $this->disclose($request, $customer, 'national_id_revealed', 'کد ملی', 10,
            fn () => $customer->identityVerification?->nationalId());
    }

    /** Both the current and legacy card endpoints use this exact access check. */
    public function revealCard(Request $request, Customer $customer, BankAccount $account): JsonResponse
    {
        abort_unless($request->user('web')?->isAdmin(), 403);
        abort_unless((int) $account->customer_id === (int) $customer->id, 404);

        return $this->disclose($request, $customer, 'bank_card_revealed', 'شماره کارت بانکی', 16,
            fn () => str_replace([' ', '-'], '', (string) $account->card_number_enc));
    }

    private function disclose(Request $request, Customer $customer, string $action, string $label, int $digits, \Closure $read): JsonResponse
    {
        abort_unless($request->expectsJson(), 406);
        $actor = (int) $request->user('web')->getKey();
        $key = 'customer-disclosure:'.$actor;
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429);
        RateLimiter::hit($key, 600);

        try {
            $value = (string) $read();
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            $value = '';
        }
        if (strlen($value) !== $digits || ! ctype_digit($value)) {
            return response()->json(['error' => 'unavailable'], 404, ['Cache-Control' => 'private, no-store']);
        }

        // Record access before releasing the value. Never log the value or flash it.
        $event = ActivityLog::create([
            'customer_id' => $customer->id,
            'actor' => 'staff',
            'action' => $action,
            'description' => 'مدیر درخواست نمایش '.$label.' را ثبت کرد.',
            'ip' => $request->ip(),
        ]);
        abort_unless($event->exists, 503);
        // Keep staff identifiers out of customer-facing activity descriptions.
        \Illuminate\Support\Facades\Log::info('admin.customer.disclosure', [
            'staff_id' => $actor, 'activity_id' => $event->getKey(), 'action' => $action,
        ]);

        return response()->json(['value' => $value], 200, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * حذف کامل مشتری.
     *
     * ⚠️ بازگشت‌ناپذیر و بدون soft-delete. برای حفظِ منافعِ شرکت، مشتریِ دارای
     * سابقهٔ مالی (فاکتورِ پرداخت‌شده یا ماندهٔ اعتبار) هرگز حذف نمی‌شود — به‌جایش
     * باید حسابش «بسته» شود. حذفِ واقعی فقط برای مشتریِ بدونِ سابقهٔ مالی است و
     * در یک تراکنش انجام می‌شود؛ جدول‌هایِ بدونِ کلیدِ خارجیِ آبشاری دستی پاک
     * می‌شوند تا سطرِ یتیم نماند.
     */
    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        // حذفِ برگشت‌ناپذیر فقط برای مدیر (نه نویسنده) — مثلِ مدیریتِ کاربرانِ پنل
        abort_unless($request->user()->isAdmin(), 403);

        if ($customer->notes()->has('attachments')->exists()) {
            return back()->withErrors('این پرونده دارای اسناد بایگانی‌شده است و حذف نمی‌شود.');
        }
        $hasPaid = $customer->invoices()->where('status', 'paid')->exists();
        // اعتبار در هر ارزی (نه فقط تومان) — برای اطمینان از نبودِ سابقهٔ مالی
        $anyCredit = (int) CreditEntry::where('customer_id', $customer->id)->sum('amount');

        $hasRefundHistory = app(\App\Services\Finance\WalletRefunds::class)->hasHistory($customer->id);
        $hasUpgradeHistory = Schema::hasTable('hosting_upgrades') && \App\Models\HostingUpgrade::whereHas('service',
            fn ($q) => $q->where('customer_id', $customer->id))->exists();
        if ($hasPaid || $anyCredit !== 0 || $hasRefundHistory || $hasUpgradeHistory) {
            return back()->withErrors(
                'این مشتری سابقهٔ مالی (فاکتور پرداخت‌شده یا ماندهٔ اعتبار) دارد و حذف نمی‌شود. '
                .'برای مسدودسازی، وضعیت حساب را روی «بسته» بگذارید.'
            );
        }

        $code = $customer->code;

        DB::transaction(function () use ($customer) {
            // جدول‌های بدونِ FK آبشاری — دستی پاک می‌شوند (services / bank_transfer_receipts / activity_logs)
            if (Schema::hasTable('services')) {
                Service::where('customer_id', $customer->id)->delete();
            }
            if (Schema::hasTable('bank_transfer_receipts')) {
                BankTransferReceipt::where('customer_id', $customer->id)->delete();
            }
            if (Schema::hasTable('activity_logs')) {
                ActivityLog::where('customer_id', $customer->id)->delete();
            }

            // بقیه (فاکتور، آیتم، پرداخت، پروفایل، هویت، تیکت، اعتبار، …) با FK آبشاری پاک می‌شوند
            $customer->delete();
        });

        return redirect()->route('admin.customers')->with('ok', 'مشتری '.$code.' به‌طور کامل حذف شد.');
    }

    /**
     * حذف یک فاکتور توسط مدیر.
     *
     * فقط فاکتورِ پرداخت‌نشده (بدونِ هیچ پولِ نشسته) حذف می‌شود؛ فاکتورِ
     * پرداخت‌شده/جزئی هرگز — تا سابقهٔ مالی/مالیاتی محفوظ بماند. اگر فاکتور
     * برای سرویسی بوده که هنوز فعال نشده، آن سرویس هم لغو می‌شود.
     */
    public function destroyInvoice(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($invoice->kind === 'hosting_upgrade') {
            return back()->withErrors('فاکتور ارتقای هاست برای حفظ سابقهٔ مالی حذف نمی‌شود؛ در صورت نیاز آن را لغو کنید.');
        }

        if (! $invoice->isDeletable()) {
            return back()->withErrors('این فاکتور پرداخت‌شده یا جزئی است و حذف نمی‌شود. فقط فاکتورِ پرداخت‌نشده حذف می‌شود.');
        }

        $customerId = $invoice->customer_id;
        $number = $invoice->number;

        // سرویسِ منتظرِ همین فاکتور را هم لغو کن (سرویسِ فعال دست‌نخورده می‌ماند)
        if ($invoice->service_id && Schema::hasTable('services')) {
            $service = Service::find($invoice->service_id);
            if ($service && in_array($service->status, ['pending', 'awaiting_provision'], true)) {
                $service->status = 'cancelled';
                $service->save();
            }
        }

        /*
        | 🔴 همان قاعدهٔ مسیرِ مشتری: دامنهٔ پرداخت‌نشده باید آزاد شود.
        |
        | ⚠️ این‌جا حتی مهم‌تر است، چون `invoices.domain_id` با `nullOnDelete` بسته
        | شده — یعنی با حذفِ فاکتور، تنها نخِ اتصال هم پاره می‌شود و آن ردیفِ
        | دامنه دیگر **هیچ ردی** ندارد که بشود بعداً پیدایش کرد. اگر همین‌جا
        | نبندیمش، آن نام تا ابد در سامانه قفل می‌مانَد.
        */
        if ($invoice->domain_id && Schema::hasTable('domains')) {
            Domain::where('id', $invoice->domain_id)
                ->where('status', 'pending')
                ->where('provision_status', 'none')
                ->update(['status' => 'cancelled', 'updated_at' => now()]);
        }

        // آیتم‌ها و تلاش‌های پرداختِ ناموفق با FK آبشاری پاک می‌شوند
        $invoice->delete();

        return redirect()->route('admin.customer', $customerId)->with('ok', 'فاکتور '.$number.' حذف شد.');
    }
}
