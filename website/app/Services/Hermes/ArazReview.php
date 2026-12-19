<?php
namespace App\Services\Hermes;

final class ArazReview
{
    /** A passing draft still requires an agent to check facts before sending. */
    public static function check(array $r):string
    {
        $s=trim($r['text']??'');
        if(($r['finish']??'')!=='stop'||mb_strlen($s)<20||mb_strlen($s)>1100||substr_count($s,"\n")>8)return 'format';
        if(ArazReply::language($s)!==$r['language'])return 'language';
        $s=str_replace(['‌','ي','ك'],[' ','ی','ک'],$s);
        if(preg_match('~https?:|@|[۰-۹٠-٩0-9]{5,}|<[^>]+>|\[redacted\]|[{}]|\x60{3}|(?:\d+\.){3}\d+|دیجی ?کالا|deepinfra|openrouter|hetzner|saladcloud~iu',$s))return 'disclosure';
        if(preg_match('~(?:آدرس|نشانی) (?:ایمیل|پست الکترونیکی|آی پی|IP)|(?:نام کاربری|ایمیل|آی پی).{0,55}(?:اعلام|ارسال کنید|بفرستید|ارائه دهید)|email address|(?:provide|share|send).{0,50}(?:your email|ip address|username|account details)|شناسه|کد (?:تایید|تأیید|پیگیری)|شماره (?:سفارش|حساب|تماس|موبایل|تلفن|کارت|فاکتور|تراکنش|سرویس)|آدرس کیف|رمز|گذرواژه|توکن|کلید خصوصی|کد ملی|password|phone number|(?:order|account|service|invoice|transaction) (?:number|id)\b|private key|api key|verification code|wallet address~iu',$s))return 'sensitive';
        if(preg_match('~در مرحله (?:تطبیق|پردازش|بررسی)|درخواست.{0,32}در جریان است|تأخیر.{0,25}پذیرفتیم|is (?:currently )?(?:being processed|under review|being reviewed)|will follow up|خواهیم کرد|خواهد شد|وعده می|فعال سازی مجدد سرور معلق|we[\x27’]ll|we shall|ثبت (?:شد|نشد|نکرد)|ثبت نگردید|در صف|ارسال شد|در دست پیگیری|سابقه ای از|در سیستم وجود ندارد|based on our records|no records|has been registered|برطرف شد|انجام شد|فعال کردیم|در حال (?:بررسی|انجام|پردازش|پیگیری)|ارجاع (?:شد|دادیم)|بررسی (?:شد|کردیم|می کنیم|خواهیم)|پیگیری می کنیم|واریز می شود|تضمین می|در اسرع وقت|تا \d+ ساعت|(?:ریال|تومان|دلار)|we (?:have |are |will |checked|confirmed)|has been (?:resolved|fixed|escalated)|guaranteed|within \d+ hours~iu',$s))return 'claim';
        if(preg_match('~\p{Han}~u',$s))return 'language';
        if(preg_match('~(?:is|was) (?:not|never) (?:caused by|related to|due to)|(?:our team|support) will|will (?:proceed|reinstall)|within (?:a few |several )?minutes|(?:ظرف|تا|طی) (?:چند )?(?:دقایق|دقیقه|ساعت)|نصب (?:هستند|است|شده)|(?:ارتباطی|ربطی).{0,55}ندارد|به دلیل .{0,55}نیست~iu',$s))return 'claim';
        return 'pass';
    }
}
