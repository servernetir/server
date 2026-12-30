<?php

namespace App\Http\Controllers;

use App\Models\ServerPart;
use App\Services\Shop\PartFinder;
use App\Services\Shop\PartsCatalog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * فروشگاهِ قطعاتِ سرور — هاب، دسته، محصول، صفحهٔ نسل، و مقایسه.
 *
 * جدا از `ServerShopController` که سرورِ **کامل** می‌فروشد. آن‌جا واحدِ فروش
 * یک دستگاه است؛ این‌جا یک قطعه که خریدار می‌خواهد بداند روی کدام نسل
 * می‌نشیند و در برابرِ گزینهٔ کناری‌اش چه فرقی دارد.
 */
class PartsShopController extends Controller
{
    /** سقفِ مقایسه. بیش از این، جدول روی موبایل ناخوانا می‌شود. */
    public const COMPARE_MAX = 4;

    /**
     * سقفِ نمایشِ یک دسته.
     *
     * ⚠️ وقتی سقف می‌خورد، قالب **می‌گوید** چند تا نشان داده نشده.
     * بریدنِ خاموشِ فهرست بدترین حالت است: کاربر «۲۴ قطعه» می‌بیند و نتیجه
     * می‌گیرد همینقدر داریم، در حالی‌که ۹ تای دیگر هم هست.
     *
     * ⚠️ عدد از بزرگ‌ترین دستهٔ امروز (۳۳ پردازنده) بالاتر گرفته شده تا در
     * عمل هیچ‌چیز بریده نشود؛ سقف فقط تورِ ایمنیِ رشدِ آینده است. صفحه‌بندیِ
     * واقعی وقتی ارزش دارد که کاتالوگ از این بگذرد — تا آن‌وقت، یک شبکهٔ
     * کامل بهتر از دو صفحه است.
     */
    private const PER_PAGE = 48;

    public function __construct(private readonly PartsCatalog $catalog) {}

    public function index(Request $request, PartFinder $finder): View
    {
        $filters = $request->query();
        $raw = $filters['q'] ?? '';
        $query = is_string($raw) ? mb_substr(trim($raw), 0, 60) : '';
        $normalized = PartFinder::normalize($query);
        $category = $this->pick($filters['category'] ?? null, array_keys(ServerPart::CATEGORIES));
        $generation = $this->pick($filters['gen'] ?? null, array_keys($this->catalog->generations()));
        $hasSearchParams = (bool) array_intersect(['q', 'category', 'gen', 'page'], array_keys($filters));
        $searching = mb_strlen($normalized) >= 2 || ($query === '' && ($category !== null || $generation !== null));
        $results = null;

        if ($searching) {
            $ids = $finder->ids($normalized, $category, $generation);
            $perPage = 24;
            $rawPage = $filters['page'] ?? 1;
            $page = is_scalar($rawPage) ? max(1, (int) $rawPage) : 1;
            abort_if($page > max(1, (int) ceil(count($ids) / $perPage)), 404);
            $pageIds = array_slice($ids, ($page - 1) * $perPage, $perPage);
            $cards = $pageIds === [] ? collect() : ServerPart::query()->active()
                ->whereIn('id', $pageIds)->get(ServerPart::CARD_COLUMNS)->keyBy('id');
            $results = new LengthAwarePaginator(collect($pageIds)->map(fn ($id) => $cards->get($id))->filter()->values(),
                count($ids), $perPage, $page, ['path' => lroute('parts.index')]);
            $results->appends(array_filter(['q' => $query, 'category' => $category, 'gen' => $generation],
                fn ($value) => $value !== null && $value !== ''))->fragment('part-results');
        }

        return view('pages.parts-index', [
            'categories'  => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
            'popular'     => $searching ? collect() : $this->catalog->popular(),
            'available'   => $this->catalog->available(),
            'finderQuery' => $query,
            'finderCategory' => $category,
            'finderGeneration' => $generation,
            'finderInvalid' => $query !== '' && mb_strlen($normalized) < 2,
            'finderFiltered' => $hasSearchParams,
            'finderResults' => $results,
        ]);
    }

    public function planner(): View
    {
        return view('pages.hardware-planner');
    }

    /** Curated editorial pages; never expose arbitrary filter combinations for indexing. */
    public function topic(string $topic): View
    {
        $data = config('hardware_topics.'.$topic);
        abort_unless(is_array($data), 404);

        $parts = collect();
        $total = 0;
        if ($this->catalog->available()) {
            $query = ServerPart::query()->active()->where('category', $data['category']);
            if (isset($data['kind'])) {
                $query->where('attrs->kind', $data['kind']);
            }
            if (isset($data['gen'])) {
                // Only explicitly listed generations; unknown compatibility is not proof.
                $query->whereJsonContains('compat_gens', $data['gen']);
            }
            $total = (clone $query)->count();
            $parts = $query->orderByDesc('popular')->orderBy('sort')->orderBy('id')
                ->limit(24)->get(ServerPart::CARD_COLUMNS);
        }

        return view('pages.parts-topic', [
            'topic' => $topic,
            'data' => $data,
            'parts' => $parts,
            'total' => $total,
            'categories' => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
        ]);
    }

    /**
     * فهرستِ یک دسته با فیلترها.
     *
     * ⚠️ فیلترها با `whereIn` روی **مقدارهای موجود** اعتبارسنجی می‌شوند نه با
     * `$request->validate()`: پارامترِ نامعتبر در URL باید بی‌اثر باشد، نه
     * ۴۲۲. کاربری که لینکِ قدیمی را باز می‌کند باید فهرست ببیند، نه خطا.
     */
    public function category(Request $request, string $category): View
    {
        abort_unless(isset(ServerPart::CATEGORIES[$category]), 404);

        $facets = $this->catalog->facets($category);

        $gen  = $this->pick($request->query('gen'), $facets['gens']);
        $cond = $this->pick($request->query('condition'), $facets['conditions']);
        $sort = $this->pick($request->query('sort'), ['popular', 'price_asc', 'price_desc', 'name'], 'popular');

        // ⚠️ جستجو محدود به ۶۰ کاراکتر: رشتهٔ بلندتر جستجو نیست، تلاش برای
        //    خسته‌کردنِ LIKE است. بریدن بی‌صداست چون نتیجه‌اش عوض نمی‌شود.
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 60) : '';

        $maxEur = $this->positiveInt($request->query('max'));
        $kind = $this->pick($request->query('kind'), ['cooling', 'motherboard', 'caddy', 'rail', 'riser', 'battery', 'sfp', 'storage', 'licence', 'accessory', 'cable']);

        $pageRaw = $request->query('page');
        $page = is_scalar($pageRaw) ? max(1, (int) $pageRaw) : 1;

        $parts = collect();
        $total = 0;

        if ($this->catalog->available()) {
            // ⚠️ `$b` نه `$q`: `$q` حالا رشتهٔ جستجوست و هم‌نامی‌شان یعنی
            //    یکی بی‌صدا دیگری را بازنویسی کند.
            $b = ServerPart::query()->active()->where('category', $category);
            if ($kind !== null) {
                $b->where('attrs->kind', $kind);
            }

            if ($gen !== null) {
                $b->forGeneration($gen);
            }
            if ($cond !== null) {
                $b->where('condition', $cond);
            }

            /*
            | جستجوی متنی روی اسلاگ، نام و برند.
            |
            | نام مدل و اسلاگ همچنان قابل جستجو هستند. برای نام و شعار بومی
            | زبان جاری را از JSON جدا می‌خوانیم؛ LIKE روی JSON خام ممکن است
            | متن Unicode را که هنگام ذخیره escape شده پیدا نکند.
            */
            if ($q !== '') {
                $locale = app()->getLocale();
                $b->where(function ($w) use ($q, $locale) {
                    $w->where('slug', 'like', '%'.$q.'%')
                        ->orWhere('attrs->part_number', 'like', '%'.$q.'%')
                        ->orWhere('name', 'like', '%'.$q.'%')
                        ->orWhere('brand', 'like', '%'.$q.'%')
                        ->orWhere('tagline', 'like', '%'.$q.'%');
                    if (in_array($locale, ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'], true)) {
                        $w->orWhere('name->'.$locale, 'like', '%'.$q.'%')
                            ->orWhere('tagline->'.$locale, 'like', '%'.$q.'%');
                    }
                });
            }

            /*
            | 🔴 سقفِ قیمت روی `price_eur` اعمال می‌شود، نه روی عددِ تومانی.
            |
            | تومان از نرخِ لحظه‌ای ساخته می‌شود؛ اگر فیلتر رویش بود، همان
            | آدرس فردا نتیجهٔ دیگری می‌داد و لینکِ ذخیره‌شدهٔ کاربر بی‌معنا
            | می‌شد. یورو ثابت است.
            |
            | ⚠️ قطعهٔ استعلامی از فیلترِ قیمت **کنار می‌رود**، نه اینکه صفر
            | حساب شود. «زیر ۵۰ یورو» یعنی قیمتش را می‌دانیم و کمتر است.
            */
            if ($maxEur !== null) {
                $b->where('price_contact', false)->where('price_eur', '<=', $maxEur * 100);
            }

            /*
            | ⚠️ مرتب‌سازی بر اساسِ قیمت **در PHP** انجام می‌شود نه در SQL.
            |
            | قیمتِ نمایشی از `price_eur` می‌آید ولی بعضی ردیف‌ها `price_irt`ِ
            | override دارند و بعضی «استعلامی»‌اند. `ORDER BY price_eur` هر سه
            | را با یک ستون می‌سنجید و ردیف‌های استعلامی (NULL) بسته به موتورِ
            | دیتابیس اولِ فهرست یا آخرش می‌افتادند — یعنی همان فهرست روی
            | SQLiteِ محلی و MariaDBِ پروداکشن دو ترتیبِ متفاوت داشت.
            */
            $total = (clone $b)->count();
            abort_if($page > max(1, (int) ceil($total / self::PER_PAGE)), 404);
            if ($sort === 'popular') {
                $parts = $b->orderByDesc('popular')->orderBy('sort')->orderBy('id')
                    ->forPage($page, self::PER_PAGE)->get(ServerPart::CARD_COLUMNS);
            } else {
                // Sort a small projection, then fetch only the current page with gallery and attributes.
                $keys = $b->orderBy('sort')->orderBy('id')->get($sort === 'name'
                    ? ['id', 'slug', 'name'] : ['id', 'price_contact', 'price_eur']);
                $sorted = match ($sort) {
                    'price_asc'  => $this->byPrice($keys, false),
                    'price_desc' => $this->byPrice($keys, true),
                    default => $keys->sortBy(fn (ServerPart $p) => $p->label())->values(),
                };
                $ids = $sorted->forPage($page, self::PER_PAGE)->pluck('id');
                $cards = ServerPart::query()->active()->whereIn('id', $ids)
                    ->get(ServerPart::CARD_COLUMNS)->keyBy('id');
                $parts = $ids->map(fn ($id) => $cards->get($id))->filter()->values();
            }
        }

        abort_if($page > max(1, (int) ceil($total / self::PER_PAGE)), 404);
        $pagination = new LengthAwarePaginator($parts, $total, self::PER_PAGE, $page, ['path' => url()->current()]);
        $pagination->appends(array_filter(['gen' => $gen, 'condition' => $cond, 'sort' => $sort === 'popular' ? null : $sort, 'q' => $q, 'max' => $maxEur, 'kind' => $kind], fn ($v) => $v !== null && $v !== ''));
        $parts = $pagination->getCollection();
        $altUrls = [];
        foreach (\App\Providers\AppServiceProvider::LOCALES as $locale => $prefix) {
            $altUrls[$locale] = route($prefix.'parts.category', $category).($page > 1 ? '?page='.$page : '');
        }

        $id = 'parts'.$category;
        if (isset(\App\Support\PublicMenuPages::definitions()[$id])) {
            foreach (\App\Support\InternationalMarket::sharedPageLocales($id) as $language) {
                $altUrls[$language] = \App\Support\InternationalMarket::url($language, $id).($page > 1 ? '?page='.$page : '');
            }
        }

        return view('pages.parts-category', [
            'categories'  => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
            'category'    => $category,
            'meta'        => ServerPart::CATEGORIES[$category],
            /*
            | 🔴 محتوای اختصاصیِ همین دسته.
            |
            | نسخهٔ اول همهٔ ۹ دسته یک پاراگرافِ معرفیِ یکسان داشتند — ۹ دسته
            | × ۳ زبان = ۲۷ صفحه با متنِ کاملاً یکسان. گوگل این را محتوای
            | تکراری می‌بیند و در بهترین حالت یکی را نگه می‌دارد؛ یعنی هشت
            | دسته عملاً از نتایج حذف می‌شدند، بی‌آنکه چیزی خطا بدهد.
            */
            'content'     => (array) config('parts_content.'.$category, []),
            'parts'       => $parts,
            'total'       => $total,
            'facets'      => $facets,
            'active'      => ['gen' => $gen, 'condition' => $cond, 'sort' => $sort, 'q' => $q, 'max' => $maxEur],
            'priceSteps'  => $this->priceSteps($category),
            'pagination'  => $pagination,
            'kind'        => $kind,
            'altUrls'     => $altUrls,
        ]);
    }

    /**
     * صفحهٔ یک قطعه.
     *
     * 🔴 عدمِ تطابقِ دسته ⇒ ۴۰۴ و نه نمایشِ صفحه. اگر `/parts/ram/xeon-e5-2650`
     * هم کار می‌کرد، هر قطعه با ۹ آدرسِ متفاوت در دسترس بود و گوگل نُه نسخهٔ
     * تکراری می‌دید. یک محصول، یک آدرس.
     */
    public function show(string $category, string $slug): View
    {
        abort_unless(isset(ServerPart::CATEGORIES[$category]), 404);
        abort_unless($this->catalog->available(), 404);

        $part = ServerPart::query()->active()->where('slug', $slug)->first();

        abort_if($part === null || $part->category !== $category, 404);
        $locale = app()->getLocale();
        // Public localized details require all three fields even while the language index is warm.
        if (request()->attributes->get(\App\Support\LocalizedPublicDetails::class.'.locale') === $locale) {
            abort_unless(filled($part->name[$locale] ?? null) && filled($part->summary[$locale] ?? null)
                && filled($part->body[$locale] ?? null), 404);
        }

        // مرتبط‌ها: هم‌دسته و هم‌نسل اولویت دارند، تا ۴ تا، به‌جز خودش
        $related = ServerPart::query()
            ->active()
            ->where('category', $category)
            ->where('id', '!=', $part->id)
            ->when(!empty($part->compat_gens), fn ($q) => $q->orderByDesc('in_stock')
                ->orderByRaw('CASE WHEN brand = ? THEN 0 ELSE 1 END', [$part->brand]))
            ->orderBy('sort')
            ->limit(12)
            ->get(array_unique([...ServerPart::CARD_COLUMNS, 'attrs']))
            ->sortByDesc(fn (ServerPart $p) => count(array_intersect(
                (array) ($p->compat_gens ?? []),
                (array) ($part->compat_gens ?? [])
            )) + 5 * (!empty($part->attrs['socket']) && ($p->attrs['socket'] ?? null) === $part->attrs['socket'])
                + 3 * (!empty($part->attrs['memory_type']) && ($p->attrs['memory_type'] ?? null) === $part->attrs['memory_type']))
            ->take(4)
            ->values();

        return view('pages.part-detail', [
            'categories'  => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
            'category'    => $category,
            'meta'        => ServerPart::CATEGORIES[$category],
            'part'        => $part,
            'related'     => $related,
        ]);
    }

    /** صفحهٔ نسل: مشخصاتِ نسل + قطعه‌های سازگار، دسته‌بندی‌شده. */
    public function generation(string $gen): View
    {
        $data = $this->catalog->generation($gen);

        abort_if($data === null, 404);

        $byCategory = collect();

        if ($this->catalog->available()) {
            // At most six cards per category are rendered. Do not decode all variant JSON.
            $ids = ServerPart::query()->active()->forGeneration($gen)
                ->orderBy('sort')->orderBy('id')->toBase()->get(['id', 'category'])
                ->groupBy('category')->flatMap(fn ($items) => $items->take(6)->pluck('id'))->all();
            $byCategory = ServerPart::query()->active()->whereIn('id', $ids)
                ->orderBy('sort')->orderBy('id')->get(ServerPart::CARD_COLUMNS)->groupBy('category');
        }

        return view('pages.parts-generation', [
            'categories'  => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
            'gen'         => $gen,
            'data'        => $data,
            'byCategory'  => $byCategory,
            'generationCount' => $this->catalog->available() ? ServerPart::query()->active()->whereJsonContains('compat_gens', $gen)
                ->whereNotIn('category', array_keys(ServerPart::EQUIPMENT_CATEGORIES))->count() : 0,
        ]);
    }

    /**
     * مقایسهٔ چند قطعه.
     *
     * ⚠️ اسلاگ‌ها از query می‌آیند (`?parts=a,b,c`) نه از مسیر: کاربر انتخاب را
     * در صفحهٔ دسته می‌سازد و لینکِ حاصل باید قابلِ اشتراک باشد. مسیرِ ثابت
     * یعنی هر ترکیب یک روت.
     */
    public function compare(Request $request): View
    {
        $slugs = collect(explode(',', (string) $request->query('parts', '')))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->unique()
            ->take(self::COMPARE_MAX);

        $parts = collect();

        if ($slugs->isNotEmpty() && $this->catalog->available()) {
            // The comparison has no gallery, descriptions or FAQ. Keep specs for translated memory types.
            $rows = ServerPart::query()->active()->whereIn('slug', $slugs->all())->get([
                'id', 'slug', 'category', 'name', 'condition', 'compat_gens', 'in_stock',
                'price_contact', 'price_eur', 'price_irt', 'attrs', 'specs',
            ]);

            // ترتیبِ URL حفظ می‌شود — کاربر ستون‌ها را همان‌طور می‌خواهد که چید
            $parts = $slugs->map(fn ($s) => $rows->firstWhere('slug', $s))->filter()->values();
        }

        /*
        | ردیف‌های جدول: فقط ویژگی‌هایی که **دستِ‌کم یک** ستون دارد.
        |
        | 🔴 بی‌این فیلتر، مقایسهٔ دو پردازنده ۱۴ ردیف داشت که ۸ تایش برای هر
        | دو خالی بود («ظرفیت»، «تعداد پورت»، …) و جدول بی‌مصرف می‌شد.
        */
        $rows = [];
        // Array casts decode JSON on every model access. Decode once per column.
        $attributes = $parts->map(static fn (ServerPart $p): array => (array) $p->attrs);
        foreach (ServerPart::ATTR_LABELS as $key => $label) {
            $values = $attributes->map(static fn (array $attrs) => $attrs[$key] ?? null);

            if ($values->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }

            $rows[$key] = ['label' => $label, 'values' => $values->all()];
            if ($key === 'memory_type') {
                // Human-readable limits (e.g. "Up to DDR5 ...") also occur
                // in the machine attributes. Keep attributes/ranking intact;
                // render the matching reviewed, localized specification.
                $rows[$key]['display_values'] = $parts->map(fn (ServerPart $part) => $this->localizedMemoryType($part))->all();
            }
        }

        return view('pages.parts-compare', [
            'categories'  => $this->catalog->categories(),
            'generations' => $this->catalog->generations(),
            'parts'       => $parts,
            'rows'        => $rows,
        ]);
    }

    private function localizedMemoryType(ServerPart $part): mixed
    {
        $raw = $part->attrs['memory_type'] ?? null;
        if (!is_string($raw)) return $raw;

        foreach ((array) $part->specs as $spec) {
            if (($spec['label']['en'] ?? null) === 'Memory type' && ($spec['value']['en'] ?? null) === $raw) {
                $display = $spec['value'][app()->getLocale()] ?? null;
                if (is_string($display) && trim($display) !== '') return $display;
            }
        }

        return $raw;
    }

    /** عددِ مثبت از query، یا `null` — بی‌استثنا برای ورودیِ بی‌معنا. */
    private function positiveInt(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * پله‌های پیشنهادیِ سقفِ قیمت — از **دادهٔ واقعیِ همان دسته**.
     *
     * 🔴 پلهٔ ثابت (۵۰/۱۰۰/۲۰۰ یورو) در دسته‌ای که گران‌ترین قطعه‌اش ۳۰ یورو
     * است، سه فیلتر می‌ساخت که هر سه همان نتیجه را می‌دادند — و در دستهٔ
     * پردازنده، سقفِ ۲۰۰ یورو نصفِ کاتالوگ را کنار می‌گذاشت. پله باید از
     * توزیعِ واقعیِ قیمت‌ها بیاید.
     *
     * @return list<int>  سقف‌ها به یورو
     */
    private function priceSteps(string $category): array
    {
        if (! $this->catalog->available()) {
            return [];
        }

        $max = ServerPart::query()
            ->active()
            ->where('category', $category)
            ->where('price_contact', false)
            ->max('price_eur');

        if (! $max) {
            return [];
        }

        $max = (int) ceil($max / 100);

        // سه پله در یک‌سوم، دو‌سوم و کلِ بازه — گردشده تا عددِ خوانا بدهد
        $round = fn (int $v) => $v >= 200 ? (int) (round($v / 50) * 50) : (int) (round($v / 10) * 10);

        $steps = array_values(array_unique(array_filter([
            $round((int) ($max / 3)),
            $round((int) ($max * 2 / 3)),
            $round($max),
        ])));

        sort($steps);

        // ⚠️ کمتر از دو پله یعنی فیلتر بی‌معناست؛ اصلاً نشانش نمی‌دهیم
        return count($steps) >= 2 ? $steps : [];
    }

    /** @param  list<string>  $allowed */
    private function pick(mixed $value, array $allowed, ?string $default = null): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * مرتب‌سازی بر اساسِ قیمت — **استعلامی‌ها همیشه آخر**.
     *
     * ⚠️ حتی در حالتِ «گران به ارزان». قطعهٔ بی‌قیمت گران‌ترین نیست؛ نامعلوم
     * است، و صدرِ فهرست جای چیزی نیست که خریدار نمی‌تواند بخرد.
     */
    private function byPrice(\Illuminate\Support\Collection $parts, bool $desc): \Illuminate\Support\Collection
    {
        [$priced, $ask] = $parts->partition(fn (ServerPart $p) => $p->eurAmount() !== null);

        $priced = $desc
            ? $priced->sortByDesc(fn (ServerPart $p) => $p->eurAmount())
            : $priced->sortBy(fn (ServerPart $p) => $p->eurAmount());

        return $priced->values()->concat($ask->values())->values();
    }
}
