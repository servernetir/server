<?php

namespace Tests\Feature;

use Tests\TestCase;

class FounderPageTest extends TestCase
{
    public function test_profile_and_its_language_links_are_public(): void
    {
        $copy = json_decode(file_get_contents(resource_path('content/founder.json')), true, 16, JSON_THROW_ON_ERROR);
        $this->assertCount(7, $copy);
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $lang) {
            $this->assertSame(array_keys($copy['en']), array_keys($copy[$lang]));
            $path = ($lang === 'fa' ? '' : '/'.$lang).'/founder';
            $page = $this->get($path);
            $page->assertOk()->assertSeeText($copy[$lang]['name'])->assertSeeText($copy[$lang]['thesis'])
                ->assertSee('ProfilePage')->assertSee('linkedin.com/in/ehsan-ir/')
                ->assertSee('dir="'.(in_array($lang, ['fa', 'ar']) ? 'rtl' : 'ltr').'"', false);
            foreach (array_keys($copy) as $code) {
                $page->assertSee('hreflang="'.$code.'"', false);
            }
        }
    }
}
