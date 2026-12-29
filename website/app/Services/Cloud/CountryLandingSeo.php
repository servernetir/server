<?php

namespace App\Services\Cloud;

use App\Models\CloudLocation;
use Illuminate\Support\Facades\Lang;

/** Editorial presentation only: never computes a price, stock or network promise. */
class CountryLandingSeo
{
    public function content(string $iso, string $city = '', ?string $locationLabel = null, bool $catalogRestricted = false): array
    {
        $locale = app()->getLocale();
        $copy = Lang::get('country-seo');
        $iso = strtoupper($iso);
        if ($catalogRestricted && $iso === 'IR') {
            $copy = array_replace($copy, $copy['restricted']);
        }
        $country = CloudLocation::COUNTRIES[$iso][$locale]
            ?? CloudLocation::COUNTRIES[$iso]['en'] ?? $iso;
        $place = $locationLabel !== null && trim($locationLabel) !== ''
            ? $locationLabel
            : $country.($city !== '' && $city !== $country ? ' — '.$city : '');
        $replace = fn (string $s): string => strtr($s, [':country' => $country, ':place' => $place]);
        $faqs = array_map(fn (array $row): array => array_map($replace, $row), $copy['faq']);

        if (in_array($iso, ['DE', 'FI'], true) && $city === '' && $locationLabel === null && !$catalogRestricted) {
            $regional = Lang::get('region');
            $key = strtolower($iso);
            $copy['title'] = $regional['title'];
            $copy['description'] = $regional['desc'];
            $copy['intro'] = $regional[$key];
            $faqs[] = ['q' => $regional[$key.'q'], 'a' => $regional[$key.'a']];
            $faqs[] = ['q' => $regional['compare'], 'a' => $regional['difference']];
        }

        return [
            'title' => $replace($copy['title']),
            'description' => $replace($copy['description']),
            'h1' => $replace($copy['h1']),
            'intro' => $replace($copy['intro']),
            'hourly_title' => $replace($copy['hourly_title']),
            'hourly_text' => $replace($copy['hourly_text']),
            'hourly_link' => $copy['hourly_link'],
            'profile' => $replace($copy['profiles'][$iso] ?? $copy['profile_default']),
            'network_title' => $copy['network_title'],
            'network' => $copy['network'],
            'check_title' => $replace($copy['check_title']),
            'country_link' => $replace($copy['country_link']),
            'checks' => $copy['checks'],
            'faq' => $faqs,
            'faq_ld' => ['mainEntity' => array_map(fn (array $row): array => [
                '@type' => 'Question', 'name' => $row['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $row['a']],
            ], $faqs)],
        ];
    }
}

