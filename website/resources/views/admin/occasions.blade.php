@extends('admin.layout')
@section('title','مناسبت‌ها')
@section('nav_occasions','active')
@section('content')
<style>
.oc{max-width:1100px;margin:auto}.oc article{border:1px solid #879bb540;border-radius:18px;padding:18px;background:linear-gradient(125deg,#14b8a610,#6084f709)}.oc section{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:14px;margin:18px 0}.oc label{display:inline-flex;align-items:center;gap:6px;margin:8px;flex-wrap:wrap}.oc input{accent-color:#0e998c}.oc input[type=date]{background:#8193a716;border:1px solid #8193a750;color:inherit;padding:8px;border-radius:9px}.oc button{background:#08786e;color:white;border:0;padding:12px 24px;border-radius:12px;font:inherit;cursor:pointer}.oc small{display:block;opacity:.8;margin:8px}
</style>
<form method="post" class="oc">
@csrf
<h1>مناسبت‌ها</h1>
<p>تاریخ‌ها میلادی و به وقت تهران هستند. نمایش تا پایان روز آخر ادامه دارد. برای خاموش کردن هر مناسبت، تیک محل‌های نمایش آن را بردارید.</p>
@if(session('occasion_saved'))<p role="status">تنظیمات ذخیره شد.</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<p>هم‌زمانی مجاز است. در هر بخش فقط یک پیام نمایش داده می‌شود. اولویت به‌ترتیب با تولد، سالگرد عضویت، یلدا، نوروز، سال نو و کریسمس است. پس از پایان هر مناسبت، پیام بعدی در بازدید بعدی نمایش داده می‌شود.</p>
<section>
@foreach($settings['events'] as $k=>$e)
@php($row=\App\Support\Occasions::EVENTS[$k])
<article>
<strong>{{ $row[0] }} {{ $row[1] }}</strong>
<small dir="ltr">{{ $row[2] }}</small>
@if(isset($e['start']))
@foreach(['start'=>'شروع','end'=>'پایان'] as $field=>$label)
<label>{{ $label }}<input type="date" dir="ltr" required name="{{ $k }}[{{ $field }}]" value="{{ old($k.'.'.$field,$e[$field]) }}"></label>
@endforeach
<br>
<input type="hidden" name="{{ $k }}[site]" value="0">
<label><input type="checkbox" name="{{ $k }}[site]" value="1" @checked(old($k.'.site',$e['site']))> سایت عمومی</label>
@else
<small>فقط روز {{ $k==='birthday'?'تولد':'سالگرد ثبت‌نام' }} بر اساس تاریخ میلادی، با اولویت نسبت به مناسبت عمومی</small>
@endif
<input type="hidden" name="{{ $k }}[dashboard]" value="0">
<label><input type="checkbox" name="{{ $k }}[dashboard]" value="1" @checked(old($k.'.dashboard',$e['dashboard']))> داشبورد مشتری</label>
</article>
@endforeach
</section>
<input type="hidden" name="mouse" value="0">
<label><input type="checkbox" name="mouse" value="1" @checked(old('mouse',$settings['mouse']))> نشانگر مناسبتی و افکت کلیک</label>
<small>کریسمس و سال نو با نشانگر درخت روی رایانه و پاشش رنگی متعادل هنگام کلیک یا لمس نمایش داده می‌شوند. سایر مناسبت‌ها نشانگر ستاره‌دار دارند.</small>
<button>ذخیره تنظیمات</button>
</form>
@endsection
