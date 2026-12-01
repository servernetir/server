<?php

namespace App\Models;

use App\Support\InternationalMarket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * مدلِ سرورِ فیزیکیِ فروشگاه (HP/Dell/Lenovo/Supermicro).
 *
 * جای config/servers.php را می‌گیرد ولی همان **ساختار** را بازتولید می‌کند
 * (`toShopArray()`) تا Bladeهای فروشگاه (`servers-index` / `server-detail`)
 * بدونِ تغییر کار کنند. برندها هنوز در config('servers.brands') می‌مانند
 * (لیبل و رنگ به‌ندرت عوض می‌شوند).
 */
class PhysicalServer extends Model
{
    protected $fillable = [
        'slug', 'brand', 'condition', 'popular', 'active', 'sort',
        'price_contact', 'price_irt', 'price_eur',
        'name', 'tag', 'hero_d', 'description', 'body', 'strengths', 'weaknesses', 'specs', 'gallery',
    ];

    protected $casts = [
        'popular'       => 'boolean',
        'active'        => 'boolean',
        'price_contact' => 'boolean',
        'sort'          => 'integer',
        'price_irt'     => 'integer',
        'price_eur'     => 'integer',
        'name'          => 'array',
        'tag'           => 'array',
        'hero_d'        => 'array',
        'description'   => 'array',
        'body'          => 'array',
        'strengths'     => 'array',
        'weaknesses'    => 'array',
        'specs'         => 'array',
        'gallery'       => 'array',
    ];

    /** واژگانِ آماده‌ی برچسبِ مشخصات — برای پیشنهادِ خودکار در فرمِ مدیریت. */
    public const SPEC_LABELS = [
        ['fa' => 'پردازنده', 'en' => 'Processor', 'tr' => 'İşlemci'],
        ['fa' => 'حافظه (RAM)', 'en' => 'Memory (RAM)', 'tr' => 'Bellek (RAM)'],
        ['fa' => 'ذخیره‌سازی', 'en' => 'Storage', 'tr' => 'Depolama'],
        ['fa' => 'کنترلر RAID', 'en' => 'RAID controller', 'tr' => 'RAID denetleyici'],
        ['fa' => 'شبکه', 'en' => 'Network', 'tr' => 'Ağ'],
        ['fa' => 'منبع تغذیه', 'en' => 'Power supply', 'tr' => 'Güç kaynağı'],
        ['fa' => 'فرم‌فاکتور', 'en' => 'Form factor', 'tr' => 'Form faktörü'],
        ['fa' => 'مدیریت از راه دور', 'en' => 'Out-of-band mgmt', 'tr' => 'Uzaktan yönetim'],
        ['fa' => 'گارانتی', 'en' => 'Warranty', 'tr' => 'Garanti'],
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    /** ترتیبِ نمایش در فروشگاه: sort، بعد محبوب، بعد جدیدترین. */
    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort')->orderByDesc('popular')->orderBy('id');
    }

    /**
     * بازتولیدِ ساختارِ config برای Bladeها.
     *
     * `lc($m)` روی ['fa'=>['name','tag','hero_d','desc'], …] کار می‌کند و
     * `lc($spec)` روی خودِ ردیفِ مشخصات؛ پس دقیقاً همان شکلِ قدیمی را می‌سازیم.
     */
    public function toShopArray(): array
    {
        $fields = ['name' => 'name', 'tag' => 'tag', 'hero_d' => 'hero_d', 'desc' => 'description', 'body' => 'body'];
        $lists = ['strengths', 'weaknesses'];
        $localized = [];
        // Keep the established buckets unchanged, even for an older row.
        foreach (['fa', 'en', 'tr'] as $locale) {
            foreach ($fields as $out => $col) {
                $localized[$locale][$out] = (string) data_get($this->{$col}, $locale, '');
            }
            foreach ($lists as $field) {
                $localized[$locale][$field] = array_values((array) data_get($this->{$field}, $locale, []));
            }
        }

        // Preserve actual translated product content from the database, without
        // enabling any locale or inventing empty buckets for untranslated rows.
        // Partially translated legacy products retain the existing EN fallback
        // for missing fields; only directly localized values count as coverage.
        foreach (array_diff(array_keys(InternationalMarket::LANGUAGES), array_keys($localized)) as $locale) {
            $bucket = [];
            foreach ($fields as $out => $col) {
                $value = data_get($this->{$col}, $locale);
                if (is_string($value) && trim($value) !== '') {
                    $bucket[$out] = $value;
                }
            }
            foreach ($lists as $field) {
                $value = data_get($this->{$field}, $locale);
                if (is_array($value)) {
                    $bucket[$field] = array_values($value);
                }
            }
            if ($bucket !== []) {
                $localized[$locale] = $bucket + $localized['en'];
            }
        }

        return [
            'brand'      => $this->brand,
            'condition'  => $this->condition,
            'popular'    => (bool) $this->popular,
            ...$localized,
            'price_from' => $this->price_contact
                ? ['contact' => true]
                : ((int) $this->price_eur > 0
                    ? ['eur' => round((int) $this->price_eur / 100, 2)]
                    : ['contact' => true]),
            'specs'      => array_values((array) ($this->specs ?? [])),
            'gallery'    => array_values((array) ($this->gallery ?? [])),
        ];
    }
}
