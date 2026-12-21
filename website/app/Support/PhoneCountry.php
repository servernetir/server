<?php

namespace App\Support;

/** Conservative country inference from E.164 or Iranian national numbers. */
final class PhoneCountry
{
    private const MAP = [
        '994'=>['az','آذربایجان'],'971'=>['ae','امارات'],'966'=>['sa','عربستان'],'964'=>['iq','عراق'],
        '968'=>['om','عمان'],'974'=>['qa','قطر'],'973'=>['bh','بحرین'],'965'=>['kw','کویت'],
        '98'=>['ir','ایران'],'90'=>['tr','ترکیه'],'44'=>['gb','بریتانیا'],'49'=>['de','آلمان'],
        '33'=>['fr','فرانسه'],'39'=>['it','ایتالیا'],'34'=>['es','اسپانیا'],'31'=>['nl','هلند'],
        '41'=>['ch','سوئیس'],'43'=>['at','اتریش'],'32'=>['be','بلژیک'],'46'=>['se','سوئد'],
        '47'=>['no','نروژ'],'45'=>['dk','دانمارک'],'48'=>['pl','لهستان'],'351'=>['pt','پرتغال'],
        '359'=>['bg','بلغارستان'],'372'=>['ee','استونی'],'371'=>['lv','لتونی'],'370'=>['lt','لیتوانی'],
        '420'=>['cz','چک'],'381'=>['rs','صربستان'],'380'=>['ua','اوکراین'],'93'=>['af','افغانستان'],
        '92'=>['pk','پاکستان'],'91'=>['in','هند'],'86'=>['cn','چین'],'81'=>['jp','ژاپن'],
        '82'=>['kr','کره جنوبی'],'61'=>['au','استرالیا'],'55'=>['br','برزیل'],'20'=>['eg','مصر'],
        '65'=>['sg','سنگاپور'],'60'=>['my','مالزی'],'63'=>['ph','فیلیپین'],'62'=>['id','اندونزی'],
        '84'=>['vn','ویتنام'],'64'=>['nz','نیوزیلند'],'886'=>['tw','تایوان'],'852'=>['hk','هنگ‌کنگ'],
    ];

    public static function detect(?string $value): ?array
    {
        if (! $value) return null;
        $value = strtr(trim($value), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
        $intl = str_starts_with($value, '+') || str_starts_with($value, '00');
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
        if (! $intl) {
            if (preg_match('/^09\d{9}$/', $digits)) $digits = '98'.substr($digits, 1);
            elseif (preg_match('/^9\d{9}$/', $digits)) $digits = '98'.$digits;
            else return null;
        }
        if (strlen($digits) < 7 || strlen($digits) > 15) return null;
        foreach (array_keys(self::MAP) as $prefix) {
            if (str_starts_with($digits, $prefix)) return ['iso'=>self::MAP[$prefix][0], 'name'=>self::MAP[$prefix][1], 'dial'=>'+'.$prefix];
        }
        return null;
    }

    public static function label(string $iso): string
    {
        foreach (self::MAP as [$code, $name]) if ($code === $iso) return $name;
        return strtoupper($iso);
    }
}
