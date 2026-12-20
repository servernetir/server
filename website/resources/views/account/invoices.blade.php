@extends('panel.layout')
@section('title', __('ui.invl_title'))

@section('panel')

<div class="sn-workbench fin">
@include('account.partials.finance', ['bankTab' => false])
@php
  $walletLabels = [
    'fa'=>['موجودی کل','رزروشده','قابل‌مصرف','جزئیات رزرو','سرویس','سایر رزروها','برآورد ساعت کامل با نرخ فعلی سرویس‌های فعال','رزرو بخشی از موجودی است و هنوز خرج نشده است.'],
    'en'=>['Total balance','Reserved','Available','Reservation details','Service','Other reservations','Estimated full hours at current active service rates','Reserved funds are part of your balance and have not been spent.'],
    'tr'=>['Toplam bakiye','Ayrılan','Kullanılabilir','Ayrılan tutarlar','Hizmet','Diğer ayrılan tutarlar','Aktif hizmetlerin güncel ücretleriyle tahmini tam saat','Ayrılan tutar bakiyenize dahildir ve henüz harcanmamıştır.'],
    'az'=>['Ümumi balans','Ayrılmış','İstifadə üçün mövcud','Ayrılmış məbləğlər','Xidmət','Digər ayrılmış məbləğlər','Aktiv xidmətlərin cari tarifləri ilə təxmini tam saat','Ayrılmış vəsait balansa daxildir və hələ xərclənməyib.'],
    'ru'=>['Общий баланс','В резерве','Доступно','Состав резерва','Услуга','Прочие резервы','Примерное число полных часов по текущим тарифам активных услуг','Резерв входит в баланс и ещё не списан.'],
    'fr'=>['Solde total','Réservé','Disponible','Détail des réservations','Service','Autres réservations','Estimation en heures entières aux tarifs actuels des services actifs','Les fonds réservés font partie du solde et restent à débiter.'],
    'ar'=>['الرصيد الإجمالي','المحجوز','المتاح','تفاصيل الحجز','الخدمة','حجوزات أخرى','عدد الساعات الكاملة المقدّر بأسعار الخدمات النشطة الحالية','المبلغ المحجوز جزء من الرصيد ولم يُخصم بعد.'],
  ];
  $wl = $walletLabels[app()->getLocale()] ?? $walletLabels['en'];
  $walletOwner = auth('customer')->user();
  [$walletTotal, $reserved, $reserves, $burn] = \Illuminate\Support\Facades\DB::transaction(function () use ($walletOwner) {
      $wallet = app(\App\Services\Finance\Wallet::class);
      $rows = [];
      $rate = 0;
      $hourly = $walletOwner->services()->where('billing_mode', 'hourly')
          ->whereIn('status', \App\Services\Cloud\HourlyHold::HOLDING_STATUSES)
          ->get(['id','name','cloud_plan_id','billing_mode','status','hold_reserve_irt','hourly_rate_irt','provision_meta']);
      foreach ($hourly as $item) {
          $held = \App\Services\Cloud\HourlyHold::reservedFor($item);
          if ($held > 0) $rows[$item->id] = ['service' => $item, 'amount' => $held];
          if ($item->status === 'active' && !$item->hourlyBillingHeld()) {
              $rate += max(0, (int) $item->hourly_rate_irt);
          }
      }
      return [$wallet->balanceOf($walletOwner->id), $wallet->reservedOf($walletOwner->id), $rows, $rate];
  });
  $freeCredit = $walletTotal - $reserved;
  $otherHeld = $reserved - array_sum(array_column($reserves, 'amount'));
@endphp
<section class="fin-wallet pnl-sec" data-wallet-overview>
  <div class="fin-overview">
    @php
      $share = $walletTotal > 0 ? min(100, max(0, round(100 * $freeCredit / $walletTotal))) : 0;
    @endphp
    <div class="fin-primary">
      <div class="fin-dial" aria-hidden="true" style="--share:{{ $share }}%">
        <svg class="icon"><use href="#i-coins"/></svg>
      </div>
      <div>
        <span>{{ $wl[2] }}</span>
        <strong class="pnl-num"><bdi>{{ invoice_money($freeCredit) }}</bdi></strong>
      </div>
    </div>
    <dl>
      <div><dt>{{ $wl[0] }}</dt><dd><bdi>{{ invoice_money($walletTotal) }}</bdi></dd></div>
      <div><dt>{{ $wl[1] }}</dt><dd><bdi>{{ invoice_money($reserved) }}</bdi></dd></div>
    </dl>
  </div>
  @if($burn > 0)
    <div class="fin-run"><svg class="icon"><use href="#i-server"/></svg>
      <span>{{ $wl[6] }}</span>
      <b>{{ fa_num(intdiv(max(0, $freeCredit), $burn)) }}</b>
    </div>
  @endif
  @if($reserved > 0)
    <details class="fin-details">
      <summary>{{ $wl[3] }}</summary>
      <p>{{ $wl[7] }}</p>
      <dl>
        @foreach($reserves as $sid => $row)
          @php
            $reservedService = $row['service'];
          @endphp
          <div>
            <dt>
              <a href="{{ $reservedService->isCloud() ? lroute('account.cloud.show', $reservedService) : lroute('account.services') }}"
                 target="_blank" rel="noopener noreferrer" style="color:var(--info);text-decoration:underline;text-underline-offset:4px">
                <bdi>{{ \App\Support\PanelText::text($reservedService->name ?: $wl[4]) }}</bdi>
                <bdi dir="ltr">#{{ $sid }}</bdi> <span aria-hidden="true">&#8599;</span>
              </a>
            </dt>
            <dd><bdi>{{ invoice_money($row['amount']) }}</bdi></dd>
          </div>
        @endforeach
        @if($otherHeld > 0)
          <div><dt>{{ $wl[5] }}</dt><dd><bdi>{{ invoice_money($otherHeld) }}</bdi></dd></div>
        @endif
      </dl>
    </details>
  @endif
</section>

<section class="pnl-sec" id="bills">
  <div class="pnl-sec-h"><h2>{{ __('ui.invl_all_invoices') }} · {{ fa_num($invoices->total()) }}</h2></div>

  @if($invoices->isEmpty())
    <div class="pnl-sec-b">
      <p style="font-size:13.5px;color:var(--muted);line-height:2;margin:0 0 14px">
        {{ __('ui.invl_empty') }}
      </p>
      <a class="pnl-btn" href="{{ lroute('account.topup') }}">
        <svg class="icon"><use href="#i-coins"/></svg>{{ __('ui.invl_topup') }}
      </a>
    </div>
  @else
    <div class="pnl-sec-b flush">
      <div class="pnl-tw">
        <table class="pnl-table">
          <thead>
            <tr><th>{{ __('ui.invl_th_number') }}</th><th>{{ __('ui.invl_th_kind') }}</th><th>{{ __('ui.invl_th_date') }}</th><th>{{ __('ui.invl_th_status') }}</th><th class="num">{{ __('ui.invl_th_amount') }}</th><th></th></tr>
          </thead>
          <tbody>
            @foreach($invoices as $inv)
              <tr>
                <td dir="ltr">{{ $inv->number }}</td>
                <td>
                  <span>{{ $inv->kind === 'topup' ? __('ui.invl_kind_topup') : __('ui.invl_kind_service') }}</span>
                  @if(class_exists(\App\Support\InvoiceText::class))
                  @foreach($inv->items as $item)
                    <div style="font-size:12px;line-height:1.8;margin-top:4px">{{ \App\Support\InvoiceText::title($item) }}</div>
                  @endforeach
                  @endif
                </td>
                <td>{{ sdate($inv->issued_at ?? $inv->created_at) }}</td>
                <td>
                  @if($inv->status === 'paid')
                    <span class="pnl-pill ok">{{ __('ui.invl_status_paid') }}</span>
                  @elseif($inv->status === 'void' || $inv->status === 'canceled')
                    <span class="pnl-pill mute">{{ $inv->status === 'canceled' ? __('ui.invl_status_canceled') : __('ui.invl_status_void') }}</span>
                  @else
                    <span class="pnl-pill warn">{{ __('ui.invl_status_pending') }}</span>
                  @endif
                </td>
                <td class="num pnl-num">{{ invoice_money($inv->total, $inv->currency_code) }}</td>
                <td style="white-space:nowrap">
                  <a class="pnl-btn" href="{{ lroute('account.invoice', $inv) }}">{{ __('ui.invl_view') }}</a>
                  @if($inv->status !== 'paid' && $inv->status !== 'canceled' && $inv->status !== 'void' && $inv->paid == 0)
                    <form method="POST" action="{{ lroute('account.invoice.cancel', $inv) }}" style="display:inline"
                          data-confirm="{{ __('ui.invl_confirm_msg') }}" data-confirm-danger data-confirm-title="{{ __('ui.invl_confirm_title') }}" data-confirm-ok="{{ __('ui.invl_confirm_ok') }}">
                      @csrf
                      <button type="submit" class="pnl-btn" style="color:var(--danger);border-color:var(--danger-line)">{{ __('ui.invl_cancel') }}</button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
</section>

{{ $invoices->links() }}

@php
  $recent = $walletOwner->payments()->latest('id')->limit(5)->get();
@endphp
{{-- ══ آخرین رویدادها ══ --}}
<section class="pnl-sec" id="payments">
  <div class="pnl-sec-h">
    <h2>{{ $paymentsTitle }}</h2>
  </div>

  @if($recent->isEmpty())
    <div class="pnl-sec-b">
      <p style="margin:0;font-size:13.5px;color:var(--muted);line-height:2">{{ __('ui.pnl_none_yet') }}</p>
    </div>
  @else
    <div class="pnl-sec-b flush">
      <div class="pnl-tw">
        <table class="pnl-table">
          <tbody>
            @foreach($recent as $p)
              <tr>
                <td>{{ stime($p->created_at) }}</td>
                <td>{{ $p->description() }}</td>
                <td>
                  @if($p->status === 'paid')<span class="pnl-pill ok">{{ __('ui.pnl_paid') }}</span>
                  @elseif($p->status === 'canceled')<span class="pnl-pill mute">—</span>
                  @elseif($p->status === 'failed')<span class="pnl-pill danger">✕</span>
                  @else<span class="pnl-pill warn">…</span>@endif
                </td>
                <td class="num pnl-num">{{ invoice_money($p->amount, $p->currency_code) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
</section>

</div>
@endsection
