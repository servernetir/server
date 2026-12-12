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
            <input type="hidden" name="billing_mode" value="cycle">
            <input type="hidden" name="plan" value="{{ $card['slug'] }}">
            <input type="hidden" name="location" value="{{ $card['location'] }}">
            <input type="hidden" name="community_request_key" value="{{ $requestKey }}">
            @foreach($card['prices'] as $cycle => $total)
                <input type="hidden" name="quoted_terms[{{ $cycle }}]" value="{{ $total }}">
            @endforeach
            <label>دورهٔ خرید و مبلغ کل
                <select name="cycle" required>
                    @foreach($card['prices'] as $cycle => $total)
                        <option value="{{ $cycle }}">{{ \App\Models\Service::labelFor($cycle) }} — {{ fa_num(number_format($total)) }} تومان</option>
                    @endforeach
                </select>
            </label>
            <p>حداقل دورهٔ خرید یک ماه است. @if($tax > 0)به مبلغ انتخابی {{ fa_num($tax) }}٪ مالیات اضافه می‌شود.@endif مبلغ نهایی را پیش از پرداخت در پیش‌فاکتور می‌بینید.</p>
            <button type="submit" class="pnl-btn primary">ثبت سفارش</button>
        </form>
        </div>
    </section>
@empty
    <p role="status">در حال حاضر ظرفیت قابل سفارش موجود نیست.</p>
@endforelse
@endsection
