<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;
use App\Support\Funnel;
use App\Support\OrderHandoff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * خلاصهٔ سفارشِ **پیش از ورود** — ساخته در ممیزی ۴، بازطراحی در ممیزی ۶.
 *
 * ═══ چرا این صفحه وجود دارد ═══
 *
 * چهار دور ممیزی یک چیز را تکرار کرد: کاربر برای دیدنِ قیمتِ نهایی مجبور به
 * ورود بود. این صفحه روی **خودِ سایت** است، بی‌نشست: قیمتِ همهٔ دوره‌ها،
 * جمعِ با مالیات، ضمانت — و فقط در گامِ پرداخت به console تحویل می‌دهد.
 *
 * ═══ آنچه ممیزی ۶ عوض کرد ═══
 *
 * · **انتخابِ دوره همین‌جا** (رادیوگروپ، پیش‌فرض سالانه) و لینکِ پرداختِ
 *   **امضاشده به ازای هر دوره** (`OrderHandoff`) — console همان دوره را از
 *   پیش انتخاب می‌کند. SN-ORDER-001 بسته، و اولین کامیتِ متقابلِ دو مرز.
 * · اسکیمای Product/AggregateOffer با هر چهار Offer، **به ارزِ زبانِ صفحه**
 *   (فارسی ریال، en/tr یورو — همان عددی که کاربر می‌بیند؛ شورا/سئو: قیمتِ
 *   اسکیما و قیمتِ صفحه باید یکی باشند وگرنه Rich Result رد می‌شود)،
 *   priceValidUntil میلادی، MerchantReturnPolicy فقط برای پکیجِ قابلِ بازگشت.
 * · ضمانتِ ۱۴روزه فقط روی دسته‌های قابلِ بازگشت (حقوقی).
 * · جملهٔ «۱۰٪ مالیات» فقط وقتی مدیر ثبت‌نامِ ارزش افزوده را در پنل تأیید
 *   کرده باشد (`company_vat_verified`) — وگرنه عبارتِ خنثی. مبلغ در هر دو حالت
 *   همان مبلغِ فاکتور است (نه یک منبعِ حقیقتِ دوم).
 * · هزینهٔ راه‌اندازی (اگر هست) در «پرداختِ اول» جمع می‌شود — UX: کاربر نباید
 *   در console عددی بزرگ‌تر از آنچه این‌جا دید ببیند.
 *
 * ═══ آنچه ممیزی ۷ عوض کرد ═══
 *
 * · صفحاتِ سفارشِ فعال عنوان/توضیحِ تراکنشیِ یکتا می‌گیرند؛ در برنامهٔ رشد
 *   ۸ نوامبر ۲۰۲۶ خلاصهٔ سفارش noindex,follow شد تا کشفِ جستجو روی صفحات
 *   محصول و دسته متمرکز بماند. دسترسی و قیمت/تحویل سفارش تغییر نکرده‌اند.
 * · CTA به /go/pay می‌رود (متد pay همین کلاس): شمارشِ هر کلیک در اکسس‌لاگ و
 *   Funnel + امضای تازه در لحظهٔ کلیک — قلم ۳ رودمپِ ممیزی ۷.
 *
 * ⚠️ قیمت از همان `Product::priceForCycle()` می‌آید که فاکتورِ واقعی را
 * می‌سازد — و در لینکِ تحویل **هیچ قیمتی** نیست. sid/ref را مرورگر می‌سازد
 * (صفحه کش می‌شود؛ sidِ سمتِ سرور بینِ بازدیدکننده‌ها مشترک می‌شد).
 */
class OrderSummaryController extends Controller
{
    public function show(string $slug): View|RedirectResponse
    {
        abort_unless(Schema::hasTable('products'), 404);

        $product = Product::where('slug', $slug)->where('is_active', true)->first();
        if ($product === null) {
            // Only historical public landing links. Never rewrite a payment or order.
            $guide = match ($slug) {
                'license-cloudlinux' => 'cloudlinux',
                'license-cpanel' => 'cpanel',
                'license-cpanel-ded' => 'cpanel-dedicated',
                'license-directadmin', 'license-directadmin-ded' => 'directadmin',
                'license-litespeed' => 'litespeed',
                'license-plesk' => 'plesk-linux-vps',
                'license-plesk-ded' => 'plesk-linux-dedicated',
                default => null,
            };
            if ($guide !== null && isset(\App\Support\LicenseDirectory::ITEMS[$guide])) {
                $destination = \App\Support\LicenseDirectory::urls($guide)[app()->getLocale()] ?? null;
                if ($destination !== null) {
                    return redirect()->to($destination, 301);
                }
            }

            // Recover only known retired public links. Never substitute a checkout SKU.
            $category = match ($slug) {
                'backup-2' => 'backup',
                'download-1', 'download-2', 'download-3', 'download-4', 'download-5' => 'download',
                default => null,
            };
            abort_unless($category !== null && in_array(app()->getLocale(), ['fa', 'en', 'tr'], true), 404);

            return redirect()->to(lroute('hosting', $category), 301);
        }

        $setup = $product->setup_fee > 0 ? $product->effectiveSetup() : 0;
        $setupTax = (int) round($setup * $product->effectiveTaxPercent() / 100);

        $monthlyGrand = null;
        $rows = [];

        foreach ($product->isStorageCatalogProduct() ? $product->orderCycles() : Service::cycles() as $cycle) {
            $months = Service::monthsIn($cycle);

            if ($months <= 0) {
                continue;
            }

            $total = $product->priceForCycle($cycle);
            // An unsupported storage term has no quote. Never list it as a free offer.
            if ($product->isStorageCatalogProduct() && $total <= 0) {
                abort(503);
            }
            $tax = (int) round($total * $product->effectiveTaxPercent() / 100);
            $grand = $total + $tax;

            if ($cycle === 'monthly') {
                $monthlyGrand = $grand;
            }

            $rows[] = [
                'cycle'   => $cycle,
                'label'   => Service::labelFor($cycle),
                'months'  => $months,
                'monthly' => $product->monthlyEquivalent($cycle),
                'saving'  => $product->savingPct($cycle),
                'total'   => $total,
                'grand'   => $grand,
                'first'   => $grand + $setup + $setupTax,
                // ممیزی ۷ (قلم ۳ رودمپ): CTA از /go/pay می‌گذرد، نه لینکِ مستقیمِ
                // console — هر کلیک در اکسس‌لاگ و Funnel شمرده می‌شود و امضا در
                // لحظهٔ کلیک ساخته می‌شود نه در لحظهٔ رندرِ صفحهٔ کش‌شده.
                // lroute تا صفحهٔ en/tr به /en/go/pay برود و locale در تحویل بماند.
                'href'    => $this->sellsInCurrentLocale()
                    ? lroute('go.pay', ['sku' => $product->slug, 'cycle' => $cycle, 'src' => 'order'])
                    : lroute('contact'),
            ];
        }

        abort_if($product->isStorageCatalogProduct() && $rows === [], 503);
        if ($rows === []) {
            $total = $product->effectivePrice();
            $tax = (int) round($total * $product->effectiveTaxPercent() / 100);

            $rows[] = [
                'cycle'   => 'once',
                'label'   => Service::labelFor('once'),
                'months'  => 0,
                'monthly' => $total,
                'saving'  => 0,
                'total'   => $total,
                'grand'   => $total + $tax,
                'first'   => $total + $tax + $setup + $setupTax,
                'href'    => $this->sellsInCurrentLocale()
                    ? lroute('go.pay', ['sku' => $product->slug, 'cycle' => 'once', 'src' => 'order'])
                    : lroute('contact'),
            ];
        }

        /*
        | «برچسبِ صرفه‌جویی» (UX): نه درصد، بلکه تومانِ واقعی نسبت به پرداختِ
        | ماهانه در همان مدت — «۱٬۸۴۸٬۰۰۰ تومان کمتر از پرداخت ماهانه در یک سال».
        | چشم عددِ بزرگِ سالانه را «گران» می‌خوانَد؛ این برچسب لنگر را درست می‌کند.
        */
        foreach ($rows as &$r) {
            $r['saved'] = ($monthlyGrand !== null && $r['months'] > 1)
                ? max(0, $monthlyGrand * $r['months'] - $r['grand'])
                : 0;
            if ($product->group === 'backup' && $monthlyGrand > 0 && $r['months'] > 1) {
                // A margin floor can reduce the nominal cycle saving.
                $r['saving'] = (int) floor($r['saved'] * 100 / ($monthlyGrand * $r['months']));
            }
        }
        unset($r);

        // پیش‌فرضِ انتخاب: سالانه اگر هست (بزرگ‌ترین اهرمِ قیمتی)، وگرنه اولی
        $cycles = array_column($rows, 'cycle');
        $default = in_array('yearly', $cycles, true) ? 'yearly' : ($cycles[0] ?? 'monthly');
        $defaultRow = collect($rows)->firstWhere('cycle', $default) ?? $rows[0];

        $lowest = min(array_column($rows, 'grand'));
        $lowestMonthly = min(array_column($rows, 'monthly'));

        // order_summary_view از مرورگر ثبت می‌شود (صفحه کش می‌شود و HIT به این‌جا نمی‌رسد)

        $summary = view('pages.order-summary', [
            'product'     => $product,
            'rows'        => $rows,
            'default'     => $default,
            'defaultRow'  => $defaultRow,
            'setup'       => $setup,
            'vatVerified' => $this->vatVerified(),
            'sells'       => $this->sellsInCurrentLocale(),
            'schema'      => $this->schema($product, $rows),
            // Keep the handoff title useful for shoppers even though the view is noindex.
            'metaTitle'   => __('ui.os_meta_title', ['name' => $product->displayName(), 'price' => cloud_price($lowestMonthly)]),
            'metaDesc'    => __('ui.os_meta_desc', ['name' => $product->displayName(), 'price' => cloud_price($lowest)]),
        ]);

        return \App\Support\HostingCheckout::present($summary);
    }

    /** Default for unrelated catalogues. Managed hosting is evaluated separately by HostingCheckout. */
    private function sellsInCurrentLocale(): bool
    {
        return app()->getLocale() === 'fa';
    }

    /**
     * GET /go/pay — گذرگاهِ شمارش‌پذیرِ «سفارش ← پرداخت» (ممیزی ۷، قلم ۳).
     *
     * ۳۰۲ به همان روتِ سفارشِ console، با امضای HMACِ تازه (OrderHandoff).
     * مقصد ثابت است و فقط sku/cycle واردش می‌شوند — open redirect ممکن نیست.
     * هر کلیک با Funnel::log شمرده می‌شود؛ شمارشِ روزانه:
     * `grep -c '"e":"pay_redirect"' storage/app/funnel/events-*.jsonl`
     * و مستقل از آن، اکسس‌لاگِ وب‌سرور روی مسیرِ /go/pay.
     */
    public function pay(Request $request): RedirectResponse
    {
        $sku = strtolower((string) $request->query('sku', ''));

        abort_unless(preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $sku) === 1, 404);

        $cycles = array_keys((array) config('billing.cycles', []));
        $cycle = (string) $request->query('cycle', '');

        $hosting = \App\Support\HostingCheckout::family($sku) !== null;
        if ($hosting) {
            $order = Product::where('slug', $sku)->where('is_active', true)->firstOrFail();
            abort_unless(\App\Support\HostingCheckout::managed($order), 404);
            // Recheck availability even if the customer followed a cached product link.
            if (! in_array($cycle, $order->orderCycles(), true) || $order->priceForCycle($cycle) <= 0
                || ! \App\Support\HostingCheckout::available($order)) {
                return redirect()->to(lroute('order.summary', $sku), 302, [
                    'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex',
                ]);
            }
        }

        if (! in_array($cycle, array_merge($cycles, ['once']), true)) {
            $cycle = (string) config('billing.default_cycle', 'monthly');
        }

        // A cached link must not silently swap a retired term for a different contract.
        $summaryProduct = $product ?? (Schema::hasTable('products') ? Product::where('slug', $sku)->first() : null);
        if ($summaryProduct?->isStorageCatalogProduct()
            && (! in_array($cycle, $summaryProduct->orderCycles(), true) || ! $summaryProduct->is_active
                || $summaryProduct->priceForCycle($cycle) <= 0)) {
            return redirect()->to(lroute('order.summary', $sku), 302, [
                'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex',
            ]);
        }

        $sid = OrderHandoff::clean($request->query('sid'), OrderHandoff::SID_RE);
        $ref = OrderHandoff::clean($request->query('ref'), OrderHandoff::REF_RE);
        $src = OrderHandoff::clean($request->query('src'), OrderHandoff::REF_RE);

        Funnel::log('pay_redirect', [
            'sku'   => $sku,
            'cycle' => $cycle,
            'sid'   => $sid,
            'ref'   => $ref,
            'src'   => $src,
            'lang'  => app()->getLocale(),
        ]);

        $url = OrderHandoff::url($sku, $cycle);
        if ($hosting && ($language = \App\Support\HostingCheckout::language())) {
            $url = url()->query($url, ['panel_lang' => $language]);
        }
        $extra = array_filter(['sid' => $sid, 'ref' => $ref]);

        if ($extra !== []) {
            $url .= '&'.http_build_query($extra);
        }

        return redirect()->away($url, 302, [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag'  => 'noindex',
        ]);
    }

    /**
     * «۱۰٪ مالیات لحاظ شده» یعنی اعلامِ مؤدیِ ثبت‌شده — حقوقی (ممیزی ۶): تا
     * گواهیِ ارزش افزوده تأیید نشده، این جمله روی صفحه نیاید. مدیر پس از تأیید
     * حسابدارِ رسمی، کلیدِ `company_vat_verified` را در پنل پر می‌کند.
     */
    private function vatVerified(): bool
    {
        try {
            return filled(\App\Models\Setting::get('company_vat_verified', ''));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Product + AggregateOffer (ممیزی ۶ — سئو): صفحه‌ای که چهار قیمت و تخفیف و
     * مالیات دارد باید همه را ماشین‌خوان اعلام کند.
     *
     * ارز = ارزِ نمایشِ همان زبان (شورا/سئو): فارسی ریال (IRR، واحدِ ISO؛ تومان×۱۰)،
     * en/tr یورو با همان نرخی که `cloud_price` نشان می‌دهد. اگر نرخِ یورو در
     * دسترس نبود، صفحهٔ en/tr عددِ بی‌واحد نشان می‌دهد و اسکیما **بدونِ offers**
     * می‌رود — Offerِ بی‌ارزِ درست بدتر از نبودنش است.
     *
     * @param  array<int,array<string,mixed>>  $rows
     * @return array<string,mixed>
     */
    private function schema(Product $product, array $rows): array
    {
        $url = lroute('order.summary', $product->slug);
        $validUntil = date('Y-m-d', strtotime('+30 days'));

        $data = [
            'name'  => $product->displayName(),   // ⚠️ باید آینهٔ H1 باشد؛ یک منبع هر دو را تغذیه کند
            'sku'   => $product->slug,
            'brand' => ['@type' => 'Brand', 'name' => 'ServerNet'],
            'url'   => $url,
        ];

        $fa = app()->getLocale() === 'fa';
        $rate = $fa ? 0 : cloud_eur_rate();

        if (! $fa && $rate <= 0) {
            return $data;
        }

        $currency = $fa ? 'IRR' : 'EUR';
        $price = fn (int $toman): string => $fa ? schema_price_irr($toman) : number_format($toman / $rate, 2, '.', '');

        $offers = [];
        $prices = [];

        foreach ($rows as $r) {
            $prices[] = (int) $r['grand'];

            $offer = [
                '@type'           => 'Offer',
                'name'            => $r['label'],
                'price'           => $price((int) $r['grand']),
                'priceCurrency'   => $currency,
                // ⚠️ اسکیما باید همان چیزی را بگوید که دکمه می‌کند: وقتی CTA
                // به فرمِ استعلام می‌رود، ادعای InStock یک ناهمخوانیِ ساختاری است.
                'availability'    => $this->sellsInCurrentLocale()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/LimitedAvailability',
                // لنگرِ همان رادیو روی همین صفحه — نه ?cycle= که رشتهٔ کوئری است و
                // PageCache آن را BYPASS می‌کرد (و صفحهٔ «دوم»ی برای گوگل می‌ساخت)
                'url'             => $url.'#cy-'.$r['cycle'],
                'priceValidUntil' => $validUntil,
            ];

            if ($r['months'] > 0) {
                $spec = [
                    '@type'           => 'UnitPriceSpecification',
                    'price'           => $price((int) $r['grand']),
                    'priceCurrency'   => $currency,
                    'billingDuration' => $r['months'],
                    'unitCode'        => 'MON',
                ];

                // فقط وقتی مؤدیِ تأییدشده‌ایم ادعای «شاملِ VAT» ماشین‌خوان می‌شود (حقوقی)
                if ($product->effectiveTaxPercent() > 0 && $this->vatVerified()) {
                    $spec['valueAddedTaxIncluded'] = true;
                }

                $offer['priceSpecification'] = $spec;
            }

            $offers[] = $offer;
        }

        $data['offers'] = [
            '@type'           => 'AggregateOffer',
            'priceCurrency'   => $currency,
            'lowPrice'        => $price(min($prices)),
            'highPrice'       => $price(max($prices)),
            'offerCount'      => count($offers),
            'priceValidUntil' => $validUntil,
            'offers'          => $offers,
        ];

        if ($product->isRefundable()) {
            $data['hasMerchantReturnPolicy'] = [
                '@type'                => 'MerchantReturnPolicy',
                'applicableCountry'    => 'IR',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays'   => 14,
            ];
        }

        return $data;
    }
}
