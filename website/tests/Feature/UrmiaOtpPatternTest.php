<?php

namespace Tests\Feature;

use App\Services\Otp\OtpService;
use App\Services\Sms\SmsSender;
use App\Services\Sms\SupportsPatterns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UrmiaOtpPatternTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_sms_only_login_uses_city_pattern_once_and_verifies_only_in_its_scope(): void
    {
        $driver = \Mockery::mock(SmsSender::class.', '.SupportsPatterns::class);
        $driver->shouldNotReceive('sendOtp', 'send');
        $driver->shouldReceive('sendPattern')->once()->with('09000000000', 'urmia_city_otp',
            \Mockery::on(function ($values) use (&$code) {
                $code = $values['code'];
                return array_keys($values) === ['code'] && preg_match('/^[0-9]{6}$/D', $code);
            }))->andReturn(true);
        $otp = new OtpService($driver);
        $this->assertSame(3, OtpService::TTL_MINUTES);
        $this->assertTrue($otp->issue('sms', '09000000000', 'urmia_city_login', null, smsOnly: true)->ok);
        $this->assertFalse($otp->verify('sms', '09000000000', 'login', $code)->ok);
        $this->assertTrue($otp->verify('sms', '09000000000', 'urmia_city_login', $code)->ok);
        $this->assertFalse($otp->verify('sms', '09000000000', 'urmia_city_login', $code)->ok);
    }

    public function test_city_never_falls_back_to_generic_otp(): void
    {
        foreach ([null, false, 'plain'] as $response) {
            $driver = $response === 'plain' ? \Mockery::mock(SmsSender::class)
                : \Mockery::mock(SmsSender::class.', '.SupportsPatterns::class);
            $driver->shouldNotReceive('sendOtp', 'send');
            if ($response !== 'plain') {
                $driver->shouldReceive('sendPattern')->once()->andReturn($response);
            }
            $send = new \ReflectionMethod(OtpService::class, 'sendSms');
            $this->assertFalse($send->invoke(new OtpService($driver), '09000000000', '012345', 'urmia_city_login'));
        }
    }
}
