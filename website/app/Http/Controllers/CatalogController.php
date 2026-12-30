<?php

namespace App\Http\Controllers;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Services\Cloud\RobotAuction;
use App\Services\Cloud\RobotCpuOrders;
use App\Services\Domain\DomainSearch;
use App\Services\Domain\TldPriceBook;
use App\Services\Whmcs;
use App\Support\InternationalMarket;
use Illuminate\View\View;

/**
 * صفحات محصول: هاست (config/hosting.php) و بقیه دسته‌ها (config/catalog.php).
 * features/faqs هر محصول می‌توانند کلید pool مشترک یا آرایه اختصاصی باشند.
 */
class CatalogController extends Controller
{
    /** بیشترین پلنی که در صفحهٔ بازاریابیِ یک کشور نشان داده می‌شود. */
    // 🔴 این‌جا قبلاً `MAX_MARKETING_PLANS = 6` بود و هر Nاُمین پلن را برمی‌داشت،
    // پس `/vps/germany` از ده‌ها پلنِ فروختنیِ آلمان فقط ۶ تا نشان می‌داد و بقیه
    // هیچ‌جای سایت دیده نمی‌شدند. حالا سرورِ مجازی/اختصاصی **همهٔ** پلن‌ها را در
    // یک جدول نشان می‌دهد (`$planTable` در ویو).

    public function hosting(string $slug): View
    {
        $view = $this->render('hosting', $slug);

        // Search title and description only; copy already written in config wins.
        $seo = __('hosting-titles.'.$slug);
        if (is_array($seo)) {
            $product = $view->getData()['product'];
            $locale = app()->getLocale();
            $product[$locale]['seo_t'] ??= $seo['title'];
            $product[$locale]['seo_d'] ??= $seo['description'];
            $view->with('product', $product);
        }

        if ($slug === 'python' && InternationalMarket::sharedPageLocales('python') !== []) {
            $view->with('altUrls', InternationalMarket::sharedPageAlternateUrls('python'));
        }

        return $view;
    }

    /**
     * محصولاتِ حذف‌شده‌ای که جانشینِ واقعی دارند — ۳۰۱ تک‌پرش.
     *
     * 🔴 gpuaas و gpu-platform (شهریور ۱۴۰۵): پلن‌های A100/H100 و «پلتفرمِ
     * فاین‌تیون» می‌فروختند که هیچ زیرساختی پشتشان نبود — همان الگوی ثبت‌شدهٔ
     * «پکیجِ نمایندگی که cPanelِ ساده تحویل می‌داد»، این بار پیش از پول‌گرفتن
     * گرفته شد (پرسش‌های تیکتِ یک مشتریِ واقعی از همین صفحه‌ها آمده بود:
     * «بکاپِ روزانه»، «API و CLI کامل» — هیچ‌کدام برای GPU تحویل‌دادنی نبود).
     * جانشین: خطِ واقعیِ /gpu.
     */
    private const GONE_TO_GPU = ['gpuaas', 'gpu-platform'];

    public function show(string $category, string $slug): View|\Illuminate\Http\RedirectResponse
    {
        if ($category === 'vps' && strtolower($slug) === 'iran') {
            abort_unless(\App\Services\Customer\PersianCloudSales::allows(), 404);
        } else {
            abort_if(in_array($category, ['vps', 'dedicated', 'hosting'], true)
                && in_array($slug, ['iran', 'iran-infrastructure'], true)
                && \App\Services\Customer\IranSalesVisibility::restricted(), 404);
        }
        if (($category === 'cloud' && in_array($slug, self::GONE_TO_GPU, true))
            || ($category === 'vps' && $slug === 'gpu')) {
            return redirect()->to(lroute('gpu'), 301);
        }

        if ($category === 'services' && $slug === 'licenses') {
            return \App\Support\LicenseDirectory::page();
        }

        if ($category === 'cloud' && $slug === 'n8n') {
            return app(ManagedN8nController::class)->landing();
        }

        $country = \App\Services\Cloud\CloudCountry::isoForSlug($slug);
        if ($country !== null && $category === 'vps') {
            return app(CountryVpsController::class)->show($country);
        }

        return $this->render($category, $slug);
    }

    private function render(string $category, string $slug): View
    {
        $products = $category === 'hosting'
            ? config('hosting.products')
            : config("catalog.$category");

        abort_unless(is_array($products) && isset($products[$slug]), 404);

        $product = $products[$slug];

        // قیمت‌ها از جدولِ products سوار می‌شوند تا سایت و تسویه یک عدد نشان
        // دهند. بدونِ این، تغییرِ قیمت در پنلِ مدیریت روی صفحهٔ محصول اثر نداشت.
        if ($category === 'hosting' && ! empty($product['plans'])) {
            $product['plans'] = app(\App\Services\CatalogPricing::class)
                ->applyToPlans($slug, $product['plans']);
        }

        // 🔴 سرورِ مجازی/اختصاصی: پلن‌ها از **کاتالوگِ زندهٔ ابری** می‌آیند، نه از
        // config. پیش از این، صفحهٔ کشور قیمتِ سخت‌کدِ config را نشان می‌داد و
        // صفحهٔ پرداخت قیمتِ واقعیِ سینک‌شده را — مشتری «۶۷۰٬۰۰۰» می‌دید و سرِ
        // پرداخت «۲٬۰۰۰٬۰۰۰». حالا هر دو از یک منبع‌اند، پس همیشه یکی‌اند.
        $planHrefs = [];

        /*
        | آیا این صفحه **موجودیِ زندهٔ** قابلِ فروش دارد؟
        |
        |   null  → این دسته اصلاً کاتالوگِ زنده ندارد (هاست، دامنه، سرویس)
        |   true  → پلن‌های روی صفحه همان‌هایی‌اند که همین حالا می‌شود خرید
        |   false → کشور هست، صفحه هست، ولی هیچ پلنِ **فروختنی** ندارد
        |
        | 🔴 حالتِ `false` تا امروز بی‌صدا بود: صفحه همان کارت‌های config را با
        | «استعلام از واحد فروش» نشان می‌داد و بازدیدکننده هیچ‌وقت نمی‌فهمید چرا
        | قیمت نیست و چه‌کار باید بکند. کارفرما هم همین را «نشون نمیده» دید.
        | حالا ویو یک توضیحِ صریحِ سه‌زبانه می‌گذارد — بی‌آنکه قیمتی از خودش
        | بسازد.
        |
        | ⚠️ این حالت **قابلِ انتظار** است، نه استثنا: `scopeSellable` هر پلنی را
        | که `price_irt = 0` باشد بیرون می‌گذارد، و `price_irt` وقتی صفر می‌شود
        | که نرخِ روزِ یورو در دسترس نباشد. یعنی یک قطعیِ چنددقیقه‌ایِ نرخ، کلِ
        | کاتالوگِ یک کشور را از صفحه برمی‌دارد.
        */
        $liveStock = null;

        // A provider or budget guide points to the country offers, never a second
        // copy of the same inventory. Drop sample cards and instant-delivery copy.
        if ($category === 'dedicated' && in_array($slug, ['germany', 'finland', 'hetzner', 'budget'], true)) {
            $iso = ['germany' => 'DE', 'finland' => 'FI'][$slug] ?? null;
            [$product['plans'], $planHrefs] = $iso ? $this->standardMetal($iso) : [[], []];
            $liveStock = $iso ? $product['plans'] !== [] : null;
            $product['inc_strip'] = false;
            $product['quote_only'] = true;
            $product['features'] = array_filter($product['features'], static fn ($f) => ! in_array($f, ['instant', 'net10'], true));
            $product['faqs'] = array_merge(array_slice($product['faqs'], 0, $slug === 'budget' ? 2 : 1), ['manage']);
            $product['chips'] = ['AX', 'EX', 'SX', 'GPU'];
            $locale = app()->getLocale();
            $country = $iso ? (CloudLocation::COUNTRIES[$iso][$locale] ?? CloudLocation::COUNTRIES[$iso]['en']) : null;
            $product[$locale]['tag'] = $country ? 'Hetzner · '.$country : 'Hetzner · DE + FI';
            $product[$locale]['hero_t'] = $product[$locale]['t'];
            $product[$locale]['seo_d'] = $product[$locale]['hero_d'] = __('server-menu.'.($iso ? 'location_intro' : $slug.'_intro'),
                ['country' => $country ?? '']);
            if ($iso === null) {
                $product[$locale]['seo_t'] = __('dedicated-guide.title.'.$slug);
                foreach ($slug === 'hetzner' ? ['series', 'auction', 'setup', 'delivery'] : ['auction', 'setup', 'delivery'] as $question) {
                    $product['faqs'][] = [$locale => __('dedicated-guide.faq.'.$question)];
                }
            }
        } elseif (in_array($category, ['vps', 'dedicated'], true)) {
            [$livePlans, $planHrefs] = $this->livePlansFor($category, $slug);

            $liveStock = $livePlans !== [];

            if ($livePlans !== []) {
                $product['plans'] = $livePlans;
            } elseif (! empty($product['plans'])) {
                // 🔴 موجودیِ زنده‌ای برای این کشور نداریم. قیمتِ سخت‌کدِ config را
                // **نشان نده** — قیمتی که نمی‌شود خرید، بدتر از نبودِ قیمت است و
                // دقیقاً همان چیزی است که مشتری را سرِ پرداخت شوکه می‌کرد.
                // مشخصات و نامِ پلن برای سئو می‌مانند، ولی عدد جای خود را به
                // «تماس برای قیمت» می‌دهد.
                $product['plans'] = array_map(function ($p) {
                    $p['contact'] = true;
                    unset($p['irt'], $p['eur'], $p['pid']);

                    return $p;
                }, $product['plans']);
            }
        }

        /*
        | 🔴 صفحاتِ دامنه: قیمتِ سخت‌کدِ config را نشان نده.
        |
        | همان درسِ صفحاتِ سرور، این‌بار روی دامنه. منو `.com` را ۱٬۲۹۰٬۰۰۰
        | نشان می‌داد در حالی که استعلامِ زنده ۲٬۰۱۶٬۰۰۰ بود — مشتری قیمتی
        | می‌دید که نمی‌توانست بخرد، و لحظهٔ پرداخت شوکه می‌شد.
        |
        | قیمتِ دامنه ذاتاً نمی‌تواند در config بنشیند: به نرخِ روزِ ارز و
        | قیمتِ لحظه‌ایِ رجیسترار وابسته است و برای هر نام هم فرق می‌کند
        | (پرمیوم). پس عدد جای خود را به دکمهٔ «استعلامِ لحظه‌ای» می‌دهد که به
        | جستجوی واقعی می‌رود؛ مشخصات و متنِ سئو دست‌نخورده می‌مانند.
        */
        if ($category === 'domain' && ! empty($product['plans'])) {
            /*
            |------------------------------------------------------------------
            | 🔴 پسوند از **نامِ بازاریابی** استخراج می‌شد، و پسوندهای الکی می‌ساخت
            |------------------------------------------------------------------
            |
            | شکلِ قبلی اولین واژهٔ نامِ پلن را پسوند می‌گرفت. روی `.com` و `.ir`
            | درست بود، ولی روی صفحاتِ دیگر آشغال می‌ساخت و همان آشغال به
            | رجیسترار فرستاده می‌شد:
            |
            |     /domain/persian    →  IDN .com  →  «idn»       (پسوندِ ناموجود)
            |     /domain/reseller   →  Starter/Business/Enterprise
            |     /domain/backorder  →  Single/Pack/Monitor
            |
            | و `sn7price9check4base.idn` دقیقاً همان استعلامِ تک‌دامنه‌ای است که
            | در پروداکشن `code 199 · An unknown error has occurred! · domains=1`
            | گرفت. یعنی آن ۱۹۹ نه یک هیچکاپِ رجیسترار بود، نه ربطی به سقفِ ۷۰۱
            | داشت: **ما پسوندی می‌پرسیدیم که وجود ندارد** — روی حسابی که از قبل
            | به‌خاطرِ تماسِ زیاد علامت خورده.
            |
            | قاعدهٔ تازه: نامِ پلن فقط وقتی پسوند است که با «.» شروع شود. هر
            | چیزِ دیگری اسمِ بستهٔ فروش است و اصلاً استعلام نمی‌شود. پلنی که
            | نامش با پسوندش نمی‌خوانَد، کلیدِ صریحِ `tld` می‌گیرد.
            */
            $tldOf = function ($p): string {
                if (filled($p['tld'] ?? null)) {
                    return strtolower(ltrim(trim((string) $p['tld']), '.'));
                }

                $first = trim(explode(' ', (string) ($p['name'] ?? ''))[0]);

                return str_starts_with($first, '.')
                    ? strtolower(ltrim($first, '.'))
                    : '';
            };

            $live = [];

            try {
                $ask = array_values(array_filter(array_map($tldOf, $product['plans'])));

                /*
                | 🔴 فقط از کشِ گرم‌شده — بازدیدکننده هرگز تماسِ رجیسترار نمی‌شود.
                |
                | نسخهٔ قبلی `forTlds()` می‌زد که روی کشِ سرد استعلامِ **زنده**
                | است: هر بازدید/خزندهٔ صفحهٔ /domain/* یک تماسِ API به حسابی
                | که یک بار به‌خاطرِ تماسِ زیاد علامت خورده. کرونِ
                | `domains:price-book` کلِ کاتالوگ را گرم می‌کند؛ همین پسوندهای
                | صفحه را از آن می‌خوانیم. قیمتِ غایب فقط دکمهٔ استعلام دارد.
                */
                $live = $ask === []
                    ? []
                    : app(TldPriceBook::class)->cachedFullForTlds($ask);
            } catch (\Throwable) {
                // بی‌قیمت بهتر از قیمتِ غلط است؛ دکمهٔ «بررسی و ثبت» می‌مانَد
            }

            $product['plans'] = array_map(function ($p) use ($tldOf, $live) {
                $tld = $tldOf($p);
                $row = $tld === '' ? [] : ($live[$tld] ?? []);
                $price = (int) ($row['register'] ?? 0);
                $years = (int) ($row['min_years'] ?? 0);

                unset($p['tld']);

                /*
                |--------------------------------------------------------------
                | 🔴 فقط پلنی که واقعاً یک **پسوند** است دستکاری می‌شود
                |--------------------------------------------------------------
                |
                | `$tldOf` از قبل تفکیک را بلد بود و کامنتش هم می‌گفت «چیزِ
                | دیگری اسمِ بستهٔ فروش است و اصلاً استعلام نمی‌شود» — ولی سه خطِ
                | بعد، همان بستهٔ فروش هم `pid`ش حذف و دکمه‌اش به جستجوی دامنه
                | فرستاده می‌شد.
                |
                | نتیجه‌اش روی `/domain/reseller` این بود: هر سه کارتِ «شارژ
                | اعتبار» یک دکمهٔ «بررسی و ثبت» می‌گرفتند که به `/domains`
                | می‌رفت. یعنی صفحهٔ فروشِ پنلِ نمایندگی **هیچ راهی به خودِ
                | پنلِ نمایندگی نداشت** — کاربر روی «انتخاب» می‌زد و در جستجوی
                | دامنه می‌افتاد. کدِ ۲۰۰، بی‌خطا، و قیفِ فروش کاملاً قطع.
                |
                | ⚠️ برای پسوندها رفتار **مو نمی‌خورد**: «.com» را نمی‌شود خرید،
                | یک **نام** را می‌شود؛ پس آن‌ها همچنان به جستجو می‌روند.
                |
                | ⚠️ و شرط عمداً `route`/`contact` را هم می‌خواهد، نه فقط
                | «پسوند نیست». نسخهٔ اول فقط `$tld === ''` را می‌سنجید و
                | `/domain/backorder` را **بدتر** کرد: پلن‌هایش هم پسوند
                | نیستند، پس از این شاخه رد شدند و به `url`ِ پیش‌فرضِ `$mkTld`
                | افتادند — یعنی `cart.php` روی WHMCSِ بیرونی، همان بن‌بستی که
                | این تغییر قرار بود جلویش را بگیرد. دکمهٔ جستجو برای آن صفحه
                | مقصدِ ایده‌آلی نیست ولی دستِ‌کم **زنده** است.
                |
                | پس قاعده این است: پلنی از این دستکاری معاف می‌شود که خودش
                | صریح گفته باشد کجا می‌رود.
                */
                if ($tld === '' && (isset($p['route']) || ! empty($p['contact']))) {
                    return $p;
                }

                unset($p['eur'], $p['pid']);

                $p['search_btn'] = true;

                if ($price > 0 && $years > 0 && DomainSearch::sells($tld)) {
                    // قیمتِ **واقعیِ امروز** — نه عددِ سخت‌کدِ config
                    $p['irt'] = $price;
                    $p['final_irt'] = true;
                    $p['min_years'] = $years;
                    $p['contact'] = false;
                    $p['quote'] = false;
                    $p['live'] = true;

                    return $p;
                }

                // رجیسترار جواب نداد یا این پسوند را نمی‌فروشد
                unset($p['irt'], $p['final_irt'], $p['min_years']);
                $p['contact'] = true;
                $p['quote'] = true;

                return $p;
            }, $product['plans']);
        }

        /*
        | پلن‌هایی که کلیدِ `product` دارند (لایسنس‌ها) به پکیجِ واقعیِ فروشگاه
        | وصل‌اند: قیمت و دکمهٔ خرید از **DB** می‌آید نه از عددِ سخت‌کدِ config —
        | دو منبعِ حقیقت همان بیماریِ «قیمتی که مشتری می‌بیند ولی نمی‌تواند بخرد»
        | است که livePlansFor برای سرورها درمان کرد.
        |
        | ⚠️ پکیجِ غایب/غیرفعال «تماس بگیرید» می‌شود، نه قیمتِ config: قیمتی که
        | دکمهٔ خریدش کار نمی‌کند قول است، نه اطلاعات.
        */
        $linked = array_values(array_filter(array_column((array) ($product['plans'] ?? []), 'product')));
        if ($linked !== []) {
            $rows = \Illuminate\Support\Facades\Schema::hasTable('products')
                ? \App\Models\Product::whereIn('slug', $linked)->where('is_active', true)->get()->keyBy('slug')
                : collect();

            $product['plans'] = array_map(function ($p) use ($rows) {
                $slug = $p['product'] ?? null;
                if ($slug === null) {
                    return $p;
                }
                unset($p['pid']);

                $db = $rows[$slug] ?? null;
                if ($db) {
                    $price = $db->effectivePrice();
                    if ($price <= 0) {
                        unset($p['irt'], $p['eur'], $p['base_eur']);
                        $p['contact'] = true;
                        return $p;
                    }
                    $p['irt'] = $price;
                    $p['final_irt'] = true;
                    $p['contact'] = false;
                    // ممیزی ۴: اول خلاصهٔ سفارشِ بی‌نشست، بعد console (فقط در پرداخت)
                    $p['order_url'] = lroute('order.summary', $db->slug);
                } else {
                    unset($p['irt'], $p['eur']);
                    $p['contact'] = true;
                }

                return $p;
            }, (array) ($product['plans'] ?? []));
        }

        // ویو در چند جا روی `plans` حلقه می‌زند و `count()` می‌گیرد. محصولی که
        // این کلید را نداشته باشد ۵۰۰ می‌داد — و ۵۰۰ روی صفحهٔ محصول یعنی
        // صفحهٔ سفید. آرایهٔ خالی به‌جایش «حالتِ خالیِ» صریح را نشان می‌دهد.
        $product['plans'] = array_values((array) ($product['plans'] ?? []));

        $featurePool = config('hosting.feature_pool');
        $faqPool = config('hosting.faq_pool');

        $features = array_values(array_filter(array_map(
            fn ($f) => is_array($f) ? $f : ($featurePool[$f] ?? null),
            $product['features']
        )));

        $faqs = array_values(array_filter(array_map(
            fn ($f) => is_array($f) ? $f : ($faqPool[$f] ?? null),
            $product['faqs']
        )));

        // چیپ‌های TLD فقط برای امضای «جستجوی دامنه» لازم‌اند
        $tlds = ($product['signature']['type'] ?? null) === 'domainsearch' ? $this->tlds() : [];

        $key = InternationalMarket::productKey($category, $slug);
        $alternates = isset(InternationalMarket::menuProducts()[$key]) && InternationalMarket::sharedPageLocales($key) !== []
            ? ['altUrls' => InternationalMarket::sharedPageAlternateUrls($key)] : [];

        return view('pages.hosting', $alternates + [
            'category' => $category,
            'slug'     => $slug,
            'product'  => $product,
            'features' => $features,
            'faqs'     => $faqs,
            'related'  => array_diff_key($products, [$slug => null]),
            'tlds'     => $tlds,
            // خریدِ سرورِ مجازی/اختصاصی → **کنسولِ خودمان**، نه WHMCSِ بیرونی.
            // مکانِ همین کشور از قبل انتخاب می‌شود تا کاربر دوباره کشور نبیند.
            'cloudStoreHref' => $this->cloudStoreHref($category, $slug),
            // لینکِ اختصاصیِ هر پلن (با پلنِ ازپیش‌انتخاب‌شده) — اگر پلن‌ها زنده باشند
            'planHrefs' => $planHrefs,
            // null = بی‌ربط · true = موجودیِ زنده · false = کشور بدونِ پلنِ فروختنی
            'liveStock' => $liveStock,
            /*
            | 🔴 کدام پکیجِ هاست **واقعاً** سفارش‌پذیر است.
            |
            | ویو تا امروز برای هر ردیف بی‌قیدوشرط لینکِ `account.order` می‌ساخت.
            | اگر آن پکیج در دیتابیس نبود یا غیرفعال بود، مشتری قیمت را می‌دید،
            | «انتخاب» را می‌زد، و بی‌هیچ پیامی در صفحهٔ اول سر درمی‌آورد.
            |
            | ⚠️ همان منبعی خوانده می‌شود که قیمت را هم می‌دهد، پس نمی‌تواند از
            | آن جدا بیفتد.
            */
            'orderable' => \Illuminate\Support\Facades\Schema::hasTable('products')
                ? \App\Models\Product::where('is_active', true)->pluck('slug')->flip()->all()
                : [],
        ]);
    }

    /**
     * A physical SKU and its data center identify the order. The VPS shelf groups
     * similar specs by slug and would merge different CPUs or an auction machine.
     * @return array{array, array}
     */
    private function standardMetal(string $iso): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('cloud_plans')) {
            return [[], []];
        }
        $locations = CloudLocation::where('country', $iso)->where('is_active', true)->get()->keyBy('code');
        if ($locations->isEmpty()) {
            return [[], []];
        }
        $catalog = app(RobotAuction::class);
        $candidates = CloudPlan::query()->sellable(true)
            ->where('provider', 'hetzner-robot')->where('provider_ref', 'not like', 'market-%')
            ->whereIn('location_code', $locations->keys()->all())
            ->orderByDesc('synced_at')->orderByDesc('id')->get();
        $plans = [];
        foreach ($candidates as $plan) {
            $sku = (string) $plan->provider_ref;
            $key = $sku.'@'.$plan->provider_location;
            if (isset($plans[$key]) || empty($plan->provider_location)
                || str_starts_with($sku, 'market-') || ! RobotCpuOrders::supported($sku)
                || ! $plan->isMetal() || $plan->isGpuPlan()) {
                continue;
            }
            $quote = $catalog->standard($plan);
            if (! $quote || (int) $quote['price_irt'] <= 0) {
                continue;
            }
            $price = (int) $quote['price_irt'];
            $plans[$key] = [
                'name' => $sku, 'irt' => $price, 'final_irt' => true,
                'setup_irt' => (int) $quote['setup_irt'], 'order_url' => $quote['url'],
                'contact' => ! $quote['url'],
                'row' => [
                    'dedicated' => true, 'cpu' => $plan->cpuKindLabel(), 'vcpu' => (int) $plan->vcpu,
                    'ram' => $plan->ramLabel(), 'ram_mb' => (int) $plan->ram_mb,
                    'disk' => $plan->diskLabel(), 'disk_gb' => (int) $plan->disk_gb,
                    'traffic' => $plan->trafficLabel(), 'price_n' => $price,
                    'city' => $locations[$plan->location_code]->cityLabel() ?: $plan->provider_location,
                    'loc_code' => $plan->location_code,
                ],
            ];
        }
        usort($plans, static fn ($a, $b) => [$a['irt'], $a['name'], $a['row']['loc_code']]
            <=> [$b['irt'], $b['name'], $b['row']['loc_code']]);

        return [$plans, array_column($plans, 'order_url')];
    }

    /**
     * پلن‌های **واقعیِ** یک کشور از کاتالوگِ ابری، به شکلی که کارت‌های صفحهٔ
     * محصول می‌فهمند + لینکِ خریدِ هر پلن.
     *
     * 🔴 چرا این‌جا: صفحهٔ `/vps/england` قیمتِ سخت‌کدِ config را نشان می‌داد
     * (۶۵۰٬۰۰۰) ولی صفحهٔ پرداخت قیمتِ سینک‌شدهٔ واقعی را (۲٬۰۰۰٬۰۰۰+). دو منبعِ
     * حقیقت یعنی مشتری قیمتی می‌بیند که نمی‌تواند بخرد. حالا هر دو از
     * `CloudPlan::offers()` می‌آیند — همان منبعی که فروشگاهِ کنسول از آن می‌خواند.
     *
     * اگر کشور هنوز پلنِ زنده‌ای ندارد، آرایهٔ خالی برمی‌گردد و صفحه به همان
     * متن/پلنِ config برمی‌گردد (بهتر از صفحهٔ خالی).
     *
     * @return array{0:array<int,array<string,mixed>>,1:array<int,string>}
     */
    private function livePlansFor(string $category, string $slug): array
    {
        $iso = \App\Services\Cloud\CloudCountry::isoForSlug($slug);

        if ($iso === null || ! \Illuminate\Support\Facades\Schema::hasTable('cloud_plans')) {
            return [[], []];
        }

        /*
        | میکروکشِ ۶۰ ثانیه‌ای (ممیزی ۴): `/vps/iran` تنها outlierِ TTFB بود
        | (۵۰۹ms در برابر ~۲۳۰ms بقیه) و CTO حدس زد «صفحهٔ سنگینِ دیتابیسی با
        | قیمت/موجودی زنده» — درست است: به ازای هر شهر یک `shelf()` + prune.
        |
        | ⚠️ کلید شاملِ **نسلِ کشِ صفحه** است، پس همان purgeی که با ذخیرهٔ هر
        | CloudPlan/CloudLocation می‌خورد این را هم همان لحظه باطل می‌کند —
        | قیمتِ کهنه «تا اولین ذخیره» است نه تا پایانِ TTL. و شاملِ **زبان**،
        | چون `site_price`/`lroute` داخلِ خروجی زبان‌محورند.
        */
        try {
            $gen = (int) \Illuminate\Support\Facades\Cache::get('page:gen', 0);

            return \Illuminate\Support\Facades\Cache::remember(
                'liveplans:g'.$gen.':'.app()->getLocale().':'.$category.':'.$slug
                    .(\App\Services\Customer\PersianCloudSales::allows() ? ':local' : ':global'),
                60,
                fn () => $this->buildLivePlans($iso)
            );
        } catch (\Throwable) {
            // کشِ خراب نباید صفحهٔ محصول را بیندازد — مستقیم می‌سازیم
            return $this->buildLivePlans($iso);
        }
    }

    /**
     * بدنهٔ واقعیِ ساختِ پلن‌های زنده — جدا شد تا میکروکشِ بالا دورش بنشیند.
     *
     * @return array{0:array<int,array<string,mixed>>,1:array<int,string>}
     */
    private function buildLivePlans(string $iso): array
    {

        /*
        | یک پرس‌وجو برای هم کد و هم **برچسبِ نمایشیِ** شهر.
        |
        | قبلاً دو پرس‌وجو بود (یکی `pluck('code')` و یکی `whereIn` در انتها) و
        | دومی فقط شهرهایی را می‌گرفت که ردیف داشتند — یعنی نامِ شهرِ ناموجود
        | اصلاً در دسترس نبود و «شهرِ ناموجود را صادقانه نشان بده» ناممکن می‌شد.
        */
        $locations = \App\Models\CloudLocation::where('country', $iso)
            ->where('is_active', true)->orderBy('sort')->get();

        if ($locations->isEmpty()) {
            return [[], []];
        }

        /*
        | 🔴 چرا `shelf()` و نه `offers()`.
        |
        | `offers()` از `scopeSellable` می‌خوانَد، پس شهری که موجودی‌اش تمام شده
        | **اصلاً به صفحه نمی‌رسد** — نه به‌عنوان ناموجود، بلکه اصلاً نه. قاعدهٔ
        | این پروژه برعکسش است: موجودیِ پنهان باگ است، نه نظم.
        |
        | `shelf()` همان گروه‌بندیِ اسلاگ‌محورِ `offers()` را دارد ولی ردیف‌هایی را
        | که فقط **گذرا** فروختنی نیستند (ناموجود / بی‌قیمت) نگه می‌دارد. حالتِ
        | `off` (تصمیمِ مدیر یا زیرساختِ خاموش) همان‌جا در پرس‌وجو کنار می‌رود و
        | هرگز دیده نمی‌شود.
        |
        | ⚠️ `scopeSellable` دست‌نخورده می‌مانَد: مسیرِ **سفارش** از همان می‌خوانَد و
        | گشادکردنش یعنی فروشِ سروری که نمی‌توانیم تحویل دهیم.
        */
        $sellableByCity = [];      // code => Collection<slug, CloudPlan>  (قابلِ خرید)

        foreach ($locations as $loc) {
            $code = (string) $loc->code;

            $sellableByCity[$code] = \App\Models\CloudPlan::shelf($code, storefront: true)
                ->filter(fn ($p) => $p->blockedReason() === null);
        }

        /*
        | 🔴 گروه‌بندیِ **مشخصات‌محور** — نه ادغامِ کورِ بین‌شهری.
        |
        | آنچه یک بار (به‌درستی) برداشته شد: `unique()` روی همهٔ شهرها، که پاریس و
        | لیون و مارسیِ هم‌مشخصات را یکی می‌کرد و دو تا را **حذف** می‌کرد. مشتری
        | دقیقاً بین شهرها انتخاب می‌کند (تأخیرِ شبکه و مکانِ داده فرق دارد)، پس آن
        | حذف یعنی موجودیِ واقعی بی‌خطا و بی‌لاگ و با کدِ ۲۰۰ پنهان می‌مانْد؛ صفحهٔ
        | آلمان از ده‌ها پلن فقط ۷ تا نشان می‌داد.
        |
        | در کشورهای خارجی هم‌مشخصات‌ها **یک ردیف** می‌شوند و ارزان‌ترین شهر
        | نماینده است. ایران به درخواست کارفرما استثناست: هر مشخصات × شهر ردیف
        | مستقل دارد تا ظرفیت هیچ شهر ایرانی در صفحهٔ بازاریابی پنهان نشود.
        | هر شهر لینکِ خریدِ خودش، اسلاگِ خودش و قیمتِ خودش را نگه می‌دارد. صفحهٔ
        | ایران ۱۴۶ ردیف داشت چون هر پلن چهار بار (یک بار به ازای هر شهر) تکرار
        | می‌شد؛ حالا همان موجودی در یک‌چهارمِ ردیف‌ها، بی‌آنکه چیزی کم شود.
        |
        | ⚠️ کلیدِ گروه از فیلدهای **خام** ساخته می‌شود، نه از برچسب‌های نمایشی:
        | با `cloud_traffic_unlimited = 1` همهٔ ردیف‌ها «نامحدود» چاپ می‌کنند، پس
        | گروه‌بندی روی برچسب، ۱ ترابایت و ۲۰ ترابایت را یکی می‌کرد.
        |
        | ⚠️ ادغامی که **باید** بماند و همچنان هست: درونِ یک شهر، `shelf()`/`offers()`
        | ردیف‌های هم‌اسلاگ را یکی می‌کند و ارزان‌ترین را نگه می‌دارد. یعنی دو
        | زیرساخت با همان ۴ هسته و ۴ گیگ در فرانکفورت = یک ردیف، و سفیدبرچسبی
        | دست‌نخورده می‌مانَد.
        */
        $groups = [];
        $ord = 0;
        $showEveryCityPlan = strtoupper($iso) === 'IR';

        foreach ($sellableByCity as $code => $rows) {
            foreach ($rows as $p) {
                /*
                | ایران استثناست: ظرفیت هر شهر باید به‌صورت یک ردیف مستقل دیده
                | شود. افزودن کد مکان به کلید مانع می‌شود پلن ارومیه صرفاً چون
                | همان مشخصات در تهران ارزان‌تر است، از صفحه ناپدید شود.
                |
                | درون هر شهر همچنان shelf() عرضه‌های هم‌اسلاگ را به ارزان‌ترین
                | زیرساخت سفیدبرچسب تبدیل می‌کند؛ پس ردیف خامِ تکراری نمی‌سازیم.
                */
                $k = ($showEveryCityPlan ? $code.'|' : '').self::specKey($p);

                if (! isset($groups[$k])) {
                    $groups[$k] = ['rep' => $p, 'sell' => [], 'off' => [], 'ord' => $ord++];
                }

                $cur = $groups[$k]['sell'][$code] ?? null;

                if ($cur === null || (int) $p->price_irt < (int) $cur->price_irt) {
                    $groups[$k]['sell'][$code] = $p;
                }

                if ((int) $p->price_irt < (int) $groups[$k]['rep']->price_irt) {
                    $groups[$k]['rep'] = $p;
                }
            }
        }

        if ($groups === []) {
            return [[], []];
        }

        /*
        | شهرِ ناموجود دیگر در صفحه نمی‌آید (نه به‌عنوان تراشهٔ «ناموجود»، نه
        | هیچ شکلِ دیگر). پیش از این می‌آمد، با این استدلال که «موجودیِ پنهان باگ
        | است» — استدلالِ درستی برای **مشخصات**، ولی نه برای **شهر**:
        |
        |   · مشخصاتی که هیچ‌جا فروختنی نیست، همچنان هیچ ردیفی نمی‌سازد و
        |     همچنان چیزی پنهان نمی‌شود (گروه‌ها فقط از ردیف‌های فروختنی ساخته
        |     می‌شوند).
        |   · ولی «برلین ناموجود» کنارِ «برلین موجود» هیچ اطلاعاتی به مشتری
        |     نمی‌داد و فقط تناقض نشان می‌داد.
        |
        | ⚠️ `shelf()` عمداً به `offers()` تغییر نکرد: تفاوتشان همین ردیف‌های گذرا
        | ناموجود است و اگر روزی خواستیم دوباره نشانشان دهیم، فقط همین بخش
        | برمی‌گردد، نه کلِ پرس‌وجو.
        */

        /*
        | 🔴 حذفِ پلن‌های مغلوب در کشورهای خارجی — قاعدهٔ «چیزی که هیچ‌کس نباید
        | بخرد را نشان نده». ایران عمداً از این قاعده مستثناست و تمام پلن‌های
        | قابل‌فروش آن نمایش داده می‌شوند.
        |
        | نمونهٔ واقعی از صفحهٔ آلمان پیش از این تغییر:
        |     ۲ هسته · ۲ گیگ  →  ۱٬۳۷۰٬۰۰۰
        |     ۱ هسته · ۲ گیگ  →  ۲٬۷۴۰٬۰۰۰   ← نصفِ پردازنده، دو برابرِ قیمت
        |
        | ردیفِ دوم برای هیچ مشتری‌ای انتخابِ درستی نیست، ولی روی صفحه بود و به
        | هر بازدیدکننده می‌گفت «قیمت‌های این‌جا حساب‌وکتاب ندارد».
        |
        | ⚠️ **ترتیب عوض شد و این عمدی است:** قبلاً prune روی ردیف‌های تک‌شهری
        | می‌دوید، پس دو شهر با مشخصاتِ **یکسان** و قیمتِ متفاوت هم‌دیگر را حذف
        | می‌کردند و شهرِ گران‌تر پیش از رسیدن به ویو ناپدید می‌شد — یعنی همان
        | «موجودیِ پنهان». حالا اول گروه‌بندیِ مشخصات‌محور انجام می‌شود و prune روی
        | **نمایندهٔ** هر گروه (ارزان‌ترین شهرش) می‌دود. نتیجه:
        |   · مشخصاتِ یکسان هرگز هم‌دیگر را حذف نمی‌کنند (یک گروه‌اند، نه دو ردیف)
        |   · مشخصاتِ واقعاً مغلوب همچنان حذف می‌شوند، دقیقاً مثل قبل
        | خودِ `CloudDominance` دست‌نخورده است؛ فقط دامنهٔ فراخوانی‌اش عوض شد.
        |
        | جزئیاتِ قاعده و آنچه عمداً مقایسه نمی‌شود، در `CloudDominance`.
        */
        if (! $showEveryCityPlan) {
            $reps = collect(array_map(fn ($g) => $g['rep'], $groups));

            $keptIds = [];

            foreach (\App\Services\Cloud\CloudDominance::prune($reps->values()) as $rep) {
                $keptIds[spl_object_id($rep)] = true;
            }

            $groups = array_filter($groups, fn ($g) => isset($keptIds[spl_object_id($g['rep'])]));
        }

        if ($groups === []) {
            return [[], []];
        }

        // پیش‌فرضِ چیدمان: ارزان به گران (کلیدِ چهارم فقط برای پایداریِ ترتیب)
        uasort($groups, fn ($x, $y) => [
            (int) $x['rep']->price_irt, (int) $x['rep']->vcpu, (int) $x['rep']->ram_mb, $x['ord'],
        ] <=> [
            (int) $y['rep']->price_irt, (int) $y['rep']->vcpu, (int) $y['rep']->ram_mb, $y['ord'],
        ]);

        /*
        | 🔴 فیلترِ نوعِ پردازنده هم برداشته شده است.
        |
        | قبلاً `/vps/*` فقط اشتراکی می‌گرفت و `/dedicated/*` فقط اختصاصی، پس
        | صفحهٔ کشور **هرگز** نمی‌توانست هر دو را با هم نشان دهد. حالا هر دو
        | می‌آیند و ویو در دو جدولِ جدا نشانشان می‌دهد؛ مشتری یک صفحه باز
        | می‌کند و کلِ موجودیِ آن کشور را می‌بیند.
        */

        $cityLabels = [];

        foreach ($locations as $loc) {
            $cityLabels[(string) $loc->code] = $loc->cityLabel();
        }

        $plans = [];
        $hrefs = [];
        $base = lroute('account.cloud.store');
        $i = 0;

        foreach ($groups as $g) {
            $p = $g['rep'];

            /*
            | 🔴 هر ردیف دقیقاً **یک** شهر دارد. در کشورهای خارجی آن شهر
            | ارزان‌ترینِ گروه است؛ در ایران خودِ شهر بخشی از کلید گروه است و
            | بنابراین همهٔ شهرهای قابل‌فروش ردیف مستقل دارند.
            |
            | ═══ باگی که این را لازم کرد ═══
            |
            | پیش از این هر شهرِ هم‌مشخصات یک تراشه می‌شد و شهرِ ناموجود هم با
            | برچسبِ «ناموجود» می‌ماند. روی `/vps/germany` نتیجه این بود:
            |
            |     برلین ناموجود  ·  برلین
            |
            | یعنی صفحه یک شهر را هم‌زمان موجود و ناموجود اعلام می‌کرد. علتش دو
            | **کدِ مکانِ متفاوت** بود که هر دو «برلین» نمایش داده می‌شدند:
            | `de-de-hi-cpu` شهر نداشت و `CloudLocation::cityLabel()` پایتختِ
            | کشور را جایش گذاشت — یعنی دو مکانِ متفاوت یک **هویتِ نمایشیِ
            | یکسان** گرفتند. (خودِ آن کدِ بدشکل جدا باید اصلاح شود.)
            |
            | ═══ قاعده ═══
            |
            |   · یک شهر در هر ردیف — همان که قیمت و لینکِ خریدِ ردیف از اوست
            |   · دو زیرساخت، یک شهر، مشخصاتِ یکسان  ⇒ ارزان‌تر
            |   · دو شهر با قیمتِ برابر                ⇒ یکی (ترتیبِ `sort`ِ مکان)
            |   · دو شهر با قیمتِ متفاوت               ⇒ ارزان‌تر
            |
            | ⚠️ تراشه از **خودِ نماینده** ساخته می‌شود، نه از پیمایشِ فهرستِ
            | مکان‌ها. پس تکرارِ برچسب ساختاراً ناممکن است — حتی اگر فردا دو کدِ
            | دیگر هم به یک نام برسند، این ردیف باز هم یک شهر نشان می‌دهد.
            | رفعِ داده‌ایِ تنها این تضمین را نمی‌داد.
            |
            | ⚠️ این قاعده برای ایران اعمال نمی‌شود؛ صفحهٔ ایران موجودی هر شهر را
            | مستقل تبلیغ می‌کند. صفحات خارجی همچنان فقط ارزان‌ترین شهر هر گروه
            | را نشان می‌دهند.
            |
            | ⚠️ `$p` (نمایندهٔ گروه) در ساختِ گروه‌ها ارزان‌ترینِ همهٔ شهرها
            | انتخاب شده، پس این تراشه همیشه با `price_n` و `loc_code`ِ همین
            | ردیف می‌خواند. اگر روزی انتخابِ نماینده عوض شد، این هم باید عوض شود.
            */
            $code = (string) $p->location_code;

            $picker = [[
                'code'    => $code,
                'label'   => $cityLabels[$code] ?? $code,
                'ok'      => true,
                'reason'  => null,
                'irt'     => (int) $p->price_irt,
                // price_irt قیمت نهایی CloudPlan است؛ site_price() ضریب عمومی
                // محصولات ثابت را دوباره اعمال می‌کند و با تسویه مغایر می‌شود.
                'price_f' => cloud_price((int) $p->price_irt),
                'href'    => $base.'?location='.urlencode($code).'&plan='.urlencode((string) $p->slug),
            ]];

            $plans[] = [
                'name'    => $p->storefrontName(),
                'irt'     => (int) $p->price_irt,
                'eur'     => round(((int) $p->price_eur_cents) / 100, 2),
                'popular' => $i === 1,          // دومی معمولاً نقطهٔ شیرینِ قیمت است
                'specs'   => [
                    fa_num((int) $p->vcpu).' '.__('ui.cvb_cores'),
                    $p->ramLabel().' '.__('ui.cvb_ram'),
                    $p->diskLabel(),
                    $p->trafficLabel(),
                ],
                // ستون‌های جدولِ کاملِ پلن‌ها. کارت‌ها اینها را نادیده می‌گیرند،
                // پس افزودنشان چیزی را در صفحاتِ هاست خراب نمی‌کند.
                //
                // ⚠️ مقدارهای **خام** (vcpu, ram_mb, price_n) کنارِ برچسب‌های
                // خوانا می‌آیند تا فیلترِ سمتِ کاربر مجبور نباشد متنِ فارسی را
                // پارس کند — «۴ گیگ» را نمی‌شود با عدد مقایسه کرد.
                'row' => [
                    'vcpu'      => (int) $p->vcpu,
                    'ram'       => $p->ramLabel(),
                    'ram_mb'    => (int) $p->ram_mb,
                    'disk'      => $p->diskLabel(),
                    'disk_gb'   => (int) $p->disk_gb,
                    'traffic'   => $p->trafficLabel(),
                    'cpu'       => $p->cpuKindLabel(),
                    'dedicated' => $p->cpu_kind === 'dedicated',
                    // شهرِ خودِ ردیف؛ برای خارج نمایندهٔ ارزان‌ترین گروه و برای
                    // ایران همان شهر مستقلی است که در کلید گروه آمده است.
                    'city'      => $cityLabels[(string) $p->location_code] ?? (string) $p->location_code,
                    'loc_code'  => (string) $p->location_code,
                    'price_n'   => (int) $p->price_irt,
                    // همیشه یک عضو: شهرِ ارزان‌ترین. (بالای همین حلقه چرا)
                    'picker'    => $picker,
                    /*
                    | ⚠️ همیشه false — و این یک ثابتِ بی‌مصرف نیست.
                    |
                    | «از» یعنی «قیمت بین شهرها فرق دارد». حالا که هر ردیف یک
                    | شهر دارد، عددِ نشان‌داده‌شده **قیمتِ قطعیِ همان شهر** است و
                    | «از» به مشتری دروغ می‌گفت. کلید عمداً می‌مانَد تا اگر روزی
                    | انتخابِ چندشهری برگشت، ویو و تست‌ها دست‌نخورده کار کنند.
                    */
                    'from'      => false,
                ],
            ];

            $hrefs[$i] = $base.'?location='.urlencode((string) $p->location_code)
                .'&plan='.urlencode((string) $p->slug);

            $i++;
        }

        return [$plans, $hrefs];
    }

    /**
     * هویتِ **نمایشیِ** یک پلن — همان کلیدی که CLAUDE.md §۱۰.۵ توصیفش می‌کند:
     * `vcpu-ram-disk-disk_type-traffic-cpu_kind-arch`.
     *
     * ⚠️ مکان عمداً در آن نیست: شهر یک **انتخاب** است، نه یک محصولِ دیگر.
     *
     * ⚠️ فیلدها **خام**‌اند، نه برچسبِ نمایشی. `trafficLabel()` با تنظیمِ
     * `cloud_traffic_unlimited` برای همهٔ ردیف‌ها «نامحدود» برمی‌گرداند و
     * `diskLabel()` اندازه را با نوعِ دیسک قاطی می‌کند — گروه‌بندی روی آنها
     * دو محصولِ واقعاً متفاوت را یکی می‌کرد.
     *
     * ⚠️ اسلاگ جای این کلید را نمی‌گیرد: `CloudNaming::planSlug` فقط
     * هسته/رم/دیسک/مکان را دارد، نه نوعِ دیسک، نه ترافیک، نه معماری.
     */
    private static function specKey(\App\Models\CloudPlan $p): string
    {
        return implode('|', [
            (int) $p->vcpu,
            (int) $p->ram_mb,
            (int) $p->disk_gb,
            strtolower((string) $p->disk_type),
            (int) $p->traffic_gb,
            (string) $p->cpu_kind,
            (string) $p->arch,
        ]);
    }

    /**
     * لینکِ خریدِ سرورِ مجازی/اختصاصی → فروشگاهِ **کنسولِ خودمان**.
     *
     * چرا: صفحاتِ بازاریابیِ `/vps/*` و `/dedicated/*` تا امروز به WHMCSِ بیرونی
     * (my.servernet) می‌رفتند، ولی فروش و تحویل حالا کاملاً در کنسولِ خودمان است.
     * پس دکمهٔ خرید باید به `‎/account/cloud-store‎` برود — که خودش به
     * console.servernet.cloud ریدایرکت می‌شود.
     *
     * مکان از روی همان کشورِ صفحه انتخاب می‌شود (`/vps/germany` → آلمان)، تا
     * کاربر که یک‌بار کشور را انتخاب کرده، دوباره فهرستِ کشورها را نبیند.
     * اگر کشور مکانِ فعالی نداشت، فروشگاه بی‌پیش‌انتخاب باز می‌شود.
     */
    private function cloudStoreHref(string $category, string $slug): ?string
    {
        if (! in_array($category, ['vps', 'dedicated'], true)) {
            return null;
        }

        $iso = \App\Services\Cloud\CloudCountry::isoForSlug($slug);

        $code = null;

        if ($iso !== null && \Illuminate\Support\Facades\Schema::hasTable('cloud_locations')) {
            $code = \App\Models\CloudLocation::where('country', $iso)
                ->where('is_active', true)->orderBy('sort')->value('code');
        }

        return lroute('account.cloud.store').($code ? '?location='.urlencode((string) $code) : '');
    }

    /** Cached real registration totals for each TLD's minimum term. */
    private function tlds(): array
    {
        $featured = (array) config('servernet.featured_tlds', []);
        $prices = app(TldPriceBook::class)->cachedFullForTlds($featured);
        $out = [];
        foreach ($featured as $tld) {
            if (! DomainSearch::sells($tld)) {
                continue;
            }
            $row = $prices[strtolower(ltrim($tld, '.'))] ?? [];
            if ((int) ($row['register'] ?? 0) <= 0 || (int) ($row['min_years'] ?? 0) < 1) {
                continue;
            }
            $out[] = ['tld' => $tld, 'irt' => (int) $row['register'],
                'final_irt' => true, 'min_years' => (int) $row['min_years']];
        }
        return $out;
    }
}
