<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\BlogCoverStudio;
use Illuminate\Console\Command;

final class BlogCovers extends Command
{
    protected $signature = 'blog:covers {--archive} {--limit=4} {--id=} {--shard=} {--dry-run}';
    protected $description = 'Create missing editorial covers for published blog posts only';

    public function handle(BlogCoverStudio $studio): int
    {
        $concepts = require app_path('Services/BlogCoverConcepts.php');
        $archive = (bool) $this->option('archive');
        $limit = max(1, min(320, (int) $this->option('limit')));
        $query = Post::where('type', 'blog')->published()->orderByDesc('id')
            ->where(fn($q) => $q->whereNull('image')->orWhereIn('image', ['', 'null','undefined','nan','none','nil','false']));
        if ($this->option('id')) $query->whereKey((int) $this->option('id'));
        if (($shard = $this->option('shard')) !== null) {
            if (!$archive || !in_array($shard, ['0','1','2','3'], true)) return self::FAILURE;
            $query->whereRaw('id % 4 = ?', [(int) $shard]);
        }
        $count = $errors = 0;
        foreach ($query->get(['id','slug','image']) as $post) {
            $concept = $concepts[$post->slug] ?? null;
            if ($archive !== ($concept !== null) || img_url($post->image)) continue;
            try {
                $status = $this->option('dry-run') ? 'ready' : $studio->publish($post, $concept);
                $this->line($post->id.' '.$status);
                if (in_array($status, ['published', 'ready'], true)) $count++;
                if ($status === 'published') $errors = 0;
            } catch (\Throwable $e) {
                $reason = preg_match('/^[a-z0-9_]{2,45}$/D', $e->getMessage()) ? $e->getMessage() : class_basename($e);
                $this->error($post->id.' '.$reason);
                if (++$errors >= 2 || in_array($reason, ['provider_401','provider_402','provider_429','budget_limit','cost_guard','cost_unverified','provider_unavailable'], true)) {
                    return self::FAILURE;
                }
            }
            if ($count >= $limit) break;
        }
        $this->line('completed='.$count);
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
