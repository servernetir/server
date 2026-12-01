<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use Tests\TestCase;

class CloudLocationLocalizedDisplayTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    public function test_existing_catalog_codes_and_new_display_names_are_complete(): void
    {
        $this->assertSame(
            ['XX', 'DE', 'FI', 'NL', 'US', 'GB', 'FR', 'SE', 'PL', 'TR', 'RU', 'KZ', 'AM', 'GE', 'AE', 'SG', 'JP', 'CH', 'AT', 'IR', 'TH', 'VN', 'KH', 'HK', 'TW', 'KR', 'PH', 'BD', 'SA', 'BH', 'MY', 'OM', 'KW', 'PK', 'NP', 'ID', 'MM', 'IQ', 'QA', 'BG', 'GR', 'RO', 'MX', 'ZA', 'EG', 'BR', 'AR', 'CL', 'CO', 'PE', 'EC', 'CA'],
            array_keys(CloudLocation::COUNTRIES)
        );
        foreach (CloudLocation::COUNTRIES as $iso => $labels) {
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotEmpty($labels[$locale], $iso.' '.$locale);
                $this->assertNotSame($iso, $labels[$locale], $iso.' '.$locale);
            }
            $this->assertNotEmpty($labels['flag']);
        }
        foreach (CloudLocation::CAPITALS as $iso => $labels) {
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotEmpty($labels[$locale], $iso.' '.$locale);
            }
        }
        $this->assertSame([], array_values(array_diff(
            array_keys(CloudLocation::CITIES_FA), array_keys(CloudLocation::CITIES_INTERNATIONAL)
        )));
        foreach (CloudLocation::CITIES_INTERNATIONAL as $slug => $labels) {
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotEmpty($labels[$locale], $slug.' '.$locale);
            }
        }
    }

    public function test_known_public_locations_use_native_names_without_changing_identity(): void
    {
        $de = new CloudLocation(['country' => 'DE', 'city' => 'Frankfurt', 'code' => 'de-frankfurt']);
        $this->assertSame('آلمان — فرانکفورت', $de->label('fa'));
        $this->assertSame('Germany — Frankfurt', $de->label('en'));
        $this->assertSame('Almanya — Frankfurt', $de->label('tr'));
        $this->assertSame('Германия — Франкфурт', $de->label('ru'));
        $this->assertSame('Almaniya — Frankfurt', $de->label('az'));
        $this->assertSame('Allemagne — Francfort', $de->label('fr'));
        $this->assertSame('ألمانيا — فرانكفورت', $de->label('ar'));
        $identity = $de->cityIdentity();
        foreach (self::NEW_LOCALES as $locale) {
            $de->label($locale);
            $this->assertSame('de-frankfurt', $de->code);
            $this->assertSame('Frankfurt', $de->city);
            $this->assertSame($identity, $de->cityIdentity());
        }

        $ashburn = new CloudLocation(['country' => 'US', 'city' => 'Ashburn, VA']);
        $this->assertSame('Ашберн, Виргиния', $ashburn->cityLabel('ru'));
        $this->assertSame('Ashburn (Virginie)', $ashburn->cityLabel('fr'));
        $hillsboro = new CloudLocation(['country' => 'US', 'city' => 'Hillsboro, OR']);
        $this->assertSame('Hillsboro, Oreqon', $hillsboro->cityLabel('az'));
        $this->assertSame('هيلزبورو، أوريغون', $hillsboro->cityLabel('ar'));

        $network = new CloudLocation(['country' => 'XX', 'city' => '']);
        $this->assertSame('شبكة موزّعة', $network->label('ar'));
        $this->assertSame('Paylanmış şəbəkə', $network->label('az'));
    }

    public function test_display_only_country_fallback_and_existing_manual_labels(): void
    {
        $be = new CloudLocation(['country' => 'BE', 'city' => 'Brussels']);
        $this->assertArrayNotHasKey('BE', CloudLocation::COUNTRIES);
        $this->assertSame('Belgique — Bruxelles', $be->label('fr'));
        $this->assertSame('Belçika — Brüssel', $be->label('az'));

        $countryOnly = new CloudLocation(['country' => 'DE', 'city' => '']);
        $this->assertSame('Берлин', $countryOnly->capitalLabel('ru'));
        $this->assertSame('Berlin', $countryOnly->capitalLabel('fr'));
        $this->assertSame('برلين', $countryOnly->capitalLabel('ar'));

        $manual = new CloudLocation(['country' => 'DE','city' => 'Frankfurt','label_fa' => 'برچسب سفارشی']);
        $this->assertSame('برچسب سفارشی', $manual->label('fa'));
        $unknown = new CloudLocation(['country' => 'ZZ','city' => 'Unlisted Place']);
        $this->assertSame('ZZ — Unlisted Place', $unknown->label('ar'));
        $this->assertSame('tr-istanbul', CloudLocation::canonicalCode('tr-istanbul-ii'));
    }
}
