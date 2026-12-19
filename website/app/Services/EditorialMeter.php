<?php

namespace App\Services;

use App\Models\AiModel;
use App\Services\Ai\AiCaller;
use App\Services\Ai\DeepInfraCatalog;
use App\Services\AiProviders\AiProviderCallException;
use PDO;
use RuntimeException;

/** Private editorial usage only. Never debit a customer or reuse a wallet token. */
final class EditorialMeter
{
    private PDO $db;
    private string $dir;

    public function __construct()
    {
        $this->dir = storage_path('app/private/editorial-seven');
        if (is_link($this->dir) || (!is_dir($this->dir) && !@mkdir($this->dir, 0700, true) && !is_dir($this->dir))) {
            throw new RuntimeException('unsafe_directory');
        }
        $this->db = new PDO('sqlite:'.$this->dir.'/meter.db');
        $this->db->exec('PRAGMA busy_timeout=10000');
        $this->db->exec('CREATE TABLE IF NOT EXISTS calls (k TEXT PRIMARY KEY, bucket TEXT, post INTEGER, lang TEXT, model INTEGER, stamp INTEGER, state TEXT, micros INTEGER, input INTEGER, output INTEGER, answer TEXT)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS by_month ON calls(bucket)');
    }

    private function query(string $sql, array $args = []): \PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function request(int $id, string $locale, int $modelId, string $system, string $user): string
    {
        $key = hash('sha256', json_encode([$id,$locale,$modelId,$system,$user], JSON_THROW_ON_ERROR));
        $prior = $this->query('SELECT * FROM calls WHERE k=?', [$key])->fetch(PDO::FETCH_ASSOC);
        if ($prior && $prior['state'] === 'done') return $prior['answer'];
        if ($prior) throw new RuntimeException('review_charge');
        if (is_file($this->dir.'/paused') || disk_free_space($this->dir) < 250000000) throw new RuntimeException('paused');
        $m = AiModel::with(['provider','activeUnitPrices'])->findOrFail($modelId);
        $p = $m->provider;
        $allow = [
            'nvidia/NVIDIA-Nemotron-3.5-Lightning' => [60000,160000],
            'deepseek-ai/DeepSeek-V4-Flash-0731' => [60000,180000],
            'google/gemma-3-27b-it' => [80000,160000],
        ];
        if (!isset($allow[$m->upstream_model]) || $m->category !== 'chat' || $m->status !== 'active'
            || $m->suspended_at || !$p?->isLiveCapable() || $p->slug !== 'deepinfra' || $p->isPaused()
            || $p->daily_cost_cap_micro || !DeepInfraCatalog::isFresh($m) || !($driver=AiCaller::driverFor($p))) {
            throw new RuntimeException('provider_unavailable');
        }
        $prices = $m->activeUnitPrices->where('currency_code','USD')->where('billing_unit','1m_tokens')->pluck('price_micro_units','unit');
        [$in,$out] = $allow[$m->upstream_model];
        if (($prices['input']??0)!==$in || ($prices['output']??0)!==$out || $m->max_output_tokens < 4096) {
            throw new RuntimeException('price_change');
        }
        $payload = ['messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]],
            'temperature'=>0.1,'max_tokens'=>4096,'stream'=>false];
        if ($m->capabilities['reasoning']??false) $payload['chat_template_kwargs']=['enable_thinking'=>false];
        $upper = strlen($system)+strlen($user)+1024;
        if ($upper > 20000 || $upper+4096 > $m->context_tokens) throw new RuntimeException('oversize');
        $hold = (int)ceil(($upper*$in + 4096*$out)/1000000);
        $bucket = $id>0 && $id<=701 ? 'archive' : now('Asia/Tehran')->format('Y-m');
        $limit = $bucket==='archive' ? 10000000 : 3000000;
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $spent = (int)$this->query('SELECT sum(micros) FROM calls WHERE bucket=?',[$bucket])->fetchColumn();
            if ($spent+$hold > $limit) throw new RuntimeException('budget_limit');
            $this->query("INSERT INTO calls (k,bucket,post,lang,model,stamp,state,micros) VALUES(?,?,?,?,?,?,'sent',?)",
                [$key,$bucket,$id,$locale,$modelId,time(),$hold]);
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
        try {
            $b = $driver->chat($m,$payload,160)->body;
        } catch (AiProviderCallException $e) {
            if (!$e->sent || in_array($e->status,[401,402,403,429],true)) {
                $this->query("UPDATE calls SET state='refused',micros=0,k=? WHERE k=?",[bin2hex(random_bytes(32)),$key]);
            }
            throw new RuntimeException('http_'.($e->status?:'unknown'));
        }
        $u=$b['usage']??[];
        $a=$u['prompt_tokens']??0;
        $z=$u['completion_tokens']??0;
        $actual=(int)ceil(($a*$in+$z*$out)/1000000);
        $reported=$u['estimated_cost']??$u['cost']??null;
        if (is_numeric($reported)) $actual=max($actual,(int)ceil($reported*1000000));
        if ($a<=0 || $z<=0 || $actual>$hold) {
            file_put_contents($this->dir.'/paused','check_meter');
            throw new RuntimeException('check_meter');
        }
        $answer=(string)($b['choices'][0]['message']['content']??'');
        $this->query("UPDATE calls SET state='done',input=?,output=?,micros=?,answer=? WHERE k=?",[$a,$z,$actual,$answer,$key]);
        return $answer;
    }
}
