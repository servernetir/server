@php
  /*
  | Read only from the warmed price book: a visitor never causes a registrar call.
  | An extension that is not sold or has no price is left out, never shown as zero.
  | Renewal sits next to registration because first-term discounts can be large.
  */
  $guideRows = [];
  try {
      $guideTlds = ['com', 'net', 'org', 'info', 'biz', 'co', 'io', 'me', 'app', 'dev', 'cloud', 'shop', 'store', 'online', 'site', 'xyz', 'pro', 'ae', 'de', 'uk', 'ru'];
      $guidePrices = app(\App\Services\Domain\TldPriceBook::class)->cachedFullForTlds($guideTlds);
      foreach ($guideTlds as $guideTld) {
          $row = $guidePrices[$guideTld] ?? [];
          if ((int) ($row['register'] ?? 0) <= 0 || (int) ($row['min_years'] ?? 0) < 1
              || ! \App\Services\Domain\DomainSearch::sells($guideTld)) continue;
          $guideRows[] = [
              'tld' => $guideTld,
              'years' => (int) $row['min_years'],
              'register' => site_price(['irt' => (int) $row['register'], 'final_irt' => true]),
              'renew' => (int) ($row['renew'] ?? 0) > 0 ? site_price(['irt' => (int) $row['renew'], 'final_irt' => true]) : null,
              'promo' => ($row['is_promotion'] ?? false) === true,
          ];
      }
  } catch (\Throwable) {
      $guideRows = [];
  }
  $guideFaq = (array) trans('catalog-search.domains.faq');
  $guideFaqLd = array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $guideFaq);
@endphp
<script type="application/ld+json">{!! schema_ld(['itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
  ['@type' => 'ListItem', 'position' => 2, 'name' => __('catalog-search.domains.crumb'), 'item' => lroute('domain.search')],
]], 'BreadcrumbList') !!}</script>
<script type="application/ld+json">{!! schema_ld(['mainEntity' => $guideFaqLd], 'FAQPage') !!}</script>

<section class="section dpg" id="domain-prices">
  <div class="container">
    @if($guideRows !== [])
      <h2 class="sec-title">{{ __('catalog-search.domains.prices_title') }}</h2>
      <p class="dpg-text">{{ __('catalog-search.domains.prices_text') }}</p>
      <div class="dpg-box">
        <table class="dpg-table">
          <thead><tr>
            <th scope="col">{{ __('catalog-search.domains.extension') }}</th>
            <th scope="col">{{ __('catalog-search.domains.register') }}</th>
            <th scope="col">{{ __('catalog-search.domains.renew') }}</th>
          </tr></thead>
          <tbody>
            @foreach($guideRows as $row)
              <tr>
                <th scope="row"><bdi dir="ltr">.{{ $row['tld'] }}</bdi></th>
                <td><b>{{ $row['register'] }}</b> <small>{{ $row['years'] > 1 ? __('ui.domain_period_years', ['years' => fa_num((string) $row['years'])]) : __('catalog-search.domains.one_year') }}@if($row['promo']) · <span class="dpg-promo">{{ __('catalog-search.domains.discount') }}</span>@endif</small></td>
                <td>{{ $row['renew'] ?? __('catalog-search.domains.no_renewal') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    <p class="dpg-links">
      <a href="{{ lroute('domain.transfer.page') }}">{{ __('catalog-search.domains.transfer_link') }}</a>
      <a href="{{ lroute('catalog', ['category' => 'domain', 'slug' => 'ir']) }}">{{ __('catalog-search.domains.ir_link') }}</a>
    </p>

    <h2 class="sec-title dpg-faq-title">{{ __('catalog-search.domains.faq_title') }}</h2>
    <div class="dt-faq">
      @foreach($guideFaq as $f)
        <details><summary>{{ $f[0] }}</summary><p>{{ $f[1] }}</p></details>
      @endforeach
    </div>
  </div>
</section>
<style>
.dpg .sec-title{text-align:center}
.dpg-text{max-width:680px;margin:0 auto 26px;text-align:center;color:var(--muted);line-height:2}
.dpg-box{max-width:820px;margin-inline:auto;border:1px solid var(--line);border-radius:16px;overflow:hidden;background:var(--surface-2)}
.dpg-table{width:100%;border-collapse:collapse;font-size:14.5px;line-height:1.8}
.dpg-table th,.dpg-table td{padding:12px 18px;text-align:start;border-bottom:1px solid var(--line);vertical-align:top}
.dpg-table thead th{color:var(--muted);font-size:13px;font-weight:600}
.dpg-table tbody th{font-weight:700}
.dpg-table tbody tr:last-child>*{border-bottom:0}
.dpg-table small{display:block;color:var(--muted);font-size:12.5px}
.dpg-promo{color:var(--cyan)}
.dpg-links{display:flex;flex-wrap:wrap;justify-content:center;gap:8px 26px;margin:22px 0 0}
.dpg-links a{color:var(--cyan);text-decoration:underline;text-underline-offset:5px;padding-block:6px}
.dpg-faq-title{margin-top:64px}
@media(max-width:560px){.dpg-table{font-size:13.5px}.dpg-table th,.dpg-table td{padding:11px 10px}}
</style>
