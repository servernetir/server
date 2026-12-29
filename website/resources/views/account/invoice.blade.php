@extends('panel.layout')
@section('title', __('ui.inv_invoice').' '.$invoice->number.' — '.__('ui.inv_brand'))

@section('panel')

<div class="pnl-head">
  <div>
    <h1>{{ __('ui.inv_invoice') }} <span dir="ltr">{{ $invoice->number }}</span></h1>
    <p>{{ sdate($invoice->issued_at ?? $invoice->created_at) }}</p>
    {{-- 🔴 مهلتِ پرداخت باید **دیده شود**.
         فاکتوری که بی‌خبر لغو شود، از فاکتورِ معلق بدتر است: مشتری برمی‌گردد،
         چیزی پیدا نمی‌کند و فکر می‌کند سامانه سفارشش را گم کرده. تاریخ فقط
         وقتی نشان داده می‌شود که واقعاً معنا دارد — پرداخت‌نشده و مهلت‌دار. --}}
    @if($invoice->status === 'unpaid' && $invoice->paid == 0 && $invoice->due_at)
      <p class="pnl-sub" @style(['color:var(--danger)' => $invoice->due_at->isPast()])>
        @if($invoice->due_at->isPast())
          {{ __('ui.inv_due_passed') }}
        @else
          {{ __('ui.inv_due_until') }} {{ sdate($invoice->due_at, true) }}
        @endif
      </p>
    @endif
  </div>
  <div class="pnl-acts">
    @if($invoice->service && in_array($invoice->status, ['unpaid', 'draft'], true) && app(\App\Services\Billing\ServiceRenewals::class)->eligible($invoice->service))
      <a class="pnl-btn primary" href="{{ lroute('account.services.renew', $invoice->service) }}">{{ __('ui.sr_title') }}</a>
    @endif
    <a class="pnl-btn {{ $invoice->status === 'paid' ? 'primary' : '' }}" href="{{ lroute('account.invoice.print', $invoice) }}" target="_blank" rel="noopener">
      <svg class="icon"><use href="#i-file"/></svg>{{ $invoice->status === 'paid' ? __('ui.inv_download_receipt') : __('ui.inv_download_proforma') }}
    </a>
    <a class="pnl-btn" href="{{ lroute('account.invoices') }}">
      <svg class="icon"><use href="#i-arrow"/></svg>{{ __('ui.inv_back') }}
    </a>
    @if($invoice->status !== 'paid' && $invoice->status !== 'canceled' && $invoice->status !== 'void' && $invoice->paid == 0)
      <form method="POST" action="{{ lroute('account.invoice.cancel', $invoice) }}" style="display:inline"
            data-confirm="{{ __('ui.inv_cancel_confirm') }}" data-confirm-danger data-confirm-title="{{ __('ui.inv_cancel') }}" data-confirm-ok="{{ __('ui.inv_cancel_ok') }}">
        @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])
        <button type="submit" class="pnl-btn" style="color:var(--danger);border-color:var(--danger-line)">
          <svg class="icon"><use href="#i-x"/></svg>{{ __('ui.inv_cancel') }}
        </button>
      </form>
    @endif
  </div>
</div>

@if($invoice->kind === 'hosting_upgrade' && app(\App\Services\Billing\HostingUpgrades::class)->ready())
  @php
    $hostingUpgrade = \App\Models\HostingUpgrade::where('invoice_id', $invoice->id)
      ->whereHas('service', fn($query) => $query->where('customer_id', $invoice->customer_id))->first();
    $hostingUpgradeStatus = $hostingUpgrade?->status;
    if ($hostingUpgradeStatus === 'awaiting_payment' && $invoice->status === 'paid') $hostingUpgradeStatus = 'applying';
    if ($invoice->status === 'canceled') $hostingUpgradeStatus = 'canceled';
  @endphp
  @if($hostingUpgrade)
    <section class="pnl-sec"><div class="pnl-sec-b">
      <p role="status">{{ __('ui.hu_status_'.$hostingUpgradeStatus) }}</p>
      @if($hostingUpgradeStatus === 'review')
        <p>{{ __('ui.hu_review_help', ['paid' => invoice_money($invoice->paid, $invoice->currency_code), 'invoice' => $invoice->number]) }}</p>
        <a class="pnl-btn" href="{{ lroute('account.ticket.new') }}">{{ __('ui.hu_contact_support') }}</a>
      @endif
      <a class="pnl-btn primary" href="{{ lroute('account.services.upgrade', $hostingUpgrade->service_id) }}">{{ __('ui.hu_title') }}</a>
    </div></section>
  @endif
@endif

@if($errors->any())
  <div class="pnl-sec" style="border-color:var(--danger-line)">
    <div class="pnl-sec-b" style="color:var(--danger);font-size:13.5px;line-height:2">
      @foreach($errors->all() as $e)<div>{{ \App\Support\PanelText::text($e) }}</div>@endforeach
    </div>
  </div>
@endif

<section class="pnl-sec">
  <div class="pnl-sec-h">
    <h2>{{ __('ui.inv_items') }}</h2>
    @if($invoice->status === 'paid')
      <span class="pnl-pill ok">{{ __('ui.inv_paid_pill') }}</span>
    @else
      <span class="pnl-pill warn">{{ __('ui.inv_unpaid_pill') }}</span>
    @endif
  </div>
  <div class="pnl-sec-b flush">
    <div class="pnl-tw">
      <table class="pnl-table">
        <thead>
          <tr><th>{{ __('ui.inv_col_desc') }}</th><th class="num">{{ __('ui.inv_col_qty') }}</th><th class="num">{{ __('ui.inv_col_unit') }}</th><th class="num">{{ __('ui.inv_col_linetotal') }}</th></tr>
        </thead>
        <tbody>
          @foreach($invoice->items as $item)
            <tr>
              <td>
                <div>{{ \App\Support\InvoiceText::title($item) }}</div>
                @if($item->description)
                  <div style="font-size:12px;color:var(--muted);line-height:1.9;margin-top:5px;white-space:pre-line;overflow-wrap:anywhere">{{ \App\Support\InvoiceText::description($item) }}</div>
                @endif
              </td>
              <td class="num pnl-num">{{ fa_num($item->quantity) }}</td>
              <td class="num pnl-num">{{ invoice_money($item->unit_price, $invoice->currency_code) }}</td>
              <td class="num pnl-num">{{ invoice_money($item->line_total, $invoice->currency_code) }}</td>
            </tr>
          @endforeach
          <tr><td colspan="3" style="color:var(--muted)">{{ __('ui.inv_subtotal') }}</td>
              <td class="num pnl-num">{{ invoice_money($invoice->subtotal, $invoice->currency_code) }}</td></tr>
          @if($invoice->discount > 0)
            <tr><td colspan="3" style="color:var(--muted)">{{ __('ui.inv_discount') }}@if($invoice->discount_note) <small>({{ $invoice->discount_note }})</small>@endif</td>
                <td class="num pnl-num">− {{ invoice_money($invoice->discount, $invoice->currency_code) }}</td></tr>
          @endif
          @if($invoice->tax > 0)
            <tr><td colspan="3" style="color:var(--muted)">{{ __('ui.inv_tax') }}</td>
                <td class="num pnl-num">{{ invoice_money($invoice->tax, $invoice->currency_code) }}</td></tr>
          @endif
          <tr><td colspan="3"><b>{{ __('ui.inv_payable') }}</b></td>
              <td class="num pnl-num"><b>{{ invoice_money($invoice->total, $invoice->currency_code) }}</b></td></tr>
          @if($invoice->paid > 0 && $invoice->due() > 0)
            <tr><td colspan="3" style="color:var(--muted)">{{ __('ui.inv_paid_so_far') }}</td>
                <td class="num pnl-num">{{ invoice_money($invoice->paid, $invoice->currency_code) }}</td></tr>
            <tr><td colspan="3"><b>{{ __('ui.inv_remaining') }}</b></td>
                <td class="num pnl-num"><b>{{ invoice_money($invoice->due(), $invoice->currency_code) }}</b></td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>
</section>

@if(\App\Services\Cloud\RobotCheckout::funding($invoice))
  @include('partials.robot-payment-status', ['fundingBill'=>$invoice])
@endif
@include('account.partials.birthday-discount')
@include('account.partials.campaign-discount')

@if($invoice->isPayable() && !\App\Services\Cloud\RobotCheckout::closed($invoice))
@if(session('ok'))
  <div class="pnl-sec" style="border-color:var(--ok-line)">
    <div class="pnl-sec-b" style="color:var(--ok);font-size:13.5px;line-height:2">{{ \App\Support\PanelText::text(session('ok')) }}</div>
  </div>
@endif

<section class="pnl-sec">
  <div class="pnl-sec-h"><h2>{{ __('ui.inv_pay_heading') }}</h2>
    <span class="pnl-num" style="font-size:15px">{{ invoice_money($invoice->due(), $invoice->currency_code) }}</span>
  </div>
  <div class="pnl-sec-b">

    {{-- پرداخت از اعتبار — بالاتر از درگاه‌ها، چون سریع‌ترین و بی‌کارمزدترین
         راه است. فقط وقتی دیده می‌شود که موجودی، کلِ مانده را پوشش دهد
         (پرداختِ جزئی عمداً نیست). فاکتورِ topup این دکمه را نمی‌گیرد —
         اعتبار با اعتبار، دور است. --}}
    @if(($creditBalance ?? 0) >= $invoice->due() && $invoice->due() > 0 && $invoice->kind !== 'topup' && $invoice->currency_code === 'IRT')
      <form method="POST" action="{{ lroute('account.invoice.paycredit', $invoice) }}"
            style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;background:var(--panel-2,rgba(0,0,0,.04));border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin-bottom:16px">
        @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])
        <span style="font-size:13.5px;line-height:2">
          {{ __('ui.inv_credit_lead') }}
          <b>{{ invoice_money($creditBalance, 'IRT') }}</b>
        </span>
        <button class="pnl-btn" type="submit">{{ __('ui.inv_credit_btn') }}</button>
      </form>
    @endif

    @if($pendingBank)
      <p class="pm-note" style="color:var(--warn)">{!! __('ui.inv_bank_pending', ['ref' => '<b dir="ltr">'.e($pendingBank->reference).'</b>']) !!}</p>
    @endif
    {{-- گام ۱: انتخاب روش (کارتی) --}}
    <p class="pm-lead">{{ __('ui.inv_choose_method') }}</p>
    <div class="pm-grid">
        @if(isset($gateways['zarinpal']))
          <label class="pm-card" data-m="zarinpal">
            <input type="radio" name="pm" value="zarinpal" hidden>
            <span class="pm-badge zp"><svg class="icon"><use href="#i-coins"/></svg></span>
            <span class="pm-tt"><b>{{ __('ui.inv_zp_title') }}</b><small>{{ __('ui.inv_zp_sub') }}</small></span>
            <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
          </label>
        @endif
        @if(isset($gateways['bale']))
          <label class="pm-card" data-m="bale">
            <input type="radio" name="pm" value="bale" hidden>
            <span class="pm-badge bl"><svg class="icon"><use href="#i-bot"/></svg></span>
            <span class="pm-tt"><b>{{ __('ui.inv_bale_title') }}</b><small>{{ __('ui.inv_bale_sub') }}</small></span>
            <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
          </label>
        @endif
        {{--
          اسنپ‌پی — پرداخت اقساطی.

          🔴 عنوان و توضیح **از خودِ اسنپ‌پی** می‌آید، نه از فایل زبان. گایدلاین
          صریح است: «title و description همیشه داینامیک از سمتِ اسنپ‌پی بوده و
          به هیچ عنوان نباید به صورت ثابت نمایش پیدا کند.» خطِ اول تایتل، خطِ
          دوم دیسکریپشن.

          🔴 و اگر eligible=false بود، این کارت اصلاً رندر نمی‌شود — نه
          غیرفعال و نه با پیامِ «در دسترس نیست». همان‌طور که خواسته‌اند.
        --}}
        @if($snapppay['show'])
          <label class="pm-card" data-m="snapppay">
            <input type="radio" name="pm" value="snapppay" hidden>
            <span class="pm-badge sp"><svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" role="img" aria-label="اسنپ‌پی" focusable="false" viewBox="-8 -7 96 96" fill="none"><rect x="-8" y="-7" width="96" height="96" fill="#FFFFFF"/><path fill-rule="evenodd" clip-rule="evenodd" d="M6.0419 50.1517H4.53687V45.9942H6.0419C7.70855 45.9942 8.54152 46.6872 8.54152 48.073C8.54152 49.459 7.70855 50.1517 6.0419 50.1517ZM7.22267 42.5H2.251e-10V59.1745H4.53687V53.6457H7.22267C9.18197 53.6457 10.6835 53.1595 11.7251 52.1862C12.7668 51.2132 13.2878 49.842 13.2878 48.073C13.2878 46.3037 12.7668 44.9327 11.7251 43.9595C10.6835 42.9865 9.18197 42.5 7.22267 42.5Z" fill="#007DFA"></path><path fill-rule="evenodd" clip-rule="evenodd" d="M23.6467 54.5057C23.4995 54.8155 23.3067 55.0885 23.0677 55.3242C22.8285 55.5602 22.543 55.7442 22.2112 55.8767C21.8792 56.0097 21.5282 56.076 21.1582 56.076C20.772 56.076 20.4132 56.0097 20.0815 55.8767C19.7495 55.7442 19.4642 55.5602 19.225 55.3242C18.9857 55.0885 18.7967 54.812 18.6577 54.4947C18.519 54.178 18.4495 53.8352 18.4495 53.4665C18.4495 53.1127 18.519 52.7845 18.6577 52.4825C18.7967 52.1805 18.9857 51.9112 19.225 51.6752C19.4642 51.4397 19.7495 51.255 20.0815 51.1222C20.4132 50.9897 20.772 50.9232 21.1582 50.9232C21.5282 50.9232 21.8792 50.9897 22.2112 51.1222C22.543 51.255 22.8285 51.4397 23.0677 51.6752C23.3067 51.9112 23.4995 52.1875 23.6467 52.5045C23.7932 52.8217 23.8662 53.157 23.8662 53.5107C23.8662 53.8645 23.7932 54.1965 23.6467 54.5057ZM23.7275 48.9552C22.755 47.9675 21.5282 47.4735 20.0472 47.4735C19.1675 47.4735 18.3642 47.632 17.6392 47.9487C16.9137 48.2662 16.2887 48.6975 15.7642 49.2427C15.239 49.7882 14.8301 50.4255 14.5371 51.1555C14.2438 51.885 14.0973 52.6555 14.0973 53.4665C14.0973 54.3367 14.248 55.14 14.5484 55.8767C14.8498 56.614 15.2702 57.2557 15.8107 57.801C16.3502 58.3465 16.9832 58.7702 17.7087 59.0725C18.4335 59.3745 19.229 59.5257 20.0932 59.5257C21.621 59.5257 22.8325 58.9877 23.7275 57.9112V59.172H27.9407V47.8272H23.7275V48.9552Z" fill="#007DFA"></path><path fill-rule="evenodd" clip-rule="evenodd" d="M37.1538 53.6414L33.9821 47.8249H29.1211L34.8618 57.6219L30.8108 64.8314H35.5103L45.0483 47.8249H40.2328L37.1538 53.6414Z" fill="#007DFA"></path><path d="M8.59219 24.7934L7.43262 24.4454C6.64498 24.1898 5.41586 23.7948 5.41586 22.7731C5.41586 21.7973 6.52894 21.3095 7.36346 21.3095C7.77534 21.3095 8.18107 21.3731 8.57067 21.4885C9.73216 21.8331 10.9736 21.3061 11.5265 20.227L12.1723 18.9655C12.18 18.9517 12.1742 18.9336 12.1604 18.9263C10.6093 18.0516 8.46655 17.5 6.71413 17.5C3.21353 17.5 0.686539 19.8228 0.686539 23.3768C0.686539 26.7682 2.56459 27.5116 5.41586 28.3242C6.38985 28.603 8.17454 29.0445 8.17454 30.3222C8.17454 31.5529 7.0388 32.0872 5.97221 32.0872C4.41882 32.0872 3.07483 31.2742 1.9387 30.2756L0.0034012 33.9219C-0.0035147 33.9354 0.00032732 33.9519 0.0130065 33.9608C1.79385 35.2057 3.94162 35.9433 6.13473 35.9433C7.89637 35.9433 9.72793 35.4552 11.0961 34.2942C12.487 33.1093 12.9043 31.3204 12.9043 29.5788C12.9043 26.7444 11.0262 25.514 8.59219 24.7934Z" fill="#007DFA"></path><path d="M20.137 26.5332C22.2241 26.5332 22.0381 28.5304 22.0381 29.6691V35.4457C22.0381 35.4623 22.0516 35.4758 22.0681 35.4758H23.7456C25.133 35.4758 26.2576 34.3494 26.2576 32.9589V28.1127C26.2576 25.1858 24.9824 23.1648 21.7834 23.1648C20.1424 23.1648 18.9621 23.6499 17.99 25.0796C17.9842 25.0877 17.9754 25.0931 17.9654 25.0931C17.9489 25.0931 17.9347 25.0796 17.9347 25.063V23.5898C17.9347 23.5736 17.9212 23.5598 17.9043 23.5598H13.7452C13.7287 23.5598 13.7152 23.5736 13.7152 23.5898V35.4457C13.7152 35.4623 13.7287 35.4758 13.7452 35.4758H15.4227C16.8105 35.4758 17.9347 34.3494 17.9347 32.9589V29.2976C17.9347 27.8105 18.4215 26.5332 20.137 26.5332Z" fill="#007DFA"></path><path d="M34.1294 32.2022C32.4139 32.2022 31.4168 31.0404 31.4168 29.531C31.4168 28.0678 32.4139 26.8367 34.1294 26.8367C35.8453 26.8367 36.842 28.0678 36.842 29.531C36.842 31.0404 35.8453 32.2022 34.1294 32.2022ZM36.7325 23.5614C36.7163 23.5614 36.7025 23.5749 36.7025 23.5915V24.6416C36.7025 24.6701 36.6683 24.6824 36.6502 24.6617C35.765 23.6577 34.3576 23.1661 33.0167 23.1661C29.4927 23.1661 27.0586 26.0933 27.0586 29.5079C27.0586 32.9225 29.5392 35.872 33.0632 35.872C34.4487 35.872 35.9033 35.3423 36.6479 34.167C36.6529 34.1586 36.6629 34.1532 36.6725 34.1532C36.6894 34.1532 36.7025 34.167 36.7025 34.1832V35.4474C36.7025 35.464 36.7163 35.4774 36.7325 35.4774H38.41C39.7977 35.4774 40.9223 34.3507 40.9223 32.9606V23.5915C40.9223 23.5749 40.9093 23.5614 40.8924 23.5614H36.7325Z" fill="#007DFA"></path><path d="M49.0064 32.2023C47.2901 32.2023 46.2934 31.0405 46.2934 29.5311C46.2934 28.0678 47.2901 26.8368 49.0064 26.8368C50.7219 26.8368 51.7186 28.0678 51.7186 29.5311C51.7186 31.0405 50.7219 32.2023 49.0064 32.2023ZM50.0726 23.1662C48.6867 23.1662 47.2547 23.7198 46.4878 24.8954C46.4825 24.9035 46.4725 24.9085 46.4632 24.9085C46.4463 24.9085 46.4329 24.8954 46.4329 24.8785V23.5615H42.2134V40.5028H43.9209C45.3083 40.5028 46.4329 39.376 46.4329 37.9859V34.3496L46.4394 34.3473C47.3439 35.3867 48.7543 35.8721 50.1191 35.8721C53.6427 35.8721 56.0771 32.9918 56.0771 29.5542C56.0771 26.1396 53.6197 23.1662 50.0726 23.1662Z" fill="#007DFA"></path><path d="M63.6576 26.8368C65.3731 26.8368 66.3705 28.0678 66.3705 29.5311C66.3705 31.0409 65.3731 32.2023 63.6576 32.2023C61.9417 32.2023 60.945 31.0409 60.945 29.5311C60.945 28.0678 61.9417 26.8368 63.6576 26.8368ZM58.5725 40.5028C59.9595 40.5028 61.0845 39.376 61.0845 37.9863V34.4185C61.0845 34.3908 61.1183 34.3785 61.1363 34.3992C62.0427 35.4036 63.4286 35.8725 64.7703 35.8725C68.2943 35.8725 70.7283 32.9918 70.7283 29.5546C70.7283 26.1396 68.2713 23.1666 64.7238 23.1666C63.3383 23.1666 61.9063 23.7197 61.1394 24.8954C61.134 24.9039 61.1244 24.9085 61.1144 24.9085C61.0979 24.9085 61.0845 24.8954 61.0845 24.8785V23.5916C61.0845 23.575 61.071 23.5615 61.0545 23.5615H56.8946C56.8781 23.5615 56.8646 23.575 56.8646 23.5916V40.4727C56.8646 40.4897 56.8781 40.5028 56.8946 40.5028H58.5725Z" fill="#007DFA"></path><path d="M75.1861 28.9655C76.3369 28.9655 77.3412 28.186 77.6286 27.0696L80 17.9634H75.6687L72.809 28.9655H75.1861Z" fill="#007DFA"></path><path d="M74.2332 35.8707C75.7063 35.8707 76.9023 34.6719 76.9023 33.196C76.9023 31.7201 75.7063 30.5213 74.2332 30.5213C72.7593 30.5213 71.5632 31.7201 71.5632 33.196C71.5632 34.6719 72.7593 35.8707 74.2332 35.8707Z" fill="#007DFA"></path><path d="M72.9226 18.185H72.9284L73.2592 19.1097H73.4063L73.7379 18.185H73.7437V19.1097H73.9926V17.964H73.5908L73.3329 18.6419L73.0751 17.964H72.6732V19.1097H72.9226V18.185Z" fill="#007DFA"></path><path d="M71.9117 19.111H72.1864V18.1863H72.5345V17.965H71.5632V18.1863H71.9117V19.111Z" fill="#007DFA"></path></svg></span>
            <span class="pm-tt"><b>{{ $snapppay['title'] }}</b><small>{{ $snapppay['description'] }}</small></span>
            <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
          </label>
        @endif
        @if($bank !== null)
        <label class="pm-card" data-m="bank">
          <input type="radio" name="pm" value="bank" hidden>
          <span class="pm-badge bk"><svg class="icon"><use href="#i-db"/></svg></span>
          <span class="pm-tt"><b>{{ __('ui.inv_bank_title') }}</b><small>{{ __('ui.inv_bank_sub') }}</small></span>
          <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
        </label>
      @endif
      {{-- حوالهٔ ارزی و رمزارز — هر مقصدی که مدیر در /admin/payment-accounts
           فعال کرده. هر دو **آفلاین**اند: مشتری می‌فرستد، شناسه ثبت می‌کند،
           مدیر تأیید می‌کند. تا تأیید نشود هیچ سرویسی فعال نمی‌شود.

           ⚠️ اگر هیچ حسابی ثبت نشده باشد، به‌جای کارتِ خرابِ بی‌مقصد، همان
           «به‌زودی» را نشان می‌دهیم — گزینه‌ای که پول را به ناکجا بفرستد از
           نبودِ گزینه بدتر است. --}}
      @php
        /*
        | 🔴 همهٔ حساب‌های بانکیِ ارزی **یک** کارت‌اند (خواستِ کارفرما، ۶ شهریور):
        | کارتِ جدا به‌ازای هر حساب هم صفحه را شلوغ می‌کرد هم برچسبِ آزادِ
        | مدیر (که فارسی بود) روی صفحهٔ انگلیسی می‌نشست. روی کارت فقط متنِ
        | ترجمه‌شده + فهرستِ ارزها (لاتین)؛ جزئیاتِ هر حساب در پنلِ پایین.
        | متنِ آزادِ مدیر (label/note/نامِ بانک) روی زبانِ غیرفارسی فقط اگر
        | حرفِ فارسی نداشته باشد چاپ می‌شود.
        */
        $wireAccounts  = $offline->reject(fn ($a) => $a->isCrypto())->values();
        $offlineCrypto = $offline->filter(fn ($a) => $a->isCrypto())->values();
        $latinOk = fn ($t) => app()->getLocale() === 'fa'
            || preg_match('/[\x{0600}-\x{06FF}]/u', (string) $t) !== 1;
      @endphp

      @if($wireAccounts->isNotEmpty())
        <label class="pm-card" data-m="wire">
          <input type="radio" name="pm" value="wire" hidden>
          <span class="pm-badge bk"><svg class="icon"><use href="#i-db"/></svg></span>
          <span class="pm-tt">
            <b>{{ __('ui.inv_wire_title') }}</b>
            <small dir="ltr">{{ $wireAccounts->pluck('currency_code')->map(fn ($c) => strtoupper($c))->unique()->implode(' · ') }} · SWIFT/SEPA</small>
          </span>
          <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
        </label>
      @endif

      @foreach($offlineCrypto as $acc)
        <label class="pm-card" data-m="off{{ $acc->id }}">
          <input type="radio" name="pm" value="off{{ $acc->id }}" hidden>
          <span class="pm-badge cy"><svg class="icon"><use href="#i-coins"/></svg></span>
          <span class="pm-tt">
            <b>{{ __('ui.inv_crypto') }}</b>
            {{-- برچسبِ آزادِ مدیر فقط روی فارسی؛ وگرنه برچسبِ خودکارِ لاتین --}}
            <small dir="ltr">{{ $latinOk($acc->label) ? $acc->displayLabel() : strtoupper($acc->currency_code).' · '.strtoupper((string) $acc->network) }}</small>
          </span>
          <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
        </label>
      @endforeach

      @if($offline->isEmpty() && app()->getLocale() !== 'fa')
        <label class="pm-card is-off" data-m="soon" title="{{ __('ui.inv_soon') }}">
          <input type="radio" name="pm" value="soon" hidden disabled>
          <span class="pm-badge cr"><svg class="icon"><use href="#i-coins"/></svg></span>
          <span class="pm-tt"><b>{{ __('ui.inv_wire_title') }}</b><small>{{ __('ui.inv_soon_activate') }}</small></span>
          <span class="pm-soon">{{ __('ui.inv_soon') }}</span>
        </label>
      @endif

      {{-- رمزارز — درگاهِ خودمان، **یک** کارت؛ انتخابِ ارز/شبکه داخلِ پنل است.
           ⚠️ دارایی‌ای که **قیمتش را نداریم** اصلاً در فهرست نیست؛ حدس زدنِ نرخ
           ممنوع است. ولی «همهٔ آدرس‌ها مشغول‌اند» فرق دارد و باید **گفته** شود،
           نه اینکه روش پرداخت بی‌صدا غیب شود — کارفرما دقیقاً همان سکوت را دید
           و فکر کرد قابلیت اصلاً کار نمی‌کند. --}}
      @if(! empty($cryptoAssets))
        @php
          $cyAllBusy = collect($cryptoAssets)->every(fn ($s) => $s['state'] === \App\Services\Payment\CryptoIssuer::BUSY);
          $cyCodes = implode(' · ', array_column($cryptoAssets, 'label'));
        @endphp
        @if($cyAllBusy && ! $cryptoOpen)
          <label class="pm-card is-off" data-m="crypto" title="{{ __('ui.cy_busy_hint') }}">
            <input type="radio" name="pm" value="crypto" hidden disabled>
            <span class="pm-badge cr"><svg class="icon"><use href="#i-coins"/></svg></span>
            <span class="pm-tt"><b>{{ __('ui.inv_crypto') }}</b><small>{{ __('ui.cy_busy_hint') }}</small></span>
            <span class="pm-soon">{{ __('ui.cy_busy') }}</span>
          </label>
        @else
          <label class="pm-card" data-m="crypto">
            <input type="radio" name="pm" value="crypto" hidden @if($cryptoOpen) checked @endif>
            <span class="pm-badge cy"><svg class="icon"><use href="#i-coins"/></svg></span>
            <span class="pm-tt"><b>{{ __('ui.inv_crypto') }}</b><small dir="ltr">{{ $cyCodes }}</small></span>
            <span class="pm-tick"><svg class="icon"><use href="#i-check"/></svg></span>
          </label>
        @endif
      @endif
    </div>

    {{-- گام ۲: جزئیاتِ روشِ انتخاب‌شده (پیش‌فرض پنهان) --}}
    @if(! isset($gateways['zarinpal']) && ! isset($gateways['bale']) && ! $snapppay['show'] && $bank === null && $offline->isEmpty() && empty($cryptoAssets))
      <p class="pm-note">{{ __('ui.iv_no_payment_methods') }}</p>
    @endif
    <div class="pm-hint" id="pm-hint" @if($cryptoOpen) hidden @endif>
      <svg class="icon"><use href="#i-info"/></svg> {{ __('ui.inv_pm_hint') }}
    </div>

      @if(isset($gateways['zarinpal']))
        <form class="pm-pane" id="pane-zarinpal" method="POST" action="{{ lroute('account.invoice.pay', $invoice) }}" hidden>
          @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])<input type="hidden" name="gateway" value="zarinpal">
          <div class="pm-pane-h"><b>{{ __('ui.inv_zp_pane_title') }}</b></div>
          <p class="pm-note">{{ __('ui.inv_zp_note') }}</p>
          <button type="submit" class="pnl-btn primary" style="justify-content:center">{{ __('ui.inv_pay_btn') }} {{ invoice_money($invoice->due(), $invoice->currency_code) }}</button>
        </form>
      @endif

      @if($snapppay['show'])
        {{-- توضیحِ پنل هم همان متنِ اسنپ‌پی است، نه نوشتهٔ ما. --}}
        <form class="pm-pane" id="pane-snapppay" method="POST" action="{{ lroute('account.invoice.pay', $invoice) }}" hidden>
          @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])<input type="hidden" name="gateway" value="snapppay">
          <div class="pm-pane-h"><b>{{ $snapppay['title'] }}</b></div>
          <p class="pm-note">{{ $snapppay['description'] }}</p>
          <button type="submit" class="pnl-btn primary" style="justify-content:center">{{ __('ui.inv_pay_btn') }} {{ invoice_money($invoice->due(), $invoice->currency_code) }}</button>
        </form>
      @endif

      @if(isset($gateways['bale']))
        <form class="pm-pane" id="pane-bale" method="POST" action="{{ lroute('account.invoice.pay', $invoice) }}" hidden>
          @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])<input type="hidden" name="gateway" value="bale">
          <div class="pm-pane-h"><b>{{ __('ui.inv_bale_pane_title') }}</b></div>
          <p class="pm-note">{{ __('ui.inv_bale_note') }}</p>
          @php $baleUser = config('services.bale.username'); @endphp
          @if($baleUser)
            <div class="bale-hint">
              {!! __('ui.inv_bale_hint') !!}
              <a href="https://ble.ir/{{ $baleUser }}" target="_blank" rel="noopener" class="bale-bot-btn">
                <svg class="icon"><use href="#i-bot"/></svg> {{ __('ui.inv_bale_bot_link') }}
              </a>
            </div>
          @endif
          <button type="submit" class="pnl-btn primary" style="justify-content:center">{{ __('ui.inv_bale_continue') }}</button>
        </form>
      @endif

      @if($bank !== null)
      <div class="pm-pane" id="pane-bank" hidden>
        <div class="pm-pane-h"><b>{{ __('ui.inv_bank_pane_title') }}</b></div>
        @if($pendingBank)
          <div class="pm-note" style="color:var(--warn)">
            {!! __('ui.inv_bank_pending', ['ref' => '<b dir="ltr">'.e($pendingBank->reference).'</b>']) !!}
          </div>
        @elseif($bank === null)
          <div class="pm-note">{{ __('ui.inv_bank_unavailable') }}</div>
        @else
          <div class="bank-box">
            @if($bank['holder'])<div><span>{{ __('ui.inv_bank_holder') }}</span><b>{{ $bank['holder'] }}</b></div>@endif
            @if($bank['bank'])<div><span>{{ __('ui.inv_bank_name') }}</span><b>{{ $bank['bank'] }}</b></div>@endif
            @if($bank['card'])<div><span>{{ __('ui.inv_bank_card') }}</span><b dir="ltr" class="copyable">{{ $bank['card'] }}</b></div>@endif
            @if($bank['sheba'])<div><span>{{ __('ui.inv_bank_sheba') }}</span><b dir="ltr" class="copyable">IR{{ ltrim($bank['sheba'],'IRir') }}</b></div>@endif
            @if($bank['account'])<div><span>{{ __('ui.inv_bank_account') }}</span><b dir="ltr" class="copyable">{{ $bank['account'] }}</b></div>@endif
            @if($bank['note'])<div><span>{{ __('ui.inv_bank_note') }}</span><b>{{ \App\Support\PanelText::text($bank['note']) }}</b></div>@endif
          </div>
          <p class="pm-note">
            {!! __('ui.inv_bank_deposit_instr', ['amount' => '<b class="pnl-num">'.invoice_money($invoice->due(), $invoice->currency_code).'</b>']) !!}
          </p>
          <form method="POST" enctype="multipart/form-data" action="{{ lroute('account.invoice.bank', $invoice) }}" style="display:flex;flex-direction:column;gap:10px">
            @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])
            <input type="text" name="reference" required maxlength="120" dir="ltr" placeholder="{{ __('ui.inv_bank_ref_ph') }}" class="bank-input">
            <input type="text" name="paid_from" maxlength="120" dir="ltr" placeholder="{{ __('ui.inv_bank_from_ph') }}" class="bank-input">
            @if(\App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1' && \Illuminate\Support\Facades\Schema::hasColumn('bank_transfer_receipts', 'evidence_path'))
              <label>{{ __('ui.receipt_evidence_label') }}<input type="file" name="receipt_evidence" accept="image/jpeg,image/png,application/pdf" class="bank-input"></label>
              <small>{{ __('ui.receipt_evidence_hint') }}</small>
            @endif
            <button type="submit" class="pnl-btn" style="justify-content:center">{{ __('ui.inv_bank_submit') }}</button>
          </form>
        @endif
      </div>
    @endif

    {{-- ═══ حوالهٔ بین‌المللی — یک پنل برای همهٔ حساب‌های بانکی ═══ --}}
    @if($wireAccounts->isNotEmpty())
      <div class="pm-pane" id="pane-wire" hidden>
        <div class="pm-pane-h"><b>{{ __('ui.inv_wire_pane') }}</b></div>

        @if($pendingBank)
          <div class="pm-note" style="color:var(--warn)">
            {!! __('ui.inv_bank_pending', ['ref' => '<b dir="ltr">'.e($pendingBank->reference).'</b>']) !!}
          </div>
        @else
          @foreach($wireAccounts as $acc)
            <div class="bank-box" @if(! $loop->first) style="margin-top:10px" @endif>
              @if($wireAccounts->count() > 1)
                <div><span>{{ __('ui.inv_wire_pick') }}</span><b dir="ltr">{{ strtoupper($acc->currency_code) }}{{ $acc->bank_name && $latinOk($acc->bank_name) ? ' · '.$acc->bank_name : '' }}</b></div>
              @endif
              @if($acc->holder && $latinOk($acc->holder))<div><span>{{ __('ui.inv_bank_holder') }}</span><b dir="ltr">{{ $acc->holder }}</b></div>@endif
              @if($acc->bank_name && $latinOk($acc->bank_name))<div><span>{{ __('ui.inv_bank_name') }}</span><b dir="ltr">{{ $acc->bank_name }}</b></div>@endif
              @if($acc->iban)<div><span>IBAN</span><b dir="ltr" class="copyable">{{ $acc->iban }}</b></div>@endif
              @if($acc->swift)<div><span>SWIFT / BIC</span><b dir="ltr" class="copyable">{{ $acc->swift }}</b></div>@endif
              @if($acc->account_no)<div><span>{{ __('ui.inv_bank_account') }}</span><b dir="ltr" class="copyable">{{ $acc->account_no }}</b></div>@endif
              @if($acc->country)<div><span>{{ __('ui.inv_wire_country') }}</span><b dir="ltr">{{ $acc->country }}</b></div>@endif
              <div><span>{{ __('ui.inv_wire_currency') }}</span><b dir="ltr">{{ strtoupper($acc->currency_code) }}</b></div>
              @if($acc->note && $latinOk($acc->note))<div><span>{{ __('ui.inv_bank_note') }}</span><b>{{ $acc->note }}</b></div>@endif
            </div>
          @endforeach

          <p class="pm-note">
            {!! __('ui.inv_bank_deposit_instr', ['amount' => '<b class="pnl-num">'.invoice_money($invoice->due(), $invoice->currency_code).'</b>']) !!}
          </p>

          <form method="POST" enctype="multipart/form-data" action="{{ lroute('account.invoice.bank', $invoice) }}" style="display:flex;flex-direction:column;gap:10px">
            @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])
            @if($wireAccounts->count() === 1)
              <input type="hidden" name="payment_account_id" value="{{ $wireAccounts->first()->id }}">
            @else
              <select name="payment_account_id" class="bank-input" dir="ltr">
                @foreach($wireAccounts as $acc)
                  <option value="{{ $acc->id }}">{{ strtoupper($acc->currency_code) }} — {{ $acc->iban ?: $acc->account_no }}</option>
                @endforeach
              </select>
            @endif
            <input type="text" name="reference" required maxlength="120" dir="ltr" class="bank-input"
                   placeholder="{{ __('ui.inv_wire_ref_ph') }}">
            {{-- مبلغِ فرستاده‌شده جداست چون می‌تواند با ارزِ فاکتور فرق کند --}}
            <input type="text" name="sent_amount" inputmode="decimal" dir="ltr" class="bank-input"
                   placeholder="{{ __('ui.inv_wire_amount_ph', ['cur' => $wireAccounts->pluck('currency_code')->map(fn ($c) => strtoupper($c))->unique()->implode('/')]) }}">
            <input type="text" name="paid_from" maxlength="120" dir="ltr" class="bank-input"
                   placeholder="{{ __('ui.inv_wire_from_ph') }}">
            @if(\App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1' && \Illuminate\Support\Facades\Schema::hasColumn('bank_transfer_receipts', 'evidence_path'))
              <label>{{ __('ui.receipt_evidence_label') }}<input type="file" name="receipt_evidence" accept="image/jpeg,image/png,application/pdf" class="bank-input"></label>
              <small>{{ __('ui.receipt_evidence_hint') }}</small>
            @endif
            <button type="submit" class="pnl-btn" style="justify-content:center">{{ __('ui.inv_bank_submit') }}</button>
          </form>
        @endif
      </div>
    @endif

    {{-- پنلِ هر مقصدِ رمزارزیِ دستی --}}
    @foreach($offlineCrypto as $acc)
      <div class="pm-pane" id="pane-off{{ $acc->id }}" hidden>
        <div class="pm-pane-h"><b>{{ __('ui.inv_crypto_pane') }}</b></div>

        @if($pendingBank)
          <div class="pm-note" style="color:var(--warn)">
            {!! __('ui.inv_bank_pending', ['ref' => '<b dir="ltr">'.e($pendingBank->reference).'</b>']) !!}
          </div>
        @else
          <div class="bank-box">
            {{-- 🔴 شبکه **بالای** آدرس و برجسته: انتقالِ روی شبکهٔ اشتباه
                 برگشت‌ناپذیر است و کاربر معمولاً آدرس را کپی می‌کند و می‌رود. --}}
            <div><span>{{ __('ui.inv_cy_asset') }}</span><b dir="ltr">{{ strtoupper($acc->currency_code) }}</b></div>
            <div><span>{{ __('ui.inv_cy_network') }}</span><b dir="ltr">{{ $acc->network }}</b></div>
            <div><span>{{ __('ui.inv_cy_address') }}</span><b dir="ltr" class="copyable">{{ $acc->address }}</b></div>
            <div><span>{{ __('ui.inv_wire_currency') }}</span><b dir="ltr">{{ strtoupper($acc->currency_code) }}</b></div>
            @if($acc->note && $latinOk($acc->note))<div><span>{{ __('ui.inv_bank_note') }}</span><b>{{ $acc->note }}</b></div>@endif
          </div>

          <p class="pm-note" style="color:var(--warn)">{{ __('ui.inv_cy_warn') }}</p>

          <p class="pm-note">
            {!! __('ui.inv_bank_deposit_instr', ['amount' => '<b class="pnl-num">'.invoice_money($invoice->due(), $invoice->currency_code).'</b>']) !!}
          </p>

          <form method="POST" enctype="multipart/form-data" action="{{ lroute('account.invoice.bank', $invoice) }}" style="display:flex;flex-direction:column;gap:10px">
            @csrf
        @include('account.partials.birthday-price-token', ['invoice' => $invoice])
            <input type="hidden" name="payment_account_id" value="{{ $acc->id }}">
            <input type="text" name="reference" required maxlength="120" dir="ltr" class="bank-input"
                   placeholder="{{ $acc->isCrypto() ? __('ui.inv_cy_txid_ph') : __('ui.inv_wire_ref_ph') }}">
            {{-- مبلغِ فرستاده‌شده جداست چون می‌تواند با ارزِ فاکتور فرق کند --}}
            <input type="text" name="sent_amount" inputmode="decimal" dir="ltr" class="bank-input"
                   placeholder="{{ __('ui.inv_wire_amount_ph', ['cur' => strtoupper($acc->currency_code)]) }}">
            <input type="text" name="paid_from" maxlength="120" dir="ltr" class="bank-input"
                   placeholder="{{ $acc->isCrypto() ? __('ui.inv_cy_from_ph') : __('ui.inv_wire_from_ph') }}">
            @if(\App\Models\Setting::get('bale_manager_policy_v2_enabled') === '1' && \Illuminate\Support\Facades\Schema::hasColumn('bank_transfer_receipts', 'evidence_path'))
              <label>{{ __('ui.receipt_evidence_label') }}<input type="file" name="receipt_evidence" accept="image/jpeg,image/png,application/pdf" class="bank-input"></label>
              <small>{{ __('ui.receipt_evidence_hint') }}</small>
            @endif
            <button type="submit" class="pnl-btn" style="justify-content:center">{{ __('ui.inv_bank_submit') }}</button>
          </form>
        @endif
      </div>
    @endforeach

    {{-- ═══ رمزارز: انتخابِ ارز و صفحهٔ پرداخت ═══ --}}
    {{-- همه مشغول و پرداختِ بازی هم نیست ⇒ پنل نه؛ کاری برای انجام‌دادن نیست --}}
    @if(! empty($cryptoAssets) && ($cryptoOpen || ! $cyAllBusy))
      @include('account.partials.crypto-pane')
    @endif

  </div>
</section>


<style>

.invoice-discount{margin:0 0 18px;padding-inline:2px;max-width:620px;color:var(--muted)}
.invoice-discount>summary{display:inline-flex;align-items:center;gap:6px;list-style:none;cursor:pointer;font-size:12px;line-height:1.8;padding:7px 0}
.invoice-discount>summary::-webkit-details-marker{display:none}
.invoice-discount>summary svg{width:14px;height:14px;flex:none;transition:transform .16s}
.invoice-discount[open]>summary svg{transform:rotate(180deg)}
.invoice-discount>summary:hover{color:var(--text)}
.invoice-discount>summary:focus-visible{outline:2px solid var(--brand);outline-offset:4px;border-radius:4px}
.invoice-discount-body{padding-top:8px;display:grid;gap:14px}
.invoice-discount-form{display:flex;align-items:end;gap:8px;flex-wrap:wrap;max-width:460px}
.invoice-discount-field{display:grid;gap:5px;font-size:11px;flex:1 1 180px;min-width:0}
.invoice-discount-form .pnl-input{width:100%;min-width:0;box-sizing:border-box;font-family:inherit}
.invoice-discount-form .pnl-btn{flex:none;min-height:38px;padding:7px 13px;font-size:12px}
.invoice-discount-link{justify-self:start;color:var(--muted);font-size:11px;text-underline-offset:3px}
.invoice-discount-link:hover{color:var(--text)}
.invoice-discount-gift{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:12px;line-height:1.8;margin:0}
@media(prefers-reduced-motion:reduce){.invoice-discount>summary svg{transition:none}}

.pm-lead{ font-size:13px; color:var(--muted); margin-bottom:12px; }
.pm-grid{ display:grid; grid-template-columns:repeat(2,1fr); gap:12px; }
.pm-card{ position:relative; display:flex; align-items:center; gap:12px; cursor:pointer;
  border:1.5px solid var(--line); border-radius:15px; padding:14px 15px; background:var(--surface-2);
  transition:border-color .18s, background .18s, transform .12s, box-shadow .18s; }
.pm-card:hover:not(.is-off){ transform:translateY(-1px); border-color:var(--line-2); }
.pm-card:has(input:checked){ border-color:var(--brand); background:rgba(34,211,238,.07);
  box-shadow:0 6px 20px rgba(34,211,238,.10); }
.pm-card.is-off{ cursor:not-allowed; opacity:.55; }
.pm-badge{ flex:none; width:42px; height:42px; border-radius:12px; display:grid; place-items:center; }
.pm-badge .icon{ width:20px; height:20px; color:#fff; }
.pm-badge.zp{ background:linear-gradient(135deg,#f4b740,#e08a1e); }
.pm-badge.bl{ background:linear-gradient(135deg,#22c55e,#15a34a); }
.pm-badge.bk{ background:linear-gradient(135deg,#38bdf8,#2563eb); }
/* اسنپ‌پی لوگوی خودش را دارد و گایدلاین رنگش را تعیین می‌کند — پس پس‌زمینهٔ
   گرادیانی مثل بقیه نمی‌گیرد، وگرنه لوگو روی رنگِ ما می‌نشیند. */
.pm-badge.sp{ width:48px; height:48px; background:#fff; border:1px solid var(--bd,#e5e7eb); }
.pm-badge.sp img{ width:40px; height:40px; display:block; object-fit:contain; }
.pm-badge.cr{ background:linear-gradient(135deg,#94a3b8,#64748b); }
.pm-badge.cy{ background:linear-gradient(135deg,#26a17b,#1a7f5e); }   /* تتر */
.pm-tt{ display:flex; flex-direction:column; gap:2px; min-width:0; }
.pm-tt b{ font-size:13.5px; color:var(--text); }
.pm-tt small{ font-size:11.5px; color:var(--muted); }
.pm-tick{ margin-inline-start:auto; width:22px; height:22px; border-radius:50%; border:1.5px solid var(--line);
  display:grid; place-items:center; flex:none; transition:.18s; }
.pm-tick .icon{ width:13px; height:13px; color:transparent; }
.pm-card:has(input:checked) .pm-tick{ border-color:var(--brand); background:var(--brand); }
.pm-card:has(input:checked) .pm-tick .icon{ color:#04121a; }
.pm-soon{ margin-inline-start:auto; font-size:10.5px; color:var(--muted); border:1px solid var(--line);
  border-radius:20px; padding:3px 9px; flex:none; }
.pm-hint{ display:flex; align-items:center; gap:8px; margin-top:16px; padding:13px 15px;
  border:1px dashed var(--line); border-radius:12px; color:var(--muted); font-size:12.5px; }
.pm-hint[hidden]{ display:none; }
.pm-hint .icon{ width:16px; height:16px; flex:none; }
.pm-pane{ margin-top:16px; border:1px solid var(--line); border-radius:15px; padding:16px; background:var(--surface-2);
  animation:pmIn .22s ease; }
.pm-pane-h{ font-size:14px; margin-bottom:10px; }
.pm-note{ font-size:12.5px; color:var(--muted); line-height:2; margin:0 0 12px; }
.bale-hint{ font-size:12.5px; color:var(--muted); line-height:2; margin:0 0 14px; padding:12px 14px;
  border:1px solid var(--warn-line,rgba(251,191,36,.3)); border-radius:12px; background:rgba(251,191,36,.06); }
.bale-hint b{ color:var(--text); }
.bale-bot-btn{ display:inline-flex; align-items:center; gap:8px; margin-top:10px; text-decoration:none;
  background:linear-gradient(135deg,#22c55e,#15a34a); color:#fff; font-size:13px; font-weight:700;
  border-radius:11px; padding:10px 16px; }
.bale-bot-btn .icon{ width:17px; height:17px; }
@keyframes pmIn{ from{ opacity:0; transform:translateY(6px) } to{ opacity:1; transform:none } }
.bank-box{ display:grid; gap:8px; background:var(--surface); border:1px solid var(--line); border-radius:12px; padding:13px 15px; margin-bottom:4px; }
.bank-box > div{ display:flex; justify-content:space-between; gap:12px; font-size:13px; }
.bank-box span{ color:var(--muted); }
.bank-box b{ color:var(--text); }
.bank-input{ background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:10px 13px; font:inherit; font-size:13px; color:var(--text); }
.copyable{ cursor:copy; }
@media(max-width:560px){ .pm-grid{ grid-template-columns:1fr } }
</style>
<script>
(function(){
  var COPIED = @json(__('ui.inv_copied').' ✓');
  var cards = document.querySelectorAll('.pm-card input'), hint = document.getElementById('pm-hint');
  cards.forEach(function(r){
    r.addEventListener('change', function(){
      document.querySelectorAll('.pm-pane').forEach(function(p){ p.hidden = true; });
      if(hint) hint.hidden = true;
      var pane = document.getElementById('pane-'+this.value);
      if(pane){ pane.hidden = false; pane.scrollIntoView({behavior:'smooth', block:'nearest'}); }
    });
  });
  document.querySelectorAll('.copyable').forEach(function(el){
    el.addEventListener('click', function(){
      var t=(this.textContent||'').replace(/\s/g,'');
      if(navigator.clipboard) navigator.clipboard.writeText(t);
      var o=this.textContent; this.textContent=COPIED; var s=this;
      setTimeout(function(){ s.textContent=o; }, 1200);
    });
  });
})();
</script>
@endif

@if($invoice->isPayable() && !\App\Services\Cloud\RobotCheckout::closed($invoice))
@php $analyticsInvoice = \App\Services\Analytics\DataLayerService::invoicePayload($invoice); @endphp
<script>
(function(){
  if(!window.ServerNetAnalytics)return;
  var invoiceEvent=@json($analyticsInvoice),eventName=invoiceEvent.event;
  delete invoiceEvent.event;
  window.ServerNetAnalytics.track(eventName,invoiceEvent);

  document.querySelectorAll('.pm-card input').forEach(function(input){
    input.addEventListener('change',function(){
      var type=String(this.value||'').slice(0,24);
      window.ServerNetAnalytics.track('add_payment_info',Object.assign({},invoiceEvent,{
        payment_type:type,funnel_stage:'payment_method_selected',
        ecommerce:Object.assign({},invoiceEvent.ecommerce,{payment_type:type})
      }));
    });
  });

  document.querySelectorAll('form').forEach(function(form){
    var action=form.getAttribute('action')||'';
    if(!/(\/pay(?:-credit)?|\/bank-transfer|\/crypto)$/.test(action))return;
    form.addEventListener('submit',function(){
      var gateway=form.querySelector('[name="gateway"]');
      var type=gateway?gateway.value:(action.indexOf('pay-credit')!==-1?'credit':(action.indexOf('bank-transfer')!==-1?'bank_transfer':'crypto'));
      type=String(type).slice(0,24);
      window.ServerNetAnalytics.track('payment_attempt',Object.assign({},invoiceEvent,{
        payment_type:type,funnel_stage:'payment_attempt',
        ecommerce:Object.assign({},invoiceEvent.ecommerce,{payment_type:type})
      }));
    });
  });
})();
</script>
@endif

@if($invoice->payments->isNotEmpty())
<section class="pnl-sec">
  <div class="pnl-sec-h"><h2>{{ __('ui.inv_attempts') }}</h2></div>
  <div class="pnl-sec-b flush">
    <div class="pnl-tw">
      <table class="pnl-table">
        <thead><tr><th>{{ __('ui.inv_col_date') }}</th><th>{{ __('ui.inv_col_gateway') }}</th><th>{{ __('ui.inv_col_status') }}</th><th>{{ __('ui.inv_col_ref') }}</th><th class="num">{{ __('ui.inv_col_amount') }}</th></tr></thead>
        <tbody>
          @foreach($invoice->payments->sortByDesc('id') as $p)
            <tr>
              <td>{{ stime($p->created_at) }}</td>
              <td>{{ $p->gateway }}</td>
              <td>
                @if($p->status === 'paid')<span class="pnl-pill ok">{{ __('ui.inv_pay_success') }}</span>
                @elseif($p->status === 'canceled')<span class="pnl-pill mute">{{ __('ui.inv_pay_canceled') }}</span>
                @elseif($p->status === 'failed')<span class="pnl-pill danger">{{ __('ui.inv_pay_failed') }}</span>
                @else<span class="pnl-pill warn">{{ __('ui.inv_pay_incomplete') }}</span>@endif
              </td>
              <td dir="ltr" style="font-size:12px">{{ $p->ref_id ?: '—' }}</td>
              <td class="num pnl-num">{{ invoice_money($p->amount, $invoice->currency_code) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endif

@endsection
