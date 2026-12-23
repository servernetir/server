<?php
namespace App\Console\Commands;

use App\Services\Hermes\{ArazCoach,ArazReply,ArazReview};
use Illuminate\Console\Command;

/** Private CLI. Only reviewed anonymous paraphrases, never live tickets or answers. */
final class ArazBlindDraft extends Command
{
    protected $signature = 'araz:blind-draft {--reviewed : Input independently sanitized for inference}';
    protected $description = 'Draft a single anonymous first-contact case from stdin without service or history access';

    public function handle(ArazReply $reply): int
    {
        if (!$this->option('reviewed')) return self::INVALID;
        $q = trim(stream_get_contents(STDIN, 6001));
        if (!$q || strlen($q) >= 6000 || !mb_check_encoding($q, 'UTF-8') || mb_strlen($q)>1200) return self::INVALID;
        if (ArazCoach::needsReview($q) || preg_match('~@|://|(?:\d+\.){3}\d+|[\p{N}]{5,}|[a-z0-9_-]{24,}|\b(?:otp|pin|token|secret|ssh-rsa)\b|توکن|شماره کارت|کد ملی|\b[\w-]+\.[a-z]{2,}\b~iu',$q) !== 0) {
            $this->line('manual_review');
            return self::FAILURE;
        }
        try {
            $r = $reply->generate(ArazReply::PRIMARY, [['role'=>'customer','text'=>$q]],
                array_slice(array_values(ArazCoach::lessons($q)),0,3), []);
            if (ArazReview::check($r) !== 'pass' || ArazCoach::needsReview($r['text'])) {
                $this->line('manual_review');
                return self::FAILURE;
            }
            $this->line(json_encode(['draft'=>$r['text']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG));
            return self::SUCCESS;
        } catch (\Throwable) {
            $this->line('generation_unavailable');
            return self::FAILURE;
        }
    }
}
