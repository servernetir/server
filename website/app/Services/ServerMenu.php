<?php

namespace App\Services;

use App\Models\CloudLocation;
use App\Services\Cloud\CloudCountry;

/** Presentation of the existing, already permission-filtered server menu. */
class ServerMenu
{
    public function build(array $section): array
    {
        $out = ['cloud' => [], 'dedicated' => [], 'links' => [], 'parts' => [],
            'hardware' => false, 'gpu' => null, 'hourly' => null, 'guidance' => [],
            'managed' => null, 'auction' => null];
        foreach ($section['groups'] ?? [] as $group) {
            $role = $group['server_role'] ?? 'other';
            if ($role === 'hardware') {
                $out['hardware'] = ! empty($group['items']);
                // Model-specific and administrator-added links remain discoverable.
                foreach ($group['items'] as $item) {
                    $out['guidance'][] = $this->link($item);
                }

                continue;
            }
            foreach ($group['items'] ?? [] as $item) {
                $link = $this->link($item);
                $slug = $item['slug'] ?? ($item['route'][1]['slug'] ?? null);
                $iso = strtoupper($item['iso'] ?? CloudCountry::isoForSlug($slug ?? '') ?? '');
                if ($iso !== '' && $iso !== 'XX' && in_array($role, ['cloud', 'countries', 'dedicated'], true)) {
                    $bucket = $role === 'dedicated' ? 'dedicated' : 'cloud';
                    $country = CloudLocation::COUNTRIES[$iso] ?? [];
                    $out[$bucket][$iso] = $link + ['iso' => $iso,
                        'name' => $country[app()->getLocale()] ?? $country['en'] ?? $iso,
                        'flag' => CloudLocation::flagSvgFor($iso),
                        'search' => implode(' ', array_merge([$iso], array_values($country)))];
                } elseif (($item['route'][0] ?? '') === 'gpu') {
                    $out['gpu'] = $link;
                } elseif (($item['route'][0] ?? '') === 'vps.hourly') {
                    $out['hourly'] = $link;
                } elseif ($role === 'dedicated' && $slug === 'managed') {
                    $out['managed'] = $link;
                } elseif ($role === 'parts') {
                    $out['parts'][] = $link;
                } elseif (! in_array($slug, ['gpu', 'cloud'], true)) {
                    $out['guidance'][] = $link;
                }
            }
        }

        if ($out['dedicated']) {
            $locale = app()->getLocale();
            $copy = \App\Support\RobotAuctionCopy::forLocale($locale);
            // Read only the published local inventory. Do this once for desktop and mobile.
            $out['auction'] = [
                'url' => ($locale === 'fa' ? '' : '/'.$locale).'/dedicated/auction',
                'label' => $copy['title'],
                'count' => \App\Services\Cloud\RobotAuction::count(),
                'units' => $copy['offers'],
            ];
        } elseif ($out['managed']) {
            $out['guidance'][] = $out['managed'];
        }

        return $out;
    }

    private function link(array $item): array
    {
        $url = $item['href'] ?? (isset($item['route'])
            ? lroute($item['route'][0], $item['route'][1] ?? [])
            : (isset($item['slug']) ? lroute('catalog', ['category' => 'vps', 'slug' => $item['slug']]) : '#'));

        return ['url' => $url, 'label' => lc($item)];
    }
}
