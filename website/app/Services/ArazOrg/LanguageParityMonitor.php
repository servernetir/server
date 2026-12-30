<?php

namespace App\Services\ArazOrg;

use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * One anonymous GET on an idle Araz tick. Never follow a redirect, reuse a
 * session, fetch a customer URL, submit a form or retain a response body.
 */
final class LanguageParityMonitor
{
    private const KEY = 'araz:language-parity:v1';
    public const MANAGERS = ['product', 'seo', 'media'];

    public static function pages(): array
    {
        $paths = ['dedicated/auction'=>true, 'console-login'=>true];
        foreach (InternationalMarket::pageDefinitions() as $item) {
            $path = trim($item['path'] ?? '', '/');
            if ($path === '') $path = 'site-home';
            if (!preg_match('~^[a-z0-9][a-z0-9/_-]{0,112}$~D', $path)
                || preg_match('~^(?:account|admin|checkout|login|api|payment|register|order|logout)(?:/|$)~', $path)) continue;
            $paths[$path] = true;
        }
        return array_keys($paths);
    }

    public static function url(string $page, string $locale): string
    {
        if ($page === 'console-login') {
            return 'https://console.servernet.cloud'.match ($locale) {
                'fa'=>'/login', 'tr'=>'/tr/login', default=>'/en/login?panel_lang='.$locale,
            };
        }
        $parts = array_filter([$locale==='fa'?'':$locale, $page==='site-home'?'':$page], 'strlen');
        return 'https://servernet.cloud/'.implode('/', $parts);
    }

    /** Test real destinations and labels, not just language codes in the head. */
    public static function inspect(string $html, string $page, string $locale): string
    {
        $doc = new DOMDocument();
        if ($html === '' || strlen($html)>4000000 || !$doc->loadHTML('<?xml encoding="UTF-8">'.$html,
                LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return 'document';
        $x = new DOMXPath($doc);
        $languages = InternationalMarket::LANGUAGES;
        if ($x->evaluate('string(/html/@lang)')!==$locale) return 'language';
        if ($x->evaluate('string(/html/@dir)')!==$languages[$locale]['dir']) return 'direction';
        $isLogin = $page==='console-login';
        $matches = static function (string $href, string $expected): bool {
            if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
                $href = 'https://'.parse_url($expected, PHP_URL_HOST).$href;
            }
            return rtrim($href, '/')===rtrim($expected, '/');
        };
        $menus = $x->query('//nav[contains(concat(" ",normalize-space(@class)," ")," lang-links ") or @data-sn-footer-languages]');
        if (!$menus->length) return 'navigation';
        foreach ($menus as $menu) {
            $links = [];
            foreach ($x->query('.//a', $menu) as $anchor) {
                $links[trim($anchor->textContent)] = $anchor->getAttribute('href');
            }
            foreach ($languages as $code=>$meta) {
                if (!$matches($links[$meta['label']] ?? '', self::url($page,$code))) return 'switch-'.$code;
            }
        }
        if (!$isLogin) {
            if (!$x->query('//footer//nav[@data-sn-footer-languages]')->length) return 'footer';
            if ($x->query('//nav[contains(@class,"lang-links") and not(ancestor::footer)]')->length<2) return 'drawer';
            foreach ($languages as $code=>$_) {
                $href = $x->evaluate('string(//head/link[@rel="alternate" and @hreflang="'.$code.'"]/@href)');
                if (!$matches($href, self::url($page,$code))) return 'alternate-'.$code;
            }
            if (!$matches($x->evaluate('string(//head/link[@rel="canonical"]/@href)'), self::url($page,$locale))) return 'canonical';
        }
        return 'ok';
    }

    public static function tick(array $state): void
    {
        if (empty($state['active']) || !array_filter(self::MANAGERS, fn($r)=>Board::enabled($state,$r))) return;
        if (!Cache::add(self::KEY.':minute', 1, 50)) return;
        $check = Cache::get(self::KEY, []);
        $now = now()->timestamp;
        $targets = self::pages();
        $languages = array_keys(InternationalMarket::LANGUAGES);
        // Revisit the auction and console every day. Other entries rotate across
        // all catalogue pages, even if an idle window was missed.
        $day = now('Asia/Tehran')->toDateString();
        if (($check['day']??'')!==$day) {
            $check['day']=$day;
            $check['daily']=0;
        }
        $count = count($languages);
        if ($check['daily'] < 2*$count) {
            $index = $check['daily']++;
        } else {
            $index = 2*$count + (($check['cursor']??0) % (max(1,count($targets)-2)*$count));
            $check['cursor'] = ($check['cursor']??0)+1;
        }
        $page = $targets[intdiv($index,$count)] ?? 'dedicated/auction';
        $lang = $languages[$index % $count];
        try {
            $response = Http::withoutRedirecting()->connectTimeout(3)->timeout(9)
                ->withHeaders(['Accept'=>'text/html', 'Accept-Language'=>$lang,
                    'User-Agent'=>'ServerNet-LanguageCheck/1.0'])->get(self::url($page,$lang));
            $result = $response->status()===200 ? self::inspect($response->body(),$page,$lang) : 'http-'.$response->status();
        } catch (Throwable) {
            $result = 'unavailable';
        }
        $check['rows'][$page][$lang]=[$now,$result];
        $check['rows']=array_intersect_key($check['rows'],array_flip($targets));
        Cache::put(self::KEY,$check,now()->addDays(14));
    }

    /** Only static catalogue names, locales and fixed reason codes may leave this process. */
    public static function summary(): array
    {
        $check = Cache::get(self::KEY, []);
        $metrics = ['language_passed'=>0,'language_gaps'=>0,'language_unavailable'=>0,'language_unchecked'=>0];
        $cases = [];
        $since = now()->timestamp-7*86400;
        foreach (self::pages() as $page) {
            foreach (InternationalMarket::LANGUAGES as $lang=>$_) {
                [$at,$reason]=$check['rows'][$page][$lang]??[0,''];
                if (!$at || $at < $since) { ++$metrics['language_unchecked']; continue; }
                if ($reason==='ok') { ++$metrics['language_passed']; continue; }
                $unknown = $reason==='unavailable' || preg_match('/^http-(?:429|5\d\d)$/D', $reason);
                ++$metrics[$unknown?'language_unavailable':'language_gaps'];
                if (count($cases)<8 && preg_match('/^[a-z0-9-]{1,24}$/D', $reason)) {
                    $cases[]=[str_replace('/','-',$page),$lang,$reason];
                }
            }
        }
        return compact('metrics','cases');
    }
}
