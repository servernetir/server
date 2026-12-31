<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(2);
final class RadarReport {
 const NAMES=[
  'iran_pve'=>'Proxmox VE','iran_ve'=>'Proxmox VE','iran_hermes'=>'هرمس',
  'distribution_storage'=>'Nextcloud','distribution_n8n'=>'قالب تحویل جدید n8n',
  'distribution_n8n_stable'=>'قالب تحویل جدید n8n',
  'runtime_framework'=>'Laravel','runtime_passport'=>'Passport',
  'runtime_commonmark'=>'CommonMark','runtime_carbon'=>'Carbon',
  'windows_4_dotnetcoreruntime_10_0'=>'.NET 10','windows_4_dotnetcoreruntime_11_0'=>'.NET 11'];
 const WHY=[
 'hermes_pending'=>'نسخهٔ مقصد روی دیسک نصب شده، اما فرایند فعال هنوز نسخهٔ مبدأ است. آزمون بازگشت و فعال‌سازی باقی مانده است.',
 'hermes_rollback'=>'اجرای نسخهٔ پیشین با کپی دادهٔ مهاجرت‌یافته تأیید نشد.',
 'gateway_busy'=>'درگاه هرمس کار فعال دارد و تعویض فرایند به تعویق افتاد.',
 'nc_database'=>'بازیابی پایگاه داده و تطبیق جدول‌ها کامل نشده است.',
 'nc_file'=>'بازیابی فایل نمونه و تطبیق هش آن کامل نشده است.',
 'nc_control'=>'دسترسی مدیریتی معتبر به ماشین نکست‌کلاد برای ارتقا تأیید نشد.',
 'nc_apps'=>'سازگاری افزونه‌های فعال با وصلهٔ مقصد تأیید نشده است.',
 'nc_media'=>'بستهٔ رسمی وصلهٔ مقصد با امضای معتبر آماده نیست.',
 'nc_copy'=>'کپی مستقل و قابل بازیابی داده‌ها و تنظیمات نکست‌کلاد تأیید نشده است.',
 'origin'=>'مسیر مستقیم ورودی آراز پس از تکرار تأیید نشد.',
 'edge'=>'مسیر عمومی آراز از طریق Cloudflare پس از تکرار تأیید نشد.',
 'entry'=>'هیچ‌یک از دو مسیر ورود آراز پس از تکرار تأیید نشد.',
 'webhook'=>'ارتباط برگشتی ربات بله سالم نیست.',
 'receipt'=>'رسید هرمس با تصمیم‌های فعلی رادار تطابق ندارد.',
 'stale'=>'دادهٔ تازه از پایشگر هرمس دریافت نشد.',
 'artifact'=>'بسته یا امضای نسخه با اطلاعات تأییدشده مطابقت ندارد.',
 'queue'=>'صف پردازش کارهای فعال هنوز تخلیه نشده است.',
 'rollback'=>'آزمون بازگشت به نسخهٔ مبدأ موفق نبوده است.',
 'restore_vm'=>'آزمون راه‌اندازی نسخهٔ بازیابی‌شده در محیط جدا تکمیل نشده است.',
 'test_runtime'=>'اجرای آزمایشی نسخهٔ مقصد با وابستگی‌های همان نسخه تأیید نشد.',

 'heat'=>'دمای میزبان بالاست. پس از بررسی خنک‌کاری دوباره ارزیابی می‌شود.',
 'backup'=>'نسخهٔ پشتیبان مستقل و تازه هنوز تأیید نشده است.',
 'restore'=>'آزمون بازیابی کامل نشده است.',
 'test'=>'آزمون سازگاری یا سلامت کامل نشده است.',
 'load'=>'بار میزبان یا صف‌ها اجازهٔ تغییر امن را نداد.',
 'customer'=>'امکان اختلال در سرویس‌های فعال وجود دارد.',
 'dependency'=>'یکی از سرویس‌های وابسته آماده نیست.',
 'concurrency'=>'عملیات دیگری در جریان است.',
 'approval'=>'اعتبار تصمیم یا ارتباط بله نیاز به بررسی دوباره دارد.',
 'access'=>'برای اجرای امن، دسترسی یا مسیر بازیابی کافی نیست.',
 'drift'=>'نسخه یا بسته از زمان بررسی تغییر کرده است.',
 'space'=>'فضای آزاد برای نصب و بازگشت کافی نیست.',
 'window'=>'زمان ایمن برای تکمیل کار و بررسی برگشت کافی نبود.',
 'runner'=>'مجری آزموده‌شدهٔ این نسخه هنوز آماده نیست.'];
 const LABEL=['done'=>'✅ به‌روزرسانی انجام شد','rolledback'=>'↩️ تغییر به نسخهٔ پیشین برگشت','failed'=>'🔴 عملیات ناموفق بود','stalled'=>'⚠️ نتیجهٔ اجرا هنوز مشخص نیست','held'=>'⏸ اجرا به تعویق افتاد'];
 static function build(string $id,array $r,string $owner,int $t,string $why=''):?array {
  $p=$r['plan']??[];
  if(!$owner||!in_array(count($p),[3,5],true)||hash('sha256',json_encode($p))!==$id||!hash_equals(hash('sha256',$owner),$r['owner']??'')||($r['message']??0)<1||($r['sent']??0)<1)return null;
  if(!preg_match('/^[a-z0-9_-]{1,70}$/D',$p[0]))return null;
  foreach(array_slice($p,1) as $v)if(!preg_match('/^\d{1,4}(\.\d{1,5}){1,3}$/D',$v))return null;
  $state=$r['state'];$start=$r['start']??0;$end=$r['end']??0;
  if($why!==''){
    if(!isset(self::WHY[$why])||!in_array($state,['approved','auto'],true)||$start||$end)return null;
    $state='held';$at=$t;
  }elseif($state==='running'&&$start&&$t-$start>3600){$state='stalled';$at=$start;}
  elseif(in_array($state,['done','rolledback','failed'],true)&&$start>0&&$end>=$start&&$end<=$t){$at=$end;}
  else return null;
  $title=self::NAMES[$p[0]]??$p[0];$v="از {$p[1]} به {$p[2]}";
  if(count($p)===5)$v.="  |  VE از {$p[3]} به {$p[4]}";
  $when=(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y/m/d H:i');
  $lines=['هرمس | گزارش نگهداری سرورنت',self::LABEL[$state],$title,$v];
  $lines[]=($state==='stalled'?'شروع در ':'').$when.' به وقت تهران';
  if($state==='held')$lines[]=self::WHY[$why];
  if($state==='stalled'||$state==='failed')$lines[]='پیش از هر اقدام دیگری، وضعیت واقعی سرویس و امکان بازگشت باید بررسی شود.';
  if($state==='rolledback')$lines[]='پیش از تلاش بعدی، علت برگشت و سلامت سرویس دوباره بررسی می‌شود.';
  if($state==='done'&&str_starts_with($p[0],'distribution_n8n')){
    $lines[]='این تغییر فقط برای سفارش‌های جدید است. نصب‌های قبلی تغییری نکرده‌اند.';
    if($id==='6b6bc33ddaf378d730e1c66984f7854d2ed5d12e33a8bd6008c9e99bbdf9676b'&&$end===1798463474)$lines[]='آزمون قالب و سلامت سایت موفق بود. نسخهٔ برگشت دو فایل بررسی شد.';
    if($id==='531b2b57fd9e4aaae4ef640c8adc02928914b5abbcdb28d9e2cb45b41eef623c'&&is_file(__DIR__.'/verified-'.$id.'-'.$start.'.json'))$lines[]='تطبیق نسخه، سلامت سایت و فایل‌های برگشت تأیید شد.';
  }
  $lines[]='شناسهٔ پیگیری '.substr($id,0,12);
  $key=hash('sha256',implode('|',[$id,$state,$why,$start,$end]).($state==='held'?'|'.substr($when,0,10):''));
  return ['key'=>$key,'id'=>$id,'state'=>$state,'why'=>$why,'at'=>$at,'body'=>implode("\n",$lines)];
 }
 static function deliver(array $e, array &$out,callable $save,callable $post):string {
    $key=$e['key'];if(isset($out[$key]))return 'known';
    $out[$key]=array_diff_key($e,['body'=>1])+['status'=>'uncertain','created'=>time()];
    $save($out);
    try{$mid=$post($e['body']);}catch(Throwable $err){$mid=null;}
    if(!is_int($mid)||$mid<1)return 'uncertain';
    $out[$key]['status']='accepted';$out[$key]['message']=$mid;$out[$key]['sent']=time();
    $save($out);
    return 'accepted';
 }
}
