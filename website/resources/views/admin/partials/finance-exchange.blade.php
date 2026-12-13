<details class="fc fc-panel fc-exchange" data-invalid="{{ __('finance_center.invalid_fx') }}" data-done="{{ __('finance_center.copied') }}">
    <summary>{{ __('finance_center.calculator') }}</summary>
    <p>{{ __('finance_center.fx_help') }}</p>
    <div class="fc-columns">
        <label>{{ __('finance.original_currency') }}
            <select class="ad-input" data-fx="currency">@foreach(['EUR','USD','TRY','GBP','USDT'] as $currency)<option>{{ $currency }}</option>@endforeach</select>
        </label>
        <label>{{ __('finance.original_amount') }}<input class="ad-input" dir="ltr" data-fx="amount" maxlength="24" inputmode="decimal"></label>
        <label>{{ __('finance_center.rate') }}<input class="ad-input" dir="ltr" data-fx="rate" maxlength="24" inputmode="numeric"></label>
        <label>{{ __('finance_center.rate_source') }}<input class="ad-input" data-fx="basis" maxlength="150"></label>
    </div>
    <output aria-live="polite"></output>
    <button type="button" class="ad-btn" disabled>{{ __('finance_center.fill') }}</button>
    <p>{{ __('finance_center.funding_note') }}</p>
</details>
<script src="{{ asset_ver('assets/js/finance-center.js') }}" defer></script>
