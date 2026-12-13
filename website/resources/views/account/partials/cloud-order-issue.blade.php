{{-- Only a safe issue code enters this view; never print infrastructure errors. --}}
@once
  @push('head')
    <link rel="stylesheet" href="{{ asset_ver('assets/css/cloud-order-issue.css') }}">
  @endpush
@endonce
@php
  $issueCapacity = $orderIssue === 'capacity';
  $issueSuspended = $orderIssue === 'suspended';
  $issuePrefix = $issueSuspended ? 'cloud-order.suspended' : ($issueCapacity ? 'cloud-order.capacity' : 'cloud-order.review');
  $issueStoreUrl = lroute('account.cloud.store').($issueService->isHourly() ? '?billing_mode=hourly' : '');
@endphp
<section class="co-issue {{ ($compact ?? false) ? 'co-issue-compact' : '' }}" data-cloud-order-issue="{{ $orderIssue }}" role="status" aria-live="polite" aria-atomic="true">
  @if($issueSuspended)
    @php $renewal = \App\Services\Cloud\CloudOrderIssue::renewalInvoice($issueService); @endphp
    <div class="co-renew {{ $renewal ? 'has-invoice' : '' }}">
      <div class="co-notice">
        <div class="co-issue-icon" aria-hidden="true"><svg class="icon"><use href="#i-lock"/></svg></div>
        <h2>{{ __($issuePrefix.'.title') }}</h2>
        <p>{{ __($issuePrefix.'.body') }}</p>
        <p class="co-hint">{{ __($issuePrefix.($renewal ? '.next' : '.help')) }}</p>
      </div>
      @if($renewal)
        <div class="co-receipt" data-renewal-invoice>
          <div class="co-receipt-head">
            <span><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>{{ __($issuePrefix.'.invoice') }}</span>
            <bdi dir="ltr">{{ $renewal->number }}</bdi>
          </div>
          <div class="co-due">
            <span>{{ __($issuePrefix.'.due') }}</span>
            <strong><bdi>{{ invoice_money($renewal->due(), $renewal->currency_code) }}</bdi></strong>
          </div>
          <a class="co-action co-primary" href="{{ lroute('account.invoice', $renewal) }}" data-renewal-pay
             aria-label="{{ __($issuePrefix.'.pay').' '.$renewal->number }}">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 9h20M6 15h4"/></svg>
            <span>{{ __($issuePrefix.'.pay') }}</span>
            <svg class="icon co-arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
          </a>
        </div>
      @endif
      <a class="co-action co-help" href="{{ lroute('account.tickets') }}">
        <svg class="icon" aria-hidden="true"><use href="#i-headset"/></svg>{{ __('cloud-order.support') }}
      </a>
    </div>
  @else
    <div class="co-issue-icon" aria-hidden="true">
      <svg class="icon"><use href="#i-{{ $issueCapacity ? 'cloud' : 'lifebuoy' }}"/></svg>
    </div>
    <div class="co-issue-content">
      <span class="co-issue-eyebrow">{{ __('cloud-order.eyebrow') }}</span>
      <h2>{{ __($issuePrefix.'.title') }}</h2>
      <p>{{ __($issuePrefix.'.body') }}</p>
      <div class="co-issue-next">
        <b>{{ __('cloud-order.next') }}</b>
        <p>{{ __($issuePrefix.'.next') }}</p>
      </div>
      @if($issueService->isHourly())
        <p class="co-issue-assurance"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>{{ __('cloud-order.hourly') }}</p>
      @endif
      <div class="co-issue-actions">
        @if($issueCapacity)
          <a class="co-action co-primary" href="{{ $issueStoreUrl }}" data-cloud-choose-another>
            <svg class="icon" aria-hidden="true"><use href="#i-server"/></svg>{{ __('cloud-order.choose') }}
          </a>
        @endif
        <a class="co-action co-help" href="{{ lroute('account.tickets') }}">
          <svg class="icon" aria-hidden="true"><use href="#i-headset"/></svg>{{ __('cloud-order.support') }}
        </a>
      </div>
    </div>
  @endif
</section>
