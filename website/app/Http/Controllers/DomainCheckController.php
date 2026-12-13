<?php

namespace App\Http\Controllers;

use App\Services\Domain\DomainSearch;
use App\Services\Domain\TldPriceBook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * استعلامِ آنیِ دامنه — جعبهٔ جستجوی **صفحهٔ اول**.
 *
 * ═══ چه چیزی عوض شد و چرا ═══
 *
 * 🔴 این کنترلر تا امروز روی **WHMCSِ بیرونی** بود: قیمت را از `GetTLDPricing`
 * می‌گرفت و دکمهٔ خرید را به `cart.php` سبدِ WHMCS می‌فرستاد. یعنی پرکاربردترین
 * ورودیِ فروشِ دامنه — جعبهٔ وسطِ صفحهٔ اول — مشتری را از سامانهٔ خودمان بیرون
 * می‌بُرد، با قیمتی که با قیمتِ صفحهٔ `/domains` **نمی‌خواند** (آن یکی از
 * رسیلری می‌آید و حاشیهٔ سودِ تنظیماتِ ما را می‌خورد).
 *
 * دو قیمتِ متفاوت برای یک دامنه در یک سایت بدترین حالت است: یا مشتری بی‌اعتماد
 * می‌شود، یا ما به قیمتِ کمترِ نمایش‌داده‌شده متعهد می‌شویم.
 *
 * حالا همان `DomainSearch`ای را صدا می‌زند که صفحهٔ `/domains` می‌زند — یک منبعِ
 * قیمت، یک منبعِ موجودی، و خریدی که در کنسولِ خودمان تمام می‌شود.
 *
 * ⚠️ شکلِ JSON عمداً **دست‌نخورده** ماند (`result` / `suggestions` / `more_url`)
 * چون `public/assets/js/site.js` همین را می‌خوانَد. عوض‌کردنش یعنی یک خرابیِ
 * جاوااسکریپتیِ بی‌صدا روی صفحهٔ اول — همان الگوی «کدِ ۲۰۰ ولی صفحهٔ مرده» که
 * این پروژه بارها خورده.
 */
class DomainCheckController extends Controller
{
    private const MAX_SUGGESTIONS = 3;

    /**
     * برای پیشنهاد فقط چند پسوندِ پرتقاضا — نه هر ۶۴ تا.
     *
     * دفترچهٔ قیمت همهٔ پسوندها را دارد؛ این فهرست فقط تعداد پیشنهادهاست.
     */
    public const SUGGEST = ['com', 'net', 'org', 'io', 'co', 'dev', 'shop', 'online'];

    public function __invoke(Request $request, DomainSearch $search, TldPriceBook $book): JsonResponse
    {
        $data = $request->validate([
            'domain' => 'required|string|max:100',
            'exact_only' => 'sometimes|boolean',
        ]);

        [$name, $ext] = $this->split($this->normalise($data['domain']));

        if ($name === '') {
            return response()->json(['message' => 'invalid'], 422);
        }

        /*
        | ⚠️ فهرستِ پسوند **صریح** داده می‌شود.
        |
        | بی‌آن، `DomainSearch` هر ۶۴ پسوندِ پیشنهادی‌اش را استعلام می‌گیرد. روی
        | صفحهٔ `/domains` این درست است (آن‌جا دسته‌دسته و با lazy-loading می‌آید)،
        | ولی این‌جا یک درخواستِ همزمانِ کاربر است: ۶۴ ردیف یعنی چند ثانیه انتظار
        | و ترافیکِ بی‌مورد به رجیستراری که حسابش قبلاً علامت خورده.
        */
        $primaryTld = $ext !== '' ? $ext : 'com';
        // The home form offers other suffixes on demand. Older clients still
        // receive the same bounded list of priced alternatives by default.
        $exactOnly = (bool) ($data['exact_only'] ?? false);
        $tlds = $exactOnly ? [$primaryTld] : array_values(array_unique(array_merge([$primaryTld], self::SUGGEST)));

        // The common available-name path needs one exact quote, across all
        // eligible suppliers, rather than waiting for eight alternative names.
        $rows = $search->search($name, [$primaryTld]);
        $primaryLookupOk = $search->lookupOk();
        $primaryRow = collect($rows)->first(fn ($row) => ($row['domain'] ?? '') === $name.'.'.$primaryTld);
        if (! $exactOnly && $primaryRow && ($primaryRow['status'] ?? '') === 'unavailable') {
            $alternatives = array_slice(array_values(array_diff(self::SUGGEST, [$primaryTld])), 0, self::MAX_SUGGESTIONS);
            $rows = array_merge($rows, $search->search($name, $alternatives));
        }

        $byDomain = [];
        foreach ($rows as $r) {
            $byDomain[strtolower((string) ($r['domain'] ?? ''))] = $r;
        }

        $fqdn = $name.'.'.$primaryTld;
        $primary = $byDomain[$fqdn] ?? null;
        $paused = ($primary['reason'] ?? null) === 'registration_paused';

        /*
        | اگر رسیلری جواب ندهد، `available` همان `false` می‌مانَد.
        |
        | ⚠️ عمداً به DNS برنمی‌گردیم. پاسخِ DNS «رکورد ندارد» را با «ثبت‌نشده»
        | اشتباه می‌گیرد و به مشتری می‌گوید دامنه آزاد است؛ بعد سرِ پرداخت
        | رجیسترار ردش می‌کند. «نمی‌دانم» صادقانه‌تر از حدسِ اشتباه است.
        */
        /*
        | 🔴 `state` اضافه شد و همین یک فیلد، بدترین باگِ باقی‌ماندهٔ این مسیر را
        | می‌بندد.
        |
        | تا امروز پاکت فقط `available: true|false` داشت و
        | `public/assets/js/site.js` همان دو حالت را رندر می‌کرد: یا «آزاد است»
        | یا «قبلاً ثبت شده است». پس یک قطعیِ رجیسترار — یا حتی نبودِ
        | اعتبارنامه — روی **پرترافیک‌ترین** ورودیِ فروشِ دامنه به مشتری
        | می‌گفت نامش گرفته شده. دقیقاً همان دروغی که در `DomainSearch` رفع
        | شده بود، یک لایه بالاتر دست‌نخورده مانده بود.
        |
        | ⚠️ `available` عمداً حذف نشد: مصرف‌کنندهٔ کهنه (کشِ مرورگر وسطِ
        | دیپلوی) باید همچنان کار کند. فیلدِ تازه اضافه است، نه جایگزین.
        */
        $result = [
            'domain'    => $fqdn,
            'available' => (bool) ($primary['available'] ?? false),
            'state'     => $primary !== null
                ? ($primary['state'] ?? DomainSearch::stateOf($primary))
                : DomainSearch::STATE_UNCHECKED,
            'orderable' => ! $paused && ($primary['orderable'] ?? false) && (int) ($primary['quote_id'] ?? 0) > 0,
            'registration_paused' => $paused,
            'is_premium' => (bool) ($primary['is_premium'] ?? false),
            'price'     => $paused ? null : $this->priceLabel($primary),
            'cart_url'  => $paused ? null : $this->checkoutUrl($primary, $fqdn),
            'period_label' => $this->periodLabel(['min_years' => max(1, (int) ($primary['period_years'] ?? 1))]),
        ] + $this->promotionFields($primary);

        // Exact live quotes win for every name. Cached catalogue prices are
        // estimates only when the exact quote is missing, never a replacement
        // for a cheaper confirmed offer or a premium quote.
        $book = $this->priceBook($book, $tlds);

        if ($result['orderable'] && $result['price'] === null && ! ($primary['is_premium'] ?? false)) {
            $cached = $book[$primaryTld] ?? null;
            if ($cached !== null) {
                $result['price'] = cloud_price($cached['register']);
                $result['period_label'] = $this->periodLabel($cached);
            }
        }

        $suggestions = [];

        if (! $result['available']) {
            foreach ($rows as $r) {
                if (count($suggestions) >= self::MAX_SUGGESTIONS) {
                    break;
                }

                if (! ($r['available'] ?? false) || ! ($r['orderable'] ?? false)
                    || (int) ($r['quote_id'] ?? 0) < 1 || ($r['domain'] ?? '') === $fqdn) {
                    continue;
                }

                // ⚠️ پرمیوم در پیشنهادِ سه‌تاییِ صفحهٔ اول نمی‌آید: قیمتش ده‌ها
                //    برابر است و کنارِ قیمت‌های عادی گمراه‌کننده می‌شود.
                if ($r['is_premium'] ?? false) {
                    continue;
                }

                $tld = (string) ($r['tld'] ?? '');
                $cached = $book[$tld] ?? null;

                $suggestions[] = [
                    'domain'    => $r['domain'],
                    'available' => true,
                    'price' => $this->priceLabel($r) ?? ($cached !== null ? cloud_price($cached['register']) : null),
                    'period_label' => $this->priceLabel($r) !== null
                        ? $this->periodLabel(['min_years' => max(1, (int) ($r['period_years'] ?? 1))])
                        : ($cached !== null ? $this->periodLabel($cached) : null),
                    'cart_url' => $this->checkoutUrl($r, (string) $r['domain']),
                ] + $this->promotionFields($r);
            }
        }

        return response()->json([
            'result'      => $result,
            'suggestions' => $suggestions,
            // آیا رجیسترار اصلاً جواب داد — برای اینکه رابط بتواند «نمی‌دانیم»
            // را از «گرفته‌شده» جدا کند بی‌آنکه ردیف‌به‌ردیف حدس بزند.
            'lookup_ok'   => $primaryLookupOk,
            // «…» → صفحهٔ کاملِ جستجوی خودمان، نه دامنه‌چکرِ WHMCS
            'more_url'    => $this->buyUrl($fqdn),
            'suggestion_names' => $search->similarNames($fqdn),
        ]);
    }

    // ───────────────────────── کمکی ─────────────────────────

    private function normalise(string $raw): string
    {
        $q = strtolower(trim($raw));
        $q = preg_replace('~^https?://~', '', $q) ?? '';
        $q = preg_split('~[/?#]~', $q, 2)[0] ?? '';
        $q = preg_replace('~^www\.~', '', $q) ?? '';

        return trim($q, "./ \t");
    }

    /**
     * «example.com» → ['example', 'com'].
     *
     * ⚠️ حروفِ فارسی/عربی نگه داشته می‌شوند (دامنهٔ IDN)، ولی همه‌چیزِ دیگر
     * پاک می‌شود تا ورودیِ کاربر مستقیم به رجیسترار نرود.
     */
    private function split(string $q): array
    {
        $q = preg_replace('/[^a-z0-9.\x{0600}-\x{06FF}-]/u', '', $q) ?? '';
        $q = trim($q, '.');

        if (! str_contains($q, '.')) {
            return [$q, ''];
        }

        [$name, $ext] = explode('.', $q, 2);

        return [$name, $ext];
    }

    /**
     * برچسبِ قیمت به ارزِ زبانِ جاری.
     *
     * ⚠️ `cloud_price()` و **نه** `site_price()`. دومی آرایهٔ `['irt','eur']`
     * می‌گیرد و مقدارِ تومانی را در `price_toman()` — یعنی ضریبِ قیمتِ **هاست** —
     * ضرب می‌کند. قیمتِ دامنه از قبل حاشیهٔ سودِ خودش (`domain_margin_pct`) را
     * خورده، پس آن ضرب یعنی قیمتی که با صفحهٔ `/domains` نمی‌خوانَد — دقیقاً
     * همان دوگانگی‌ای که این بازنویسی برای رفعش انجام شد.
     *
     * ⚠️ `null` یعنی «قیمت نداریم» و جاوااسکریپت حذفش می‌کند. عددِ صفر یا
     * «تماس بگیرید» ننویس — مشتری روی قیمتِ نمایش‌داده‌شده حساب باز می‌کند.
     */
    private function priceLabel(?array $row): ?string
    {
        $toman = (int) ($row['price_toman'] ?? 0);

        return $toman > 0 ? cloud_price($toman) : null;
    }

    private function promotionFields(?array $row): array
    {
        $regular = $row['regular_price_toman'] ?? null;
        $current = $row['price_toman'] ?? null;
        $ends = $row['promotion_ends_at'] ?? null;
        $until = is_string($ends) ? strtotime($ends) : false;
        $active = ($row['is_promotion'] ?? false) === true && is_int($regular) && is_int($current)
            && $regular > $current && $current > 0 && $until !== false && $until > now()->timestamp;
        return ['is_promotion' => $active, 'regular_price' => $active ? cloud_price($regular) : null,
            'discount_percent' => $active ? intdiv(($regular - $current) * 100, $regular) : null,
            'promotion_ends_at' => $active ? $ends : null];
    }

    private function checkoutUrl(?array $row, string $fqdn): string
    {
        $quoteId = (int) ($row['quote_id'] ?? 0);
        return ($row['orderable'] ?? false) && $quoteId > 0
            ? lroute('account.domains').'/checkout/'.$quoteId : $this->buyUrl($fqdn);
    }

    /** خرید در کنسولِ خودمان تمام می‌شود، نه سبدِ WHMCS */
    private function buyUrl(string $query): string
    {
        return lroute('domain.search').'?q='.urlencode($query);
    }

    /**
     * دفترچهٔ قیمت — **فقط از کش**.
     *
     * 🔴 `forTlds()` روی کشِ سرد استعلامِ زنده می‌زند؛ یعنی این endpointِ
     * عمومی (جعبهٔ جستجوی صفحهٔ اول، ۴۰ درخواست در دقیقه به‌ازای هر IP)
     * بازدیدکننده را به تماسِ API با حسابی تبدیل می‌کرد که یک بار به‌خاطرِ
     * تماسِ زیاد علامت خورده. گرم‌کردنِ کش کارِ کرونِ `domains:price-book`
     * است؛ اگر هنوز گرم نشده، بی‌قیمت نشان می‌دهیم — نتیجهٔ زنده سرِ جایش است.
     *
     * @return array<string,array>
     */
    private function priceBook(TldPriceBook $book, array $tlds): array
    {
        try {
            return array_filter($book->cachedFullForTlds($tlds), fn (array $row) =>
                (int) ($row['register'] ?? 0) > 0 && (int) ($row['min_years'] ?? 0) > 0);
        } catch (\Throwable $e) {
            \App\Support\ErrorTracker::note('domain', $e, ['area' => 'price-book']);

            return [];
        }
    }

    private function periodLabel(array $row): ?string
    {
        $years = (int) $row['min_years'];
        return $years > 1 ? __('ui.domain_period_years', ['years' => fa_num((string) $years)]) : null;
    }
}
