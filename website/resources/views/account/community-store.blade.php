@extends('panel.layout')
@section('title', 'خرید گفت‌وگوی سرورنت')

@section('panel')
<div class="pnl-head"><div>
    <h1 class="dash-h">خرید گفت‌وگوی سرورنت</h1>
    <p>پس از فعال‌سازی، نشانی سرور و دسترسی مدیر را از بخش سرویس‌های خود دریافت می‌کنید.</p>
</div></div>
@if($errors->any())
    <div class="pnl-sec"><div class="pnl-sec-b" role="alert">
        @foreach($errors->all() as $error)<p>{{ \App\Support\PanelText::text($error) }}</p>@endforeach
    </div></div>
@endif
@php
    $selectedPlan = request()->query('plan');
    $orderedCards = collect($cards)->sortBy(fn ($card) => $card['slug'] === $selectedPlan ? 0 : 1);
@endphp
@forelse($orderedCards as $card)
    <section class="pnl-sec" id="community-plan-{{ $card['slug'] }}" style="scroll-margin-top:calc(var(--header-h, 112px) + 24px)">
        <div class="pnl-sec-h">
            <h2>{{ $card['name'] }}</h2>
            @if($card['slug'] === $selectedPlan)<span>پلن انتخاب‌شدهٔ شما</span>@endif
        </div>
        <div class="pnl-sec-b">
        <p>ایران · {{ fa_num($card['cpu']) }} هسته · حافظه <bdi>{{ $card['ram'] }}</bdi> · دیسک <bdi>{{ $card['disk'] }}</bdi></p>
        <form method="post" action="{{ lroute('account.cloud.store.place') }}">
            @csrf
            <input type="hidden" name="application" value="community">
            <input type="hidden" name="image" value="community">
            <input type="hidden" name="cycle" value="monthly">
            <input type="hidden" name="plan" value="{{ $card['slug'] }}">
            <input type="hidden" name="location" value="{{ $card['location'] }}">
            <input type="hidden" name="community_request_key" value="{{ $requestKey }}">
            <input type="hidden" name="quoted_hourly_irt" value="{{ $card['hourly'] }}">
            <input type="hidden" name="quoted_monthly_irt" value="{{ $card['monthly'] }}">
            <label>دورهٔ پرداخت
                <select name="billing_mode">
                    <option value="cycle">ماهانه {{ fa_num(number_format($card['monthly'])) }} تومان@if($tax > 0) + {{ fa_num($tax) }}٪ مالیات@endif</option>
                    @if($card['hourly'] > 0)<option value="hourly">ساعتی {{ fa_num(number_format($card['hourly'])) }} تومان از کیف پول</option>@endif
                </select>
            </label>
            <p>برای شروع ساعتی فقط اعتبار یک ساعت لازم است. مبلغ موردنیاز می‌تواند با سرویس‌های ساعتی فعال یا ذخیرهٔ نگهداری بیشتر شود.</p>
            <button type="submit" class="pnl-btn primary">ثبت سفارش</button>
        </form>
        </div>
    </section>
@empty
    <p role="status">در حال حاضر ظرفیت قابل سفارش موجود نیست.</p>
@endforelse
@endsection
