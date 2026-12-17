<?php

namespace App\Services\Shop;

use App\Models\ServerPart;
use Illuminate\Support\Facades\Cache;

/** Search public catalog fields, not long descriptions or internal inventory data. */
final class PartFinder
{
    public function __construct(private readonly PartsCatalog $catalog) {}

    public static function normalize(string $value): string
    {
        $value = strtr(mb_strtolower($value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'ي' => 'ی', 'ك' => 'ک', 'ı' => 'i',
        ]);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '');
    }

    /** @return list<string> */
    public static function identifiers(ServerPart $part, bool $includeModel = false): array
    {
        $labels = ['listed part number', 'part number', 'spare part number', 'option part number', 'mpn', 'p n'];
        if ($includeModel) {
            $labels[] = 'model identifier';
        }

        $values = [];
        foreach ($part->specs ?? [] as $row) {
            $label = $row['label']['en'] ?? '';
            $value = $row['value']['en'] ?? null;
            if (is_string($label) && is_string($value) && in_array(self::normalize($label), $labels, true)) {
                $values[] = $value;
            }
        }
        foreach (['part_number', 'mpn', 'spare_part_number', 'option_part_number'] as $key) {
            $value = $part->attrs[$key] ?? null;
            if (is_string($value) && $value !== '') {
                $values[] = $value;
            }
        }

        return array_values(array_unique($values));
    }

    /** @return list<int> Active IDs in relevance order; cards are fetched only for the requested page. */
    public function ids(string $query, ?string $category, ?string $generation): array
    {
        if (! $this->catalog->available()) {
            return [];
        }

        $builder = ServerPart::query()->active()->whereIn('category', array_keys(ServerPart::CATEGORIES));
        if ($category !== null) {
            $builder->where('category', $category);
        }
        if ($generation !== null) {
            // Unknown or generic is not confirmed for a selected platform generation.
            $builder->whereNotIn('category', array_keys(ServerPart::EQUIPMENT_CATEGORIES))
                ->whereJsonContains('compat_gens', $generation);
        }

        if ($query === '') {
            return $builder->orderByDesc('popular')->orderBy('sort')->orderBy('id')->pluck('id')->all();
        }

        $terms = array_unique(explode(' ', $query));
        $compact = str_replace(' ', '', $query);
        $matches = [];
        $labels = [];
        foreach (ServerPart::CATEGORIES as $key => $meta) {
            $labels[$key] = self::normalize(implode(' ', array_slice($meta, 1)));
        }
        foreach ($this->index() as [$id, $cat, $gens, $names, $numbers, $fields, $featured, $sort]) {
            if (($category !== null && $cat !== $category)
                || ($generation !== null && (!in_array($generation, $gens, true)
                    || isset(ServerPart::EQUIPMENT_CATEGORIES[$cat])))) {
                continue;
            }

            if (in_array($compact, $numbers, true)) {
                $rank = 0;
            } elseif (str_contains(' '.$names.' ', ' '.$query.' ')) {
                $rank = 1;
            } elseif (str_contains(str_replace(' ', '', $names), $compact)
                || str_contains(implode(' ', $numbers), $compact)) {
                $rank = 2;
            } else {
                $text = $fields.' '.$labels[$cat];
                foreach ($terms as $term) {
                    if (!str_contains($text, $term)) {
                        continue 2;
                    }
                }
                $rank = 3;
            }
            $matches[$id] = [$rank, $featured, $sort, $id];
        }

        asort($matches);

        return array_keys($matches);
    }

    /** Cache normalized technical fields once per catalog, never user queries, prices or models. */
    private function index(): array
    {
        return Cache::remember(PartsCatalog::SEARCH_KEY, 600, static function (): array {
            $out = [];
            $columns = ['id','slug','category','brand','compat_gens','name','tagline','attrs','specs','popular','sort'];
            foreach (ServerPart::query()->active()->whereIn('category', array_keys(ServerPart::CATEGORIES))
                ->select($columns)->lazyById(200) as $part) {
                $ids = array_map(self::normalize(...), self::identifiers($part, true));
                $names = self::normalize(implode(' ', array_unique(array_filter((array) $part->name, 'is_string'))).' '.$part->slug);
                $tags = implode(' ', array_unique(array_filter((array) $part->tagline, 'is_string')));
                $gens = (array) $part->compat_gens;
                $codes = implode(' ', array_map(fn ($g) => $g.' '.str_replace('gen','g',$g), $gens));
                $fields = $names.' '.implode(' ', $ids).' '.self::normalize($part->brand.' '.$tags.' '.$codes);
                $out[] = [$part->id, $part->category, $gens, $names, str_replace(' ', '', $ids),
                    $fields, $part->popular ? 0 : 1, (int) $part->sort];
            }
            return $out;
        });
    }

    public function quotedPart(mixed $slug): ?ServerPart
    {
        if (! is_string($slug) || ! preg_match('/\A[a-zA-Z0-9-]{1,180}\z/', $slug) || ! $this->catalog->available()) {
            return null;
        }

        return ServerPart::query()->active()->whereIn('category', array_keys(ServerPart::CATEGORIES))
            ->where('slug', $slug)->first(['slug', 'category', 'name', 'specs', 'attrs']);
    }
}
