<?php

namespace Tests\Feature;

use App\Models\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class N8nRenewalDateLocalizationTest extends TestCase
{
    #[DataProvider('renewalDates')]
    public function test_recurring_service_renders_native_renewal_date(string $locale, string $date): void
    {
        app()->setLocale($locale);

        $html = $this->renderCard('monthly', '2026-12-19');

        $this->assertStringContainsString('<time datetime="2026-12-19">'.$date.'</time>', $html);
    }

    public static function renewalDates(): array
    {
        return [
            'Persian' => ['fa', '۲۸ آذر ۱۴۰۵'],
            'English' => ['en', '19 Dec 2026'],
            'Turkish' => ['tr', '19 Aralık 2026'],
            'Russian' => ['ru', '19 декабря 2026'],
            'Azerbaijani' => ['az', '19 dekabr 2026'],
            'French' => ['fr', '19 décembre 2026'],
            'Arabic' => ['ar', '19 ديسمبر 2026'],
        ];
    }

    public function test_service_without_a_recurring_due_date_hides_renewal(): void
    {
        app()->setLocale('fr');

        $this->assertStringNotContainsString('<time ', $this->renderCard('monthly', null));
        $this->assertStringNotContainsString('<time ', $this->renderCard('once', '2026-12-19'));
    }

    private function renderCard(string $cycle, ?string $date): string
    {
        $service = (new Service)->forceFill([
            'name' => 'Automation workspace',
            'cycle' => $cycle,
            'status' => 'active',
            'billing_mode' => 'prepaid',
            'next_due_at' => $date,
        ]);
        $service->id = 4242;
        $service->exists = true;
        $service->setRelation('cloudPlan', null);

        return view('account.partials.card-n8n', ['service' => $service, 'instance' => null])->render();
    }
}
