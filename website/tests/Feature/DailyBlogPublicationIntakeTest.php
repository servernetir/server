<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PostController;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class DailyBlogPublicationIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_submission_waits_but_an_existing_public_post_stays_online(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $controller = app(PostController::class);
        $save = function ($slug, $type, $status, $post = null) use ($controller, $user) {
            $request = Request::create('/admin/posts', 'POST', compact('slug', 'type', 'status') + [
                'category' => 'news', 'cover' => 'a', 'icon' => 'book',
                'fa_title' => 'عنوان', 'fa_content' => '<p>متن خبر</p>',
            ]);
            $request->setUserResolver(fn () => $user);
            $controller->save($request, $post);
            return Post::where('slug', $slug)->firstOrFail();
        };
        $article = $save('new-blog', 'blog', 'published');
        self::assertSame('draft', $article->status);
        self::assertNotNull($article->published_at);
        self::assertNull($save('unfinished', 'blog', 'draft')->published_at);
        $docs = $save('docs-entry', 'kb', 'published');
        self::assertSame('draft', $docs->status);
        self::assertNotNull($docs->published_at);
        $this->artisan('content:publish-due')->assertSuccessful();
        self::assertSame('draft', $article->fresh()->status);
        self::assertSame('draft', $docs->fresh()->status);
        $article->update(['status' => 'published']);
        self::assertSame('published', $save('new-blog', 'blog', 'published', $article)->status);
        Http::assertNothingSent();
    }

    public function test_single_language_import_remains_a_dated_draft_and_is_idempotent(): void
    {
        Http::preventStrayRequests();
        $dir = resource_path('blog/posts');
        $file = new \SplFileInfo($dir.'/intake-fixture.json');
        File::partialMock();
        File::shouldReceive('isDirectory')->with($dir)->twice()->andReturn(true);
        File::shouldReceive('files')->with($dir)->twice()->andReturn([$file]);
        File::shouldReceive('get')->with($file->getPathname())->twice()->andReturn(json_encode([
            'slug' => 'intake-fixture', 'date' => '2025-01-20', 'title' => 'عنوان', 'content' => 'خبر',
        ]));
        $this->artisan('blog:seed-db')->assertSuccessful();
        $this->artisan('blog:seed-db')->assertSuccessful();
        $this->artisan('content:publish-due')->assertSuccessful();
        $post = Post::where('slug', 'intake-fixture')->sole();
        self::assertSame('draft', $post->status);
        self::assertSame('2025-01-20', $post->published_at->toDateString());
        self::assertSame(['fa'], $post->translations()->pluck('locale')->all());
        Http::assertNothingSent();
    }
}
