<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessEntry;
use App\Models\FinanceVoucher;
use App\Models\Service;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\FinanceFilter;
use App\Services\Finance\FinanceControlCenter;
use App\Support\FinanceDates;
use App\Support\ManualToman;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * داشبورد مالی کسب‌وکار — سمت صاحب.
 *
 * «چقدر سرمایه گذاشتم، چقدر سود کردم، چقدر مالیات گرفتم و دادم» — همه از
 * دفتر مالی واقعی (BusinessLedger)، نه عدد دستی.
 */
class FinanceController extends Controller
{
    public function __construct(private BusinessLedger $ledger) {}

    public function index(Request $request): View
    {
        $filter = FinanceFilter::fromRequest($request);
        $entries = $this->ledger->ready() ? $filter->apply(BusinessEntry::query()) : null;

        $center = app(FinanceControlCenter::class);
        $controls = null;
        try {
            if ($center->available()) {
                $controls = $center->dashboard($filter);
            }
        } catch (\Throwable $e) {
            // A missing reporting dependency must not disable the existing ledger.
            report($e);
        }

        return view('admin.finance', [
            'controls' => $controls,
            'ready' => $this->ledger->ready(),
            'range' => $filter->values['range'],
            'filters' => $filter->values,
            'summary' => $this->ledger->summary(filter: $filter),
            'trend' => $this->ledger->monthlyTrend(6, $filter),
            'recent' => $entries?->orderByDesc('occurred_at')->orderByDesc('id')->paginate(50)->withQueryString() ?? collect(),
            'categories' => BusinessLedger::EXPENSE_CATEGORIES,
            'filterCategories' => collect(BusinessLedger::EXPENSE_CATEGORIES)->merge($this->ledger->ready() ? BusinessEntry::whereNotNull('category')->distinct()->pluck('category') : [])->unique()->sort()->values()->all(),
            'churn' => $this->churnReasons(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filter = FinanceFilter::fromRequest($request);

        if ($request->has('sheet')) {
            $sheet = $request->query('sheet');
            abort_unless(in_array($sheet, ['zarinpal', 'invoices', 'suppliers', 'trial', 'bank'], true), 422);
            $center = app(FinanceControlCenter::class);
            abort_unless($center->available(), 409);
            $preview = $request->boolean('preview');
            abort_if(($sheet === 'bank' && ! $preview) || ($preview && ! in_array($sheet, ['zarinpal', 'invoices', 'bank'], true)), 422);
            $rows = match ($sheet) {
                'zarinpal' => $center->zarinpal($filter),
                'invoices' => $center->invoices($filter),
                'suppliers' => $center->suppliers($filter),
                'bank' => $center->bankCredits(),
                'trial' => $center->trial($filter),
            };
            $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
            if ($preview) {
                // IDs, refs and amounts stay lossless through JSON and browser BigInt.
                return response()->stream(function () use ($rows) {
                    echo '[';
                    $sep = '';
                    foreach ($rows as $row) {
                        echo $sep.json_encode(array_map(fn ($v) => is_int($v) ? (string) $v : $v, $row), JSON_THROW_ON_ERROR);
                        $sep = ',';
                    }
                    echo ']';
                }, 200, $headers + ['Content-Type' => 'application/json']);
            }

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                $first = true;
                foreach ($rows as $row) {
                    if ($first) {
                        fputcsv($out, array_keys($row), escape: '');
                        $first = false;
                    }
                    fputcsv($out, array_map(static function ($value) {
                        return is_string($value) && preg_match('/^[\s\p{C}]*[=+@\-]/u', $value) ? "'".$value : $value;
                    }, $row), escape: '');
                }
                if ($first) {
                    fputcsv($out, ['no_records_in_period'], escape: '');
                }
                fclose($out);
            }, 'servernet-'.$sheet.'-'.now('Asia/Tehran')->format('Ymd-His').'.csv', $headers + ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($filter) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Date (Tehran)', 'Kind', 'Category', 'Currency', 'Amount (minor units)', 'Direction', 'Source type', 'Source ID', 'Note'], escape: '');
            if ($this->ledger->ready()) {
                foreach ($filter->apply(BusinessEntry::query())->orderBy('id')->lazyById(500) as $e) {
                    $note = (string) $e->note;
                    if (preg_match('/^[\s]*[=+@\-]/u', $note)) {
                        $note = "'".$note;
                    }
                    fputcsv($out, [$e->id, $e->occurred_at->toDateString(), $e->kind, $e->category, $e->currency_code, $e->amount, $e->direction, $e->source_type, $e->source_id, $note], escape: '');
                }
            }
            fclose($out);
        }, 'servernet-ledger-'.now('Asia/Tehran')->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * چرا مشتری‌ها سرورشان را حذف کردند — شمارشِ کدهای پایدار.
     *
     * ═══ چرا این‌جا و نه یک صفحهٔ تازه ═══
     *
     * صفحه‌ای که مدیر باز نمی‌کند، گزارشی است که وجود ندارد. این‌جا کنارِ سود و
     * زیان می‌نشیند، چون همان جنسِ سؤال است: پول از کجا می‌رود.
     *
     * ⚠️ ستون‌ها با مهاجرتِ دستیِ کارفرما ساخته می‌شوند. تا آن لحظه این متد
     * **باید** خالی برگردد و هیچ کوئری‌ای نزند، وگرنه کلِ صفحهٔ مالی ۵۰۰ می‌دهد
     * — یعنی یک بخشِ آماری، داشبوردِ اصلیِ کسب‌وکار را می‌خواباند.
     *
     * ⚠️ «بی‌پاسخ» جدا شمرده می‌شود و در نمودار پنهان نمی‌ماند: اگر نودوپنج
     * درصد چیزی نگویند، درصدهای بقیه بی‌معنی‌اند و مدیر باید همین را ببیند.
     *
     * @return array{total:int,answered:int,silent:int,rows:array<int,array{code:string,label:string,count:int,pct:int}>,notes:Collection<int,Service>}|array{}
     */
    private function churnReasons(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'terminate_reason')) {
            return [];
        }

        $terminated = Service::whereIn('status', ['terminated', 'cancelled']);

        $counts = (clone $terminated)->whereNotNull('terminate_reason')
            ->selectRaw('terminate_reason, COUNT(*) as n')
            ->groupBy('terminate_reason')
            ->pluck('n', 'terminate_reason');

        $answered = (int) $counts->sum();
        $total = (int) (clone $terminated)->count();

        // ترتیبِ نمایش = ترتیبِ خودِ فهرست، نه ترتیبِ شمارش. با مرتب‌سازی روی
        // عدد، جای گزینه‌ها هر هفته عوض می‌شد و مقایسهٔ چشمیِ دو بازه سخت.
        $rows = [];

        foreach (Service::TERMINATE_REASONS as $code => $label) {
            $n = (int) ($counts[$code] ?? 0);

            if ($n === 0) {
                continue;
            }

            $rows[] = [
                'code' => $code,
                'label' => $label,
                'count' => $n,
                'pct' => $answered > 0 ? (int) round($n * 100 / $answered) : 0,
            ];
        }

        return [
            'total' => $total,
            'answered' => $answered,
            'silent' => max(0, $total - $answered),
            'rows' => $rows,
            // متنِ آزاد جداست و عمداً فقط چند تای آخر: این ستون برای شمارش نیست،
            // برای خواندنِ حرفِ مشتری است.
            'notes' => (clone $terminated)->whereNotNull('terminate_reason_note')
                ->orderByDesc('cancelled_at')->orderByDesc('id')->limit(8)->get(),
        ];
    }

    /**
     * ثبت دستی — سرمایه، هزینه، برداشت، پرداخت مالیات.
     *
     * مبلغ به تومان گرفته می‌شود (همان که صاحب در ذهن دارد) و چون واحد پایه
     * تومان است، بدون تبدیل ذخیره می‌شود.
     */
    public function store(Request $request): RedirectResponse
    {
        FinanceDates::normalize($request, ['occurred_at']);
        $amount = ManualToman::parse($request->input('amount'));
        if ($amount === null) {
            return back()->withInput()->withErrors(['amount' => __('finance_center.whole_toman')]);
        }
        $request->merge(['amount' => $amount]);
        $data = $request->validate([
            'entry_key' => ['sometimes', 'required', 'uuid'],
            'kind' => ['required', 'in:capital,expense,withdrawal,tax_paid'],
            'amount' => ['required', 'integer', 'min:1'],
            'category' => ['nullable', 'in:'.implode(',', BusinessLedger::EXPENSE_CATEGORIES)],
            'occurred_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], [
            'amount' => 'مبلغ',
            'kind' => 'نوع',
        ]);

        // دسته فقط برای هزینه معنی دارد
        $category = $data['kind'] === 'expense' ? ($data['category'] ?? 'other') : null;

        // One submission per rendered form, even when a browser repeats the POST.
        $key = isset($data['entry_key']) ? 'finance:manual:'.$request->user()->id.':'.$data['entry_key'] : null;
        if ($key && !Cache::add($key, true, now()->addDay())) {
            return back()->withErrors(['entry' => __('finance_center.already_sent')]);
        }
        $entry = $this->ledger->manual(
            $data['kind'],
            (int) $data['amount'],
            $category,
            isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now(),
            $data['note'] ?? null,
            $request->user()->id,
        );

        if ($entry === null) {
            if ($key) {
                Cache::forget($key);
            }
            return back()->withInput()->withErrors(['amount' => 'ثبت انجام نشد — شاید جدول دفتر مالی هنوز ساخته نشده است.']);
        }

        return back()->with('ok', 'ثبت شد.');
    }

    /** بازهٔ تاریخ برای فیلتر داشبورد */
    private function range(string $range): array
    {
        return match ($range) {
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
            'year' => [now()->startOfYear(), now()->endOfYear()],
            default => [null, null],   // کل تاریخچه
        };
    }

    public function destroy(BusinessEntry $entry): RedirectResponse
    {
        /*
        | ردیفی که به یک **پرداختِ واقعی** وصل است حذف نمی‌شود؛ حذفش یعنی
        | ناسازگاری با دفترِ پرداخت.
        |
        | 🔴 شرط عمداً `source_id` است و نه `isAuto()`.
        |
        | `isAuto()` فقط می‌گوید «کاربر نساخته»، و از مرداد ۱۴۰۵ ردیف‌های
        | خودکارِ دیگری هم داریم که به هیچ پرداختی وصل نیستند: اجارهٔ ماهانهٔ
        | سرور (`servers:post-rent`). با شرطِ قبلی، یک غلطِ تایپی در مبلغِ
        | اجاره **برای همیشه** در دفتر می‌مانْد — نه حذف می‌شد، نه به‌روز
        | (`firstOrCreate` ردیفِ موجود را دست نمی‌زند) و نه روتِ ویرایشی وجود
        | دارد. یعنی سود و مالیات تا ابد غلط می‌ماندند.
        |
        | حذفِ ردیفِ اجاره بی‌خطر است: اجرای بعدیِ همان کرون، همان ماه را با
        | مبلغِ اصلاح‌شده دوباره می‌نشاند.
        */
        if ($entry->source_id !== null || (Schema::hasTable('finance_vouchers') && FinanceVoucher::where(fn ($q) => $q->where('business_entry_id', $entry->id)->orWhere('adjusts_entry_id', $entry->id))->exists())) {
            return back()->withErrors(['entry' => 'ردیف خودکار (درآمد/مالیات) حذف نمی‌شود؛ به پرداخت واقعی وصل است.']);
        }

        $entry->delete();

        return back()->with('ok', 'ردیف حذف شد.');
    }
}
