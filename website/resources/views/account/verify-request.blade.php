@extends('panel.layout')
@section('title','ServerNet Verify')
@push('panel-head')
<style>
.vr-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:20px}
.vr-form label{display:grid;gap:8px;font-size:.94rem;min-width:0}
.vr-form :is(input,textarea,select){color:var(--text);background:var(--surface-2);border:1px solid var(--line);border-radius:12px;padding:12px;font:inherit;width:100%;min-width:0}
.vr-form :is(input,textarea,select):focus{outline:2px solid var(--info)}
.vr-form [aria-invalid=true]{border-color:var(--danger)}
.vr-wide{grid-column:1/-1}
.vr-form .pnl-acts{flex-wrap:wrap}
</style>
@endpush
@section('panel')
<section class="pnl-sec" lang="{{ $vl }}" dir="{{ $vl==='ar'?'rtl':'ltr' }}">
 <div class="pnl-sec-h"><h1>ServerNet Verify</h1></div>
 <div class="pnl-sec-b">
  <p>{{ $vc['review'] }} {{ $vc['privacy'] }}</p>
  @if($errors->any())<p role="alert">{{ $vc['invalid'] }}</p>@endif
  <form method="post" class="vr-form" action="{{ lroute('account.ticket.store') }}">
   @csrf
   <input type="hidden" name="verify" value="{{ $vl }}">
   @foreach(['brand'=>100,'website'=>200,'countries'=>180,'volume'=>10] as $field=>$limit)
     <label>{{ $vc[$field] }}
      <input required name="{{ $field }}" aria-invalid="{{ $errors->has($field)?'true':'false' }}" maxlength="{{ $limit }}"
       type="{{ ['website'=>'url','volume'=>'number'][$field] ?? 'text' }}"
       @if($field==='volume') min="1" max="1000000000" @endif
       @if($field==='website') dir="ltr" placeholder="https://example.com" @endif
       value="{{ is_scalar(old($field)) ? old($field) : '' }}">
     </label>
   @endforeach
   <label>{{ $vc['channel'] }}
    <select required name="channel" aria-invalid="{{ $errors->has('channel')?'true':'false' }}">
     @foreach(['SMS'=>'SMS','WhatsApp'=>'WhatsApp','Both'=>$vc['both']] as $value=>$label)
       <option value="{{ $value }}" @selected(old('channel')===$value)>{{ $label }}</option>
     @endforeach
    </select>
   </label>
   <label class="vr-wide">{{ $vc['consent'] }}
    <textarea required name="consent" minlength="10" maxlength="1000" rows="4" aria-invalid="{{ $errors->has('consent')?'true':'false' }}">{{ is_string(old('consent')) ? old('consent') : '' }}</textarea>
   </label>
   <div class="vr-wide pnl-acts"><button type="submit" class="pnl-btn primary">{{ $vc['submit'] }}</button>
    <a class="pnl-btn" href="{{ lroute('account.tickets') }}">{{ $vc['back'] }}</a></div>
  </form>
 </div>
</section>
@endsection
