@php
    $financeTabs = [
       'finance' => 'home', 'accounting' => 'accounts', 'transactions' => 'payments',
       'bank-reconciliation' => 'bank', 'snapppay' => 'snapp', 'bank_transfers' => 'receipts',
       'wallet-refunds' => 'refunds', 'reports' => 'reports',
    ];
    $financeDated = ['finance', 'accounting', 'transactions', 'bank-reconciliation', 'wallet-refunds'];
    $financeDates = request()->routeIs('admin.finance', 'admin.accounting', 'admin.transactions', 'admin.bank-reconciliation', 'admin.wallet-refunds')
        ? array_filter(request()->only('from','to','range','quarter','fiscal_year'), fn ($v) => is_scalar($v) && (string)$v !== '')
        : [];
@endphp
<link rel="stylesheet" href="{{ asset_ver('assets/css/finance-center.css') }}">
<nav class="fc-nav" aria-label="{{ __('finance_center.home') }}">
    @foreach($financeTabs as $target => $label)
        @if(\Illuminate\Support\Facades\Route::has('admin.'.$target))
        <a href="{{ route('admin.'.$target, in_array($target, $financeDated, true) ? $financeDates : []) }}"
           @if(request()->routeIs('admin.'.$target)) aria-current="page" @endif>{{ __('finance_center.'.$label) }}</a>
        @endif
    @endforeach
</nav>
