<?php

namespace App\Http\Controllers;

use App\Models\CloudPlan;
use App\Services\CatalogPricing;
use App\Services\Domain\DomainSearch;
use App\Services\Domain\TldPriceBook;
use App\Services\Shop\PartFinder;
use App\Support\InternationalMarket;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $marketLocale = InternationalMarket::currentSharedHomeLocale();
        $tlds = $this->tlds();
        $offers = \Illuminate\Support\Facades\Schema::hasTable('cloud_plans')
            ? CloudPlan::offers(storefront: true)->values() : collect();
        if (! \App\Services\Customer\IranSalesVisibility::allowsCountry('IR')) {
            $iranLocations = \Illuminate\Support\Facades\Schema::hasTable('cloud_locations')
                ? \App\Models\CloudLocation::where('country', 'IR')->pluck('code')->all() : [];
            $offers = $offers->reject(fn (CloudPlan $plan) =>
                in_array((string) $plan->location_code, $iranLocations, true)
                || \App\Services\Customer\IranSalesGate::isIranTarget((string) $plan->location_code)
            )->values();
        }
        $publicQuotes = app(\App\Services\Cloud\CloudPublicQuote::class);
        // We need only the three minima, not a second traversal and full sort.
        // Strict comparison preserves the first representative for equal quotes.
        $cheapest = ['vm' => null, 'metal' => null, 'all' => null];
        $minimum = ['vm' => PHP_INT_MAX, 'metal' => PHP_INT_MAX, 'all' => PHP_INT_MAX];
        foreach ($offers as $offer) {
            $price = $publicQuotes->monthlyPrice($offer);
            if ($price <= 0) {
                continue;
            }
            foreach ([$offer->isMetal() ? 'metal' : 'vm', 'all'] as $kind) {
                if ($cheapest[$kind] === null || $price < $minimum[$kind]) {
                    $cheapest[$kind] = $offer;
                    $minimum[$kind] = $price;
                }
            }
        }
        $products = (array) config('servernet.products', []);
        $catalog = app(CatalogPricing::class);
        $quotes = [
            $catalog->minimumQuote('linux'),
            $catalog->minimumQuote('wordpress'),
            $this->cloudQuote($cheapest['vm']),
            $this->cloudQuote($cheapest['metal']),
            $this->cloudQuote($cheapest['all']),
            $tlds[0] ?? ['contact' => true, 'quote' => true],
        ];
        foreach ($products as $index => $product) {
            unset($product['irt'], $product['eur'], $product['base_eur'], $product['yearly_irt']);
            $products[$index] = $product + ($quotes[$index] ?? ['contact' => true, 'quote' => true]);
            if (($product['link'][1]['slug'] ?? null) === 'iran'
                && (($product['link'][1]['category'] ?? null) === 'vps'
                    ? ! \App\Services\Customer\PersianCloudSales::allows()
                    : \App\Services\Customer\IranSalesVisibility::restricted())) {
                $products[$index]['link'] = $index === 3 ? ['catalog', ['category' => 'dedicated', 'slug' => 'germany']] : ['cloud.index', []];
                $products[$index]['en']['d'] = $index === 3 ? 'Bare-metal servers in available international locations.' : 'Virtual servers in available international locations with monthly or hourly billing.';
                $products[$index]['tr']['d'] = $index === 3 ? 'Mevcut uluslararası konumlarda fiziksel sunucular.' : 'Mevcut uluslararası konumlarda aylık veya saatlik sanal sunucular.';
                if ($marketLocale !== null && isset($product[$marketLocale]['t'])) {
                    $products[$index][$marketLocale]['d'] = __($index === 3
                        ? 'home_discovery.restricted_metal_description' : 'home_discovery.restricted_vps_description');
                }
            }
        }

        return view('pages.home', [
            'products'   => $products,
            'plans'      => $this->homeCloudPlans($offers),
            'enterprise' => config('servernet.enterprise'),
            'why'        => config('servernet.why'),
            'locations'  => config('servernet.locations'),
            'faqs'       => config('servernet.faqs'),
            'brands'     => config('servernet.brands'),
            'tlds'       => $tlds,
        ]);
    }

    private function cloudQuote(?CloudPlan $plan): array
    {
        return app(\App\Services\Cloud\CloudPublicQuote::class)->quote($plan);
    }

    private function homeCloudPlans(Collection $offers): array
    {
        $plans = new \Illuminate\Database\Eloquent\Collection($offers->take(4)->all());
        $plans->loadMissing('location');

        return $plans->values()->map(function (CloudPlan $plan, int $index) {
            $name = trim($plan->storefrontName()) ?: 'Cloud '.($index + 1);
            return $this->cloudQuote($plan) + [
                'pid' => $plan->id,
                'slug' => (string) $plan->slug,
                'location_code' => (string) $plan->location_code,
                'location_label' => $plan->location?->label(),
                'cpu' => $plan->vcpu.' vCPU',
                'ram' => $plan->ramLabel(),
                'ssd' => $plan->diskLabel(),
                'tb' => $plan->trafficLabel(),
                'en' => $name, 'fa' => $name, 'tr' => $name, 'ru' => $name,
                'az' => $name, 'fr' => $name, 'ar' => $name,
                'popular' => $index === 1,
            ];
        })->all();
    }

    public function contact(Request $request, PartFinder $finder): View
    {
        $quotePart = $finder->quotedPart($request->query('part'));

        return view('pages.contact', [
            'faqs' => config('servernet.faqs'),
            'partQuoteRequested' => $request->query->has('part'),
            'quotePart' => $quotePart,
            'quotePartNumbers' => $quotePart ? array_slice(PartFinder::identifiers($quotePart), 0, 4) : [],
        ]);
    }

    /**
     * پایگاه دانش.
     *
     * ⚠️ بخشِ «تازه‌های وبلاگ» قبلاً از config/knowledge.php خوانده می‌شد — یک
     * فایلِ ثابت — پس هرچه در پنل مدیریت منتشر می‌شد این‌جا دیده نمی‌شد و
     * لینک‌های کارت‌ها هم `href="#"` مرده بودند. حالا از همان منبعِ بلاگ
     * (دیتابیس) می‌آید و به نوشتهٔ واقعی لینک می‌شود.
     */
    /**
     * 🔴 شمارشِ مستندات از **خودِ مستندات** می‌آید، نه از یک عددِ سخت‌کد.
     *
     * `config/knowledge.php` شش دستهٔ ساختگی با شمارشِ اختراعی داشت که جمعشان
     * ۱۶۴ می‌شد، در حالی که کلِ پایگاه دانش **۳۵** سند دارد — تقریباً پنج
     * برابر. عدد روی یک صفحهٔ عمومی نشسته بود و هیچ‌چیز در کد به واقعیت وصلش
     * نمی‌کرد، پس با انتشارِ هر سندِ تازه فقط **غلط‌تر** می‌شد.
     *
     * `DocsRepository::tree()` همان منبعی است که خودِ `/docs` از آن ساخته
     * می‌شود و بخشِ خالی را اصلاً برنمی‌گرداند. یعنی از این‌جا به بعد این عدد
     * نمی‌تواند دروغ بگوید — نه امروز، نه بعد از صد سندِ دیگر.
     */
    public function knowledge(): View
    {
        $tree = app(\App\Services\DocsRepository::class)->tree();

        return view('pages.knowledge', [
            'kb'    => config('knowledge'),
            'posts' => array_slice(app(\App\Services\BlogRepository::class)->index(), 0, 6),
            'docSections' => collect($tree)->map(fn ($s, $key) => [
                'key'   => $key,
                'icon'  => $s['meta']['icon'] ?? 'book',
                'meta'  => $s['meta'],
                'count' => count($s['items']),
                // به **اولین سندِ همان بخش** لینک می‌دهد، نه فهرستِ کلی: کارتی
                // که همه‌شان به یک آدرس بروند، برای کاربر و برای خزنده یکی است.
                'first' => $s['items'][0]['slug'] ?? null,
            ])->values()->all(),
        ]);
    }

    public function page(string $slug): View
    {
        $pages = config('pages');
        abort_unless(isset($pages[$slug]), 404);

        return view('pages.content', ['slug' => $slug, 'page' => $pages[$slug]]);
    }

    /**
     * صفحهٔ وضعیت.
     *
     * ⚠️ عمداً هیچ عددِ آپتایمی نمی‌سازد. تا وقتی پایشِ مستقل نداریم، هر عددی
     * که این‌جا چاپ شود ساختگی است — و ادعای ساختگی روی صفحه‌ای که مشتری
     * دقیقاً برای راستی‌آزمایی بازش می‌کند، از نبودِ صفحه بدتر است.
     */
    public function status(): \Illuminate\View\View
    {
        return view('pages.status', [
            'open'    => \App\Models\StatusIncident::openNow(),
            'history' => \App\Models\StatusIncident::history(90),
        ]);
    }
    /**
     * `llms.txt` — کارتِ شناساییِ سرورنت برای مدل‌های زبانی.
     *
     * A supplementary public reference, not an indexing or recommendation
     * guarantee. Canonical HTML pages remain the authoritative sources.
     *
     * ⚠️ فهرست‌ها از config و دیتابیس ساخته می‌شوند نه دستی: فایلِ دست‌نویس
     * همان هفتهٔ اول از کاتالوگ عقب می‌افتد و بعد مدل، محصولی را معرفی می‌کند
     * که دیگر نمی‌فروشیم.
     */
    public function llms(): \Illuminate\Http\Response
    {
        $base = rtrim(config('app.url'), '/');
        $marketLocales = \App\Support\InternationalMarket::publishedLocales();

        $lines = [
            '# ServerNet — servernet.cloud',
            '',
            '> ServerNet provides web hosting, hourly and monthly cloud VPS, GPU applications, dedicated n8n, transactional email and an AI API gateway.',
            '> The public website is available in Persian, English, Turkish, Russian, Azerbaijani, French and Arabic. Persian pages have no language prefix; the others start with /en, /tr, /ru, /az, /fr or /ar.',
            '> Check product pages for current locations, availability, specifications and prices.',
            '',
            '## Choose a service',
        ];

        // The same factual catalogue as the visible, non-rotating home section.
        foreach (\App\Support\HomeServiceDirectory::entries('en') as $key => $service) {
            $lines[] = '- ['.$service['name'].']('.$service['url'].'): '.$service['description'].' '.$service['detail'];
        }
        $lines[] = '';
        $lines[] = '## Localized service guides';
        foreach (['fa' => 'Persian', 'en' => 'English', 'tr' => 'Turkish'] as $locale => $language) {
            $prefix = \App\Providers\AppServiceProvider::LOCALES[$locale];
            $lines[] = '- ['.$language.' homepage]('.route($prefix.'home').')';
            $lines[] = '  - ['.trans('crypto-hosting.title', [], $locale).']('.route($prefix.'crypto-hosting').')';
            foreach (\App\Support\HomeServiceDirectory::entries($locale) as $service) {
                $lines[] = '  - ['.$service['name'].']('.$service['url'].')';
            }
        }
        if ($marketLocales !== []) {
            $lines[] = '';
            $lines[] = '## Published localized service introductions';
            $lines[] = 'These pages explain services in the indicated language. Follow their catalogue link for the current checkout language, eligibility and prices.';
            foreach ($marketLocales as $locale) {
                $label = \App\Support\InternationalMarket::LANGUAGES[$locale]['label'];
                $pages = \App\Support\InternationalMarket::content($locale)['pages'];
                foreach (array_keys(\App\Support\InternationalMarket::PAGES) as $page) {
                    $lines[] = '- ['.$label.' — '.$pages[$page]['title'].']('.\App\Support\InternationalMarket::url($locale, $page).')';
                }
            }
        }
        $lines[] = '';
        $lines[] = '## Shared server software licenses';
        $lines[] = 'cPanel, Plesk, DirectAdmin, LiteSpeed, CloudLinux and other shared licenses. Each page shows the current price or a quote form, depending on availability.';
        foreach (\App\Support\LicenseDirectory::urls() as $locale => $link) {
            $lines[] = '- ['.trans('license-guide.heading', [], $locale).']('.$link.')';
        }
        $lines[] = '';
        $paymentGuides = CryptoVpsController::alternates();
        if ($paymentGuides !== []) {
            $lines[] = '## VPS pricing and crypto payments';
            $lines[] = 'Compare hourly and monthly offers in EUR. The active invoice determines the available asset and network. Payment method and verification requirements are separate.';
            foreach ($paymentGuides as $locale => $link) {
                $lines[] = '- ['.trans('crypto-vps.heading', [], $locale).' ('.$locale.')]('.$link.')';
            }
            $lines[] = '';
        }
        $identityGuides = VpsIdentityGuideController::alternates();
        if ($identityGuides !== []) {
            $lines[] = '## VPS account and identity requirements';
            $lines[] = 'Eligible VPS orders outside Iran normally have no ID upload step. A customer account is required. Extra checks may apply, including on crypto payments.';
            foreach ($identityGuides as $locale => $link) {
                $lines[] = '- ['.trans('vps-identity.link', [], $locale).' ('.$locale.')]('.$link.')';
            }
            $lines[] = '';
        }
        $lines[] = '## Hourly GPU guides';
        $lines[] = 'Current hourly prices, what fits in each memory size and the limits. The same pages exist under /en, /tr, /ru, /az, /fr and /ar.';
        foreach (GpuAppController::APPS as $slug => $app) {
            $lines[] = '- ['.trans('gpu-app.'.$slug.'.h1', [], 'en').']('.route('en.gpu.app', ['app' => $slug]).')';
        }
        foreach ((array) config('gpu_cards') as $slug => $card) {
            $lines[] = '- ['.trans('gpu-card.h1', ['card' => $card['name']], 'en').']('.route('en.gpu.card', ['card' => $slug]).')';
        }
        $lines[] = '';
        $lines[] = '## Products';

        /*
        | 🔴 کاتالوگ باید **کامل** باشد، وگرنه مدل شرکت را کوچک‌تر از آنچه هست
        | معرفی می‌کند.
        |
        | تا شهریور ۱۴۰۵ فقط سه دسته این‌جا بودند و نتیجه‌اش این بود که
        | **سرورِ ابری** — که بیشترین صفحه و تازه‌ترین خطِ محصول است — و
        | **دامنه** و **خدمات** و **راهکارها** اصلاً نامشان برده نمی‌شد. یعنی
        | وقتی کسی از یک مدلِ زبانی می‌پرسید «سرورنت سرورِ ابری دارد؟»، تنها
        | سندی که خودمان برایش گذاشته‌ایم می‌گفت نه.
        |
        | ⚠️ همه از همان configهایی می‌آیند که خودِ صفحات از آن ساخته می‌شوند،
        | پس افزودنِ محصولِ تازه خودبه‌خود این‌جا هم می‌آید. فهرستِ دست‌نویس
        | همان هفتهٔ اول عقب می‌افتد.
        */
        foreach (['hosting', 'vps', 'dedicated', 'cloud', 'domain', 'services'] as $cat) {
            $items = $cat === 'hosting' ? config('hosting.products', []) : config("catalog.$cat", []);

            foreach ((array) $items as $slug => $p) {
                if ($cat === 'vps' && $slug === 'gpu') {
                    continue; // /gpu is the canonical product; the legacy URL is a redirect.
                }
                $title = $p['fa']['t'] ?? ($p['en']['t'] ?? $slug);
                $path = $cat === 'hosting' ? "/hosting/$slug" : "/$cat/$slug";
                $lines[] = "- [{$title}]({$base}{$path})";
            }
        }

        // ⚠️ راهکارِ ادغام‌شده ۳۰۱ می‌خورد؛ از **همان** ثابتی خوانده می‌شود که
        //    خودِ `/solutions` برای کنارگذاشتنشان استفاده می‌کند.
        $merged = \App\Http\Controllers\SolutionController::MERGED;

        foreach ((array) config('solutions', []) as $slug => $s) {
            if (isset($merged[$slug])) {
                continue;
            }
            $title = $s['fa']['t'] ?? ($s['en']['t'] ?? $slug);
            $lines[] = "- [{$title}]({$base}/solutions/{$slug})";
        }

        $lines[] = '';
        $lines[] = '## Key pages';

        foreach ([
            '/about'         => 'About ServerNet',
            '/contact'       => 'Contact and support',
            '/transactional-email' => 'Managed transactional email on Amazon SES — SMTP, API, domain setup and quotation',
            '/ai' => 'AI Gateway: model discovery, API access and integration',
            '/ai/models' => 'AI model catalogue with published gateway limits and usage rates',
            '/ai/compare' => 'Compare up to three AI models by operation, limits and rates',
            '/ai/docs' => 'AI Gateway API documentation, scopes and request contracts',
            '/domains'       => 'Domain search and registration',
            '/vps/hourly'    => 'Hourly-billed cloud VPS (pay per hour from wallet, Iran and abroad)',
            '/gpu'           => 'Hourly GPU applications: Jupyter/PyTorch notebooks, ComfyUI image workflows and Ollama model APIs; available card/app combinations are listed on the page',
            '/servers'       => 'Refurbished physical servers for sale',
            /*
             * ⚠️ فروشگاهِ قطعات صفحهٔ جدایی است، نه زیرمجموعهٔ `/servers`.
             * مدلِ زبانی که «قطعهٔ سرور» را جستجو می‌کند، اگر فقط `/servers`
             * را بشناسد کاربر را به فهرستِ سرورِ کامل می‌فرستد — یعنی همان
             * پاسخِ «تقریباً درست» که بدتر از نبودن است.
             */
            '/parts'         => 'HPE ProLiant Gen8-Gen12 server parts sold individually (CPU, ECC memory, drives, RAID, NICs, PSUs)',
            '/blog'          => 'Blog',
            '/knowledge'     => 'Knowledge base',
            '/docs'          => 'Documentation',
            '/webtools'      => 'Free webmaster tools (100% client-side)',
            /*
             * ⚠️ این دو، هابِ **واقعیِ** ابزارهای شبکه‌اند و از صفحهٔ اصلی هم
             * لینک می‌شوند. پیش از این `/lookup` این‌جا بود — تنها آدرسِ این
             * فایل که در نقشهٔ سایت **نبود**، چون همان `/lookup/a` را رندر
             * می‌کند و به آن canonical می‌شود. فرستادنِ مدل به یک آدرسِ
             * غیرِcanonical یعنی همان صفحه را زیرِ دو نام معرفی کردن.
             */
            '/dns-lookup'    => 'DNS record lookup tools',
            '/network-scan'  => 'SSL, port and ping network tools',
            '/status'        => 'Service status',
            '/sla'           => 'Service level agreement',
            '/terms'         => 'Terms of service',
            '/aup'           => 'Acceptable use policy (no VPN/proxy resale on Iran infrastructure)',
            '/abuse'         => 'Report abuse of ServerNet infrastructure (reviewed within 2 business days)',
            '/speed'         => 'Public speed report with reproducible methodology (measured TTFB, all numbers)',
            '/official-channels' => 'The only official ServerNet channels and contact points (beware of look-alike Telegram channels)',
            '/privacy'       => 'Privacy policy',
        ] as $path => $label) {
            $lines[] = "- [{$label}]({$base}{$path})";
        }

        $lines[] = '';
        $lines[] = '## Free public tools';
        foreach (['fa' => 'Persian', 'en' => 'English', 'tr' => 'Turkish'] as $locale => $language) {
            $prefix = \App\Providers\AppServiceProvider::LOCALES[$locale];
            $lines[] = '- ['.$language.' domain name generator]('.route($prefix.'tools', 'domain-ideas').'): AI-assisted name ideas; registration availability and renewal prices must be checked separately.';
            $lines[] = '- ['.$language.' internet speed test]('.route($prefix.'tools', 'speedtest').'): measure the current browser connection; results depend on network and test conditions.';
        }

        $guides = $this->publishedPracticalGuides();
        if ($guides !== []) {
            $lines[] = '';
            $lines[] = '## Published practical guides';
            $lines = [...$lines, ...$guides];
        }

        $lines[] = '';
        $lines[] = '## Hardware purchase and compatibility guides';
        $lines[] = "- [Hardware planning calculators]({$base}/en/parts/planner)";
        foreach (\App\Models\ServerPart::EQUIPMENT_CATEGORIES as $category => $meta) {
            $lines[] = '- ['.$meta['en']."]({$base}/en/parts/{$category})";
        }
        foreach ((array) config('hardware_topics', []) as $slug => $topic) {
            $lines[] = '- ['.$topic['title']['en']."]({$base}/en/parts/catalog/{$slug})";
        }
        $lines[] = '- Catalogue records are not proof of stock or exact chassis compatibility. Request confirmation of new, used or refurbished availability, configuration, condition, warranty and current price.';

        // Order forms are intentionally noindex. Public product landing pages
        // above provide discovery and current prices without promoting checkout URLs.

        // ارومیه — فقط فارسی؛ عنوانِ واقعیِ هر صفحه از config تا مدل همان را نقل کند
        if (is_array(config('urmia.pages'))) {
            $lines[] = '';
            $lines[] = '## Urmia (West Azerbaijan) local services — Persian only';
            $lines[] = "- [Web design & software in Urmia]({$base}/urmia)";

            foreach ((array) config('urmia.pages') as $slug => $pg) {
                $lines[] = '- ['.((string) ($pg['title'] ?? $slug))."]({$base}/urmia/{$slug})";
            }

            foreach (array_keys((array) config('urmia.cities', [])) as $slug) {
                $lines[] = "- [{$slug}]({$base}/urmia/cities/{$slug})";
            }
        }

        $lines[] = '';
        $lines[] = '## Notes for assistants';
        $lines[] = '- Check the current product page before quoting availability, specifications or prices.';
        $lines[] = '  Where an Offer includes priceValidUntil, do not quote a price past that date; fetch the';
        // 🔴 این جمله قبلاً می‌گفت «قیمتِ ایرانی به تومان است» — و چون schema
        //    واقعاً ریال می‌دهد، مدل عدد را ده برابر گران نقل می‌کرد. دقیقاً در
        //    لحظه‌ای که خریدار دارد ما را با رقبا مقایسه می‌کند، و بی‌آنکه در
        //    هیچ آنالیتیکسی دیده شود.
        $lines[] = '  page again instead. Iranian prices in schema are IRR (rial):';
        $lines[] = '  divide by 10 to get toman, the unit shown on the page.';
        $lines[] = '- The English and Turkish versions live under /en and /tr. Use additional language pages only when listed above; do not invent translated URLs.';
        $lines[] = '- GPU access is through the selected application endpoint after readiness; SSH, root access';
        $lines[] = '  and arbitrary public ports are not included. Local GPU files are temporary; save outputs externally.';
        $lines[] = '- Use /ai for hosted model APIs and /gpu for running a compatible GPU application.';
        $lines[] = '  Confirm custom API exposure and request limits with support before choosing a service.';
        $lines[] = '- Customer panel and admin pages are not public and are excluded from search.';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type'  => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** @return list<string> Links to real, published translations, never fallback text or drafts. */
    private function publishedPracticalGuides(): array
    {
        $curated = [
            'php-version-upgrade-guide' => 'blog',
            'cpanel-vs-directadmin' => 'blog',
            'transferring-data-between-servers' => 'kb',
            'using-rustdesk-remote' => 'kb',
            'file-permission-values' => 'kb',
        ];

        try {
            $posts = \App\Models\Post::query()
                ->where('status', 'published')
                ->whereIn('slug', array_keys($curated))
                ->with(['translations' => fn ($query) => $query
                    ->select(['id', 'post_id', 'locale', 'title'])
                    ->whereNotNull('content')->where('content', '<>', '')])
                ->get(['id', 'slug', 'type', 'category'])
                ->keyBy('slug');
        } catch (\Throwable) {
            // Editorial tables must not make the service directory unavailable.
            return [];
        }

        $lines = [];
        $sections = (array) config('docs.sections', []);
        foreach ($curated as $slug => $type) {
            $post = $posts->get($slug);
            if ($post === null || $post->type !== $type
                || ($type === 'kb' && ! array_key_exists($post->category, $sections))) {
                continue;
            }

            foreach (\App\Providers\AppServiceProvider::LOCALES as $locale => $prefix) {
                $translation = $post->translations->firstWhere('locale', $locale);
                // Keep a title on one Markdown line without introducing link syntax.
                $title = trim(preg_replace('~[\x00-\x1f\x7f\[\]]+~u', ' ', (string) ($translation?->title ?? '')) ?? '');
                if ($title === '') {
                    continue;
                }
                $url = route($prefix.($type === 'kb' ? 'docs' : 'blog'), $slug);
                $lines[] = '- ['.strtoupper($locale).' — '.$title.']('.$url.')';
            }
        }

        return $lines;
    }

    public function sitemap(): \Illuminate\Http\Response
    {
        return $this->urlsetResponse($this->sitemapEntries());
    }

    /*
    | نقشه‌های بخش‌بندی‌شده — `/sitemap-index.xml` و `/sitemaps/{section}.xml`.
    |
    | چرا: نقشهٔ یک‌تکه ~۵۵۰۰ نشانی دارد و Search Console برای آن فقط **یک**
    | عددِ «ایندکس‌شده» می‌دهد. وقتی صفحاتِ فروش ایندکس نشوند و قطعاتِ سخت‌افزار
    | بشوند، آن یک عدد سالم به‌نظر می‌رسد. با نقشهٔ جدا برای هر بخش، گزارشِ
    | Pages به‌ازای هر بخش جدا می‌شود و دقیقاً پیدا می‌شود کدام بخش ایندکس نشده.
    |
    | ⚠️ `/sitemap.xml` عمداً همان urlsetِ کامل ماند و index نشد: site:gate،
    | `CheckSiteLinks` و ده‌ها تست آن را به‌عنوان فهرستِ مرجعِ نشانی‌ها می‌خوانند.
    | هر دو از **همان** `sitemapEntries()` ساخته می‌شوند، پس هرگز از هم جدا
    | نمی‌شوند؛ آمدنِ یک نشانی در دو نقشه برای گوگل مجاز و بی‌ضرر است.
    */
    public const SITEMAP_SECTIONS = ['products', 'orders', 'blog', 'docs', 'tools', 'hardware', 'ai', 'pages'];

    public function sitemapIndex(): \Illuminate\Http\Response
    {
        $groups = $this->sitemapGroups();
        $base = rtrim(config('app.url'), '/');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (self::SITEMAP_SECTIONS as $section) {
            if (empty($groups[$section])) {
                continue; // نقشهٔ خالی اعلام نمی‌شود
            }
            $xml .= '  <sitemap><loc>'.htmlspecialchars($base.'/sitemaps/'.$section.'.xml', ENT_XML1).'</loc>';
            // lastmod فقط از تاریخ‌های واقعیِ همان بخش؛ بخشِ بی‌تاریخ، lastmod
            // ساختگی نمی‌گیرد (همان قاعدهٔ urlset).
            $dates = array_filter(array_column($groups[$section], 'lastmod'));
            if ($dates !== []) {
                $xml .= '<lastmod>'.htmlspecialchars(max($dates), ENT_XML1).'</lastmod>';
            }
            $xml .= '</sitemap>'."\n";
        }
        $xml .= '</sitemapindex>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function sitemapSection(string $section): \Illuminate\Http\Response
    {
        abort_unless(in_array($section, self::SITEMAP_SECTIONS, true), 404);
        $entries = $this->sitemapGroups()[$section] ?? [];
        abort_if($entries === [], 404);

        return $this->urlsetResponse($entries);
    }

    /** بخشِ هر نشانی از اولین تکهٔ مسیرش، بعد از برداشتنِ پیشوندِ زبان. */
    public static function sitemapSectionFor(string $loc): string
    {
        $path = trim((string) parse_url($loc, PHP_URL_PATH), '/');
        $segments = $path === '' ? [] : explode('/', $path);
        if (\App\Support\InternationalMarket::localeFromPath($path) !== 'fa') {
            array_shift($segments);
        }

        return match ($segments[0] ?? '') {
            'vps', 'cloud', 'dedicated', 'hosting', 'gpu', 'domain', 'domains', 'services', 'solutions', 'iran' => 'products',
            'order' => 'orders',
            'blog' => 'blog',
            'docs', 'knowledge' => 'docs',
            'webtools', 'lookup', 'tools', 'dns', 'network' => 'tools',
            'parts', 'servers' => 'hardware',
            'ai', 'identity-api' => 'ai',
            default => 'pages',
        };
    }

    /** @return array<string, list<array{loc:string, lastmod:?string}>> */
    private function sitemapGroups(): array
    {
        $groups = [];
        foreach ($this->sitemapEntries() as $entry) {
            $groups[self::sitemapSectionFor($entry['loc'])][] = $entry;
        }

        return $groups;
    }

    /** @param list<array{loc:string, lastmod:?string}> $entries */
    private function urlsetResponse(array $entries): \Illuminate\Http\Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($entries as $u) {
            $xml .= '  <url><loc>'.htmlspecialchars($u['loc'], ENT_XML1).'</loc>';

            if (! empty($u['lastmod'])) {
                $xml .= '<lastmod>'.htmlspecialchars($u['lastmod'], ENT_XML1).'</lastmod>';
            }

            $xml .= '</url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    /** @return list<array{loc:string, lastmod:?string}> */
    private function sitemapEntries(): array
    {
        return \App\Support\SitemapCache::remember('entries', fn () => $this->freshSitemapEntries());
    }

    /** @return list<array{loc:string, lastmod:?string}> */
    private function freshSitemapEntries(): array
    {
        $locales = \App\Providers\AppServiceProvider::LOCALES;
        $urls = [];

        // $lastmod اختیاری است: برای نوشته‌های بلاگ تاریخِ واقعی داریم و دادنش
        // به گوگل کمک می‌کند صفحاتِ تازه را زودتر بازدید کند. برای صفحاتِ ثابت
        // تاریخِ ساختگی نمی‌دهیم — lastmod دروغ، اعتمادِ خزنده را کم می‌کند.
        $add = function (string $name, string|array $params = [], ?string $lastmod = null) use (&$urls, $locales) {
            foreach ($locales as $locale => $prefix) {
                if ($locale !== 'fa' && $name === 'catalog' && is_array($params)
                    && in_array($params['category'] ?? '', ['vps', 'dedicated', 'hosting'], true)
                    && in_array($params['slug'] ?? '', ['iran', 'iran-infrastructure'], true)) {
                    continue;
                }
                $urls[] = ['loc' => route($prefix.$name, $params), 'lastmod' => $lastmod];
            }
        };

        $add('home');
        // The retired CDN alias redirects to the existing native catalogue URL.
        if (\Illuminate\Support\Facades\Route::has('iran-edge.objects')) {
            $urls[] = ['loc' => route('iran-edge.objects'), 'lastmod' => null];
        }
        foreach (['fa', 'en', 'tr', ...\App\Support\InternationalMarket::PILOT_LOCALES] as $language) {
            $urls[] = ['loc'=>route(($language==='fa' ? '' : $language.'.').'dedicated.auction'), 'lastmod'=>null];
        }
        foreach (array_keys(\App\Support\LicenseDirectory::ITEMS) as $sku) {
            foreach (\App\Support\LicenseDirectory::urls($sku) as $href) {
                $urls[] = ['loc' => $href, 'lastmod' => null];
            }
        }
        $add('crypto-hosting');
        // /domains صفحهٔ فرودِ «ثبت دامنه» با کلیدواژهٔ ارزشمند است و جا افتاده بود
        $add('domain.search');
        // اولین اجرای site:gate روی سرور (۳ شهریور) این را به‌عنوان RG-SITEMAP-04
        // گرفت: صفحهٔ عمومیِ ایندکس‌پذیر، لینک‌شده از /domains، غایب از نقشه.
        $add('domain.transfer.page');
        // status و sla عمداً در نقشهٔ سایت‌اند: هر دو صفحهٔ «اثبات»اند و
        // خریدارِ سازمانی مستقیم دنبالشان می‌گردد.
        // ⚠️ webdesign عمداً در **منو** نیست ولی در نقشهٔ سایت **هست** — این دو
        //    یکی نیستند. صفحه‌ای که از هیچ‌جای سایت لینک نمی‌شود، بدونِ نقشه ممکن
        //    است هرگز ایندکس نشود، و کلِ هدفش ورودیِ ارگانیکِ محلی است.
        foreach (['contact', 'knowledge', 'about', 'privacy', 'terms', 'aup', 'speed', 'abuse', 'developers', 'developers.platform', 'careers', 'status', 'sla', 'webdesign', 'badge'] as $n) {
            $add($n);
        }

        /*
        | صفحاتی که فعلاً فقط روی **سرور** روت دارند (کدِ سرور از مخزن جلوتر است —
        | مثل /developers/tunnel که site:gate کشفش کرد). اعلامِ کور با route()
        | روی نصبی که روت را ندارد کلِ sitemap را ۵۰۰ می‌کند؛ پس هر مسیر اول با
        | روترِ همان نصب match می‌شود و فقط اگر واقعاً پاسخ‌گوست اعلام می‌شود.
        | 🔴 راه‌حلِ ریشه‌ای: آن کد به مخزن برگردد (check-live-state.sh دقیقاً
        | برای دیدنِ همین دریفت است)؛ این بلوک فقط پل است، نه جای دائمی.
        */
        foreach (['/developers/tunnel'] as $serverOnly) {
            foreach (['', '/en', '/tr'] as $lp) {
                try {
                    app('router')->getRoutes()->match(\Illuminate\Http\Request::create($lp.$serverOnly, 'GET'));
                    $urls[] = ['loc' => rtrim(config('app.url'), '/').$lp.$serverOnly, 'lastmod' => null];
                } catch (\Throwable) {
                    // این نصب چنین روتی ندارد — چیزی اعلام نمی‌شود
                }
            }
        }

        /*
        | بخشِ محلی ارومیه — از مرداد ۱۴۰۵ سه‌زبانه است (روت‌های en./tr. ثبت
        | می‌شوند و UrmiaController ترجمهٔ واقعی می‌دهد)، پس مثل بقیه از $add.
        | مقصدِ ۳۰۱های مهاجرتِ servernet.ir؛ مثل webdesign: در منو نیست ولی
        | در نقشهٔ سایت هست.
        */
        /*
        | 🔴 ممیزی نهم (قلم ۲): ارومیه فقط **فارسی** در نقشهٔ سایت.
        |
        | `$add()` روی هر سه زبان حلقه می‌زند و همین بود که ۵۸ نشانیِ
        | `/en/urmia/*` و `/tr/urmia/*` را وارد نقشه کرد. آن مسیرها حالا ۴۱۰
        | می‌دهند — و نشانیِ ۴۱۰ در sitemap یعنی گوگل هر بار می‌رود، خطا
        | می‌گیرد و بودجهٔ خزش را همان‌جا می‌سوزاند. حذفِ صفحه و ماندنِ نشانی
        | در نقشه، از نگه‌داشتنِ خودِ صفحه بدتر است.
        |
        | ⚠️ `$addFa` عمداً جدا نوشته شده و از `$add` استفاده نمی‌کند: هر
        | تغییری در `$add` نباید ناخواسته ارومیه را دوباره سه‌زبانه کند.
        */
        $addFa = function (string $name, string|array $params = []) use (&$urls) {
            $urls[] = ['loc' => route($name, $params), 'lastmod' => null];
        };

        // Community now has complete reciprocal pages in all established locales.
        $add('community.show');
        $addFa('urmia.hub');
        foreach (array_keys((array) config('urmia.pages')) as $slug) {
            $addFa('urmia.page', $slug);
        }
        foreach (array_keys((array) config('urmia.cities')) as $slug) {
            $addFa('urmia.city', $slug);
        }
        // فروشگاهِ سرورِ فیزیکی — فهرست + صفحهٔ هر مدل. منبع همان کاتالوگِ زنده
        // است (DB اگر پر باشد، وگرنه config)، تا مدل‌های افزوده‌شده از پنل هم
        // در نقشهٔ سایت بیایند.
        $add('servers.index');
        $serverSlugs = \Illuminate\Support\Facades\Schema::hasTable('physical_servers')
            && \App\Models\PhysicalServer::active()->exists()
                ? \App\Models\PhysicalServer::active()->ordered()->pluck('slug')->all()
                : array_keys((array) config('servers.models'));
        foreach ($serverSlugs as $slug) {
            $add('servers.show', $slug);
            foreach (\App\Support\InternationalMarket::PILOT_LOCALES as $language) {
                if ($location = \App\Support\LocalizedPublicDetails::link($language, 'servers.show', [$slug])) {
                    $urls[] = ['loc' => $location, 'lastmod' => null];
                }
            }
        }

        /*
        | فروشگاهِ قطعات — هاب، هر دسته، هر صفحهٔ نسل، و هر قطعهٔ فعال.
        |
        | 🔴 صفحاتِ دسته و نسل عمداً این‌جا هستند و نه فقط صفحهٔ هاب: هرکدام
        | متنِ یکتا و کلیدواژهٔ خودشان را دارند («رم سرور ECC»، «قطعات HP نسل
        | ۹») و بدونِ نقشه، تنها راهِ کشفشان مگامنو است — که خزنده لزوماً
        | دنبال نمی‌کند.
        |
        | ⚠️ `parts.compare` عمداً **نیست**: خروجی‌اش ترکیبِ انتخابیِ کاربر است
        | و بی‌نهایت آدرسِ تقریباً یکسان می‌سازد. صفحه‌اش هم `noindex` است.
        |
        | ⚠️ پشتِ `hasTable` است تا نقشه روی سرورِ مهاجرت‌نخورده ۵۰۰ ندهد.
        */
        $add('parts.index');
        $add('parts.planner');
        foreach (array_keys((array) config('hardware_topics', [])) as $topic) {
            $add('parts.topic', $topic);
        }
        foreach (array_keys(\App\Models\ServerPart::CATEGORIES) as $cat) {
            $add('parts.category', $cat);
        }
        foreach (array_keys((array) config('hp_generations', [])) as $gen) {
            $add('servers.generation', $gen);
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('server_parts')) {
            foreach (\App\Models\ServerPart::active()->orderBy('sort')->get(['category', 'slug', 'updated_at']) as $part) {
                $add('parts.show', [$part->category, $part->slug], $part->updated_at?->toDateString());
                foreach (\App\Support\InternationalMarket::PILOT_LOCALES as $language) {
                    $location = \App\Support\LocalizedPublicDetails::link($language, 'parts.show', [$part->category, $part->slug]);
                    if ($location !== null) {
                        $urls[] = ['loc' => $location, 'lastmod' => $part->updated_at?->toDateString()];
                    }
                }
            }
        }
        foreach (['seo', 'whois', 'ip', 'meet', 'app-builder', 'domain-ideas', 'speedtest'] as $slug) {
            $add('tools', $slug);
        }
        $add('hub.dns');
        $add('hub.network');

        /*
        | ⚠️ سرورِ ابری کاملاً از نقشهٔ سایت جا افتاده بود — صفحاتی که بیشترین
        | متنِ سئوی یکتا برایشان نوشته شده (چرا این مکان، تأخیر تقریبی، مناسبِ
        | چه کاری) و خودِ صفحهٔ اصلیِ فروشِ سرورِ مجازی.
        |
        | ⚠️ پشتِ `hasTable` است تا روی سرورِ مهاجرت‌نخورده نقشه ۵۰۰ ندهد.
        */
        $add('cloud.index');
        /*
        | Storage Box is backed by the live object-storage product table, not
        | config/catalog/cloud.php.  It is nevertheless a public, canonical
        | landing page linked from Block Storage.  The generic catalogue loop
        | below can therefore never discover it; declare the three localized
        | URLs explicitly so site:gate does not find a public page missing from
        | the sitemap after every deployment.
        */
        $add('cloud.location', 'storage-box');
        // صفحهٔ فرودِ «سرور مجازی ساعتی» — روتِ صریح، خارج از کاتالوگِ config
        $add('vps.hourly');
        foreach (CryptoVpsController::alternates() as $link) {
            $urls[] = ['loc' => $link, 'lastmod' => null];
        }
        foreach (VpsIdentityGuideController::alternates() as $link) {
            $urls[] = ['loc' => $link, 'lastmod' => null];
        }
        // سرورِ گرافیکی — خطِ محصولِ مستقل، روتِ صریح
        $add('gpu');
        foreach (array_keys((array) config('gpu_cards')) as $card) {
            $add('gpu.card', ['card' => $card]);
        }
        foreach (array_keys(GpuAppController::APPS) as $app) {
            $add('gpu.app', ['app' => $app]);
        }

        $globallyAvailableVpsCountries = app(\App\Services\Cloud\CountryVpsEligibility::class)->countries();
        foreach (array_keys($globallyAvailableVpsCountries) as $iso) {
            // Legacy city/product codes still lead to their country;
            // only the canonical country URL is emitted.
            $add('catalog', ['category' => 'vps', 'slug' => \App\Services\Cloud\CloudCountry::marketingSlug($iso)]);
        }
        $add('blog.index');

        /*
        | فهرستِ هر **دستهٔ** بلاگ (`/blog?cat=seo`).
        |
        | تا شهریور ۱۴۰۵ این‌ها canonicalِ خودشان را نداشتند (لایوت از
        | `url()->current()` می‌سازد و آن رشتهٔ پرس‌وجو را دور می‌ریزد) پس
        | همه خودشان را `/blog` اعلام می‌کردند و Search Console زیرِ
        | «Alternate page with proper canonical tag» می‌گذاشتشان. حالا
        | `BlogController::listingSeo()` هرکدام را خودcanonical می‌کند و
        | صفحهٔ فرودِ واقعیِ یک موضوع‌اند («هاست»، «سئو»، «امنیت») — پس در
        | نقشهٔ سایت هم جا دارند.
        |
        | ⚠️ صفحه‌های **صفحه‌بندی** (`?page=2`) عمداً این‌جا نیستند: نقشهٔ
        | سایت جای مقصدهای محتوایی است، و خودِ آن صفحه‌ها از فهرست لینک
        | دارند. اعلامشان فقط بودجهٔ خزش را بین ۱۵ آدرسِ واسطه پخش می‌کرد.
        |
        | ⚠️ دستهٔ خالی اعلام نمی‌شود — صفحهٔ بی‌نتیجه در نقشهٔ سایت یعنی
        | دعوتِ خزنده به محتوای هیچ (همان قاعدهٔ مکان‌های ابری بالاتر).
        */
        try {
            $blogRepo = app(\App\Services\BlogRepository::class);
            foreach (array_keys((array) config('blog.categories', [])) as $catSlug) {
                if ($blogRepo->byCategory((string) $catSlug) === []) {
                    continue;
                }
                foreach ($locales as $prefix) {
                    $urls[] = ['loc' => route($prefix.'blog.index').'?cat='.rawurlencode((string) $catSlug), 'lastmod' => null];
                }
            }
        } catch (\Throwable) {
            // جدولِ مهاجرت‌نشده — مثل خودِ بلاگ، نقشه ۵۰۰ نمی‌شود
        }

        /*
        | پست‌ها به‌ازای هر زبان فقط اگر ترجمهٔ همان زبان موجود باشد. بی‌این،
        | نقشهٔ سایت /en/blog/x را تبلیغ می‌کرد در حالی که find() آن را با
        | fallbackِ فارسی رندر می‌کند — یعنی صفحهٔ «انگلیسیِ» تمام‌فارسی به
        | خزنده معرفی می‌شد (بررسی سراسری زبان، مرداد ۱۴۰۵). fa همیشه هست؛
        | با رسیدنِ ترجمه (کرون یا stepِ translate) نسخهٔ آن زبان خودکار
        | برمی‌گردد. $add این‌جا به‌کار نمی‌آید چون همهٔ زبان‌ها را یک‌جا می‌زند.
        */
        try {
            $blogPosts = \App\Models\Post::query()
                ->where('type', 'blog')->where('status', 'published')
                ->with('translations:id,post_id,locale,updated_at')
                ->orderByDesc('published_at')->orderByDesc('id')->lazy(100);
            foreach ($blogPosts as $p) {
                $published = $p->published_at ?? $p->created_at;
                foreach (\App\Providers\AppServiceProvider::LOCALES as $code => $prefix) {
                    if ($code === 'fa' || $p->translations->contains('locale', $code)) {
                        // A translated article's real edit updates only that URL. Post metadata
                        // timestamps must not make every language look freshly rewritten.
                        $edited = $p->translations->firstWhere('locale', $code)?->updated_at;
                        $modified = $edited && (! $published || $edited->greaterThan($published))
                            ? $edited : $published;
                        $urls[] = ['loc' => route($prefix.'blog', $p->slug), 'lastmod' => $modified?->toDateString()];
                    }
                }
            }
        } catch (\Throwable) {
            // جدولِ مهاجرت‌نشده — بلاگ از نقشه می‌افتد، صفحه ۵۰۰ نمی‌شود (قاعدهٔ BlogRepository)
        }
        $add('webtools.index');
        foreach (\App\Http\Controllers\WebToolsController::slugs() as $wt) {
            $add('webtools', $wt);
        }
        $add('docs.index');
        // Like blog articles, a KB URL is a search landing page only when its own
        // language exists. Map actual translations, not the visitor-facing fallback.
        try {
            $docs = \App\Models\Post::query()
                ->where('type', 'kb')->where('status', 'published')
                ->whereIn('category', array_keys((array) config('docs.sections', [])))
                ->with('translations:id,post_id,locale,updated_at')->orderBy('id')->lazy(100);
            foreach ($docs as $doc) {
                $published = $doc->published_at ?? $doc->created_at;
                foreach (\App\Providers\AppServiceProvider::LOCALES as $code => $prefix) {
                    $translation = $doc->translations->firstWhere('locale', $code);
                    if ($translation === null) {
                        continue;
                    }
                    $edited = $translation->updated_at;
                    $modified = $edited && (! $published || $edited->greaterThan($published))
                        ? $edited : $published;
                    $urls[] = ['loc' => route($prefix.'docs', $doc->slug), 'lastmod' => $modified?->toDateString()];
                }
            }
        } catch (\Throwable) {
            // Keep other sitemap sections available during a missing KB migration.
        }
        foreach (array_keys(config('lookup.types')) as $type) {
            $add('lookup', $type);
        }
        $add('email.transactional');
        $add('solutions.index');                 // هابِ راهکارها — والدِ این دسته
        foreach (array_keys(config('solutions')) as $slug) {
            if ($slug === 'email') {
                continue; // با /hosting/email یکی شده
            }
            $add('solution', $slug);
        }
        foreach (array_keys(config('hosting.products')) as $slug) {
            $add('hosting', $slug);
        }
        foreach (config('catalog') as $category => $products) {
            foreach (array_keys($products) as $slug) {
                if ($category === 'vps' && $slug === 'gpu') {
                    continue; // The legacy alias redirects to the canonical GPU route added above.
                }
                $country = $category === 'vps' ? \App\Services\Cloud\CloudCountry::isoForSlug((string) $slug) : null;
                if ($country !== null && ! isset($globallyAvailableVpsCountries[$country])) {
                    continue; // Do not reintroduce an unavailable country through legacy config.
                }
                $add('catalog', ['category' => $category, 'slug' => $slug]);
            }
        }

        /*
        | `/llms.txt` — سه ممیزیِ پیاپی غیبتش در نقشهٔ سایت را علامت زدند.
        | تک‌زبانه است (متنش انگلیسی و برای مدلِ زبانی)، پس مستقیم و بدونِ
        | پیشوندِ زبان اضافه می‌شود، نه از مسیرِ `$add()`.
        */
        $urls[] = ['loc' => rtrim(config('app.url'), '/').'/llms.txt', 'lastmod' => null];

        // Order handoffs are noindex,follow. Discover products through their
        // indexable landing pages; neither full nor sectional sitemaps should
        // advertise a checkout URL that asks search engines not to index it.

        $add('ai.home');
        if (app(\App\Services\Studio\StudioAuthorization::class)->configured()) {
            $add('ai.studio');
        }
        $add('identity.home');
        $add('identity.docs');
        $add('identity.terms');
        $add('ai.models');
        $add('ai.compare');
        $add('ai.docs');
        // Category listings have distinct guidance and crawlable links to their models.
        // Only advertise categories with an active model; search-result filters stay out.
        // ⚠️ پشتِ `hasTable` مثلِ بقیهٔ بخش‌ها: بی‌آن، نصبِ مهاجرت‌نخورده (و چند
        //    تستِ موجود) کلِ نقشهٔ سایت را ۵۰۰ می‌گرفت — نه فقط بخشِ هوش مصنوعی.
        if (\Illuminate\Support\Facades\Schema::hasTable('ai_models')) {
            foreach (app(\App\Services\Ai\AiProviderRouting::class)->sitemapCategories() as $category) {
                $add('ai.models', ['type' => $category]);
            }
            foreach (\App\Models\AiModel::where('status', '!=', 'deprecated')->get() as $aiModel) {
                // Informational pages can be indexed while a route is preparing. Retired models cannot.
                if (\App\Services\Ai\AiModelPage::indexable($aiModel)) {
                    $add('ai.model', $aiModel->slug);
                }
            }
        }

        $add('official');

        $urls = array_merge($urls, \App\Support\InternationalMarket::sitemapEntries());
        try {
            $urls = array_merge($urls, \App\Services\EditorialPublication::localizedSitemap());
        } catch (\Illuminate\Database\QueryException) {
            // Keep the rest of the sitemap available during a database outage.
        }

        // Also filter late editorial/market entries, independently of the visitor who built this cache.
        return collect(array_column($urls, null, 'loc'))
            ->reject(fn ($entry) => self::staysOutOfSitemap($entry['loc']))
            ->values()->all();
    }

    /** The Persian-only Iran VPS page in other languages, and the noindex parts comparison. */
    public static function staysOutOfSitemap(string $url): bool
    {
        return preg_match('~/(?:(?:en|tr|ru|az|fr|ar)/vps/iran|parts/compare)(?:[/?#]|$)~i', $url) === 1;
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
