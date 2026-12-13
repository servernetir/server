<?php
// Offline preview only. Generate outside the public directory.
if (PHP_SAPI !== 'cli') exit(1);
$catalog = json_decode(file_get_contents(__DIR__.'/copy.json'),true,512,JSON_THROW_ON_ERROR);
$e = static fn($v)=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
foreach (['sms-otp'=>1,'whatsapp-authentication'=>5] as $slug=>$i) {
    $base = static fn($l)=>'https://servernet.cloud'.($l==='fa'?'':'/'.$l);
    $url = static fn($l)=>$base($l).'/messaging/'.$slug;
    foreach ($catalog as $lang=>$c) {
        $schema = ['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$c[$i],'description'=>$c[$i+1],
            'url'=>$url($lang),'inLanguage'=>$lang,'publisher'=>['@type'=>'Organization','name'=>'ServerNet']];
        ob_start(); ?>
<!doctype html>
<html lang="<?= $lang ?>" dir="<?= in_array($lang,['fa','ar'])?'rtl':'ltr' ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $e($c[$i]) ?> | ServerNet</title>
<meta name="description" content="<?= $e($c[$i+1]) ?>">
<link rel="canonical" href="<?= $url($lang) ?>">
<?php foreach(array_keys($catalog) as $locale): ?>
<link rel="alternate" hreflang="<?= $locale ?>" href="<?= $url($locale) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= $url('fa') ?>">
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) ?></script>
<style>
*{box-sizing:border-box}body{margin:0;color:#e8f1ff;background:radial-gradient(ellipse at 85% 0,#123648,transparent 58%),#0a111f;font:1rem/1.9 system-ui,sans-serif;min-height:100vh}
main{width:min(90%,880px);margin:auto;padding:6vh 0}header{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;color:#62e8dd}
h1{font-size:clamp(2rem,4vw,3.8rem);line-height:1.45;margin:8vh 0 16px}p{color:#c1d1e4;font-size:1.1rem}
article{border:1px solid #ffffff24;background:#ffffff06;padding:clamp(18px,4vw,36px);border-radius:20px;margin-block:36px}
h2{font-size:1.24rem;margin:0}a{color:#052228;background:#65edde;display:inline-block;text-decoration:none;padding:10px 20px;border-radius:12px;font-weight:650}
</style></head>
<body><main><header><b dir="ltr">ServerNet / Messaging</b><span><?= $e($c[0]) ?></span></header>
<h1><?= $e($c[$i]) ?></h1><p><?= $e($c[$i+1]) ?></p>
<article><h2><?= $e($c[$i+2]) ?></h2><p><?= $e($c[$i+3]) ?></p></article>
<a href="<?= $base($lang) ?>/contact"><?= $e($c[9]) ?></a>
</main></body></html>
<?php
        $html = ob_get_clean();
        $dest = __DIR__.'/preview/'.$lang;
        if(!is_dir($dest)) mkdir($dest,0700,true);
        if(file_put_contents("$dest/$slug.html",$html)===false) throw new RuntimeException('preview write failed');
    }
}
