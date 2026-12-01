<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicNavigationLocaleCoverageTest extends TestCase
{
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private function assertLocalizedLabels(array $row, string $where): void
    {
        foreach (self::LOCALES as $locale) {
            $this->assertIsString($row[$locale] ?? null, $where.' '.$locale);
            $this->assertNotSame('', trim($row[$locale]), $where.' '.$locale);
        }
    }

    private function assertLocalizedTitleAndDescription(array $row, string $where): void
    {
        foreach (self::LOCALES as $locale) {
            $this->assertIsArray($row[$locale] ?? null, $where.' '.$locale);
            $this->assertSame(['t','d'], array_keys($row[$locale]), $where.' '.$locale);
            foreach (['t','d'] as $key) {
                $this->assertIsString($row[$locale][$key], $where.' '.$locale.' '.$key);
                $this->assertNotSame('', trim($row[$locale][$key]), $where.' '.$locale.' '.$key);
            }
        }
    }

    public function test_all_static_public_navigation_has_direct_seven_language_copy(): void
    {
        $mega = config('servernet.mega');
        $this->assertSame(['hosting','domain','vps','cloud'], array_keys($mega));
        $maps = 0;
        foreach ($mega as $tab => $section) {
            $this->assertLocalizedTitleAndDescription($section, 'mega.'.$tab);
            $maps++;
            foreach ($section['groups'] as $idx => $group) {
                $this->assertLocalizedLabels($group, 'mega.'.$tab.'.group.'.$idx);
                $maps++;
                foreach ($group['items'] as $itemIdx => $item) {
                    $this->assertLocalizedLabels($item, 'mega.'.$tab.'.group.'.$idx.'.item.'.$itemIdx);
                    $maps++;
                }
            }
        }
        foreach (['services_menu','tools_menu','knowledge_menu'] as $menu) {
            foreach (config('servernet.'.$menu) as $idx => $row) {
                $this->assertLocalizedTitleAndDescription($row, $menu.'.'.$idx);
                $maps++;
            }
        }
        foreach (config('servernet.plans') as $idx => $row) {
            $this->assertLocalizedLabels($row, 'plans.'.$idx);
            $maps++;
        }
        $this->assertSame(109, $maps);
    }

    public function test_examples_are_native_and_technical_and_operational_fields_are_not_localized(): void
    {
        $hosting = config('servernet.mega.hosting');
        $this->assertSame('Хостинг', $hosting['ru']['t']);
        $this->assertSame('Hostinq', $hosting['az']['t']);
        $this->assertSame('Hébergement', $hosting['fr']['t']);
        $this->assertSame('الاستضافة', $hosting['ar']['t']);
        $this->assertStringContainsString('NVMe', $hosting['ar']['d']);
        $this->assertSame('HPE ProLiant DL380 Gen10', config('servernet.mega.vps.groups.2.items.0.fr'));
        $this->assertSame('HPE ProLiant DL380 Gen10', config('servernet.mega.vps.groups.2.items.0.ar'));
        $this->assertSame('Pro', config('servernet.plans.2.fr'));
        foreach (['whmcs','whmcs_api'] as $operational) {
            $this->assertSame([], array_values(array_intersect(
                ['ru','az','fr','ar'], array_keys(config('servernet.'.$operational))
            )));
        }
    }
}
