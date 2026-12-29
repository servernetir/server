@if($instance?->provider === 'arvan' && $service->status === 'active' && $service->provision_status === 'done'
    && $instance->isDelivered() && (int) $service->customer_id === (int) auth('customer')->id()
    && \App\Services\Customer\PersianCloudSales::allows(auth('customer')->user())
    && \App\Services\Cloud\IranDiskSales::installed())
  @php
    $diskOrders = \App\Models\IranDiskOrder::query()
        ->where('customer_id', $service->customer_id)->where('service_id', $service->id)
        ->where('instance_id', $instance->id)->where('server_ref', $instance->provider_ref)
        ->whereNotIn('state', ['closed', 'cancelled'])->get();
    $diskOpen = \App\Services\Cloud\IranDiskSales::customerCanPay(auth('customer')->user())
        && \App\Services\Cloud\IranDiskSales::accepting();
    $diskNew = $diskOpen && \App\Services\Cloud\IranDiskSales::newOrdersAllowed(auth('customer')->user());
    $diskOffer = session('disk_offer_'.$service->id);
  @endphp
  @if($diskNew || $diskOrders->isNotEmpty())
    <section class="pnl-sec" id="iran-disk">
      <div class="pnl-sec-h">
        <h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14l3 10v5H2v-5L5 4zm-3 10h20M6 17h1m3 0h1"/></svg>فضای تکمیلی سرور</h2>
      </div>
      <div class="pnl-sec-b">
        @foreach($diskOrders as $diskOrder)
          <div class="pnl-acts" style="align-items:center;flex-wrap:wrap;margin-bottom:12px">
            <strong>{{ fa_num($diskOrder->title()) }}</strong>
            <span>
              @if($diskOrder->state === 'active')
                پرداخت شده تا {{ sdate($diskOrder->paid_until) }}
              @elseif($diskOrder->state === 'refunded_review')
                پیش‌پرداخت برگشت خورد. وضعیت منابع در دست بررسی است.
              @elseif($diskOrder->state === 'server_review')
                وضعیت سرور تغییر کرده است. برای بررسی دسترسی با پشتیبانی تماس بگیرید.
              @elseif($diskOrder->state === 'expired_review')
                دوره به پایان رسیده است. برای تعیین وضعیت داده‌ها با پشتیبانی تماس بگیرید.
              @else
                در انتظار تأیید تحویل
              @endif
            </span>
            @if($diskOrder->invoice_id)
              <a class="pnl-btn" href="{{ lroute('account.invoice', $diskOrder->invoice_id) }}">فاکتور</a>
            @endif
            @if($diskOpen && $diskOrder->state === 'active' && $diskOrder->paid_until?->isFuture()
                && $diskOrder->paid_until->lte(now()->addDays(7)) && \App\Services\Cloud\IranDiskSales::unit($diskOrder->kind))
              <form method="post" action="{{ lroute('account.cloud.iran-disk.quote', $service) }}">
                @csrf
                <input type="hidden" name="kind" value="{{ $diskOrder->kind }}">
                <button class="pnl-btn">محاسبه هزینه تمدید</button>
              </form>
            @endif
          </div>
        @endforeach
        @if($diskOpen)
          <p class="dm-note">دورهٔ هر افزونه ۳۰ روز است و از زمان تحویل شروع می‌شود. مبلغ از کیف پول پرداخت می‌شود. تمدید دستی است و قیمت خود سرور تغییر نمی‌کند.</p>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:16px">
            @foreach(['ssd' => 'دیسک مستقل SSD', 'snapshot' => 'اسنپ‌شات سرور'] as $diskKind => $diskLabel)
              @if($diskNew && \App\Services\Cloud\IranDiskSales::unit($diskKind) && ! $diskOrders->contains('kind', $diskKind))
                <form method="post" action="{{ lroute('account.cloud.iran-disk.quote', $service) }}" style="padding:14px;border:1px solid var(--line);border-radius:14px">
                  @csrf
                  <input type="hidden" name="kind" value="{{ $diskKind }}">
                  <strong>{{ $diskLabel }}</strong>
                  <p>{{ invoice_money(\App\Services\Cloud\IranDiskSales::unit($diskKind), 'IRT') }} به‌ازای هر گیگابایت برای ۳۰ روز، پیش از مالیات</p>
                  <p class="dm-note">
                    @if($diskKind === 'ssd')
                      دیسک جدید به سرور متصل می‌شود. پارتیشن‌بندی و آماده‌سازی آن در سیستم‌عامل با شماست.
                    @else
                      یک نسخهٔ لحظه‌ای برای سرور تک‌دیسک. هزینه بر اساس ظرفیت کامل دیسک است. بازیابی از طریق پشتیبانی انجام می‌شود.
                    @endif
                  </p>
                  <div class="pnl-acts" style="align-items:center;flex-wrap:wrap">
                    @if($diskKind === 'ssd')
                      <select name="size" aria-label="ظرفیت دیسک مستقل" required>
                        @foreach(\App\Services\Cloud\IranDiskSales::SIZES as $diskSize)
                          <option value="{{ $diskSize }}">{{ fa_num($diskSize) }} گیگابایت</option>
                        @endforeach
                      </select>
                    @endif
                    <button class="pnl-btn">بررسی ظرفیت و قیمت</button>
                  </div>
                </form>
              @endif
            @endforeach
          </div>
          @if($diskOffer && ($diskNew || $diskOffer['renew']))
            <form method="post" action="{{ lroute($diskOffer['renew'] ? 'account.cloud.iran-disk.renew' : 'account.cloud.iran-disk.order', $service) }}" style="margin-top:16px" aria-live="polite">
              @csrf
              <input type="hidden" name="token" value="{{ $diskOffer['token'] }}">
              <strong>{{ fa_num($diskOffer['title']) }} · {{ $diskOffer['renew'] ? 'تمدید ۳۰ روزه' : '۳۰ روز' }}</strong>
              <p>مبلغ پایه {{ invoice_money($diskOffer['net'], 'IRT') }} + مالیات {{ invoice_money($diskOffer['total'] - $diskOffer['net'], 'IRT') }}</p>
              <p class="dm-note">اعتبار قیمت ۵ دقیقه است. در صورت تأیید نشدن تحویل تا یک ساعت، پیش‌پرداخت در اولین نوبت بررسی به کیف پول شما برمی‌گردد. درخواست حذف یا بازیابی از طریق پشتیبانی پیگیری می‌شود.</p>
              <label><input type="checkbox" name="confirm" value="1" required> برداشت {{ invoice_money($diskOffer['total'], 'IRT') }} از کیف پول را تأیید می‌کنم.</label>
              <div style="margin-top:12px"><button class="pnl-btn primary">{{ $diskOffer['renew'] ? 'پرداخت و تمدید' : 'پرداخت و سفارش' }}</button></div>
            </form>
          @endif
        @endif
      </div>
    </section>
  @endif
@endif
