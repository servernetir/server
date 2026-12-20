<?php
namespace App\Support;

use Illuminate\Http\Request;
use Carbon\CarbonImmutable as Clock;

final class Occasions
{
    const TZ = 'Asia/Tehran';
    const EVENTS = [
        'birthday'=>['🎂','تولدت مبارک!','Happy birthday!','İyi ki doğdun!','Ad günün mübarək!','С днём рождения!','Joyeux anniversaire !','عيد ميلاد سعيد!'],
        'joined'=>['🎈','سالگرد همراهی‌ات با سرورنت مبارک!','Happy ServerNet anniversary!','ServerNet yıl dönümün kutlu olsun!','ServerNet ildönümün mübarək!','С годовщиной в ServerNet!','Joyeux anniversaire chez ServerNet !','ذكرى سعيدة مع ServerNet!'],
        'christmas'=>['🎅','کریسمس و سال نو ۲۰۲۷ مبارک!','Merry Christmas & Happy 2027!','Mutlu Noeller ve mutlu yıllar!','Milad bayramınız mübarək!','С Рождеством и Новым 2027 годом!','Joyeux Noël et bonne année 2027 !','ميلاد مجيد وعام 2027 سعيد!'],
        'newyear'=>['✨','سال نو میلادی ۲۰۲۷ مبارک!','Happy New Year 2027!','Mutlu yıllar 2027!','Yeni iliniz mübarək! 2027','С Новым 2027 годом!','Bonne année 2027 !','عام 2027 سعيد!'],
        'nowruz'=>['🌱','نوروزتان پیروز!','Happy Nowruz!','Nevruz kutlu olsun!','Novruz bayramınız mübarək!','С Наврузом!','Joyeux Norouz !','نوروز سعيد!'],
        'yalda'=>['🍉','یلداتان مبارک!','Happy Yalda!','Yelda geceniz kutlu olsun!','Yelda gecəniz mübarək!','С праздником Ялда!','Joyeuse nuit de Yalda !','ليلة يلدا سعيدة!']
    ];
    public static function path(){ return storage_path('app/sn-occasions.json'); }
    public static function settings(){
        if(is_file(self::path())) return json_decode(file_get_contents(self::path()),true,512,JSON_THROW_ON_ERROR);
        return ['mouse'=>true,'events'=>[
            'birthday'=>['dashboard'=>false],'joined'=>['dashboard'=>false],
            'christmas'=>['start'=>'2026-12-20','end'=>'2026-12-25','site'=>true,'dashboard'=>true],
            'newyear'=>['start'=>'2026-12-26','end'=>'2027-01-07','site'=>true,'dashboard'=>true],
            'nowruz'=>['start'=>'2027-03-21','end'=>'2027-03-24','site'=>false,'dashboard'=>false],
            'yalda'=>['start'=>'2026-12-21','end'=>'2026-12-21','site'=>false,'dashboard'=>false],
        ]];
    }
    public static function active($lang,$customer=null,$at=null){
        try {
            $s=self::settings();
            $now=$at??Clock::now(self::TZ);
            $day=$now->toDateString();
            foreach($s['events'] as $key=>$event){
                if(empty($event[$customer?'dashboard':'site'])) continue;
                if(isset($event['start'])){
                    if($day<$event['start']||$day>$event['end']) continue;
                    $end=Clock::parse($event['end'],self::TZ)->addDay();
                }else{
                    if(!$customer)continue;
                    $date=$key==='birthday'?$customer->profiles()->where('is_default',true)->where('status','verified')->where('type','!=','company')->first()?->birth_date:$customer->created_at?->copy()->timezone(self::TZ);
                    if(!$date||$date->year>=$now->year||$date->format('md')!==$now->format('md'))continue;
                    $end=$now->startOfDay()->addDay();
                }
                $row=self::EVENTS[$key];
                return ['icon'=>$row[0],'text'=>$row[['fa'=>1,'en'=>2,'tr'=>3,'az'=>4,'ru'=>5,'fr'=>6,'ar'=>7][substr($lang,0,2)]??2],
                    'end'=>$end->timestamp,'mouse'=>$s['mouse']];
            }
        } catch(\Throwable $e){report($e);}
        return null;
    }
    public function edit(){return view('admin.occasions',['settings'=>self::settings()]);}
    public function save(Request $r){
        $s=self::settings();
        $s['mouse']=$r->boolean('mouse');
        foreach($s['events'] as $key=>&$e){
            $e['dashboard']=$r->boolean("$key.dashboard");
            if(!isset($e['start']))continue;
            $e['site']=$r->boolean("$key.site");
            $r->validate(["$key.start"=>'required|date_format:Y-m-d',"$key.end"=>"required|date_format:Y-m-d|after_or_equal:$key.start"]);
            foreach(['start','end'] as $field)$e[$field]=$r->input("$key.$field");
        }
        unset($e);
        foreach($s['events'] as $a=>$x)foreach($s['events'] as $b=>$y){
            if($a>=$b||!isset($x['start'],$y['start']))continue;
            if((($x['site']&&$y['site'])||($x['dashboard']&&$y['dashboard']))&&$x['start']<=$y['end']&&$y['start']<=$x['end'])
                return back()->withInput()->withErrors(['dates'=>'بازهٔ دو مناسبت در یک محل نمایش هم‌پوشانی دارد.']);
        }
        \Illuminate\Support\Facades\File::replace(self::path(),json_encode($s,JSON_THROW_ON_ERROR),0600);
        \App\Http\Middleware\PageCache::purge();
        return back()->with('occasion_saved',true);
    }
}
