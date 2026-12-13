<?php

namespace Tests\Feature;

use Tests\TestCase;

final class WorkspaceMotionTest extends TestCase
{
    public function test_animation_is_opt_in_and_the_static_content_is_always_available(): void
    {
        $css = file_get_contents(public_path('assets/css/workspace-motion.css'));
        $this->assertIsString($css);
        $css = trim(preg_replace('~/\\*.*?\\*/~s', '', $css));
        $this->assertStringStartsWith('@media screen and (prefers-reduced-motion: no-preference)', $css);

        // Skip the entire opt-in block, including nested media queries and keyframes.
        $depth = 0;
        for ($i = strpos($css, '{'); $i < strlen($css); ++$i) {
            if ($css[$i] === '{') {
                ++$depth;
            } elseif ($css[$i] === '}' && --$depth === 0) {
                break;
            }
        }
        $this->assertSame(0, $depth);
        $static = substr($css, $i + 1);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $static);
        $this->assertDoesNotMatchRegularExpression('/@keyframes|animation[^:]*:|opacity\\s*:|display\\s*:\\s*none/i', $static);
        $this->assertDoesNotMatchRegularExpression('/@import|url\\s*\\(/i', $css);
        $this->assertStringContainsString('animation-play-state: paused', $css);
    }

    public function test_the_three_decorative_drawings_share_a_single_versioned_stylesheet(): void
    {
        foreach ([
            'cloud-server' => ['sw-art', 'wm-wire', 'wm-leds'],
            'hosting' => ['sw-art', 'wm-leds', 'wm-orbit'],
            'domain-show' => ['ds-globe', 'wm-orbit', 'wm-halo'],
        ] as $page => [$drawing, $first, $second]) {
            $template = file_get_contents(resource_path("views/account/{$page}.blade.php"));
            $this->assertSame(1, substr_count($template, "asset_ver('assets/css/workspace-motion.css')"));
            $this->assertSame(1, preg_match('~<svg class="'.preg_quote($drawing, '~').'"[^>]*aria-hidden="true"[^>]*>(.*?)</svg>~s', $template, $match));
            $this->assertStringContainsString($first, $match[1]);
            $this->assertStringContainsString($second, $match[1]);
            $this->assertDoesNotMatchRegularExpression('~<(?:animate|script|a)\\b~i', $match[1]);
        }
    }
}
