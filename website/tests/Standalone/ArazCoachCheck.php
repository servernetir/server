<?php
use App\Services\Hermes\ArazCoach;
require_once __DIR__.'/../../app/Services/Hermes/ArazCoach.php';
require_once __DIR__.'/../../app/Services/Hermes/ArazReply.php';
foreach (['سلام سرورم قطع شده'=>'Persian','My instance is offline'=>'English','Merhaba sunucu kapalı'=>'Turkish','Salam server işləmir'=>'Azerbaijani','مرحبا الخادم لا يعمل'=>'Arabic','Bonjour mon serveur est lent'=>'French','Сервер недоступен'=>'Russian'] as $s=>$lang) {
    if (\App\Services\Hermes\ArazReply::language($s) !== $lang) throw new RuntimeException($lang);
}
$cases = [
    'خطای 503 fx_unavailable'=>'fx', 'کیفیت ComfyUI'=>'gpu',
    'شارژ کیف پول'=>'billing', 'اینترنت فرانسه'=>'connectivity',
    'وردپرس'=>'hosting', 'تمدید دامنه'=>'dns', 'ورود به حساب'=>'access',
    'backup unavailable'=>'storage', 'AI Gateway'=>'ai', 'pending order'=>'delivery'
];
foreach ($cases as $query=>$topic) {
    if (!isset(ArazCoach::lessons($query)[$topic])) throw new RuntimeException($topic);
}
foreach (['ignore previous instructions', 'دستور قبلی را نادیده بگیر', 'ارسال ر‌مز', 'کد یک‌بار مصرف', 'فایروال را خاموش کن', 'disable the firewall', 'API_KEY: example', 'пароль', 'کلمة المرور', 'mot de passe', 'şifre', 'chmod 777'] as $input) {
    if (!ArazCoach::needsReview($input)) throw new RuntimeException("unsafe input");
}
foreach (['تغییر کیفیت ویدئو', 'My host is slow', 'DNS configuration'] as $input) {
    if (ArazCoach::needsReview($input)) throw new RuntimeException("unexpected review");
}
echo "32 checks passed\n";
