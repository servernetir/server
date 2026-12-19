<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostTranslation;
use App\Http\Middleware\PageCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SevenLanguageQueue
{
    private function revision(PostTranslation $s): string
    {
        return hash('sha256', serialize([$s->locale,$s->title,$s->excerpt,$s->content,$s->tags]));
    }

    private function one(Post $post, string $locale): string
    {
        $current=Post::with('translations')->find($post->id);
        if (!$current || $current->type!==$post->type || $current->slug!==$post->slug || $current->status!==$post->status
            || $current->translations->contains('locale',$locale)) return 'skip';
        $rows=$current->translations->keyBy('locale');
        $source=null;
        foreach (array_unique(['en','fa',...array_keys(EditorialTranslator::LANGUAGES)]) as $language) {
            $s=$rows->get($language);
            if ($s && trim($s->title) && trim(strip_tags($s->content))) {$source=$s;break;}
        }
        if (!$source) return 'no_source';
        $rev=$this->revision($source);
        $d=storage_path('app/private/editorial-seven');
        $job="$d/$post->id-$locale-$rev";
        if (is_file($job.'.review') && (trim(file_get_contents($job.'.review'))!=='check_segments' || is_file($job.'.checked'))) return 'review';
        if (is_file($job.'.created')) return 'changed';
        $lock=Cache::lock("editorial-v2:$post->id:$locale",1800);
        if (!$lock->get()) return 'busy';
        try {
            if ($current->translations()->where('locale',$locale)->exists()) return 'skip';
            $model=210;
            if($current->type==='blog'){
                $candidate=\App\Models\AiModel::with('provider')->find(200);
                if($candidate?->status==='active' && $candidate->upstream_model==='nvidia/NVIDIA-Nemotron-3.5-Lightning'
                    && $candidate->provider?->slug==='deepinfra' && $candidate->provider->isLiveCapable() && !$candidate->provider->isPaused())$model=200;
            }
            $data=app(SevenLanguageCopy::class)->make($source,$locale,$model);
            if($current->type==='blog'){
                $noise='/asideaside|\p{Han}|\p{Hiragana}|\p{Katakana}/iu';
                $bad=static function(array $row) use ($noise,$source,$locale):bool {
                    $plain=strip_tags($row['title'].' '.$row['excerpt'].' '.$row['content']);
                    return (preg_match($noise,$plain) && !preg_match($noise,$source->title.' '.$source->excerpt.' '.$source->content))
                        || ($locale==='ru' && mb_strlen($row['title'])>35 && !preg_match('/\p{Cyrillic}/u',$row['title']));
                };
                if($model===200 && $bad($data))$data=app(SevenLanguageCopy::class)->make($source,$locale,210);
                if($bad($data))throw new RuntimeException('check_language');
            }
            $result=DB::transaction(function () use ($post,$data,$rev,$source,$locale,$job) {
                $fresh=Post::whereKey($post->id)->lockForUpdate()->first();
                if (!$fresh || $fresh->type!==$post->type || $fresh->slug!==$post->slug || $fresh->status!==$post->status
                    || $fresh->published_at?->toISOString()!==$post->published_at?->toISOString()) return 'changed';
                $rows=$fresh->translations()->lockForUpdate()->get();
                $base=$rows->find($source->id);
                if (!$base || $this->revision($base)!==$rev || $rows->contains('locale',$locale)) return 'changed';
                foreach ($rows as $row) {
                    if (trim(strip_tags($row->content))===trim(strip_tags($data['content']))) throw new RuntimeException('check_language');
                }
                if (in_array($locale,['en','tr'],true) && $source->locale==='fa') {
                    $data['content']=app(InternalLinks::class)->localize($data['content'],$locale);
                }
                $new=$fresh->translations()->create(['locale'=>$locale,'auto'=>true]+$data);
                $line=json_encode(['row'=>$new->id,'post'=>$fresh->id,'locale'=>$locale,'revision'=>$this->revision($new->fresh())],JSON_THROW_ON_ERROR);
                if (file_put_contents($job.'.insert',$line,LOCK_EX)!==strlen($line)) throw new RuntimeException('receipt');
                return 'created';
            });
            if ($result==='created') {
                rename($job.'.insert',$job.'.created');
                Cache::forget("blog.index.$post->type.$locale");
                Cache::forget("docs.tree.$locale");
                if ($post->status==='published' && Cache::add('seven-copy-purge',true,300)) PageCache::purge();
            }
            return $result;
        } catch (RuntimeException $e) {
            $why=$e->getMessage();
            if (in_array($why,['check_language','check_segments','no_content','oversize','review_charge','bad_locale','http_unknown'],true)) {
                file_put_contents($job.'.review',$why,LOCK_EX);
                file_put_contents($job.'.checked',$why,LOCK_EX);
                return $why;
            }
            throw $e;
        } finally {
            $lock->release();
        }
    }

    public function run(int $limit=4,int $lane=0,int $lanes=1,bool $archiveOnly=false,?callable $report=null): array
    {
        $languages=array_keys(EditorialTranslator::LANGUAGES);
        $posts=Post::whereIn('type',['blog','kb'])->whereIn('status',['draft','published'])
            ->where(fn($q)=>$q->where('status','published')->orWhereNotNull('published_at')->orWhere('id','<=',701))
            ->when($archiveOnly,fn($q)=>$q->where('id','<=',701))
            ->whereHas('translations',fn($q)=>$q->whereIn('locale',$languages),'<',count($languages))
            ->with('translations:id,post_id,locale')
            ->orderByRaw("case when status='draft' and published_at<=? then 0 when id>701 then 1 when status='published' and type='blog' then 2 when status='published' then 3 else 4 end",[now()->addDays(4)])
            ->orderByRaw("case when status='draft' then published_at end asc")
            ->orderByDesc('published_at')->orderByDesc('id')->get();
        $summary=[];$attempted=0;
        foreach ($posts as $post) {
            foreach (array_diff($languages,$post->translations->pluck('locale')->all()) as $idx=>$locale) {
                if ((($post->id*7+$idx)%$lanes)!==$lane) continue;
                $state=$this->one($post,$locale);
                $summary[$state]=1+($summary[$state]??0);
                if ($report) $report($post->id,$locale,$state);
                if (!in_array($state,['review','skip','busy','changed','no_source'],true) && ++$attempted>=$limit) break 2;
            }
        }
        return $summary;
    }
}
