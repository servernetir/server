<?php

namespace Tests\Feature;

use App\Models\Server;
use App\Models\Service;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HostingVolumeCardLocalizationTest extends TestCase
{
    #[DataProvider('labels')]
    public function test_volume_card_renders_local_labels_and_preserves_copyable_values(
        string $locale, string $volumeLabel, string $deviceLabel, string $typeLabel,
    ): void {
        app()->setLocale($locale);
        $service = (new Service)->forceFill([
            'id' => 4999,
            'name' => 'Fixture volume',
            'username' => 'fixture-volume',
            'status' => 'active',
            'provision_status' => 'done',
            'billing_mode' => 'prepaid',
            'cycle' => 'monthly',
            'price' => 1000,
            'currency_code' => 'IRT',
            'provision_meta' => [
                'volume_ref' => 'vol-12345',
                'linux_device' => '/dev/disk/by-id/scsi-fixture-12345',
                'size_gb' => 20,
                'location' => 'nbg1',
            ],
        ]);
        $service->setRelation('server', (new Server)->forceFill(['type' => 'hetzner_volume']));
        $service->setRelation('invoices', collect());

        $html = view('account.partials.card-hosting', ['s' => $service])->render();
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $dom = new DOMXPath($document);

        $credentials = '//div[@class="svc-cred"]/div';
        self::assertSame($typeLabel, $dom->evaluate('string(//div[@class="svc-facts"]/div[1]/b)'));
        self::assertSame($volumeLabel, $dom->evaluate('string('.$credentials.'[1]/span)'));
        self::assertSame('vol-12345', $dom->evaluate('string('.$credentials.'[1]/b[@dir="ltr"][@class="copyable"])'));
        self::assertSame('20 GB', $dom->evaluate('string('.$credentials.'[2]/b)'));
        self::assertSame('NBG1', $dom->evaluate('string('.$credentials.'[3]/b)'));
        self::assertSame($deviceLabel, $dom->evaluate('string('.$credentials.'[4]/span)'));
        self::assertSame('/dev/disk/by-id/scsi-fixture-12345', $dom->evaluate('string('.$credentials.'[4]/b[@dir="ltr"][@class="copyable"])'));
    }

    public static function labels(): array
    {
        return [
            ['fa', 'شناسهٔ والیوم', 'دستگاه لینوکس', 'بلاک استوریج هتزنر'],
            ['en', 'Volume ID', 'Linux device', 'Hetzner Block Storage'],
            ['tr', 'Disk birimi kimliği', 'Linux aygıtı', 'Hetzner Block Storage'],
            ['ru', 'Идентификатор тома', 'Устройство Linux', 'Блочное хранилище Hetzner'],
            ['az', 'Disk həcminin identifikatoru', 'Linux qurğusu', 'Hetzner blok yaddaşı'],
            ['fr', 'Identifiant du volume', 'Périphérique Linux', 'Stockage bloc Hetzner'],
            ['ar', 'معرّف وحدة التخزين', 'جهاز Linux', 'التخزين الكتلي من Hetzner'],
        ];
    }
}
