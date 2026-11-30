<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Server;
use App\Models\Service;
use App\Services\Billing\ComplimentaryServices;
use App\Services\Billing\RenewalTerms;
use App\Services\Billing\UndeliveredRefund;
use App\Services\Cloud\CloudProvisioner;
use App\Services\Provisioning\HetznerStorageCosts;
use App\Services\Provisioning\ProvisioningService;
use App\Services\Provisioning\RcloneStorageCosts;
use App\Support\ErrorTracker;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * فروش و مدیریت سرویس‌های مشتری — سمت کارکنان.
 *
 * جریان کارفرما: در پروندهٔ مشتری یک سرویس می‌سازد (نام، توضیحات، مبلغ،
 * دوره). سیستم همان لحظه یک **پیش‌فاکتور** می‌سازد؛ سرویس در حالت «منتظر
 * پرداخت» می‌ماند تا مشتری پرداخت کند و آن‌گاه خودکار فعال می‌شود
 * (در PaymentService، هنگام تسویه).
 */
class ServiceController extends Controller
{
    /**
     * فروش سرویس به یک مشتری + ساخت پیش‌فاکتور، همه در یک تراکنش.
     */
    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'tax_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cycle' => ['required', Rule::in(Service::cycles())],
            // تحویلِ خودکار (اختیاری): اگر سروری انتخاب شود، پس از پرداخت خودکار
            // روی آن ساخته می‌شود. نام‌کاربری/رمز اگر خالی باشند خودکار ساخته می‌شوند.
            'server_id' => ['nullable', 'integer', 'exists:servers,id'],
            'plan' => ['nullable', 'string', 'max:80'],
            'username' => ['nullable', 'string', 'max:64', 'regex:/^[a-z][a-z0-9]{0,15}$/'],
            'domain' => ['nullable', 'string', 'max:190'],

            /*
            | تاریخِ صدور به **شمسی** وارد می‌شود و **میلادی** ذخیره می‌شود.
            |
            | ⚠️ سه فیلدِ جدا و نه یک رشتهٔ «۱۴۰۵/۰۵/۲۰»: پارسِ رشتهٔ تاریخ یعنی
            | تصمیم‌گیری دربارهٔ جداکننده، رقمِ فارسی/لاتین، و صفرِ ابتدایی —
            | سه جای اضافه برای اشتباه، روی فیلدی که سندِ حسابداری می‌سازد.
            */
            'issued_jy' => ['nullable', 'integer', 'min:1300', 'max:1500'],
            'issued_jm' => ['nullable', 'integer', 'min:1', 'max:12'],
            'issued_jd' => ['nullable', 'integer', 'min:1', 'max:31'],

            // تخفیفِ درصدی روی مبلغِ سرویس
            'discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'name' => 'نام سرویس', 'price' => 'مبلغ', 'cycle' => 'دوره',
            'username' => 'نام‌کاربری', 'domain' => 'دامنه',
            'issued_jy' => 'سال صدور', 'issued_jm' => 'ماه صدور',
            'issued_jd' => 'روز صدور', 'discount_pct' => 'درصد تخفیف',
        ]);

        /*
        |----------------------------------------------------------------------
        | شمسی → میلادی، **فقط این‌جا**
        |----------------------------------------------------------------------
        |
        | کارفرما: «شمسی وارد کنم ولی میلادی در دیتابیس ذخیره شود.»
        |
        | ⚠️ تبدیل در PHP انجام می‌شود و نه در مرورگر — قاعدهٔ ثبت‌شدهٔ پروژه:
        | دو پیاده‌سازیِ جلالی روزی یک روز اختلاف پیدا می‌کنند، و این‌جا آن یک
        | روز روی تاریخِ سندِ حسابداری می‌نشیند.
        |
        | ⚠️ `Jalali::toGregorian` تاریخِ ناموجود را نمی‌شناسد (مثلاً ۳۱ اسفند)،
        | پس **پیش از تبدیل** با `daysInMonth` سنجیده می‌شود. بی‌این، ۳۱ اسفند
        | بی‌صدا به فروردین سُر می‌خورد و فاکتور تاریخِ اشتباه می‌گرفت.
        */
        $issuedAt = null;

        if (filled($data['issued_jy'] ?? null) && filled($data['issued_jm'] ?? null) && filled($data['issued_jd'] ?? null)) {
            [$jy, $jm, $jd] = [(int) $data['issued_jy'], (int) $data['issued_jm'], (int) $data['issued_jd']];

            if ($jd > Jalali::daysInMonth($jy, $jm)) {
                return back()->withInput()->withErrors([
                    'issued_jd' => 'این روز در ماهِ انتخاب‌شده وجود ندارد.',
                ]);
            }

            $issuedAt = Jalali::startOfDay(
                $jy, $jm, $jd, config('calendar.display_timezone', 'Asia/Tehran')
            );

            // ⚠️ همان قاعدهٔ قبلی: فاکتورِ **آینده** سندی است که هنوز صادر نشده.
            if ($issuedAt->isAfter(now())) {
                return back()->withInput()->withErrors([
                    'issued_jd' => 'تاریخِ صدور نمی‌تواند در آینده باشد.',
                ]);
            }
        }

        $taxPct = (int) ($data['tax_percent'] ?? 0);

        /*
        |----------------------------------------------------------------------
        | 🔴 تخفیف روی **قیمتِ سرویس** می‌نشیند، نه فقط روی فاکتورِ اول
        |----------------------------------------------------------------------
        |
        | وسوسه‌انگیز است که تخفیف را فقط از مبلغِ فاکتور کم کنیم. ولی
        | `services.price` همان عددی است که `services:renew-due` هر دوره
        | فاکتور می‌کند. اگر تخفیف بیرونِ آن بماند، مشتری دورهٔ اول را با
        | تخفیف می‌دهد و از دورهٔ دوم **بی‌خبر** قیمتِ کامل می‌گیرد — و آن را
        | ما هیچ‌جا اعلام نکرده‌ایم.
        |
        | پس قیمتِ ذخیره‌شده همان قیمتِ تخفیف‌خورده است و توضیحِ سرویس می‌گوید
        | تخفیف چقدر بوده. اگر روزی تخفیفِ «فقط دورهٔ اول» لازم شد، باید یک
        | فیلدِ جدا با تاریخِ انقضا باشد، نه دستکاریِ همین عدد.
        |
        | ⚠️ گردکردن به **پایین** (`floor`) به نفعِ مشتری است و از عددِ اعشاری
        | روی فاکتور جلوگیری می‌کند.
        */
        $discountPct = (float) ($data['discount_pct'] ?? 0);
        $listPrice = (int) $data['price'];
        $price = $discountPct > 0
            ? (int) floor($listPrice * (100 - $discountPct) / 100)
            : $listPrice;

        $note = $discountPct > 0
            ? 'قیمتِ پایه '.fa_num(number_format($listPrice)).' تومان با '
                .fa_num(rtrim(rtrim(number_format($discountPct, 2, '.', ''), '0'), '.')).'٪ تخفیف'
            : null;

        $service = DB::transaction(function () use ($customer, $data, $taxPct, $request, $price, $note, $issuedAt) {
            $service = Service::create([
                'customer_id' => $customer->id,
                'name' => $data['name'],
                'description' => trim(($data['description'] ?? '')."\n".($note ?? '')) ?: null,
                'currency_code' => 'IRT',
                'price' => $price,
                'tax_percent' => $taxPct,
                'cycle' => $data['cycle'],
                'status' => 'pending',
                'created_by' => $request->user()?->id,
                'server_id' => $data['server_id'] ?? null,
                'plan' => $data['plan'] ?? null,
                'username' => $data['username'] ?? null,
                'domain' => $data['domain'] ?? null,
            ]);

            $this->issueInvoice($service, $issuedAt);

            return $service;
        });

        ActivityLog::forService($service, 'purchase',
            'سرویس «'.$service->name.'» توسط مدیر ('.($request->user()?->name ?: 'مدیر').') فروخته و پیش‌فاکتور صادر شد',
            'staff', $request);

        return redirect("/admin/customers/{$customer->id}")
            ->with('ok', 'سرویس «'.$service->name.'» ساخته شد و پیش‌فاکتور صادر گردید. پس از پرداخت مشتری، خودکار فعال می‌شود.');
    }

    /**
     * حذفِ کاملِ یک سرویسِ لغوشده‌ای که هرگز ساخته نشده.
     *
     * ⚠️ گیت از **مدل** می‌آید. تکرارِ شرط‌ها این‌جا یعنی دو تعریف که روزی
     * واگرا می‌شوند — و یک طرفِ واگرایی، پاک‌کردنِ سابقهٔ مالی است.
     */
    public function destroy(Request $request, Service $service): RedirectResponse
    {
        $customerId = $service->customer_id;

        if (! $service->isDeletable()) {
            return back()->with('err',
                'این سرویس قابلِ حذف نیست: یا هنوز زنده است، یا تحویل شده، یا پرداختی روی آن ثبت است.');
        }

        $name = $service->name;

        DB::transaction(function () use ($service) {
            /*
            | فاکتورهای **پرداخت‌نشده** با سرویس می‌روند: بی‌سرویس، فاکتوری که
            | به هیچ‌چیز اشاره نمی‌کند در فهرستِ مشتری می‌مانَد و او را گیج
            | می‌کند. فاکتورِ پرداخت‌شده اصلاً به این‌جا نمی‌رسد — `isDeletable()`
            | جلویش را گرفته.
            */
            Invoice::where('service_id', $service->id)->where('paid', '<=', 0)->delete();

            $service->delete();
        });

        // ⚠️ ردیفِ سرویس رفته، پس لاگ به **مشتری** می‌چسبد نه به سرویس؛
        //    وگرنه تنها سندِ این حذف به یک شناسهٔ ناموجود اشاره می‌کرد.
        ActivityLog::record($customerId, 'service_delete',
            'سرویسِ «'.$name.'» توسط مدیر ('.($request->user()?->name ?: 'مدیر').') حذف شد',
            $request, 'staff');

        return redirect("/admin/customers/{$customerId}")
            ->with('ok', 'سرویس «'.$name.'» حذف شد.');
    }

    /**
     * صدور یک فاکتور برای یک دورهٔ سرویس (اولین صدور یا تمدید).
     *
     * public و static-مانند تا فرمان تمدیدِ دوره‌ای هم بتواند از همین منطق
     * استفاده کند — یک جای واحد برای «فاکتور یک سرویس چه شکلی است».
     */
    /**
     * @param  Carbon|null  $issuedAt  تاریخِ صدورِ دلخواه (فقط گذشته)
     */
    /**
     * 🔴 محافظِ تمدید — سرویسِ فروخته‌شده نباید با جهشِ ارز زیرِ بهای تمام‌شده
     * تمدید شود.
     *
     * کفِ `Product::priceForCycle()` فقط لحظهٔ **فروش** را می‌پوشاند. بعد از آن
     * عدد در `services.price` قفل می‌شود و `services:renew-due` تا ابد همان را
     * صورت‌حساب می‌کند — در حالی که اجارهٔ باکس به یورو است و نرخ حرکت می‌کند.
     * (در فاصلهٔ چند ساعتِ همین کار، یورو از ۲۵۷٬۴۰۰ به ۲۶۲٬۸۰۰ رفت.)
     *
     * پس هر بار که فاکتورِ تمدید صادر می‌شود، قیمت با کفِ **امروز** سنجیده
     * می‌شود.
     *
     * ⚠️ فقط بالا می‌رود، هرگز پایین نمی‌آید — همان قاعدهٔ
     * `ResellerOrderService::renewFloor()`: تخفیفِ اضافه تصمیمِ کارفراست، نه
     * کارِ خودکارِ کد.
     *
     * ⚠️ فقط سرویسی که پلنش به فضای هتزنر نگاشت دارد. برای بقیه `floorToman()`
     * صفر می‌دهد و این متد بی‌اثر است — «کفی نداریم» نه «رایگان».
     *
     * ⚠️ فقط تومان. کف تومانی است و اعمالش روی سرویسِ یورویی یعنی عددِ یورو با
     * عددِ تومان مقایسه شود — خرابیِ صامتی که مبلغ را هزاران برابر می‌کند.
     *
     * @return array{old:int,new:int}|null اگر بالا رفت
     */
    private function holdRenewalAboveCost(Service $service): ?array
    {
        if (($service->currency_code ?: 'IRT') !== 'IRT') {
            return null;
        }

        $months = Service::monthsIn((string) $service->cycle);

        if ($months <= 0) {
            return null;   // «یک‌بار» دوره ندارد، پس تمدیدی هم ندارد
        }

        if (\App\Services\Cloud\RobotGpuSales::handles($service)) {
            $old = (int) $service->price;
            $new = app(\App\Services\Billing\CloudRenewalPrice::class)->quote($service);
            if ($old === $new) { return null; }
            $service->forceFill(['price' => $new])->save();
            ActivityLog::forService($service, 'renew', 'Dedicated GPU renewal price refreshed: '.$old.' → '.$new.' IRT.', 'system');
            return ['old' => $old, 'new' => $new];
        }

        $floor = max(
            app(HetznerStorageCosts::class)
                ->floorToman((string) $service->plan, $months),
            app(RcloneStorageCosts::class)
                ->floorForService($service, $months),
        );
        if (filled($service->cloud_plan_id) || filled($service->cloud_image_key)) {
            $floor = max($floor, app(\App\Services\Billing\CloudRenewalPrice::class)->quote($service));
        }

        $old = (int) $service->price;

        if ($floor <= 0 || $old >= $floor) {
            return null;
        }

        $service->forceFill(['price' => $floor])->save();

        ActivityLog::forService($service, 'renew',
            'قیمتِ تمدید از '.number_format($old).' به '.number_format($floor)
            .' تومان بالا رفت — قیمتِ قبلی زیرِ بهای تمام‌شدهٔ امروز بود (کفِ حاشیه).',
            'system');

        /*
        | فریاد لازم است: این یک تغییرِ قیمت برای مشتریِ موجود است و مدیر باید
        | بداند کدام سرویس‌ها گران شدند — پیش از اینکه مشتری تماس بگیرد.
        */
        ErrorTracker::noteOnce('pricing',
            'قیمتِ تمدیدِ سرویسِ #'.$service->id.' از '.number_format($old).' به '
            .number_format($floor).' تومان بالا رفت (زیرِ بهای تمام‌شده بود).', 3600);

        return ['old' => $old, 'new' => $floor];
    }

    public function issueInvoice(Service $service, $issuedAt = null): Invoice
    {
        if ($service->hasUnverifiedBillingTerms()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['service' => __('ui.svc_billing_terms_required')]);
        }
        $complimentary = app(ComplimentaryServices::class);
        $freeRenewal = $complimentary->applies($service)
            && in_array($service->status, ['active', 'suspended'], true);
        if ($freeRenewal) {
            $complimentary->renew($service);
        }
        $raised = $freeRenewal ? null : $this->holdRenewalAboveCost($service);

        $subtotal = $freeRenewal ? 0 : $service->price;
        $tax = $freeRenewal ? 0 : $service->taxAmount();
        $total = $subtotal + $tax;

        /*
        |----------------------------------------------------------------------
        | 🔴 تاریخِ صدور عقب می‌رود، ولی سررسیدِ سرویس **نه**
        |----------------------------------------------------------------------
        |
        | کارفرما خواست فاکتور تاریخِ سه روزِ پیش بخورد. عقب‌بردنِ تاریخِ صدور
        | بی‌خطر است — یک سندِ حسابداری است. ولی اگر **سررسیدِ سرویس** هم با آن
        | عقب برود، زنجیرهٔ کرون بی‌رحم است:
        |
        |     ۰۷:۰۰ services:renew-due   → فاکتورِ تمدید برای سرویسِ سررسیدگذشته
        |     ۰۷:۳۰ services:lifecycle   → همان فاکتورِ پرداخت‌نشده → تعلیقِ واقعی
        |
        | یعنی مدیر یک فروشِ سه‌روزِ پیش را ثبت می‌کرد و نیم‌ساعت بعد سرویسِ
        | مشتری خاموش می‌شد، با پیامکِ «سرویس شما غیرفعال شد». دقیقاً همان
        | تله‌ای که یک بار در `/admin/cloud/attach` رخ داد و همان‌جا هم ثبت شد.
        |
        | پس `issued_at` عقب می‌رود و `next_due_at` دست‌نخورده از **امروز**
        | شمرده می‌شود. اگر روزی «دورهٔ گذشته» واقعاً لازم شد، باید صریح و با
        | محافظِ خودش ساخته شود، نه به‌عنوان عارضهٔ جانبیِ تاریخِ فاکتور.
        */
        $issued = $issuedAt !== null && $issuedAt->lt(now()) ? $issuedAt : now();

        $invoice = Invoice::create([
            'customer_id' => $service->customer_id,
            'service_id' => $service->id,
            'kind' => 'service',
            'currency_code' => $service->currency_code,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'paid' => 0,
            'status' => $freeRenewal ? 'paid' : 'unpaid',
            'issued_at' => $issued,
            'due_at' => in_array($service->status, ['active', 'suspended'], true)
                ? RenewalTerms::serviceDeadline($service) : null,
            'note' => $service->name,
        ]);

        InvoiceItem::create(app(\App\Services\Marketing\InvoiceContext::class)->attributes($service, in_array($service->status, ['active', 'suspended'], true) ? 'renewal' : 'purchase') + [
            'invoice_id' => $invoice->id,
            'title' => $service->name.' ('.$service->cycleLabel().')',
            /*
            | اگر کف قیمت را بالا برده، همان‌جا روی فاکتور توضیح داده می‌شود.
            | فاکتورِ ناگهان‌گران‌شدهٔ بی‌توضیح، یک تیکتِ حتمی است — و بدتر،
            | مشتری فکر می‌کند اشتباهی رخ داده.
            */
            'description' => trim((string) $service->description.($raised === null ? '' :
                '
'.'بازنگریِ قیمت بر اساسِ نرخِ روزِ ارز: از '.number_format($raised['old'])
                .' به '.number_format($raised['new']).' تومان.')),
            'quantity' => 1,
            'unit_price' => $subtotal,
            'line_total' => $subtotal,
            'tax_rate_bp' => $service->tax_percent * 100,   // درصد → basis-points
            'tax_amount' => $tax,
        ]);

        return $invoice;
    }

    /**
     * تغییر وضعیت سرویس — تعلیق، فعال‌سازی دستی، لغو.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,cancelled'],
        ]);

        if ($service->isInternalInfrastructure() && $data['status'] !== 'active') {
            return back()->with('error', 'سرویس زیرساخت داخلی است و از قطع صورتحساب محافظت می‌شود.');
        }

        // These status changes must follow the same provider confirmation as the action buttons.
        if ($data['status'] === 'suspended' || ($data['status'] === 'active' && $service->status === 'suspended')) {
            $method = $data['status'] === 'active' ? 'unsuspend' : 'suspend';
            $result = app(ProvisioningService::class)->{$method}($service);

            if ($result->ok || $result->manual) {
                ActivityLog::forService($service, $method === 'unsuspend' ? 'reactivate' : 'suspend',
                    ($result->manual ? 'درخواستِ دستیِ ' : 'تأییدِ ').$method
                        .' — توسط '.($request->user()?->name ?: 'مدیر'), 'staff', $request);
            }

            return back()->with($result->ok ? 'ok' : 'error', $result->ok
                ? 'تغییر وضعیت سرویس تأیید شد.' : ($result->error ?: 'عملیات نیاز به پیگیری دارد.'));
        }

        /*
        | 🔴 ریفاندِ خودکارِ تحویل‌نشده — لغوِ سرویسی که پولش رفته و هرگز تحویل
        | نشده، بدونِ این یعنی دو کارِ دستیِ جدا برای مدیر و انتظار برای مشتری.
        */
        $refund = 0;
        if ($data['status'] === 'cancelled') {
            $refund = app(UndeliveredRefund::class)
                ->maybeRefund($service, 'staff');
        }

        $service->status = $data['status'];
        if ($data['status'] === 'cancelled') {
            $service->cancelled_at = now();
        }
        if ($data['status'] === 'active' && $service->activated_at === null) {
            $service->activated_at = now();
        }
        $service->save();

        ActivityLog::forService($service,
            match ($data['status']) {
                'suspended' => 'suspend', 'cancelled' => 'terminate', default => 'reactivate'
            },
            'وضعیت سرویس به «'.$data['status'].'» تغییر کرد — توسط '.($request->user()?->name ?: 'مدیر'),
            'staff', $request);

        return back()->with('ok', $refund > 0
            ? 'وضعیت به‌روزرسانی شد و '.number_format($refund).' به کیفِ پولِ مشتری برگشت (تحویل انجام نشده بود).'
            : 'وضعیت سرویس به‌روزرسانی شد.');
    }

    /**
     * تنظیمِ سررسیدِ سرویسی که ندارد.
     *
     * ═══ چرا این دکمه لازم شد ═══
     *
     * سرویس‌هایی از پیش از ساخته‌شدنِ سیستمِ سررسید مانده‌اند که `next_due_at`
     * ندارند. `services:renew-due` شرطِ `whereNotNull('next_due_at')` دارد، پس
     * آن ردیف‌ها از دیدِ کلِ صورت‌حساب **غایب**اند: نه فاکتور، نه یادآوری، نه
     * تعلیق — و هیچ خطایی هم تولید نمی‌کنند. یعنی سرویسِ رایگانِ ابدی.
     *
     * فرمانِ `services:backfill-due` دسته‌ای حلش می‌کند، ولی روی پروداکشن
     * دسترسیِ خط‌فرمان نداریم؛ این دکمه همان کار را برای یک ردیف می‌کند.
     *
     * 🔴 `after:today` اجباری است و اختیاری نیست. سررسیدِ گذشته یعنی:
     *     ۰۷:۰۰ services:renew-due → فاکتورِ تمدیدِ سررسیدگذشته
     *     ۰۷:۳۰ services:lifecycle → همان فاکتورِ پرداخت‌نشده → تعلیقِ واقعی
     * یعنی مدیر سررسید را «درست» می‌کند و نیم‌ساعت بعد سرویسِ سالمِ مشتری با
     * پیامکِ «سرویس شما غیرفعال شد» قطع می‌شود. همان تلهٔ `/admin/cloud/attach`.
     */
    /**
     * لغوِ سرویس + بازگشتِ وجه به کیف پولِ مشتری — یک اقدام، از پروفایل.
     *
     * ═══ چرا از «تغییر وضعیت به لغو» جداست ═══
     *
     * آن سلکت فقط `status` را می‌نویسد: نه زیرساخت را آزاد می‌کند، نه پولی
     * برمی‌گرداند، نه به مشتری خبر می‌دهد. این‌جا مسیرِ کاملِ خاتمه است —
     * همان `ProvisioningService::terminate` که رباتِ بله استفاده می‌کند
     * (بستنِ صورت‌حساب + آزادسازیِ زیرساخت + اطلاع به مشتری) — به‌علاوهٔ
     * اعتبارِ کیف پول. دو پیاده‌سازیِ خاتمه یعنی روزی یکی‌شان سروری را روی
     * زیرساخت زنده جا می‌گذارد که اجاره‌اش پای ماست.
     *
     * ═══ قواعدِ پول ═══
     *
     * 🔴 سقفِ بازگشت = جمعِ پرداختیِ فاکتورهای همین سرویس. مدیر عدد را
     * می‌تواند کم کند (بازگشتِ جزئی/pro-rata) ولی نه بیشتر — یک صفرِ اضافه
     * در فیلدِ آزاد، پولِ واقعی است. بازگشتِ بیش از پرداختی اگر روزی لازم
     * شد، ابزارِ جدایِ خودش را می‌خواهد نه شل‌کردنِ این سقف.
     *
     * 🔴 گاردِ دوباره‌پرداخت: برای هر سرویس فقط **یک** ردیفِ refund. دکمهٔ
     * دوبار کلیک‌شده یا دو تبِ باز، نباید دو بار پول برگرداند. همان الگویی
     * که مسیرِ لغوِ خودِ مشتری دارد.
     *
     * ⚠️ ترتیب: اول خاتمه، بعد اعتبار. خاتمه حتی وقتی زیرساخت پس بزند
     * صورت‌حساب را می‌بندد و در صفِ تلاشِ دوباره می‌مانَد — پولِ مشتری نباید
     * منتظرِ پاک‌شدنِ ماشین بماند.
     */
    public function cancelRefund(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($service->isInternalInfrastructure()) {
            return back()->withErrors('سرویس زیرساخت داخلی است؛ لغو و بازگشت وجه آن از این مسیر مجاز نیست.');
        }

        $paidTotal = (int) $service->invoices()->where('status', 'paid')->sum('paid');

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:0', 'max:'.max(0, $paidTotal)],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'amount.max' => 'سقفِ بازگشت، جمعِ پرداختیِ همین سرویس است: '.number_format($paidTotal).' تومان.',
        ], ['amount' => 'مبلغ']);

        $amount = (int) $data['amount'];
        $customer = $service->customer;

        if ($customer === null) {
            return back()->withErrors('این سرویس مشتری ندارد — بازگشتِ وجه مقصدی ندارد.');
        }

        $alreadyRefunded = Schema::hasTable('credit_ledger')
            && CreditEntry::where('source_type', Service::class)
                ->where('source_id', $service->id)
                ->where('reason', 'refund')->exists();

        if ($amount > 0 && $alreadyRefunded) {
            return back()->withErrors('برای این سرویس قبلاً بازگشتِ وجه ثبت شده — دوباره پرداخت نمی‌شود.');
        }

        $wasDead = $service->isDead();

        if (! $wasDead) {
            $r = app(ProvisioningService::class)->terminate($service);
        }

        if ($amount > 0) {
            $balance = $customer->creditBalance('IRT');

            CreditEntry::create([
                'customer_id' => $customer->id,
                'currency_code' => 'IRT',
                'amount' => $amount,
                'balance_after' => $balance + $amount,
                'reason' => 'refund',
                'source_type' => Service::class,
                'source_id' => $service->id,
                'note' => 'بازگشتِ وجه — لغوِ «'.mb_substr((string) $service->name, 0, 60).'» توسط مدیر'
                    .(filled($data['note'] ?? null) ? ' — '.$data['note'] : ''),
            ]);
        }

        ActivityLog::forService($service, 'terminate',
            'لغو از پنل توسط «'.($request->user()->name ?: 'مدیر').'»'
            .($amount > 0 ? ' + بازگشتِ '.number_format($amount).' تومان به کیف پول' : ' (بدونِ بازگشتِ وجه)'),
            'staff', $request);

        $msg = $wasDead
            ? ($amount > 0 ? fa_num(number_format($amount)).' تومان به کیف پولِ مشتری برگشت.' : 'تغییری لازم نبود — سرویس از قبل بسته بود.')
            : 'سرویس لغو شد'.($amount > 0 ? ' و '.fa_num(number_format($amount)).' تومان به کیف پولِ مشتری برگشت.' : ' (بدونِ بازگشتِ وجه).');

        if (! $wasDead && isset($r) && ! $r->ok && ! $r->manual) {
            $msg .= ' ⚠️ زیرساخت حذف را نپذیرفت؛ در صفِ تلاشِ دوباره مانْد.';
        }

        return back()->with('ok', $msg);
    }

    public function setDue(Request $request, Service $service): RedirectResponse
    {
        if ($service->hasUnverifiedBillingTerms()) { return back()->withErrors(__('ui.svc_billing_terms_required')); }
        $data = $request->validate([
            'next_due_at' => ['required', 'date', 'after:today'],
        ], [
            'next_due_at.after' => 'سررسید باید در آینده باشد؛ تاریخِ گذشته همان روز سرویس را تعلیق می‌کند.',
        ], ['next_due_at' => 'سررسید']);

        if ($service->isDead()) {
            return back()->with('err', 'سرویسِ لغوشده سررسید نمی‌گیرد.');
        }

        $service->forceFill(['next_due_at' => Carbon::parse($data['next_due_at'])])->save();

        ActivityLog::forService($service, 'renew',
            'سررسیدِ سرویس روی '.sdate($service->next_due_at).' تنظیم شد — توسط '
            .($request->user()?->name ?: 'مدیر'), 'staff');

        return back()->with('ok', 'سررسید تنظیم شد. از این پس فاکتورِ تمدید و یادآوری صادر می‌شود.');
    }

    /** صدور دستیِ فاکتور تمدید برای یک سرویس (وقتی کارفرما زودتر می‌خواهد) */
    public function renew(Service $service): RedirectResponse
    {
        if ($service->hasUnverifiedBillingTerms()) { return back()->withErrors(__('ui.svc_billing_terms_required')); }
        if (! $service->isRecurring()) {
            return back()->withErrors('این سرویس دوره‌ای نیست و تمدید ندارد.');
        }

        $this->issueInvoice($service);

        ActivityLog::forService($service, 'renew',
            'فاکتور تمدید توسط مدیر ('.(request()->user()?->name ?: 'مدیر').') صادر شد', 'staff');

        return back()->with('ok', 'فاکتور تمدید صادر شد؛ پس از پرداخت، سررسید سرویس یک دوره جلو می‌رود.');
    }

    /** ساختِ فوری/تلاشِ دوبارهٔ تحویل روی سرور (بدونِ صبر برای کرون) */
    public function provision(Request $request, Service $service): RedirectResponse
    {
        if ($service->hasUnverifiedBillingTerms()) { return back()->withErrors(__('ui.svc_existing_no_reprovision')); }
        abort_unless($request->user()->isAdmin(), 403);

        // اگر سرویس هنوز سرور/پلن/دامنه ندارد، همین‌جا تعیین می‌شود (رفعِ سفارشی
        // که بدونِ سرور خریداری شده)
        $data = $request->validate([
            'server_id' => ['nullable', 'integer', 'exists:servers,id'],
            'plan' => ['nullable', 'string', 'max:80'],
            'domain' => ['nullable', 'string', 'max:190'],
        ]);
        // ⚠️ سرورِ ابری هرگز `server_id` ندارد (پیش از خرید وجود ندارد). بی‌این
        // استثنا، تحویلِ شکست‌خوردهٔ ابری **هیچ راهِ بازیابی** نداشت: کرون فقط
        // `pending` را برمی‌دارد و `failed` را نمی‌بیند، و دکمهٔ «تلاش دوباره»ی
        // ادمین هم با پیامِ «اول یک سرورِ تحویل انتخاب کنید» بیرون می‌زد. یعنی
        // مشتری پول داده، سرور ندارد، و تنها راه ویرایشِ دستیِ دیتابیس بود.
        $isCloud = CloudProvisioner::handles($service);

        /*
        | 🔴 روی سرویسِ ابری هیچ‌کدام از این سه ستون **نوشته نمی‌شود**.
        |
        | حالا که فرمِ «تلاش دوباره» برای ردیفِ ابری هم رندر می‌شود، اگر این قید
        | نبود یک POSTِ دست‌ساز (یا فرمی که فردا اشتباه ویرایش شود) می‌توانست
        | `server_id`ِ یک سرورِ WHM و نامِ پکیجِ WHM را روی یک سرویسِ ابری مهر
        | کند. آن‌وقت `ProvisioningService` دیگر آن ردیف را ابری نمی‌بیند و
        | تحویل/تعلیق/حذفش سراغِ WHM می‌رود. قید سمتِ **سرور** است نه فقط ویو،
        | چون ویو هیچ‌وقت محافظ نیست.
        */
        $assign = $isCloud ? [] : array_filter([
            'server_id' => $data['server_id'] ?? null,
            'plan' => $data['plan'] ?? null,
            'domain' => $data['domain'] ?? null,
        ], fn ($v) => filled($v));

        if ($assign) {
            $service->update($assign);
            $service->refresh();
        }

        if (! $isCloud && ! $service->server_id) {
            return back()->withErrors('اول یک سرورِ تحویل انتخاب کنید.');
        }

        // شکست‌خورده/آماده را دوباره در صف بگذار، بعد همین حالا اجرا کن.
        // 'running' هم برمی‌گردد: اگر پروسه بینِ قفل و پایانِ ساخت کشته شود
        // (دپلوی، ری‌استارتِ FPM، تایم‌اوت)، سرویس تا ابد در 'running' گیر
        // می‌کرد و هیچ مسیری بیرونش نمی‌آورد.
        if (in_array($service->provision_status, [null, 'failed', 'manual', 'running'], true)) {
            $service->update(['provision_status' => 'pending']);
        }

        $ok = app(ProvisioningService::class)->provision($service->fresh());

        if ($ok) {
            ActivityLog::forService($service, 'provision',
                'تحویلِ دستیِ روی سرور توسط مدیر ('.($request->user()?->name ?: 'مدیر').')', 'staff', $request);
        }

        return $ok
            ? back()->with('ok', 'سرویس روی سرور ساخته و تحویل شد.')
            : back()->withErrors('تحویل انجام نشد: '.($service->fresh()->provision_error ?: 'روی این سرور تحویلِ خودکار نیست یا خطا رخ داد.'));
    }

    /**
     * رهاسازیِ صریحِ یک سفارشِ نگه‌داشته‌شده — «می‌دانم، بساز».
     *
     * ═══ 🔴 چرا روتِ **جدا** و نه یک فیلدِ `force` روی `provision` ═══
     *
     * `/provision` مسیرِ «تلاشِ دوباره»ی هاستِ اشتراکی هم هست و یک فرمِ موجود
     * آن را می‌فرستد. یک فیلدِ اضافه روی همان فرم یعنی کنارگذاشتنِ محافظِ
     * سوءاستفاده می‌تواند از یک جریانِ کاملاً بی‌ربط اتفاق بیفتد — و در لاگ هم
     * از یک «تلاش دوباره»ی معمولی قابلِ تشخیص نباشد. این‌جا هر بار زدنش یک
     * عملِ آگاهانه و جداگانه‌ثبت‌شده است.
     *
     * چهار قفلِ مستقل بینِ مشتری و این متد: گروهِ `auth:web`+`admin` در
     * `routes/web.php`، میان‌افزارِ `EnsureAdmin`، `abort_unless` زیر، و اینکه
     * مشتری اصلاً روی گاردِ `web` نمی‌نشیند (گاردِ `customer` جداست).
     */
    /**
     * مدیر کارِ دستیِ چرخهٔ عمر را انجام داد — نشانه برداشته می‌شود.
     *
     * ⚠️ بی‌این دکمه، چکِ `manual_lifecycle` برای همیشه قرمز می‌مانْد — و
     * هشدارِ دائمی دقیقاً همان «آژیرِ خفه»ای است که هشدارِ بعدی را می‌بلعد.
     *
     * ⚠️ عمداً هیچ کاری نزدِ تأمین‌کننده نمی‌کند: ما APIِ فروشندهٔ لایسنس را
     * نداریم. این فقط ثبتِ «انجام شد» است، و ردِ حسابرسی‌اش می‌گوید چه کسی
     * و کِی گفته انجام شده.
     */
    public function ackManual(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $a = $service->pendingManualAction();

        if ($a === null) {
            return back()->withErrors('کارِ دستیِ معلقی روی این سرویس نیست.');
        }

        if ($a['kind'] === 'suspend' && ! $service->isInternalInfrastructure() && ! $service->isDead()) {
            $meta = (array) $service->provision_meta;
            if (($a['origin'] ?? 'staff') === 'billing') {
                $meta['billing_suspend'] = ['confirmed_at' => now()->toIso8601String(), 'manual' => true];
            } else {
                unset($meta['billing_suspend'], $meta['billing_resume']);
                $meta['staff_suspend'] = ['confirmed_at' => now()->toIso8601String()];
            }
            $service->forceFill(['status' => 'suspended', 'suspended_at' => now(), 'provision_meta' => $meta])->save();
        } elseif ($a['kind'] === 'unsuspend' && ! $service->isDead()) {
            $meta = (array) $service->provision_meta;
            unset($meta['billing_suspend'], $meta['billing_resume'], $meta['staff_suspend']);
            $service->forceFill(['status' => 'active', 'suspended_at' => null, 'grace_alert_at' => null, 'provision_meta' => $meta])->save();
        }
        $service->clearManualAction();

        ActivityLog::forService($service, 'provision',
            'مدیر ('.((string) ($request->user()?->name ?: 'مدیر')).') کارِ دستیِ «'
            .$a['kind'].'» را انجام‌شده اعلام کرد.', 'staff', $request);

        return back()->with('ok', 'کارِ دستی انجام‌شده ثبت شد.');
    }

    public function provisionOverride(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if (! CloudProvisioner::handles($service)) {
            return back()->withErrors('رهاسازیِ محافظ فقط برای سرورِ ابری معنا دارد.');
        }

        if ($service->provision_status === 'done') {
            return back()->withErrors('این سرویس قبلاً تحویل شده است.');
        }

        $flagged = (string) ($service->provision_error ?: '—');
        $by = (string) ($request->user()?->name ?: 'مدیر');

        // ردِ حسابرسی **پیش** از هر تلاشی نوشته می‌شود: اگر تحویل وسطِ کار
        // بمیرد، باز هم می‌دانیم چه کسی و کِی اجازه داد.
        ActivityLog::forService($service, 'provision',
            'مدیر ('.$by.') رهاسازیِ دستیِ محافظِ سوءاستفاده را ثبت کرد. نشانهٔ ثبت‌شدهٔ محافظ: '.$flagged,
            'staff', $request);

        ErrorTracker::note('fraud-guard',
            'درخواستِ رهاسازیِ دستی توسط مدیر ('.$by.') برای سرویس #'.$service->id.' — نشانه: '.$flagged,
            ['service' => $service->id, 'by' => $by]);

        CloudProvisioner::requestOverride($service, $by);

        // 🔴 رهاسازیِ علت به‌تنهایی کافی **نیست**: `provision:run` هرگز `manual`
        //    را برنمی‌دارد، پس ردیف بی‌هیچ قاعده‌ای پارک می‌مانْد. صریح به صف
        //    برمی‌گردد و همین حالا هم یک بار اجرا می‌شود.
        $service->update(['provision_status' => 'pending']);

        $ok = app(ProvisioningService::class)->provision($service->fresh());

        if ($ok) {
            return back()->with('ok', 'محافظ برای همین سفارش کنار گذاشته شد و سرور تحویل شد.');
        }

        $fresh = $service->fresh();

        // علامتِ مصرف‌نشده را نگه می‌داریم تا کرونِ بعدی هم بتواند ادامه دهد،
        // ولی اگر ردیف دوباره `manual` شده یعنی محافظ **دوباره** جلویش را
        // گرفته و باید صریح گفته شود، نه اینکه مدیر فکر کند دکمه کار نکرد.
        return back()->withErrors('محافظ کنار گذاشته شد ولی تحویل کامل نشد: '
            .($fresh->provision_error ?: 'خطای نامشخص — /admin/errors را ببینید.'));
    }

    public function suspend(Request $request, Service $service): RedirectResponse
    {
        $r = app(ProvisioningService::class)->suspend($service);

        if ($r->manual) {
            return back()->with('ok', 'درخواست تعلیق ثبت شد؛ پس از انجام کار نزد تأمین‌کننده، آن را تأیید کنید.');
        }

        if ($r->ok || $r->manual) {
            ActivityLog::forService($service, 'suspend',
                'سرویس توسط مدیر ('.($request->user()?->name ?: 'مدیر').') معلق شد', 'staff', $request);
        }

        return ($r->ok || $r->manual)
            ? back()->with('ok', 'سرویس معلق شد'.($r->manual ? ' (تعلیقِ سرور را دستی انجام دهید).' : ' و روی سرور غیرفعال شد.'))
            : back()->withErrors('تعلیق ناموفق: '.$r->error);
    }

    public function unsuspend(Request $request, Service $service): RedirectResponse
    {
        $r = app(ProvisioningService::class)->unsuspend($service);

        if ($r->manual) {
            return back()->with('ok', 'درخواست فعال‌سازی ثبت شد؛ پس از انجام کار نزد تأمین‌کننده، آن را تأیید کنید.');
        }

        if ($r->ok || $r->manual) {
            ActivityLog::forService($service, 'reactivate',
                'سرویس توسط مدیر ('.($request->user()?->name ?: 'مدیر').') از تعلیق درآمد', 'staff', $request);
        }

        return ($r->ok || $r->manual)
            ? back()->with('ok', 'سرویس فعال شد.')
            : back()->withErrors('رفعِ تعلیق ناموفق: '.$r->error);
    }

    /**
     * تاریخچهٔ مالکیتِ یک سرویس — خواستهٔ کارفرما: «باید بدانم این سرور در فلان
     * زمان دستِ کی بود». همهٔ رویدادهای service-محور به‌ترتیبِ زمان.
     */
    public function history(Service $service): View
    {
        $service->load('customer');

        $logs = ActivityLog::ofService($service->id)->limit(300)->get();

        return view('admin.service-history', compact('service', 'logs'));
    }

    public function terminate(Request $request, Service $service): RedirectResponse
    {
        if ($service->isInternalInfrastructure()) {
            return back()->withErrors('سرویس زیرساخت داخلی است و نباید از مسیر صورتحساب قطع شود.');
        }
        abort_unless($request->user()->isAdmin(), 403);

        $r = app(ProvisioningService::class)->terminate($service);

        ActivityLog::forService($service, 'terminate',
            'سرویس توسط مدیر ('.($request->user()?->name ?: 'مدیر').') لغو شد'
            .(($r->ok || $r->manual) ? ' و از سرور حذف شد' : ' — حذفِ سرور نزدِ زیرساخت انجام نشد و در صفِ تلاشِ دوباره است'),
            'staff', $request);

        /*
        | 🔴 سرویس **همیشه** بسته می‌شود؛ شکستِ زیرساخت وضعیتِ صورت‌حسابی را عقب
        | نمی‌اندازد (وگرنه سرویسِ ساعتی همان ساعت دوباره از مشتری کسر می‌کرد).
        | ولی مدیر باید بداند ماشین شاید هنوز زنده است — پس هم پیامِ موفقیت
        | می‌آید هم خطا، و ردیف در `provision_status='releasing'` می‌مانَد.
        */
        return ($r->ok || $r->manual)
            ? back()->with('ok', 'سرویس لغو شد'.($r->manual ? ' (حذفِ سرور را دستی انجام دهید).' : ' و حساب از سرور حذف شد.'))
            : back()->with('ok', 'سرویس بسته شد و دیگر صورت‌حساب نمی‌شود.')
                ->withErrors('حذفِ سرور نزدِ زیرساخت انجام نشد: '.$r->error
                    .' — سرویس در صفِ تلاشِ دوبارهٔ خودکار (cloud:release-retry) قرار گرفت؛ اگر ماند، دستی پاکش کنید.');
    }

    /**
     * حلِ دستیِ سفارشی که در «آزادسازی» گیر کرده — «این سرور دیگر نزدِ زیرساخت
     * نیست (خودم دستی پاکش کردم)، تلاشِ خودکار و پیامِ تکراری را ببند».
     *
     * ═══ چرا این دکمه لازم شد ═══
     *
     * وقتی خاتمهٔ سرویس ثبت می‌شود ولی حذفِ ماشین نزدِ زیرساخت تأیید نمی‌شود،
     * سرویس در `provision_status='releasing'` می‌مانَد و `cloud:release-retry`
     * هر ساعت دوباره تلاش می‌کند و به مدیر (بله/ایمیل) خبر می‌دهد. اگر مدیر
     * ماشین را **دستی** پاک کرده باشد، آن حذفِ خودکار هرگز موفق نمی‌شود و پیام
     * تا ابد تکرار می‌شود — و تا امروز هیچ راهی برای بستنش نبود. این دکمه ردیف را
     * از `releasing` به `none` می‌برد، پس از دیدِ `scopeAwaitingRelease` و چکِ
     * `cloud_release` بیرون می‌رود و صف/پیام بسته می‌شود.
     *
     * 🔴 فقط روی ردیفی کار می‌کند که واقعاً `releasing` است — روی سرویسِ زنده
     * هیچ اثری ندارد (وگرنه یک POSTِ دست‌ساز می‌توانست پروندهٔ سالمی را ببندد).
     *
     * ⚠️ ظرفیتِ سرور اگر این حساب شمرده شده بود همین‌جا آزاد می‌شود: مسیرِ
     * ناموفقِ `releaseServer()` هرگز به decrement نرسید، پس اسلات هنوز «پر» است.
     * همان منطقِ `counted` که `releaseServer()` دارد، تا نه دوبار کم شود نه صفر بماند.
     */
    public function resolveRelease(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($service->provision_status !== Service::PROVISION_RELEASING) {
            return back()->with('err',
                'این سرویس در حالتِ «در حالِ آزادسازی» نیست؛ چیزی برای بستن وجود ندارد.');
        }

        $meta = (array) ($service->provision_meta ?? []);
        $counted = ($meta['released_from_done'] ?? false)
            && ($meta['counted'] ?? ! ($meta['reused'] ?? false));

        if ($counted && $service->server_id) {
            Server::whereKey($service->server_id)
                ->where('active_accounts', '>', 0)
                ->decrement('active_accounts');
        }

        $service->forceFill(['provision_status' => Service::PROVISION_NONE])->save();

        $by = (string) ($request->user()?->name ?: 'مدیر');

        ActivityLog::forService($service, 'terminate',
            'مدیر ('.$by.') تأیید کرد سرور نزدِ زیرساخت دیگر وجود ندارد و صفِ تلاشِ '
            .'دوبارهٔ حذف (cloud:release-retry) را دستی بست.', 'staff', $request);

        return back()->with('ok',
            'بسته شد؛ دیگر تلاشِ خودکارِ حذف و پیامِ تکراری برای این سرویس نمی‌آید.');
    }
}
