@extends('panel.layout')
@section('title', $copy['title'])
@section('panel')
@php
  $directory = \App\Support\LicenseDirectory::ITEMS;
  $guides = trans('license-guide', [], $lang);
  $label = fn ($key) => ($directory[$key][1] === 'bundle' ? $guides['pack'].' · ' : '').$directory[$key][0];
@endphp
<section class="pnl-head" lang="{{ $lang }}" dir="{{ in_array($lang,['fa','ar'])?'rtl':'ltr' }}" style="display:block;line-height:1.9;max-width:860px;margin:auto">
  <h1>{{ $copy['title'] }}</h1>
  <p>{{ $copy['renewal'] }}</p>
  @if(session('license_unavailable') || ($token && !$quote))<p role="alert">{{ $copy['error'] }}</p>@endif
  @if($quote)
    <form method="post" action="{{ route($prefix.'account.licenses.order') }}" style="padding:1.2rem;border:1px solid #8794ab66;border-radius:18px">
      @csrf
      <input type="hidden" name="panel_lang" value="{{ $lang }}">
      <input type="hidden" name="nonce" value="{{ $nonce }}">
      <h2><bdi>{{ $label($quote['sku']) }}</bdi> · {{ $guides[$quote['months'] === 1 ? 'one':'three'] }}</h2>
      <p>IPv4 · <bdi>{{ $quote['ip'] }}</bdi></p>
      <strong>{{ $copy['total'] }} · <bdi>{{ \App\Services\Billing\RcCatalog::display($quote) }}</bdi></strong>
      <p>{{ $guides['notice'] }}</p>
      <p><strong>{{ $copy['manual'] }}</strong> {{ $copy['rate'] }}</p>
      <label><input type="checkbox" required value="1" name="confirm"> {{ $copy['consent'] }}</label>
      <p><button type="submit" style="background:#03645b;color:white;padding:.7rem 1rem;border:0;border-radius:.75rem">{{ $copy['confirm'] }}</button></p>
    </form>
  @endif
  <a href="https://servernet.cloud{{ $lang==='fa'?'':'/'.$lang }}/services/licenses#builder">{{ $copy['new'] }}</a>
  @foreach($licenses as $license)
    @php
      $job = \App\Services\Billing\RcOrders::job($license);
      $state = $job['state'] ?? 'review';
    @endphp
    @continue(!isset($job['sku'],$job['invoice']))
    <article style="border-block-start:1px solid #8794ab66;padding-block:1.25rem">
      <h2><bdi>{{ $label($job['sku']) }}</bdi> · {{ $guides[$job['months'] === 1 ? 'one':'three'] }}</h2>
      <bdi>{{ $job['ip'] }}</bdi> · {{ $copy[$state] ?? $copy['review'] }}
      @if($license->next_due_at)<p>{{ $copy['expires'] }} · <bdi>{{ $license->next_due_at->format('Y-m-d') }}</bdi></p>@endif
      <a href="{{ route($prefix.'account.invoice',['invoice'=>$job['invoice'],'panel_lang'=>$lang]) }}">{{ $copy['invoice'] }} #{{ $job['invoice'] }}</a>
      @if($state === 'active' && $license->next_due_at?->lte(now()->addDays(7)))
        <form action="{{ route($prefix.'account.licenses.renew',$license) }}" method="post">
          @csrf
          <input type="hidden" name="panel_lang" value="{{ $lang }}">
          <button type="submit">{{ $copy['renew'] }}</button>
        </form>
      @endif
    </article>
  @endforeach
  {{ $licenses->links() }}
</section>
@endsection
