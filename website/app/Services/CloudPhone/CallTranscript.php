<?php

namespace App\Services\CloudPhone;

use App\Models\AiModel;
use App\Models\PhoneCall;
use App\Services\Ai\AiCaller;
use App\Services\Ai\AiNative;
use App\Services\Ai\AiVideoInput;
use App\Services\Ai\DeepInfraCatalog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Manager initiated. One native Studio request per step, no customer account or debit. */
class CallTranscript
{
    private const MODEL = 'di-openaiwhisper-large-v3-5e95ce6ec9';
    private const BLOCK = 55 * 32000;
    private const MAX = 900 * 32000;

    private function path(PhoneCall $row): string
    {
        return storage_path('app/private/reception-text/'.hash('sha256',json_encode([
            $row->id,$row->call_reference_id,$row->recording_id,$row->callee_extension,
        ],JSON_THROW_ON_ERROR)).'.enc');
    }

    private function load(string $path): array
    {
        if (!is_file($path)) return ['text'=>'','part'=>0,'pending'=>false,'done'=>false,'cost'=>0];
        return json_decode(Crypt::decryptString(file_get_contents($path)), true, 16, JSON_THROW_ON_ERROR);
    }

    public function read(PhoneCall $row): ?array
    {
        if (!Str::isUuid($row->recording_id)) return null;
        $path = $this->path($row);
        if (!is_file($path)) return null;
        $state = $this->load($path);
        return array_intersect_key($state, array_flip(['text','part','done','pending','cost','total']));
    }

    private function save(string $path, array $state): void
    {
        $tmp = $path.'.'.bin2hex(random_bytes(6));
        $data = Crypt::encryptString(json_encode($state, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        if (file_put_contents($tmp,$data,LOCK_EX)!==strlen($data) || !chmod($tmp,0600) || !rename($tmp,$path)) {
            throw new RuntimeException('receipt_failed');
        }
    }

    protected function decode(PhoneCall $row): string
    {
        if (!AiVideoInput::available()) throw new RuntimeException('decoder_unavailable');
        [$kind,$bytes] = app(ReceptionRecording::class)->recordingBytes($row->recording_id);
        $format = match($kind) {
            'audio/mpeg'=>'mp3', 'audio/wav','audio/x-wav'=>'wav', 'audio/ogg'=>'ogg',
            default=>throw new RuntimeException('unsupported_audio'),
        };
        $cmd = new Process([AiVideoInput::binary(),'-hide_banner','-loglevel','error','-nostdin',
            '-protocol_whitelist','pipe','-threads','1','-f',$format,'-i','pipe:0',
            '-map','0:a:0','-vn','-sn','-dn','-t','901','-ac','1','-ar','16000','-f','s16le','pipe:1']);
        $cmd->setInput($bytes)->setTimeout(20);
        $cmd->run();
        $pcm = $cmd->getOutput();
        if (!$cmd->isSuccessful() || strlen($pcm)<8000 || strlen($pcm)>self::MAX) {
            throw new RuntimeException('invalid_clip');
        }
        return $pcm;
    }

    protected function request(string $pcm): callable
    {
        $m = AiModel::where('slug',self::MODEL)->firstOrFail();
        $p = $m->provider;
        $contract = AiNative::definition($m);
        if ($m->upstream_model!=='openai/whisper-large-v3' || $m->category!=='audio'
            || $m->status!=='active' || $m->suspended_at || !$p?->isLiveCapable() || $p->slug!=='deepinfra'
            || $p->isPaused() || $p->daily_cost_cap_micro || !DeepInfraCatalog::isFresh($m)
            || ($contract['pricing']['type'] ?? '')!=='input_length'
            || ($contract['pricing']['cents_per_input_sec'] ?? 1)>0.00075
            || !($driver=AiCaller::driverFor($p))) {
            throw new RuntimeException('speech_unavailable');
        }
        $wav = 'RIFF'.pack('V',36+strlen($pcm)).'WAVEfmt '.pack('VvvVVvv',16,1,1,16000,32000,2,16)
            .'data'.pack('V',strlen($pcm)).$pcm;
        $prepared = app(AiNative::class)->prepare(['model'=>self::MODEL,'language'=>'fa',
            'audio'=>'data:audio/wav;base64,'.base64_encode($wav)],$m);
        $max = (int)($prepared->native['max_cost_micro'] ?? 0);
        if ($max<1 || $max>41251) throw new RuntimeException('price_changed');
        return static function () use ($driver,$m,$prepared) {
            $body = $driver->chat($m,$prepared->body(),45)->body;
            $cost = $body['inference_status']['cost'] ?? null;
            if (!is_numeric($cost) || $cost<0 || $cost>0.00042 || !empty($body['error'])
                || !in_array($body['inference_status']['status'] ?? '',['succeeded','success'],true)
                || !is_string($body['text'] ?? null) || mb_strlen($body['text'])>5500) {
                throw new RuntimeException('speech_receipt_unverified');
            }
            return [trim($body['text']),(float)$cost];
        };
    }

    public function step(PhoneCall $row, int $index, int $actor): array
    {
        if (!Str::isUuid($row->recording_id) || !$row->ended_at || $row->duration_seconds>900) {
            throw new RuntimeException('invalid_recording');
        }
        $path = $this->path($row);
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('storage');
        $lock = fopen($path.'.lock','c');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('busy');
        try {
            $s = $this->load($path);
            if ($s['pending'] || $s['done'] || $index !== $s['part']) return $this->read($row) ?? [];
            $pcm = $this->decode($row);
            $hash = hash('sha256',$pcm);
            if (isset($s['hash']) && !hash_equals($s['hash'],$hash)) throw new RuntimeException('changed');
            $s['hash'] = $hash;
            $s['total'] = (int)ceil(strlen($pcm)/self::BLOCK);
            $send = $this->request(substr($pcm,$index*self::BLOCK,self::BLOCK));
            unset($pcm);
            $s['actor'] = $actor;
            $s['at'] = now()->toIso8601String();
            $s['pending'] = true;
            $this->save($path,$s);
            // Never repeat a sent request with an ambiguous provider result.
            [$text,$cost] = $send();
            $s['text'] = trim($s['text']."\n".$text);
            $s['cost'] += $cost;
            ++$s['part'];
            $s['done'] = $s['part'] === $s['total'];
            $s['pending'] = false;
            $this->save($path,$s);
            return $this->read($row);
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
    }
}
