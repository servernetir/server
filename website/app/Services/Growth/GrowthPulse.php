<?php

namespace App\Services\Growth;

use App\Models\Post;
use App\Services\BlogLanguageCoverage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Internal reporting only. No model calls, Google requests or delivery actions. */
final class GrowthPulse
{
    public function read(): array
    {
        $now = now('Asia/Tehran');
        $start = $now->copy()->startOfDay();
        $end = $start->copy()->addDay()->utc();
        $days = [];
        for ($i = 7; $i >= 0; --$i) {
            $day = $start->copy()->subDays($i);
            $days[$day->toDateString()] = ['date'=>$day,'blog'=>0,'kb'=>0,'complete'=>0];
        }
        // Only recent items require body validation. Use the same non-fallback rule as publication.
        $posts = Post::whereIn('type',['blog','kb'])->where('status','published')
            ->whereBetween('published_at',[$start->copy()->subDays(7)->utc(), $now->copy()->utc()])
            ->with('translations')->orderByDesc('published_at')->get();
        foreach ($posts as $post) {
            $key = $post->published_at->setTimezone('Asia/Tehran')->toDateString();
            ++$days[$key][$post->type];
            if (! BlogLanguageCoverage::missing($post)) ++$days[$key]['complete'];
        }
        $today = array_pop($days);
        $week = array_sum(array_column($days,'blog')) + array_sum(array_column($days,'kb'));
        $weekFull = array_sum(array_column($days,'complete'));
        $drafts = Post::whereIn('type',['blog','kb'])->where('status','draft')->whereNotNull('published_at');
        $upcoming = (clone $drafts)->where('published_at','>=',$start->copy()->utc())
            ->where('published_at','<',$end)->orderBy('published_at')->with('translations')->get()
            ->map(fn ($post) => [
                'at'=>$post->published_at->setTimezone('Asia/Tehran'), 'type'=>$post->type,
                'title'=>$post->translations->firstWhere('locale','fa')?->title,
                'missing'=>BlogLanguageCoverage::missing($post),
            ]);
        $runs = DB::table('growth_automation_runs')->where('run_key','like','daily-blog:'.$now->toDateString().'%')
            ->where('run_key','not like','%:reviewed:%')->orderByDesc('id')->get()
            ->map(fn ($r) => json_decode($r->summary,true) ?: []);
        $daily = $runs->first() ?? [];
        $news = $runs->where('stage','published')->count();
        $auto = app(GrowthAutopilot::class)->status();
        $studio = app(DailyBlogPublisher::class)->enabled();
        $outreach = (bool) config('crm.autopilot');
        $search = app(GoogleDiscovery::class)->status();
        $recent = collect($search['receipts'])->filter(fn ($row) => count($row['urls'] ?? []) === 7
            && ($row['stage'] ?? '') !== 'superseded')->unique('post_id');
        $checks = $recent->flatMap(fn ($row) => array_values(array_intersect_key($row['inspection'] ?? [],$row['urls'])));
        $search = [
            'connected'=>$search['connection']['connected'], 'enabled'=>$search['enabled'],
            'inspected'=>$checks->count(), 'pass'=>$checks->where('verdict','PASS')->count(),
            'urls'=>7*$recent->count(),'failed'=>$recent->where('stage','blocked')->count(),
            'week'=>($search['connection']['connected'] ? Cache::get('desk:search:weekly') : null),
        ];
        $latest = $posts->take(4)->map(fn ($post) => [
            'title'=>$post->translations->firstWhere('locale','fa')?->title,
            'url'=>'https://servernet.cloud/'.($post->type==='blog' ? 'blog' : 'docs').'/'.rawurlencode($post->slug),
            'at'=>$post->published_at,'languages'=>7-count(BlogLanguageCoverage::missing($post)),
        ]);
        return compact('days','today','week','weekFull','upcoming','daily','news','auto','studio','outreach','search','latest');
    }
}
