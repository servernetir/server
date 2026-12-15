<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\BlogLanguageCoverage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class N8nTranslationBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        require_once base_path('../scripts/content-n8n-translations-20261215/Batch.php');
        $this->app->make(\Illuminate\Contracts\Console\Kernel::class)
            ->registerCommand(new \ServerNet\ContentRelease\N8nTranslationBatch);
    }

    private function source(): Post
    {
        $copy = json_decode(file_get_contents(resource_path('content/growth/n8n-backup-migration-guide.json')), true, 512, JSON_THROW_ON_ERROR);
        $post = Post::create(['slug' => $copy['slug'], 'type' => 'blog', 'category' => 'tutorial',
            'status' => 'published', 'published_at' => '2026-10-25 05:02:06']);
        $batch = json_decode(file_get_contents(base_path('../scripts/content-n8n-translations-20261215/copy.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($copy['translations'] as $locale => $row) {
            // Reconstruct the observed pre-release source to exercise the exact source guard.
            $change = $batch['primary_updates'][$locale];
            $row['content'] = str_replace($change['new'], $change['old'], $row['content']);
            $post->translations()->create(['locale' => $locale, 'auto' => false] + $row);
        }
        return $post->refresh();
    }

    private function preview(): string
    {
        $this->assertSame(0, Artisan::call('content:reviewed-n8n'));
        $output = Artisan::output();
        $this->assertMatchesRegularExpression('/snapshot=([a-f0-9]{64}) targets=/', $output);
        preg_match('/snapshot=([a-f0-9]{64})/', $output, $match);
        return $match[1];
    }

    public function test_preview_stale_source_and_concurrent_translation_never_write(): void
    {
        $post = $this->source();
        $snapshot = $this->preview();
        $this->assertCount(3, $post->translations);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(1, Artisan::call('content:reviewed-n8n', ['--apply' => true]));
        $post->translations()->create(['locale' => 'fr', 'title' => 'Éditeur', 'content' => '<p>À conserver.</p>']);
        $this->assertSame(1, Artisan::call('content:reviewed-n8n', ['--apply' => true, '--expect' => $snapshot]));
        $this->assertSame(4, $post->translations()->count());
        $this->assertSame('Éditeur', $post->translations()->where('locale', 'fr')->value('title'));
        $post->translations()->where('locale', 'en')->update(['title' => 'Editor changed source']);
        $this->assertSame(1, Artisan::call('content:reviewed-n8n'));
        $this->assertStringContainsString('source_changed', Artisan::output());
        Http::assertNothingSent();
    }

    public function test_reviewed_copy_preserves_commands_publication_and_existing_text_and_rolls_back_exactly(): void
    {
        $post = $this->source();
        $before = $post->getAttributes();
        $rows = $post->translations()->orderBy('locale')->get()->map->getAttributes()->all();
        $snapshot = $this->preview();
        $this->assertSame(0, Artisan::call('content:reviewed-n8n', ['--apply' => true, '--expect' => $snapshot]));
        $this->assertSame($before, $post->fresh()->getAttributes());
        $this->assertSame([], BlogLanguageCoverage::missing($post->fresh('translations')));
        $copy = json_decode(file_get_contents(base_path('../scripts/content-n8n-translations-20261215/copy.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($post->fresh('translations')->translations as $row) {
            if (isset($copy['primary_updates'][$row->locale])) {
                $old = collect($rows)->firstWhere('locale', $row->locale);
                $change = $copy['primary_updates'][$row->locale];
                $this->assertSame(str_replace($change['old'], $change['new'], $old['content']), $row->content);
                $this->assertSame($old['title'], $row->title);
                $this->assertSame($old['excerpt'], $row->excerpt);
            } else {
                $this->assertSame($copy['translations'][$row->locale]['tags'], $row->tags);
                $this->assertStringContainsString('/'.$row->locale.'/cloud/n8n', $row->content);
                $this->assertStringContainsString('/'.$row->locale.'/vps/hourly', $row->content);
            }
            $this->assertStringContainsString('n8n export:workflow --all --output=workflows.json', $row->content);
            $this->assertStringContainsString('n8n export:credentials --all --output=credentials.json', $row->content);
            $this->assertStringContainsString('N8N_PROXY_HOPS=1', $row->content);
        }
        preg_match('/after=([a-f0-9]{64})/', Artisan::output(), $after);
        $this->assertSame(1, Artisan::call('content:reviewed-n8n', ['--rollback' => true, '--expect' => $snapshot]));
        $this->assertSame(0, Artisan::call('content:reviewed-n8n', ['--rollback' => true, '--expect' => $after[1]]));
        $this->assertSame($rows, $post->translations()->orderBy('locale')->get()->map->getAttributes()->all());
        Http::assertNothingSent();
    }
}
