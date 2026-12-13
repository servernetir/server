@php
  $fa = app()->getLocale() === 'fa';
  $identity = data_get($s->provision_meta, 'ses_outbound', []);
  $records = ($identity['domain'] ?? '') === strtolower($s->domain)
      && ($identity['owner'] ?? null) === (int)$s->customer_id ? ($identity['records'] ?? []) : [];
@endphp
<section data-mail-only style="padding:1rem;border:1px solid #94a3b855;border-radius:12px;overflow-wrap:anywhere">
  <strong>{{ $fa ? 'اتصال ایمیل دامنه' : 'Domain email setup' }} · <bdi>{{ $s->domain }}</bdi></strong>
  <p>{{ $fa ? 'برای ارسال ایمیل، نیم‌سرورها، رکوردهای سایت و MX اصلی دامنه را تغییر ندهید. دریافت ایمیل در میزبان فعلی ادامه دارد.' : 'For outbound mail, keep your nameservers, website records and main MX unchanged. Incoming mail stays with your current provider.' }}</p>
  @if(!$records)
    <p>{{ $fa ? 'رکوردهای تأیید ارسال هنوز آماده نیستند. فعلاً نیازی به تغییر DNS ندارید.' : 'Sending verification records are pending. No DNS changes are needed yet.' }}</p>
  @else
    <p>{{ $fa ? 'وضعیت تأیید دامنه در آخرین بررسی' : 'Domain verification at last check' }} · {{ $identity['status'] }} · <bdi>{{ $identity['checked'] }}</bdi></p>
    @if(isset($identity['dns_checked']))
      <p>{{ $fa ? 'آخرین بررسی DNS' : 'Last DNS check' }} · <bdi>{{ $identity['dns_checked'] }}</bdi></p>
    @endif
    <small>{{ $fa ? 'اگر DMARC دارید، آن را جایگزین نکنید. رکورد MX زیر فقط برای زیردامنهٔ bounce است.' : 'Keep any existing DMARC policy. The MX below applies only to bounce.' }}</small>
    @foreach($records as $row)
      <div dir="ltr" style="margin:.6rem 0">
        @if(isset($identity['matches'][$loop->index]))
          <span>{{ $identity['matches'][$loop->index] ? '✓ DNS' : ($fa ? 'در انتظار تطبیق' : 'Pending DNS') }}</span>
        @endif
        <b>{{ $row[0] }}</b> <code>{{ $row[1] }}</code>
        <input style="width:100%" readonly aria-label="{{ $row[1] }}" value="{{ $row[2] }}" onclick="this.select()">
        <button type="button" onclick="this.previousElementSibling.select();navigator.clipboard?.writeText(this.previousElementSibling.value)">{{ $fa ? 'کپی مقدار' : 'Copy value' }}</button>
      </div>
    @endforeach
    <a download="mail-dns.txt" href="data:text/plain;charset=utf-8,{{ rawurlencode(collect($records)->map(fn($r)=>implode(' ',[$r[1],$r[0],$r[2]]))->implode(chr(10))) }}">{{ $fa ? 'دانلود رکوردها' : 'Download records' }}</a>
  @endif
</section>
