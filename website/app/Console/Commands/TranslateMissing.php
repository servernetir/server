<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\EditorialTranslator;
use App\Services\SevenLanguageQueue;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;

class TranslateMissing extends Command
{
    protected $signature = 'content:translate-missing {--limit=4} {--all-locales} {--dry-run}';
    protected $description = 'تکمیل ترجمه‌های هفت‌زبانهٔ وبلاگ و مستندات با سقف هزینه';

    public function handle(SevenLanguageQueue $queue): int
    {
        if ($this->option('dry-run')) {
            $locales=array_keys(EditorialTranslator::LANGUAGES);
            $missing=[];
            foreach (Post::whereIn('type',['blog','kb'])->whereIn('status',['published','draft'])
                ->where(fn($q)=>$q->where('status','published')->orWhereNotNull('published_at')->orWhere('id','<=',701))
                ->with('translations:id,post_id,locale')->lazyById(60) as $post) {
                $k=$post->type.'.'.$post->status;
                $missing[$k]=($missing[$k]??0)+count(array_diff($locales,$post->translations->pluck('locale')->all()));
            }
            $this->line(json_encode(['mode'=>'plan','missing'=>$missing]));
            return self::SUCCESS;
        }
        try {
            $summary=$queue->run(max(1,min(12,(int)$this->option('limit'))));
            $this->line(json_encode($summary));
            if (array_diff_key($summary,array_flip(['skip','busy','created','changed']))) {
                ErrorTracker::noteOnce('content','برخی ترجمه‌ها به بررسی نیاز دارند. رسیدهای خصوصی صف هفت‌زبانه را بررسی کنید.',21600);
            }
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $code=preg_match('/^[a-z0-9_]{2,45}$/',$e->getMessage())?$e->getMessage():class_basename($e);
            $this->error($code);
            ErrorTracker::noteOnce('content','توقف صف ترجمهٔ محتوای هفت‌زبانه '.$code,3600);
            return self::FAILURE;
        }
    }
}
