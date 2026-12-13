<?php

namespace App\Services\HostingMarket;

use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use RuntimeException;

final class MarketReports
{
    public const TZ = 'Asia/Tehran';

    private function path(string $file): string
    {
        return storage_path('app/private/hosting-market/'.$file);
    }

    private function read(string $file): array
    {
        $path = $this->path($file);
        return is_file($path) ? json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR) : [];
    }

    private function write(string $file, array $data): void
    {
        $path = $this->path($file);
        File::replace($path, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 0600);
        if ($this->read($file) !== $data) throw new RuntimeException('market_write');
    }

    private function locked(callable $fn): bool
    {
        File::ensureDirectoryExists($this->path(''), 0700, true);
        $fp = fopen($this->path('worker.lock'), 'c');
        if (!$fp) throw new RuntimeException('market_lock');
        try {
            return flock($fp, LOCK_EX | LOCK_NB) && $fn();
        } finally {
            fclose($fp);
        }
    }

    public function state(): array
    {
        return $this->read('state.json') + ['status'=>'idle','time'=>0,'scheduled'=>0,'attempts'=>0,'last'=>null];
    }

    public function anchor(): CarbonImmutable
    {
        $now = CarbonImmutable::now(self::TZ);
        $sun = $now->startOfWeek(0)->setTime(9,30);
        return $sun->gt($now) ? $sun->subWeek() : $sun;
    }

    public function due(): bool
    {
        $s = $this->state();
        if ($s['status'] === 'queued') return true;
        if ($s['status'] === 'running') return $s['time'] <= now()->timestamp - 900;
        if ($s['scheduled'] >= $this->anchor()->timestamp) return false;
        return $s['time'] < $this->anchor()->timestamp || ($s['attempts'] < 3 && $s['time'] <= now()->timestamp - 3600);
    }

    public function queue(): bool
    {
        return $this->locked(function () {
            $s = $this->state();
            $age = now()->timestamp - $s['time'];
            if (in_array($s['status'],['queued','running'],true) && $age < 900) return false;
            if ($age < 300) return false;
            $this->write('state.json', ['status'=>'queued','time'=>now()->timestamp] + $s);
            return true;
        });
    }

    public function history(): array
    {
        $files = array_map(fn($f)=>basename($f,'.json'),glob($this->path('2*.json')) ?: []);
        $files = array_filter($files,fn($id)=>preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}$/D',$id));
        rsort($files,SORT_STRING);
        return array_slice($files,0,60);
    }

    public function find(?string $id): array
    {
        if ($id === null) return [];
        abort_unless(in_array($id,$this->history(),true),404);
        return $this->read($id.'.json');
    }

    public static function summarize(array $plan, array $data): array
    {
        $offers = $data['brands'] ?? [];
        uasort($offers, fn($a,$b)=>$a['price'] <=> $b['price']);
        $public = $data['public'] ?? [];
        $n = count($offers);
        $mid = $n >= 3 ? (int) round(collect($offers)->median('price')) : null;
        $direct = count(array_filter($offers, fn($v)=>!str_starts_with($v['source'],'directory:')));
        $own = $plan['own'];
        $status = match (true) {
            !$own => 'missing',
            !$mid || $plan['group'] === 'reseller-directadmin' => 'limited',
            $own*100 < $mid*90 => 'below',
            $own*100 > $mid*95 => 'above',
            default => 'band',
        };

        return $plan + [
            'offers'=>$offers, 'direct'=>$direct, 'count'=>$n, 'median'=>$mid, 'status'=>$status,
            'public_count'=>count($public), 'public_median'=>count($public)>=3?(int) round(collect($public)->median()):null,
            'gap'=>($own && $mid)?(int) round(1000*($own/$mid-1)):null,
            'higher'=>$own?count(array_filter($offers, fn($v)=>$v['price'] > $own)):null,
        ];
    }

    public function run(MarketSources $sources, bool $now = false): bool
    {
        return $this->locked(function () use ($sources,$now) {
            if (!$now && !$this->due()) return false;
            $s = $this->state();
            $start = CarbonImmutable::now(self::TZ);
            $anchor = $this->anchor()->timestamp;
            $weekly = $s['scheduled'] < $anchor;
            $s['attempts'] = $s['time'] < $anchor ? 1 : $s['attempts'] + 1;
            $kind = $s['status'] === 'queued' || $now ? 'manual' : 'weekly';
            $s['time'] = $start->timestamp;
            $s['status'] = 'running';
            $this->write('state.json',$s);
            try {
                $plans = [];
                $groups = ['linux','windows','wordpress','woocommerce','python','email','reseller-linux','reseller-windows','reseller-wordpress','reseller-directadmin'];
                $products = Product::whereIn('group',$groups)->where('is_active',true)->where('cycle','monthly')
                    ->whereNull('cloud_plan_id')->orderBy('sort')->orderBy('id')->get()->sortBy(fn($p)=>array_search($p->group,$groups,true));
                foreach ($products as $p) {
                    $slug = $p->slug;
                    $gb = MarketSources::PLANS[$slug][0] ?? null;
                    if (!str_starts_with($slug,$p->group.'-') || !ctype_digit(substr($slug,strlen($p->group)+1))) $gb=null;
                    $storage = MarketSources::clean((string) data_get($p->specs, '0.label', ''));
                    if (!preg_match('/^(\d+)\s*GB\b/i', $storage, $size) || (int) $size[1] !== $gb) $gb=null;
                    $plans[$slug] = ['slug'=>$slug,'name'=>$p->name,'group'=>$p->group,'gb'=>$gb,
                        'own'=>$p->priceForCycle('monthly','IR') ?: null, 'annual'=>$p->priceForCycle('yearly','IR') ?: null];
                }
                [$data,$issues] = $sources->collect(array_filter($plans,fn($p)=>$p['gb']!==null));
                $rows = [];
                foreach ($plans as $slug=>$plan) $rows[$slug] = self::summarize($plan,$data[$slug]??[]);
                $samples = array_sum(array_column($rows,'count'));
                if (!$samples || !array_filter(array_column($rows,'own'))) throw new RuntimeException('insufficient_data');
                $brands = [];
                foreach ($rows as $item) $brands += $item['offers'];
                $id = $start->format('Ymd-His').'-'.bin2hex(random_bytes(3));
                $report = ['time'=>$start->timestamp,'id'=>$id,'kind'=>$kind,'rows'=>$rows,'issues'=>$issues,
                    'samples'=>$samples,'brands'=>count($brands),'direct'=>array_sum(array_column($rows,'direct'))];
                $this->write($id.'.json',$report);
                $s['last'] = $id;
                $s['status'] = $issues ? 'partial' : 'ready';
                if ($weekly) $s['scheduled'] = $anchor;
                $s['attempts'] = 0;
                $s['time'] = now()->timestamp;
                $this->write('state.json',$s);
                return true;
            } catch (\Throwable $e) {
                $s['status'] = 'failed';
                $s['time'] = now()->timestamp;
                $this->write('state.json',$s);
                throw new RuntimeException('hosting_market_unavailable');
            }
        });
    }
}
