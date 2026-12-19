<?php

namespace Tests\Feature;

use App\Support\ErrorTracker;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

final class ContentLinkWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_limit_and_broken_counts_across_sparse_pages_are_single_pass(): void
    {
        Http::preventStrayRequests();
        $kernel = Mockery::mock(Kernel::class);
        $kernel->shouldReceive('handle')->once()->andReturn(new Response('', 404));
        $this->app->instance(Kernel::class, $kernel);
        for ($n = 1; $n <= 139; ++$n) {
            DB::table('posts')->insert(['id' => $n, 'slug' => 'article-'.$n, 'category' => 'sample']);
            DB::table('post_translations')->insert(['id' => 3 * $n, 'post_id' => $n,
                'locale' => 'en', 'title' => 'Example', 'content' => '<a href="/missing-article">link</a>']);
        }
        $pages = [];
        DB::listen(function ($query) use (&$pages) {
            if (preg_match('/join ["`]posts["`]/i', $query->sql)) {
                $pages[] = $query->sql;
            }
        });
        $this->artisan('links:content --scheduled --limit=131')
            ->expectsOutputToContain('131 ·')->assertExitCode(0);
        $this->assertCount(3, $pages);
        $this->assertStringContainsString('limit 3', $pages[2]);
        $this->assertSame(['translations' => 131, 'links' => 131, 'broken' => 131],
            ErrorTracker::recent(1)[0]['ctx']);
    }

    public function test_interactive_audit_still_fails_for_a_broken_path(): void
    {
        Http::preventStrayRequests();
        DB::table('posts')->insert(['id' => 1, 'slug' => 'demo', 'category' => 'sample']);
        DB::table('post_translations')->insert(['post_id' => 1, 'locale' => 'en',
            'title' => 'Example', 'content' => '<a href="/../invalid">link</a>']);
        $this->artisan('links:content')->assertExitCode(1);
    }

    public function test_only_real_links_are_audited_and_unavailable_market_anchors_preserve_text(): void
    {
        $html = '<a href="/en/vps/iran">Example</a><pre>&lt;a href="/not-real"&gt;</pre>';
        $policy = \App\Services\EditorialPublication::class;
        self::assertSame('Example<pre>&lt;a href="/not-real"&gt;</pre>', $policy::availableAnchors($html, 'en'));
        self::assertSame($html, $policy::availableAnchors($html, 'fa'));
        foreach (['en', 'tr', 'fr', 'ru', 'ar', 'az'] as $lang) {
            $input = '<a href="https://servernet.cloud/en/vps/iran?old=1"><em>Iran</em></a>'
                .'<a href="/tr/vps/iran#faq">FAQ</a><a href="/vps/iran">FA</a>'
                .'<a href="https://elsewhere.test/en/vps/iran">External</a>';
            self::assertSame('<em>Iran</em>FAQ<a href="/vps/iran">FA</a>'
                .'<a href="https://elsewhere.test/en/vps/iran">External</a>', $policy::availableAnchors($input, $lang));
        }
        DB::table('posts')->insert(['id'=>1,'slug'=>'sample','category'=>'sample']);
        DB::table('post_translations')->insert(['post_id'=>1,'locale'=>'en','title'=>'Example','content'=>$html]);
        $this->artisan('links:content')->expectsOutputToContain('1 ·')->assertExitCode(0);
    }
}
