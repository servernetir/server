<?php

namespace Tests\Feature;

use App\Http\Controllers\ToolController;
use App\Services\DomainTools;
use Tests\TestCase;

class ToolInsightsTest extends TestCase
{
    private function registry()
    {
        return new class extends DomainTools
        {
            public array $reply = [0, []];
            public array $dns = [];
            public ?string $text = null;
            protected function registry(string $tld): ?string { return 'https://registry.example/'; }
            protected function readJson(string $url): array { return $this->reply; }
            protected function records(string $domain): array { return $this->dns; }
            protected function query(string $server, string $q): ?string { return $this->text; }
        };
    }

    public function test_identity_and_public_fields_only(): void
    {
        $tools = $this->registry();
        $tools->reply = [200, [
            'objectClassName' => 'domain', 'ldhName' => 'EXAMPLE.COM',
            'entities' => [
                ['roles' => ['registrant'], 'vcardArray' => ['vcard', [['fn', [], 'text', 'Private holder']]]],
                ['roles' => ['registrar'], 'vcardArray' => ['vcard', [['fn', [], 'text', 'Registrar Ltd']]],
                    'publicIds' => [['type' => 'IANA Registrar ID', 'identifier' => '42']]],
            ],
            'secureDNS' => ['delegationSigned' => false],
            'events' => [['eventAction' => 'expiration', 'eventDate' => '2028-01-03']],
            'nameservers' => [['ldhName' => 'NS1.EXAMPLE.COM']], 'status' => ['active'],
        ]];
        $report = $tools->whois('https://WWW.EXAMPLE.COM/secret?token=test');
        $this->assertSame('RDAP', $report['protocol']);
        $this->assertSame('example.com', $report['domain']);
        $this->assertSame('Registrar Ltd', $report['parsed']['registrar']);
        $this->assertSame('unsigned', $report['parsed']['dnssec']);
        $this->assertSame('2028-01-03', $report['parsed']['expires']);
        $this->assertSame(['ns1.example.com'], $report['parsed']['nameservers']);
        $this->assertStringNotContainsString('Private holder', json_encode($report));
        $this->assertStringNotContainsString('secret', json_encode($report));
        $this->assertFalse($tools->whois('different.com')['ok']);
        foreach (['user:pass@example.org','bad..com','-bad.org','127.0.0.1','localhost','file:///tmp/a','bad.org'.chr(10).'evil.net'] as $input) {
            $this->assertSame('invalid_domain', $tools->whois($input)['error']);
        }
    }

    public function test_missing_record_is_distinct_from_unknown(): void
    {
        $tools = $this->registry();
        $tools->reply = [404, ['errorCode' => 404]];
        $this->assertFalse($tools->whois('example.net')['parsed']['registered']);
        $tools->dns = [['type' => 'A', 'data' => '192.0.2.1', 'ttl' => 60]];
        $this->assertNull($tools->whois('sub.example.net')['parsed']['registered']);
        $tools->reply = [429, []];
        $this->assertNull($tools->whois('example.net')['parsed']['registered']);
        $this->assertSame('xn--bcher-kva.net', $tools->whois('bücher.net')['domain']);
        $tools->dns = [];
        $this->assertFalse($tools->whois('example.net')['ok']);
        $tools->text = "% quota reached";
        $this->assertFalse($tools->whois('example.ir')['ok']);
        $tools->text = "domain:\texample.ir\nexpire-date: 2028-02-02\nnserver: ns1.example.ir\nperson: Hidden";
        $report = $tools->whois('example.ir');
        $this->assertTrue($report['parsed']['registered']);
        $this->assertSame('2028-02-02', $report['parsed']['expires']);
        $this->assertStringNotContainsString('Hidden', json_encode($report));
    }

    public function test_guides_metadata_and_controls_in_each_locale(): void
    {
        $copy = require resource_path('content/tools-seo.php');
        foreach (['whois','seo'] as $slug) {
            $titles = [];
            foreach (['fa','en','tr','ru','az','fr','ar'] as $loc) {
                $item = $copy[$slug][$loc];
                $titles[] = $item['meta_title'];
                $this->assertSame(array_keys($copy[$slug]['fa']['insight']), array_keys($item['insight']));
                $this->assertGreaterThanOrEqual(4, count($item['faq']));
                $this->assertCount(3, $item['steps']);
                $this->assertNotEmpty($item['meta_description']);
                if (in_array($loc, ['fa','en','tr'], true)) {
                    $path = ($loc === 'fa' ? '' : '/'.$loc).'/tools/'.$slug;
                    $html = $this->get($path)->assertOk()->getContent();
                } else {
                    app()->setLocale($loc);
                    $html = app(ToolController::class)->show($slug, request())->render();
                }
                $this->assertStringContainsString(e($item['meta_title']), $html);
                preg_match('~<title>(.*?)</title>~s', $html, $title);
                $this->assertLessThanOrEqual(65, mb_strlen(html_entity_decode($title[1])));
                $this->assertLessThanOrEqual(160, mb_strlen($item['meta_description']));
                preg_match_all('~<h([1-6])\b~i', $html, $levels);
                foreach (array_slice($levels[1], 1) as $index => $level) {
                    $this->assertLessThanOrEqual(1, (int) $level - (int) $levels[1][$index], $loc.'/'.$slug);
                }
                $this->assertStringContainsString('data-insight="'.$slug.'"', $html);
                $this->assertStringContainsString('data-mode="seo"', $html);
                $this->assertStringContainsString('data-mode="whois"', $html);
                $this->assertStringContainsString(e($item['faq'][0]['q']), $html);
                $this->assertSame(1, substr_count($html, '<h1 '));
                if ($slug === 'seo') {
                    foreach (['au-share-url','ti-draft-title','ti-draft-desc'] as $id) {
                        $this->assertStringContainsString('<label for="'.$id.'">', $html);
                        $this->assertSame(1, substr_count($html, 'id="'.$id.'"'));
                    }
                    $this->assertSame(3, substr_count($html, 'aria-controls="audit-detail"'));
                    foreach (['all','fail','warn'] as $filter) {
                        $this->assertStringContainsString('aria-controls="audit-detail">'.e(__('ui.au_f_'.$filter)).'</button>', $html);
                    }
                }
                $this->assertStringNotContainsString('ui.tl_', $html);
                $this->assertStringNotContainsString('ui.au_', $html);
                if ($out = getenv('TOOLS_RENDER_DIR')) {
                    file_put_contents($out.'/'.$loc.'-'.$slug.'.html', $html);
                }
            }
            $this->assertCount(7, array_unique($titles));
        }
    }
}
