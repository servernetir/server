<?php

namespace Tests\Feature;

use App\Services\SiteAudit;
use ReflectionMethod;
use ReflectionProperty;
use Tests\TestCase;

class ToolAuditAccuracyTest extends TestCase
{
    /** Exercise only the offline DOM checks, with no web requests. */
    private function inspect(string $html): array
    {
        $audit = new SiteAudit();
        (new ReflectionProperty($audit, 'body'))->setValue($audit, $html);
        (new ReflectionMethod($audit, 'parseDom'))->invoke($audit);
        $checks = (new ReflectionMethod($audit, 'mobileChecks'))->invoke($audit);
        $checks[] = (new ReflectionMethod($audit, 'imageAltCheck'))->invoke($audit);

        return array_column($checks, null, 'key');
    }

    public function test_decoration_does_not_mask_a_missing_description(): void
    {
        $icons = str_repeat('<img src="icon.svg" alt="" width="20" height="20" aria-hidden="true">', 76);
        $ok = $this->inspect($icons.'<img alt="Weather map">');
        $this->assertSame('pass', $ok['img_alt']['status']);
        $this->assertSame(76, $ok['img_alt']['decorative']);
        $this->assertSame(1, $ok['lazy_images']['total']);
        $bad = $this->inspect($icons.'<img src="photo.jpg"><img alt="   ">');
        $this->assertSame('fail', $bad['img_alt']['status']);
        $this->assertSame(2, $bad['img_alt']['missing']);
        $large = $this->inspect(str_repeat('<img alt="" width="1400" height="650">', 5));
        $this->assertSame('warn', $large['lazy_images']['status']);
    }

    public function test_only_css_declarations_trigger_width_and_font_warnings(): void
    {
        $html = <<<'HTML'
        <style>
         @media (min-width:1500px) { .container {max-width:1280px} }
         /* .old {width:1300px} */
         p:after {content:"example; width:4900px"}
        </style>
        <script>window.matchMedia('(max-width:1200px)')</script>
        <code>width:2222px; font-size:9px</code>
        HTML;
        $ok = $this->inspect($html);
        $this->assertSame(0, $ok['fixed_width']['count']);
        $this->assertSame('pass', $ok['font_size']['status']);
        $bad = $this->inspect($html.'<style>.wide { width : 1400px }</style><p style="width:1250px;font-size:11px">Text</p>');
        $this->assertSame(2, $bad['fixed_width']['count']);
        $this->assertSame('warn', $bad['fixed_width']['status']);
        $this->assertSame('warn', $bad['font_size']['status']);
    }
}
