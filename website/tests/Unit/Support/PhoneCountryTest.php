<?php

namespace Tests\Unit\Support;

use App\Support\PhoneCountry;
use PHPUnit\Framework\TestCase;

class PhoneCountryTest extends TestCase
{
    public function test_iranian_national_and_e164_numbers_resolve_to_iran(): void
    {
        $this->assertSame('ir', PhoneCountry::detect('09121234567')['iso']);
        $this->assertSame('ir', PhoneCountry::detect('+989121234567')['iso']);
        $this->assertSame('ir', PhoneCountry::detect('۰۰۹۸۹۱۲۱۲۳۴۵۶۷')['iso']);
    }

    public function test_unique_foreign_dial_codes_resolve_and_ambiguous_codes_are_not_guessed(): void
    {
        $this->assertSame('tr', PhoneCountry::detect('+905551234567')['iso']);
        $this->assertSame('de', PhoneCountry::detect('+4915112345678')['iso']);
        $this->assertNull(PhoneCountry::detect('+14165551234'));
        $this->assertNull(PhoneCountry::detect('+79161234567'));
    }

    public function test_unrecognized_or_non_international_numbers_are_not_guessed(): void
    {
        $this->assertNull(PhoneCountry::detect('123456'));
        $this->assertNull(PhoneCountry::detect(null));
    }
}
