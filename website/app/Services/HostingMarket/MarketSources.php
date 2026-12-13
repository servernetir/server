<?php

namespace App\Services\HostingMarket;

use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** Only public price pages. No user supplied URLs, redirects, accounts, browser cookies or checkout. */
final class MarketSources
{
    public const BRANDS = [
        'iranserver'=>'ایران‌سرور', 'hostiran'=>'هاست‌ایران', 'iranhost'=>'ایران‌هاست', 'parspack'=>'پارس‌پک',
        'bertina'=>'برتینا', 'mizbanfa'=>'میزبان‌فا', '7ho'=>'سون‌هاست', 'limoo'=>'لیموهاست',
        'webramz'=>'وب‌رمز', 'pouyasazan'=>'پویاسازان', 'parswebserver'=>'پارس‌وب‌سرور', 'maralhost'=>'مارال‌هاست',
        'novincloud'=>'ابر نوین', 'hostida'=>'هاستیدا', 'pars'=>'پارس‌هاست', 'ganje'=>'گنجه‌هاست',
    ];

    // Slug => exact storage in GB (not the number of reseller accounts), directory plan path.
    public const PLANS = [
        'wordpress-1' => [5, 'host-wordpress-5-ir'],
        'wordpress-2' => [10, 'host-wordpress-10-ir'],
        'wordpress-3' => [25, 'host-wordpress-25-ir'],
        'wordpress-4' => [50, 'host-wordpress-50-ir'],
        'wordpress-5' => [100, ''],
        'wordpress-6' => [200, 'host-wordpress-200-ir'],
        'woocommerce-1' => [10, 'host-woocommerce-10-ir'],
        'woocommerce-2' => [25, ''],
        'woocommerce-3' => [50, 'host-woocommerce-50-ir'],
        'woocommerce-4' => [100, 'host-woocommerce-100-ir'],
        'woocommerce-5' => [250, ''],
        'python-1' => [5, 'host-framework-5-ir'],
        'python-2' => [10, 'host-framework-10-ir'],
        'python-3' => [25, 'host-framework-25-ir'],
        'python-4' => [50, 'host-framework-50-ir'],
        'python-5' => [100, ''],
        'email-1' => [10, 'host-email-10-3'],
        'email-2' => [25, ''],
        'email-3' => [50, 'host-email-50-3'],
        'email-4' => [100, 'host-email-100'],
        'linux-1' => [2, 'host-cpanel-2-ir'],
        'linux-2' => [5, 'host-cpanel-5-ir'],
        'linux-3' => [10, 'host-cpanel-10-ir'],
        'linux-4' => [25, 'host-cpanel-25-ir'],
        'linux-5' => [50, 'host-cpanel-50-ir'],
        'windows-1' => [5, 'host-windows-5-ir'],
        'windows-2' => [10, 'host-windows-10-ir'],
        'windows-3' => [20, 'host-windows-20-ir'],
        'windows-4' => [30, ''],
        'windows-5' => [40, 'host-windows-40-ir'],
        'reseller-wordpress-1' => [25, ''],
        'reseller-wordpress-2' => [50, ''],
        'reseller-wordpress-3' => [100, ''],
        'reseller-wordpress-4' => [200, ''],
        'reseller-linux-1' => [25, 'host-reseller-25-ir'],
        'reseller-linux-2' => [50, 'host-reseller-50-ir-3'],
        'reseller-linux-3' => [100, 'host-reseller-100-ir'],
        'reseller-linux-4' => [200, 'host-reseller-200-ir'],
        'reseller-windows-1' => [10, ''],
        'reseller-windows-2' => [20, 'host-reseller-20-ir-2'],
        'reseller-windows-3' => [30, ''],
        'reseller-windows-4' => [40, ''],
        'reseller-directadmin-1' => [10, 'host-reseller-10-ir'],
        'reseller-directadmin-2' => [25, ''],
        'reseller-directadmin-3' => [50, 'host-reseller-50-2'],
        'reseller-directadmin-4' => [100, 'host-reseller-100-ir-4'],
    ];

    private const OFFICIAL = [
        'iranserver' => [
            'linux'=>'linux', 'wordpress'=>'wordpress', 'woocommerce'=>'woocommerce', 'python'=>'python',
            'windows'=>'windows', 'email'=>'email-hosting', 'reseller-windows'=>'reseller/windows',
        ],
        'parspack' => ['linux'=>'linux','wordpress'=>'wordpress','woocommerce'=>'woocommerce','reseller-linux'=>'reseller'],
        'iranhost' => ['linux'=>'webhosting/linux-hosting','windows'=>'webhosting/windows-hosting-2','email'=>'shared-email-hosting'],
    ];

    public static function pages(): array
    {
        $urls = [];
        foreach (self::OFFICIAL as $brand=>$groups) {
            foreach ($groups as $group=>$path) {
                $urls[$brand.':'.$group] = match ($brand) {
                    'iranserver' => "https://www.iranserver.com/web-hosting/{$path}/",
                    'parspack' => "https://parspack.com/host/{$path}",
                    'iranhost' => "https://iranhost.com/{$path}/",
                };
            }
        }
        foreach (self::PLANS as $slug=>[, $path]) {
            if ($path) $urls['directory:'.$slug] = "https://whdir.ir/plan/{$path}/";
        }

        return $urls;
    }

    private function fetch(string $url): string
    {
        $limit = 7 * 1024 * 1024;
        $r = Http::withoutRedirecting()->connectTimeout(4)->timeout(10)
            ->withUserAgent('ServerNet Hosting Price Review/1.0 (+https://servernet.cloud/contact)')
            ->withOptions([
                'on_headers'=>static function (ResponseInterface $r) use ($limit) {
                    if ((int) $r->getHeaderLine('Content-Length') > $limit) throw new RuntimeException('size');
                },
                'progress'=>static function ($size, $read) use ($limit) {
                    if ($read > $limit) throw new RuntimeException('size');
                },
            ])->get($url);
        if (!$r->ok() || strlen($r->body()) > $limit || !str_contains(strtolower($r->header('Content-Type') ?? ''), 'text/html')) {
            throw new RuntimeException('source');
        }

        return $r->body();
    }

    public static function clean(string $s): string
    {
        $s = html_entity_decode(strip_tags(str_replace(['</div>','</span>','</p>'], ' ', $s)), ENT_QUOTES|ENT_HTML5, 'UTF-8');
        $s = strtr($s, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
        return trim(preg_replace('/[\s\x{200c}\x{200e}\x{200f}\x{2066}-\x{2069}]+/u', ' ', $s) ?? '');
    }

    private function price(string $value): ?int
    {
        $value = str_replace('٬', ',', self::clean($value));
        if (!preg_match('/^(?:[1-9]\d{0,2}(?:,\d{3})+|[1-9]\d+)$/D', $value)) return null;
        $n = (int) str_replace(',', '', $value);

        return $n >= 10000 && $n <= 100000000 ? $n : null;
    }

    public function directory(string $html, string $plan): array
    {
        if (!preg_match('~<time\b[^>]*datetime="(\d{4}-\d\d-\d\dT[^"]+)"~i', $html, $m)) return [];
        $at = strtotime($m[1]);
        if (!$at || $at > now()->timestamp + 3600 || $at < now()->subDays(14)->timestamp) return [];
        $prices = [];
        $bad = [];
        foreach (explode('</li>', explode('<script>self.__next_f', $html, 2)[0]) as $chunk) {
            $start = strrpos($chunk, '<li ');
            if ($start === false) continue;
            $item = substr($chunk, $start);
            if (!preg_match('~href="/go/\?p=([a-z0-9-]+)&(?:amp;)?plan='.preg_quote($plan,'~').'"~', $item, $m)) continue;
            $key = $m[1];
            if (in_array($key,['servernet','servernetcloud','servernet-cloud'],true)) continue;
            $text = self::clean($item);
            if (preg_match('~با پرداخت|تعهد|منقضی|تخفیف|ناموجود|تکمیل ظرفیت|فقط سالانه|سرور ?نت\b~u', $text)) continue;
            if (!preg_match('~(?:^|\s)([0-9,٬]+)\s*تومان\s*/\s*ماه(?:\s|$)~u', $text, $m) || !($n = $this->price($m[1]))) continue;
            if (isset($prices[$key]) && $prices[$key]['price'] !== $n) $bad[$key] = true;
            preg_match_all('~<span class="chip">([^<]+)</span>~u', $item, $chips);
            $prices[$key] = ['price'=>$n, 'at'=>$at, 'detail'=>mb_substr(self::clean(implode(' · ', $chips[1])),0,180)];
        }

        return array_diff_key($prices, $bad);
    }

    public function official(string $html, string $brand, string $group): array
    {
        $prices = [];
        $marker = match ($brand) {
            'iranserver'=>'pricing-card__name ', 'parspack'=>'plan-card__pricing-details', 'iranhost'=>'<del ', default=>throw new RuntimeException('brand'),
        };
        $cards = explode($marker, $html);
        array_shift($cards);
        foreach ($cards as $card) {
            $price = $gb = null;
            if ($brand === 'iranserver') {
                if (!preg_match('~^[^>]*>([^<]+)<~u', $card, $name) ||
                    !preg_match('~pricing-card__realprice[^>]*>\s*([^<]+)<~u', $card, $p)) continue;
                $name = self::clean($name[1]);
                if (!preg_match('~^(Linux|چیتا|Sonic|پایتون|Win|Email|WR-)\s*(\d+)$~uD', $name, $id)) continue;
                $gb = (int) $id[2];
                if ($group === 'reseller-windows') $gb = [2=>20,3=>40,4=>80][$gb] ?? 0;
                $text = self::clean(mb_substr($card, 0, 18000));
                if (!str_contains($text,'تومان') || !preg_match('~فضای (?:کل )?(?:میزبانی|ایمیل)\s*'.$gb.'\s*گیگ~u', $text)) continue;
                $price = $this->price($p[1]);
            } elseif ($brand === 'parspack') {
                $text = self::clean(mb_substr($card, 0, 17000));
                if (!preg_match('~price__number[^>]*>\s*([^<]+)<~u', $card, $p)
                    || !preg_match('~تومان\s*/\s*ماهانه\s+(\d+)\s*GB\s+(?:SSD|NVMe)~iu', $text, $id)) continue;
                $price = $this->price($p[1]);
                if (preg_match('~discount__before[^>]*>\s*([^<]+)<~u',$card,$base) && $this->price($base[1]) !== $price) continue;
                $gb = (int) $id[1];
            } else {
                $text = self::clean(mb_substr($card,0,5000));
                if (!preg_match('~(\d{2,4}) هزار تومان در ماه.{0,60}در صورت پرداخت 1 ساله.{0,180}?(\d+)\s*GB فضا~u', $text, $m)) continue;
                $gb = (int) $m[2];
                $price = $this->price($m[1].'000');
            }
            if ($price && $gb && (!isset($prices[$gb]) || $prices[$gb]['price'] > $price)) {
                $prices[$gb] = ['price'=>$price,'at'=>now()->timestamp,'detail'=>''];
            }
        }
        return $prices;
    }

    public function collect(array $plans): array
    {
        $observations = $issues = [];
        foreach (self::pages() as $key=>$url) {
            [$brand,$type] = explode(':',$key);
            $dir = $brand === 'directory';
            $wanted = array_filter($plans, fn($p)=>($dir ? $p['slug'] : $p['group']) === $type);
            if (!$wanted) continue;
            try {
                $html = $this->fetch($url);
                $data = $dir ? $this->directory($html, self::PLANS[$type][1]) : $this->official($html,$brand,$type);
                unset($html);
                if (!$data) $issues[] = $key;
                foreach ($wanted as $p) {
                    $slug = $p['slug'];
                    if ($dir) {
                        $observations[$slug]['public'] = array_column($data,'price');
                        foreach (array_intersect_key($data,self::BRANDS) as $seller=>$v) {
                            if ($type === 'reseller-directadmin-1' && $seller === 'iranserver') continue;
                            $observations[$slug]['brands'][$seller] ??= $v + ['source'=>$key];
                        }
                    } elseif (isset($data[$p['gb']])) {
                        $observations[$slug]['brands'][$brand] = $data[$p['gb']] + ['source'=>$key];
                    }
                }
            } catch (\Exception $e) {
                $issues[] = $key;
            }
        }
        return [$observations,$issues];
    }
}
