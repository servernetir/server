<?php

namespace App\Services\Growth;

use App\Support\Occasions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class GrowthDesk
{
    public static function links(): array
    {
        $links = [
            'desk' => ['/admin/ai-growth?tab=desk', 'رشد و ارتباطات', 'trend'],
            'ai_growth' => ['/admin/ai-growth', 'تولید و بررسی محتوا', 'sparkles'],
            'blog' => ['/admin/posts?type=blog', 'وبلاگ', 'book'],
            'kb' => ['/admin/posts?type=kb', 'پایگاه دانش', 'cap'],
            'comments' => ['/admin/comments', 'دیدگاه‌ها', 'message'],
            'occasions' => ['/admin/occasions', 'مناسبت‌ها', 'calendar'],
            'marketing' => ['/admin/marketing', 'سرنخ‌ها و پیگیری فروش', 'rocket'],
            'mail' => ['/admin/mail', 'صندوق ایمیل', 'mail'],
        ];
        if (config('email-marketing.enabled') && \Illuminate\Support\Facades\Route::has('admin.email-marketing.index')) {
            $links['email_marketing'] = [route('admin.email-marketing.index'), __('email-marketing.title'), 'send'];
        }

        return $links;
    }

    /** Extend the stable six-section API for the admin workspace and hourly receipt only. */
    public function snapshot(array $oversight): array
    {
        $counts = [];
        foreach ($oversight['sections'] as $name => $section) {
            $counts[$name] = $section['observation']['counts'] ?? null;
        }
        $counts['occasions'] = $this->occasions();
        $counts['email_marketing'] = $this->campaigns();
        if (is_array($counts['ai_growth'] ?? null) && Schema::hasTable('growth_contents') && Schema::hasColumn('growth_jobs','created_at')) {
            $counts['ai_growth']['waiting_editor'] = DB::table('growth_contents')->where('status','review')->count();
            $counts['ai_growth']['failures_today'] = DB::table('growth_jobs')->where('status','failed')
                ->where('created_at','>=',now('Asia/Tehran')->startOfDay()->utc())->count();
        }
        foreach (['blog','kb'] as $type) {
            if (! is_array($counts[$type] ?? null) || ! Schema::hasColumn('posts','published_at')) continue;
            $posts = DB::table('posts')->where('type',$type)->where('status','draft');
            $counts[$type]['scheduled_future'] = (clone $posts)->where('published_at','>',now())->count();
            $counts[$type]['late'] = (clone $posts)->where('published_at','<',now()->subHour())->count();
        }
        $queue = [];
        foreach ([
            ['marketing', 'results_requiring_reconciliation'],
            ['email_marketing', 'unknown'],
            ['ai_growth', 'uncertain_cost_jobs'],
            ['ai_growth', 'failures_today'],
            ['mail', 'business_threads_over_one_day'],
            ['comments', 'pending_moderation'],
            ['occasions', 'starting_week'],
            ['ai_growth', 'waiting_editor'],
            ['blog', 'late'], ['kb', 'late'],
        ] as [$key, $metric]) {
            if (($counts[$key][$metric] ?? 0) > 0) {
                $queue[] = ['section' => $key, 'metric' => $metric, 'count' => $counts[$key][$metric]];
            }
        }

        return ['counts' => $counts, 'priorities' => $queue, 'observed_at' => now()->toIso8601String()];
    }

    private function campaigns(): ?array
    {
        try {
            if (! config('email-marketing.enabled') || ! Schema::hasTable('email_marketing_deliveries')
                || ! Schema::hasTable('email_marketing_campaigns')) {
                return null;
            }

            return [
                'draft' => DB::table('email_marketing_campaigns')->where('status', 'draft')->count(),
                'unknown' => DB::table('email_marketing_deliveries')->where('status', 'unknown')->count(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function occasions(): ?array
    {
        try {
            $events = Occasions::settings()['events'] ?? null;
            if (! is_array($events)) {
                return null;
            }
            $today = now('Asia/Tehran')->toDateString();
            $next = now('Asia/Tehran')->addWeek()->toDateString();
            $active = $soon = 0;
            foreach ($events as $event) {
                if (empty($event['start']) || empty($event['end']) || (empty($event['site']) && empty($event['dashboard']))) {
                    continue;
                }
                $active += (int) ($event['start'] <= $today && $event['end'] >= $today);
                $soon += (int) ($event['start'] > $today && $event['start'] <= $next);
            }

            return ['active' => $active, 'starting_week' => $soon];
        } catch (\Throwable) {
            return null;
        }
    }
}
