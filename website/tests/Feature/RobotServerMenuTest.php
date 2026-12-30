<?php

namespace Tests\Feature;

use App\Services\ServerMenu;
use App\Support\RobotAuctionCopy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RobotServerMenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
        Http::fake();
    }

    private function section(string $prefix): array
    {
        return ['groups' => [
            ['server_role' => 'cloud', 'items' => [
                ['route' => ['gpu', []], 'en' => 'GPU', 'href' => $prefix.'/gpu'],
            ]],
            ['server_role' => 'dedicated', 'items' => array_map(static fn ($slug) => [
                'route' => ['catalog', ['category' => 'dedicated', 'slug' => $slug]],
                'href' => $prefix.'/dedicated/'.$slug, 'en' => $slug,
            ], ['germany', 'finland', 'managed'])],
        ]];
    }

    public function test_dedicated_panel_has_local_links_once_and_does_not_contact_supplier(): void
    {
        Cache::put('robot-bare-metal-v1:count', ['at' => time(), 'count' => 42], 90);
        foreach (['fa', 'en', 'tr', 'ar', 'ru', 'az', 'fr'] as $locale) {
            app()->setLocale($locale);
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            $serverMenu = app(ServerMenu::class)->build($this->section($prefix));
            $this->assertSame(42, $serverMenu['auction']['count']);
            $html = view('partials.server-menu', compact('serverMenu'))->render();
            $this->assertStringContainsString(RobotAuctionCopy::forLocale($locale)['title'], $html);
            $this->assertStringContainsString('sm-metal-count', $html);
            $this->assertStringNotContainsString('dedicated_gpu.title', $html);
            foreach (['/dedicated/germany', '/dedicated/finland', '/dedicated/auction',
                '/gpu#gpu-dedicated', '/dedicated/managed'] as $path) {
                $this->assertSame(1, substr_count($html, 'href="'.$prefix.$path.'"'), $locale.' '.$path);
            }
            $this->assertStringNotContainsString('/dedicated/gpu', $html);
        }
        Http::assertNothingSent();
    }

    public function test_customer_drawer_keeps_the_shared_header_without_a_second_auction_card(): void
    {
        $panel = file_get_contents(resource_path('views/panel/layout.blade.php'));
        $this->assertStringContainsString("@extends('layouts.site')", $panel);
        $this->assertSame(1, preg_match('~<aside\\b[^>]*id="pnl-side"[^>]*>(.*?)</aside>~s', $panel, $sidebar));
        $this->assertStringContainsString('@foreach($pnlNav as $group)', $sidebar[1]);
        $this->assertStringNotContainsString('partials.server-auction-link', $sidebar[1]);
        $this->assertStringNotContainsString('/dedicated/auction', $sidebar[1]);
    }

    public function test_stale_count_is_hidden_and_hidden_dedicated_group_is_not_recreated(): void
    {
        app()->setLocale('en');
        Cache::put('robot-bare-metal-v1:count', ['at' => time() - 150, 'count' => 42], 90);
        $section = $this->section('/en');
        $serverMenu = app(ServerMenu::class)->build($section);
        $html = view('partials.server-menu', compact('serverMenu'))->render();
        $this->assertStringNotContainsString('sm-metal-count', $html);
        $this->assertStringContainsString('href="/en/dedicated/auction"', $html);
        unset($section['groups'][1]);
        $serverMenu = app(ServerMenu::class)->build($section);
        $html = view('partials.server-menu', compact('serverMenu'))->render();
        $this->assertStringNotContainsString('/dedicated/auction', $html);
        $this->assertStringNotContainsString('/gpu#gpu-dedicated', $html);
        $this->assertStringContainsString('href="/en/gpu"', $html);
        Http::assertNothingSent();
    }
}
