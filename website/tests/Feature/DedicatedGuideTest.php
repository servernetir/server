<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DedicatedGuideTest extends TestCase
{
    use RefreshDatabase;

    /** The provider and budget guides keep a real search title and answer the buying questions in FAQ markup. */
    public function test_guides_have_search_titles_and_buying_questions(): void
    {
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            foreach (['hetzner' => 4, 'budget' => 3] as $slug => $count) {
                $html = $this->get($prefix.'/dedicated/'.$slug)->assertOk()->getContent();
                $this->assertStringContainsString('<title>'.e(trans('dedicated-guide.title.'.$slug, [], $locale)), $html);
                $this->assertStringNotContainsString('DE + FI —', $html);
                $shown = 0;
                foreach (trans('dedicated-guide.faq', [], $locale) as $item) {
                    $shown += substr_count($html, e($item['q'])) > 0 ? 1 : 0;
                }
                $this->assertSame($count, $shown, $locale.' '.$slug);
                $this->assertStringContainsString('FAQPage', $html);
            }
        }
    }

    public function test_every_language_has_its_own_short_titles(): void
    {
        $seen = [];
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (trans('dedicated-guide.title', [], $locale) as $slug => $title) {
                $this->assertLessThanOrEqual(62, mb_strlen($title), $locale.' '.$slug);
                $seen[] = $title;
            }
        }
        $this->assertSame($seen, array_unique($seen));
    }
}
