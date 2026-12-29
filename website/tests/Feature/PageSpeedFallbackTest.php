<?php

namespace Tests\Feature;

use App\Services\NetworkTools;
use App\Services\WebProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSpeedFallbackTest extends TestCase
{
    use RefreshDatabase;

    private function probe(): WebProbe
    {
        $probe = new class(new NetworkTools) extends WebProbe {
            public int $measurements = 0;
            public int $calls = 0;
            public bool $allowed = true;
            public ?array $google = null;
            public ?array $sample = ['status'=>200, 'size'=>280000, 'ttfb_ms'=>85, 'total_ms'=>112];

            protected function urlAllowed(string $url): bool
            {
                return $this->allowed;
            }

            protected function fetchPsi(string $url): ?array
            {
                ++$this->calls;
                return $this->google;
            }

            protected function curlTimings(string $url): ?array
            {
                ++$this->measurements;
                return $this->sample;
            }
        };
        $this->app->instance(WebProbe::class, $probe);
        return $probe;
    }

    public function test_when_google_is_unavailable_the_api_returns_labelled_data_and_no_score(): void
    {
        $p = $this->probe();
        $this->postJson('/api/lookup', ['type'=>'pagespeed','query'=>'example.org/path'])
            ->assertOk()->assertJson(['ok'=>true, 'source'=>'servernet', 'score'=>null, 'partial'=>true,
                'sample'=>['status'=>200,'ttfb_ms'=>85], 'url'=>'https://example.org/path']);
        $this->assertSame(1, $p->measurements);
        $p->google = ['lighthouseResult'=>['categories'=>['performance'=>['score'=>0.81]]]];
        $normal = $p->pagespeedReport('example.org/path');
        $this->assertSame('google', $normal['source']);
        $this->assertSame(81, $normal['score']);
        $this->assertTrue($p->pagespeedReport('example.org/path')['cached']);
        $this->assertSame(1, $p->measurements);
        $this->assertSame(2, $p->calls);
    }

    public function test_invalid_and_unreachable_urls_never_receive_a_score(): void
    {
        $p = $this->probe();
        $p->allowed = false;
        $this->assertSame('invalid_domain', $p->pagespeedReport('example.net')['error']);
        $this->assertSame(0, $p->calls);
        $this->assertSame(0, $p->measurements);
        $p->allowed = true;
        $p->sample = null;
        $this->assertSame(['ok'=>false,'error'=>'unreachable'], $p->pagespeedReport('example.net'));
        $p->sample = ['status'=>301,'size'=>15,'ttfb_ms'=>10];
        $report = $p->pagespeedReport('example.net');
        $this->assertFalse($report['partial']);
        $this->assertSame(301, $report['sample']['status']);
    }
}
