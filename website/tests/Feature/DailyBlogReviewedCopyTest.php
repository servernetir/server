<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\ReviewedBlogCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class DailyBlogReviewedCopyTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): Post
    {
        Http::preventStrayRequests();
        Storage::fake('local');
        $post = Post::create(['slug' => ReviewedBlogCopy::article()['slug'], 'type' => 'blog', 'category' => 'news',
            'status' => 'published', 'published_at' => now()->subDay()]);
        $en = json_decode(<<<'SOURCE'
{"title":"Cloudflare Updates Policies, Adapts to AI-Driven Cyber Threats","excerpt":"Cloudflare announced significant updates to its Privacy Policy and subscription agreements, effective January 15, 2027. These changes reflect the evolving,…","content":"<p>Cloudflare announced a series of significant updates to its Enterprise Subscription Agreement (ESA), Self-Serve Subscription Agreement (SSA), and Privacy Policy on December 14, 2026. These revisions, slated to take effect on January 15, 2027, are primarily driven by the escalating pace of cybersecurity threats fueled by artificial intelligence, and a need for greater clarity in how Cloudflare handles data to protect its network and customers.</p>\n<p>The company emphasized that these updates aim to simplify agreements and enhance transparency, particularly concerning the role of AI in its services. While the terms and policies are evolving, Cloudflare maintains that its fundamental privacy commitments, including steadfast warrant canaries and adherence to data protection laws like GDPR, remain unchanged. Customer data privacy commitments are exclusively detailed in their Data Processing Addendum (DPA), which is incorporated by reference into their main agreements.</p>\n<h2>Adapting to Machine-Speed Threat Intelligence</h2>\n<p>The most pressing driver for these policy changes is the rapid acceleration of cyber threats due to AI. Cloudflare's Threat Intelligence team reported an over 6,000% increase in AI penetration testing and exploitation tool requests since early September, underscoring the shift to \"machine speed\" attacks. This environment necessitates equally swift defense mechanisms. Cloudflare states its network, processing over a trillion requests daily, is uniquely positioned to detect and automate mitigations.</p>\n<p>To address customer queries and provide expanded clarity, Cloudflare has refined its definition of \"Network Data.\" This category, which Cloudflare owns and uses to evolve and improve its services, now explicitly includes technical artifacts such as \"JA4 fingerprints,\" DNS data, URLs, and \"Threat Intelligence Data.\" The latter encompasses data collected or derived from the network to identify and prevent fraud, security threats, or malicious actor activity, powering services like DDoS protection, fraud prevention, and AI Gateway prompt detection. Crucially, Cloudflare clarifies that this expanded explanation does not indicate a change in the type of information previously collected or used.</p>\n<h2>Redefining Agreements for Modern Usage and Clarity</h2>\n<p>Beyond threat intelligence, the updates also reflect how Cloudflare's customers increasingly utilize its platform. The ESA and SSA now accommodate the growing trend of customers spinning up metered, usage-based developer services such as Workers, R2, and Workers AI on a flexible, pay-as-you-go basis. This allows for easier adoption and scaling of new products without requiring direct sales interaction.</p>\n<p>Additional updates across the agreements include explicit provisions for online ordering, clearer terms for potential overage charges with links to published rates, and the formal incorporation of a Data Act Addendum to align with emerging international compliance standards, particularly for global customers. Provisions for customers purchasing through resellers have also been updated in the ESA. The SSA includes revisions to its arbitration section, clearer terms for Beta and third-party offerings (noting Beta Services are \"AS IS\"), and guidance on free trial eligibility. Privacy Policy changes now organize regional disclosures into dedicated sections, clarify that the DPA exclusively addresses processing of customer content and logs, and lower the age threshold from 18 to 16, subject to local legal requirements.</p>\n<h2>Practical Implications and Actionable Conclusion</h2>\n<p><strong>Practical Implications:</strong> For Cloudflare customers, these updates offer increased transparency regarding how their aggregated network traffic contributes to the overall security posture of the platform. The streamlined adoption of usage-based services means greater agility in leveraging new Cloudflare technologies. Businesses operating globally will benefit from the formal incorporation of international compliance standards. However, users should carefully review the distinction between \"Network Data,\" which Cloudflare utilizes for its security services, and \"Customer Data\" (content and logs), which remains customer-owned and governed by the DPA. The clarity around overages and online ordering is a positive step for financial planning and procurement.</p>\n<p><strong>Limitations:</strong> While aiming for clarity, legal documents inherently require careful reading. The updated definitions of data usage, though more transparent, still necessitate vigilance from customers to ensure their internal data governance policies align with Cloudflare's updated terms. New compliance considerations may arise for organizations impacted by the lowered age threshold.</p>\n<p><strong>Actionable Conclusion:</strong> All Cloudflare users, particularly those managing enterprise accounts or leveraging developer services, should thoroughly review the updated Enterprise Subscription Agreement, Self-Serve Subscription Agreement, and Privacy Policy, especially paying attention to the new definitions of Network Data and the refined terms for usage-based billing. Familiarity with these changes, effective January 15, 2027, is crucial to ensure continued operational, financial, and compliance alignment with Cloudflare's services in the face of an AI-driven threat landscape.</p>\n<h2>Source and news date</h2>\n<p><a href=\"https://blog.cloudflare.com/terms-and-privacy-policy-update/\">Building for the next era: Updates to Cloudflare’s Privacy Policy and Subscription Agreements</a> — 2026-12-14</p>\n<h2>Related ServerNet services</h2>\n<ul>\n<li><a href=\"https://servernet.cloud/en/vps/hourly\">Hourly VPS</a></li>\n<li><a href=\"https://servernet.cloud/en/hosting/linux\">Linux hosting</a></li>\n</ul>"}
SOURCE, true, flags: JSON_THROW_ON_ERROR);
        $post->translations()->create(['locale' => 'en'] + $en);
        foreach (['fa' => 'خبر فارسی', 'tr' => 'Türkçe haber'] as $locale => $title) {
            $post->translations()->create(['locale' => $locale, 'title' => $title, 'content' => $title]);
        }
        return $post;
    }

    private function preview(): string
    {
        self::assertSame(0, Artisan::call('content:reviewed-blog'));
        self::assertSame(1, preg_match('/snapshot=([a-f0-9]{64})/', Artisan::output(), $m));
        return $m[1];
    }

    public function test_exact_batch_preserves_all_tags_numeric_values_links_and_originals_and_can_restore(): void
    {
        $post = $this->fixture();
        $before = $this->preview();
        self::assertSame(3, $post->translations()->count());
        $this->artisan('content:reviewed-blog', ['--apply' => true, '--expect' => $before])->assertSuccessful();
        $after = $this->preview();
        self::assertNotSame($before, $after);
        $this->artisan('content:reviewed-blog', ['--apply' => true, '--expect' => $after])->assertFailed();
        $rows = $post->translations()->get()->keyBy('locale');
        self::assertCount(7, $rows);
        $en = $rows['en']->content;
        foreach (['ru', 'az', 'fr', 'ar'] as $lang) {
            $row = $rows[$lang];
            self::assertNotSame($rows['en']->title, $row->title);
            self::assertNotSame($rows['en']->excerpt, $row->excerpt);
            self::assertLessThanOrEqual(200, mb_strlen($row->title));
            self::assertNotSame('', trim($row->excerpt));
            self::assertLessThanOrEqual(250, mb_strlen($row->excerpt));
            $html = str_replace("https://servernet.cloud/$lang/", 'https://servernet.cloud/en/', $row->content);
            self::assertStringNotContainsString('servernet.cloud/en/', $row->content);
            preg_match_all('/<[^>]+>/', $en, $tags);
            preg_match_all('/<[^>]+>/', $html, $translated);
            self::assertSame($tags, $translated);
            $tokens = static function ($text) {
                preg_match_all('/[0-9]+/', str_replace(['6,000', '6 000'], '6000', $text), $m);
                sort($m[0]);
                return $m[0];
            };
            self::assertSame($tokens($en), $tokens($html));
            self::assertGreaterThan(mb_strlen($en) / 2, mb_strlen($html));
            foreach (['ESA', 'SSA', 'DPA', 'JA4', 'DNS', 'AI Gateway', 'Workers AI', 'R2', 'DDoS'] as $word) {
                self::assertStringContainsString($word, $html);
            }
            preg_match_all('~<p>(.*?)</p>~s', $en, $paragraphs);
            foreach ($paragraphs[1] as $para) {
                self::assertStringNotContainsString($para, $html);
            }
        }
        $this->artisan('content:reviewed-blog', ['--rollback' => true, '--expect' => $after])->assertSuccessful();
        self::assertSame($before, $this->preview());
        Http::assertNothingSent();
    }

    public function test_an_editor_or_queue_wins_and_changed_source_blocks_the_batch(): void
    {
        $post = $this->fixture();
        $before = $this->preview();
        $post->translations()->create(['locale' => 'ru', 'title' => 'Редактор', 'content' => 'Ручная правка']);
        $this->artisan('content:reviewed-blog', ['--apply' => true, '--expect' => $before])->assertFailed();
        $this->artisan('content:reviewed-blog', ['--apply' => true, '--expect' => $this->preview()])->assertFailed();
        $post->translations()->where('locale', 'en')->update(['title' => 'Updated']);
        $this->artisan('content:reviewed-blog')->assertFailed();
        self::assertSame(4, $post->translations()->count());
    }

    public function test_rollback_rejects_later_edits(): void
    {
        $post = $this->fixture();
        $this->artisan('content:reviewed-blog', ['--apply' => true, '--expect' => $this->preview()])->assertSuccessful();
        $post->translations()->where('locale', 'az')->update(['title' => 'Yeni redaktə']);
        $this->artisan('content:reviewed-blog', ['--rollback' => true, '--expect' => $this->preview()])->assertFailed();
        self::assertSame(7, $post->translations()->count());
    }
}
