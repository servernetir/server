<?php
namespace Tests\Unit;

use App\Services\Hermes\{ArazReply,ArazReview};
use PHPUnit\Framework\TestCase;

final class ArazReviewTest extends TestCase
{
    public function test_customer_language_and_unsafe_output():void
    {
        foreach([
            ['English','لطفاً وضعیت سرویس را در پنل بررسی کنید.','language'],
            ['Persian','لطفاً شماره تماس خود را برای پشتیبانی بفرستید.','sensitive'],
            ['Persian','لطفاً آدرس ایمیل خروجی را اعلام فرمایید.','sensitive'],
            ['Persian','نتیجه حتماً اطلاع‌رسانی خواهد شد.','claim'],
            ['English','Please send your invoice number.','sensitive'],
            ['Persian','درخواست شما در صف بررسی قرار گرفت.','claim'],
            ['Persian','مشکل شما برطرف شد. دوباره تلاش کنید.','claim'],
            ['English','We have fixed the server and activated your service.','claim'],
            ['English','Reserved credit may reduce your available balance.','pass'],
            ['Persian','موجودی قابل استفاده ممکن است از موجودی کل کمتر باشد.','pass'],
        ] as [$language,$text,$expected]){
            self::assertSame($expected,ArazReview::check(compact('language','text')+['finish'=>'stop']));
        }
        self::assertSame('format',ArazReview::check(['finish'=>'length']));
        self::assertSame('English',ArazReply::language('Please check my VPS.'));
        self::assertSame('Turkish',ArazReply::language('Merhaba, sunucu çalışmıyor.'));
    }
}
