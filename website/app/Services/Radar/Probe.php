<?php

namespace App\Services\Radar;

use App\Models\Server;
use App\Services\Bale\Admin\AdminBaleGate;
use App\Services\Bale\BaleSender;
use App\Services\Mcp\AdminAccess;
use App\Services\Mcp\InfrastructureRead;
use App\Services\Provisioning\WhmClient;
use App\Services\SystemHealth;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Console only. A page refresh must never contact infrastructure. */
final class Probe
{
    private array $rows = [];

    public function collect(string $group): array
    {
        $this->rows = [];
        match ($group) {
            'runtime','distribution','panels','windows' => $this->rows = (new SoftwareVersions)->collect($group),
            'local' => $this->local(),
            'ops' => $this->operations(),
            'cloud' => $this->cloud(),
            'products' => $this->products(),
            'web' => $this->web(false),
            'console' => $this->web(true),
            default => $this->panel($group),
        };
        return $this->rows;
    }

    private function add(string $id, string $group, string $name, string $state, string $metric, string $hint,
        bool $alert = true, int $ttl = 185): void
    {
        $this->rows[$id] = compact('id', 'group', 'name', 'state', 'metric', 'hint', 'alert', 'ttl') + ['at' => time()];
    }

    public static function destination(): ?string
    {
        try {
            $gate = app(AdminBaleGate::class);
            $user = $gate->boundUser();
            $binding = $gate->binding();
            $chat = (string) ($binding['chat_id'] ?? '');
            return $gate->enabled() && $user && AdminAccess::owner($user)
                && (int) ($binding['user_id'] ?? 0) === (int) $user->id
                && preg_match('/^[1-9][0-9]{0,18}$/D', $chat) && $gate->isBoundChat($chat)
                && app(BaleSender::class)->enabled() ? $chat : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function local(): void
    {
        try {
            $ok = (int) (DB::selectOne('SELECT 1 AS ping')->ping ?? 0) === 1;
        } catch (Throwable) {
            $ok = false;
        }
        $this->add('db','app','پایگاه داده',$ok ? 'ok' : 'down',$ok ? 'پاسخ معتبر' : 'پرس‌وجو ناموفق',
            'اتصال برنامه به پایگاه داده و تعداد اتصال‌های باز را بررسی کن.');
        $t = app(SystemHealth::class)->heartbeatAt()?->getTimestamp();
        $age = $t ? time() - $t : -1;
        $this->add('cron','app','زمان‌بند سایت',$age < 0 ? 'unknown' : ($age > 180 ? 'down' : 'ok'),
            $age < 0 ? 'بدون زمان معتبر' : $age.' ثانیه از آخرین اجرا',
            'فاصلهٔ بیش از سه دقیقه می‌تواند تمدیدها، تحویل سفارش و اجرای صف را عقب بیندازد.');
        $free = @disk_free_space(storage_path());
        $size = @disk_total_space(storage_path());
        $used = $size && $free !== false ? round(100 * (1 - $free / $size), 1) : null;
        $this->add('disk','app','دیسک سرور برنامه',$used === null ? 'unknown'
            : ($used >= 97 || $free < 2 * 1073741824 ? 'down' : ($used >= 90 || $free < 5 * 1073741824 ? 'warn' : 'ok')),
            $used === null ? 'اندازه‌گیری نشد' : $used.'٪ مصرف · '.round($free / 1073741824, 1).' گیگابایت آزاد',
            'حجم لاگ، کش و نسخه‌های پشتیبان را بررسی کن. هشدار از ۹۰٪ مصرف یا کمتر از ۵ گیگابایت فضای آزاد آغاز می‌شود.');
        $ready = self::destination() !== null;
        $this->add('manager','alerts','اتصال بله به مالک',$ready ? 'ok' : 'down',
            $ready ? 'اتصال خصوصی فعال' : 'مقصد خصوصی تأیید نشد',
            'اتصال مدیر و فعال بودن ربات کنترل می‌شود. نتیجهٔ ارسال پیام جداگانه ثبت می‌شود.',false);
    }

    private function web(bool $console): void
    {
        $id = $console ? 'console' : 'web';
        $name = $console ? 'ورود به پنل مدیریت' : 'صفحهٔ اصلی سایت';
        $url = $console ? 'https://console.servernet.cloud/admin/login' : 'https://servernet.cloud/';
        $h = curl_init($url);
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 9, CURLOPT_CERTINFO => true,
            CURLOPT_USERAGENT => 'ServerNetRadar/1.0', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        $body = curl_exec($h);
        $info = curl_getinfo($h);
        $ms = (int) round($info['total_time'] * 1000);
        $code = (int) $info['http_code'];
        $ok = $body !== false && $code === 200 && (str_contains($body,'سرورنت') || stripos($body,'ServerNet') !== false)
            && (!$console || (stripos($body, '<form') !== false && stripos($body, 'password') !== false));
        $this->add($id,'edge',$name,$ok ? ($ms > 5000 ? 'warn' : 'ok') : 'down',
            $code ? 'HTTP '.$code.' · '.$ms.' ms'.($ok ? '' : ' · پاسخ نامعتبر') : 'اتصال ناموفق',
            'از سرور آلمان، پاسخ HTTPS و محتوای صفحه بررسی می‌شود. نتیجه را با مسیر ایران مقایسه کن.');
        $end = strtotime($info['certinfo'][0]['Expire date'] ?? '');
        $days = $end ? (int) floor(($end - time()) / 86400) : null;
        $this->add($id.'_tls','maintenance',$console ? 'گواهی کنسول' : 'گواهی سایت',
            $days === null || ($info['ssl_verify_result'] ?? 1) != 0 ? 'unknown' : ($days < 4 ? 'down' : ($days <= 14 ? 'warn' : 'ok')),
            $days === null ? 'تاریخ دریافت نشد' : $days.' روز تا انقضا',
            'در ۱۴ روز آخر تمدید خودکار و زنجیرهٔ گواهی را بررسی کن.');
    }

    /** Probe both paths concurrently, never follow authentication redirects. */
    private function arazEntry(): void
    {
        $origin = trim((string)@file_get_contents(Ledger::dir().'/araz-origin'));
        $direct = filter_var($origin,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE);
        $paths = ['Cloudflare'=>null];
        if ($direct) $paths['مستقیم']=$direct;
        $results=[];
        foreach ([6500,5500] as $i=>$budget) {
            if (!$paths) break;
            if ($i) usleep(300000);
            $multi=curl_multi_init();
            $jobs=[];
            foreach($paths as $label=>$ip){
                $h=curl_init('https://araz.servernet.cloud/');
                curl_setopt_array($h,[CURLOPT_TIMEOUT_MS=>$budget,CURLOPT_CONNECTTIMEOUT_MS=>2800,
                    CURLOPT_RETURNTRANSFER=>true,CURLOPT_MAXFILESIZE=>65536,CURLOPT_FOLLOWLOCATION=>false,
                    CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'ServerNetRadar/2',
                    CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>$ip?["araz.servernet.cloud:443:$ip"]:[]]);
                curl_multi_add_handle($multi,$h);
                $jobs[$label]=$h;
            }
            do {
                $rc=curl_multi_exec($multi,$running);
                if ($running && $rc===CURLM_OK && curl_multi_select($multi,0.2)===-1) usleep(10000);
            } while($running && $rc===CURLM_OK);
            $errors=[];
            while($msg=curl_multi_info_read($multi)) $errors[spl_object_id($msg['handle'])]=$msg['result'];
            foreach($jobs as $label=>$h){
                $info=curl_getinfo($h);
                $code=$info['http_code'];
                $ms=(int)round($info['total_time']*1000);
                $err=$errors[spl_object_id($h)]??-1;
                $dst=parse_url($info['redirect_url']??'');
                $ok=$err===0 && in_array($code,[301,302,303,307,308],true)
                    && ($dst['scheme']??'')==='https' && ($dst['host']??'')==='araz.servernet.cloud'
                    && ($dst['port']??443)===443 && !isset($dst['user']) && ($dst['path']??'')==='/auth/login';
                $desc=$err?"curl $err":("HTTP $code".($ok?'':' · مسیر نامعتبر'));
                $results[$label]=[$ok,"$label $desc · $ms ms".($i?' (تکرار)':'')];
                if($ok)unset($paths[$label]);
                curl_multi_remove_handle($multi,$h);
            }
            curl_multi_close($multi);
        }
        $this->add('araz','edge','ورودی پنل آراز',self::entryState(array_column($results,0)),
            implode(' | ',array_column($results,1)), 'هدایت HTTPS به ورود از آلمان سنجیده می‌شود. هشدار یعنی تنها یک مسیر تأیید شد. پاسخ مدل جداگانه بررسی می‌شود.'.($direct?'':' مقصد مستقیم تنظیم نشده است.'));
    }

    public static function entryState(array $checks): string
    {
        if(count($checks)!==2)return 'unknown';
        return match(count(array_filter($checks))){2=>'ok',1=>'warn',default=>'down'};
    }

    private function products(): void
    {
        $this->arazEntry();
        $targets = [
            'storage'=>['فضای ابری Nextcloud','https://storage.servernet.cloud/status.php',null],
            'pbx'=>['ورودی پنل تلفن','https://pbx.servernet.cloud/','/login.php'],
        ];
        foreach ($targets as $id=>[$name,$url,$path]) {
            $h = curl_init($url);
            curl_setopt_array($h,[CURLOPT_TIMEOUT=>5, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_RETURNTRANSFER=>true,
                CURLOPT_MAXFILESIZE=>65536, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_SSL_VERIFYPEER=>true,
                CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_USERAGENT=>'ServerNetRadar/1.0']);
            $body = curl_exec($h);
            $info = curl_getinfo($h);
            $code = (int)$info['http_code'];
            if ($id === 'storage') {
                $d = json_decode((string)$body,true);
                $state = match (true) {
                    $code!==200 || $body===false => 'down',
                    ($d['installed'] ?? null)!==true || !is_bool($d['maintenance']??null) || !is_bool($d['needsDbUpgrade']??null) => 'unknown',
                    $d['maintenance'] => 'warn',
                    $d['needsDbUpgrade'] => 'update',
                    default => 'ok'
                };
                $this->add($id,'edge',$name,$state, match ($state) {
                    'ok'=>'سرویس آماده است','warn'=>'در حال نگهداری','update'=>'به‌روزرسانی پایگاه داده لازم است',
                    'down'=>'دسترسی ناموفق',default=>'پاسخ نامعتبر'},
                    'وضعیت نصب، حالت نگهداری و نیاز به ارتقای پایگاه داده بررسی می‌شود. انتقال فایل آزمایش نمی‌شود.');
                // A version string alone is not proof of a completed upgrade.
                 $version=$d['versionstring']??null;
                 if($state==='ok' && is_string($version) && preg_match('/^[0-9]+(?:\.[0-9]+){2}$/D',$version)){
                     $this->rows[$id]['readyVersion']=$version;
                 }
             } else {
                $dst = parse_url($info['redirect_url'] ?? '');
                $valid = in_array($code,[301,302,303,307,308],true) && ($dst['scheme']??'')==='https'
                    && ($dst['host']??'') === parse_url($url,PHP_URL_HOST) && ($dst['path']??'') === $path;
                $this->add($id,'edge',$name,$valid?'ok':($code===0 || $code>=500?'down':'unknown'),
                    $valid?'هدایت به ورود · HTTP '.$code:'مسیر ورود تأیید نشد',
                    $id==='pbx'?'فقط مسیر ورود مرکز تلفن سنجیده می‌شود. برقراری تماس و وضعیت خط باید جداگانه تست شود.'
                    :'این بررسی مسیر ورود پنل را می‌سنجد. از این نتیجه نمی‌توان پاسخ‌گویی مدل را نتیجه گرفت.');
            }
        }
    }

    private function cloud(): void
    {
        $data = app(InfrastructureRead::class)->status('proxmox');
        $ok = ($data['ok'] ?? false) === true && count($data['guests'] ?? []) > 0;
        $this->add('proxmox','infra','مدیریت Proxmox',$ok ? 'ok' : 'unknown',
            $ok ? 'فهرست ماشین‌ها دریافت شد' : 'پاسخ معتبر دریافت نشد',
            'این بررسی فقط مسیر مدیریتی را می‌سنجد. خاموش بودن یک ماشین مشتری به‌تنهایی اختلال محسوب نمی‌شود.');
    }

    private function panel(string $group): void
    {
        if (! preg_match('/^panel-([1-9][0-9]*)(-maintenance)?$/D', $group, $m)) {
            throw new \InvalidArgumentException();
        }
        $s = Server::query()->where('status','active')->whereIn('type',['whm','plesk'])->findOrFail((int)$m[1]);
        if (!$s->verify_tls) {
            throw new \RuntimeException('Verified panel TLS is required');
        }
        $loc = match ((string)$s->country) {'IR' => 'ایران', 'DE' => 'آلمان', default => '#'.$s->id};
        if ($s->type === 'plesk') {
            $r = app(InfrastructureRead::class)->status($group);
            $this->add($group,'hosting','Plesk '.$loc,($r['ok'] ?? false) ? 'ok' : 'down',
                ($r['ok'] ?? false) ? 'پاسخ معتبر پنل' : 'درخواست ناموفق',
                'پاسخ احرازشدهٔ کنترل‌پنل ویندوز، شبکه و گواهی را بررسی کن.');
            return;
        }
        $whm = new WhmClient($s);
        if (isset($m[2])) {
            $r = $whm->call('get_update_availability');
            $d = $r['data'] ?? [];
            $valid = $r['ok'] && self::version($d['current_version'] ?? null) && self::version($d['newest_version'] ?? null)
                && in_array($d['update_available'] ?? null, [0,1,'0','1'], true);
            $this->add($group,'maintenance','نسخهٔ cPanel '.$loc,
                !$valid ? 'unknown' : ((int)$d['update_available'] ? 'update' : 'ok'),
                $valid ? $d['current_version'].((int)$d['update_available'] ? ' ← '.$d['newest_version'] : ' · به‌روز') : 'نسخه نامشخص',
                'نسخهٔ پیشنهادی همان کانال WHM بررسی می‌شود. نصب خودکار انجام نمی‌شود.',true,23400);
            return;
        }
        $r = $whm->call('version');
        $valid = $r['ok'] && self::version($r['data']['version'] ?? null);
        $this->add($group,'hosting','WHM '.$loc,$valid ? 'ok' : 'down',
            $valid ? 'نسخهٔ '.$r['data']['version'] : 'پاسخ معتبر دریافت نشد',
            'مسیر شبکه، گواهی و دسترسی مدیریتی WHM را بررسی کن.');
        $cap = $valid ? $whm->call('get_maximum_users') : $r;
        $blocked = self::licenseError($cap);
        $read = $valid && $cap['ok'] && ctype_digit((string)($cap['data']['maximum_users'] ?? ''));
        $this->add($group.'-lic','hosting','لایسنس cPanel '.$loc,
            $blocked ? 'down' : ($read ? 'ok' : 'unknown'),
            $blocked ? 'خطای صریح لایسنس' : ($read ? 'استعلام ظرفیت موفق' : 'وضعیت تأیید نشد'),
            'WHM باید ظرفیت مجاز حساب‌ها را برگرداند. این آزمون کارکرد فعلی را می‌سنجد. تاریخ انقضای قرارداد از این مسیر معلوم نمی‌شود.');
    }

    public static function licenseError(array $r): bool
    {
        return !($r['ok'] ?? false) && !($r['transport'] ?? false)
            && (bool) preg_match('/licen[cs]e.{0,60}(invalid|suspend|expir|cannot|fail|missing|denied|inactive|not valid|unavailable)|(?:invalid|expired|cannot read|no valid|unable to read).{0,30}licen[cs]e/i', (string)($r['reason'] ?? ''));
    }

    private static function version(mixed $v): bool
    {
        return is_string($v) && (bool) preg_match('/^\d{1,4}(?:\.\d{1,5}){2,4}$/D', $v);
    }

    private function operations(): void
    {
        // Keep only an allowlist of generic facts. Raw details include customer names.
        $labels = [
            'cloud_delivery'=>'تحویل سرور ابری', 'services'=>'صف تحویل سرویس', 'billing_jobs'=>'تمدید و تعلیق',
            'provider_lifecycle'=>'تطبیق سررسید تأمین‌کننده', 'cloud_release'=>'آزادسازی سرور', 'gpu_sales'=>'فروش GPU',
            'fx_refresh'=>'تازگی نرخ ارز', 'site_gate'=>'آزمون شبانهٔ سایت', 'domains'=>'صف دامنه',
            'domain_catalogue'=>'به‌روزرسانی قیمت دامنه', 'catalogue_quarantine'=>'پلن‌های قرنطینه‌شده',
            'mailboxes'=>'صندوق‌های ایمیل', 'manual_lifecycle'=>'عملیات دستی سرویس', 'errors'=>'خطاهای ثبت‌شده',
        ];
        foreach (app(SystemHealth::class)->checks() as $c) {
            $key = $c['key'];
            if (!isset($labels[$key])) { continue; }
            $status = str_starts_with((string)($c['detail'] ?? ''),'بررسی انجام نشد') ? 'unknown'
                : ($c['ok'] ? 'ok' : (in_array($c['level'],['warn','fail'],true) ? 'warn' : 'unknown'));
            $metric = match ($status) {'ok'=>'بررسی موفق', 'warn'=>($c['level'] === 'fail' ? 'نیاز به رسیدگی فوری' : 'نیاز به بررسی'), default=>'دادهٔ کافی نیست'};
            $units = ['services'=>'سرویس در تحویل ناموفق','manual_lifecycle'=>'سرویس منتظر اقدام دستی',
                'provider_lifecycle'=>'سرویس نیازمند تطبیق','errors'=>'خطا در ۲۴ ساعت'];
            if ($status==='warn' && isset($units[$key]) && preg_match('/^([۰-۹0-9]+)\s+(?:سرویس|خطا)/u',(string)$c['detail'],$m)) {
                $metric = $m[1].' '.$units[$key];
            }
            if ($status==='warn' && in_array($key,['fx_refresh','site_gate'],true)
                && preg_match('/آخرین موفقیت\s+([۰-۹0-9]+)\s+دقیقه/u',(string)$c['detail'],$m)) {
                $metric = $m[1].' دقیقه از آخرین موفقیت';
            }
            $this->add('ops_'.$key,'ops',$labels[$key],$status,$metric,
                'جزئیات در سلامت سامانه و ردیاب خطا ثبت می‌شود. هشدار این مورد از مسیر فعلی سامانه می‌آید.',false,1100);
        }
    }
}
