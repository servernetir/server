@extends('admin.layout')
@section('title', 'زیرساختِ اکسیت')
@section('nav_exit_infra', 'on')
@section('content')
<style>
.ex-metrics,.ex-controls{display:grid;gap:12px;grid-template-columns:repeat(4,minmax(0,1fr));margin:0 0 16px}
.ex-metrics>div{border:1px solid #94a3b833;border-radius:16px;padding:15px 18px;background:linear-gradient(125deg,var(--wash,#22d3ee12),transparent);color:var(--muted);font-size:13px}
.ex-metrics strong{display:block;color:var(--text);font-size:26px;margin-top:6px;line-height:1.4}
.ex-controls{padding:0 16px;grid-template-columns:2fr repeat(3,minmax(110px,1fr));align-items:end}
.ex-controls label{font-size:12px;color:var(--muted);display:grid;gap:6px;min-width:0}
.ex-controls :is(select,input),.ex-reset{font:inherit;color:var(--text);background:#94a3b810;border:1px solid #94a3b84d;border-radius:10px;padding:8px 10px;width:100%;min-width:0;height:42px}
.ex-controls option{background:Canvas;color:CanvasText}
.ex-controls :focus-visible,.ex-reset:focus-visible{outline:2px solid #22d3ee;outline-offset:2px}
.ex-count{display:flex;align-items:center;justify-content:space-between;padding:0 16px 12px;color:var(--muted);font-size:13px}
.ex-reset{cursor:pointer;width:auto;height:auto;color:var(--text)}
.ex-scroll{overflow:auto;max-height:68vh;scrollbar-gutter:stable}
#ex-list th{position:sticky;top:0;background:#16253c;color:#f1f5f9;z-index:1;white-space:nowrap}
#ex-list tbody tr:hover{background:#22d3ee09}
#ex-list tr[hidden],.ex-controls[hidden],.ex-count[hidden]{display:none!important}
#ex-list button,#ex-list select{min-height:32px}
#ex-list th button{background:none;color:inherit;font:inherit;border:0;cursor:pointer;padding:0}
#ex-list th button:after{content:' ⇅';opacity:.6}
#ex-list th[aria-sort=ascending] button:after{content:' ↑'}
#ex-list th[aria-sort=descending] button:after{content:' ↓'}
@media(max-width:900px){
.ex-metrics,.ex-controls{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.ex-metrics>div{padding:12px}.ex-metrics strong{font-size:22px}
.ex-scroll{max-height:none;overflow:visible}
#ex-list,#ex-list tbody,#ex-list tr{display:block;min-width:0;width:100%}
#ex-list thead{display:none}
#ex-list tbody tr{background:#94a3b807;border:1px solid #94a3b833;border-radius:14px;margin:0 0 12px;padding:8px 12px;box-sizing:border-box}
.ex-scroll{padding:0 10px}
#ex-list tbody td{display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:center;gap:6px;white-space:normal!important;overflow-wrap:anywhere;padding:10px 0;border-bottom:1px solid #94a3b81c}
#ex-list td:before{content:attr(data-label);font-size:12px;color:var(--muted);margin-inline-end:auto;direction:rtl}
#ex-list td[dir=ltr]{flex-direction:row-reverse}
#ex-list td[dir=ltr]:before{margin:0 0 0 auto}
#ex-list td form{flex-wrap:wrap;max-width:100%}
#ex-list td:last-child:not(:has(form)){display:none}
#ex-list button,#ex-list select{min-height:40px}
}
</style>
<div class="ex-metrics">
  <div>کل ماشین‌ها<strong>{{ fa_num($total) }}</strong></div>
  <div style="--wash:#34d39919">دارای مشتری<strong>{{ fa_num(collect($rows)->filter(fn($vm) => filled($vm['customer_name']))->count()) }}</strong></div>
  <div style="--wash:#a78bfa20">محافظت‌شده<strong>{{ fa_num(collect($rows)->where('protected', true)->count()) }}</strong></div>
  <div style="--wash:#fbbf2419">بدون پورت عمومی<strong>{{ fa_num(collect($rows)->where('port', '<=', 0)->count()) }}</strong></div>
</div>


{{-- نوارِ ابزارِ اکسیت: وارد کردنِ VM + مدیریتِ رله/نودها --}}
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <a href="{{ route('admin.exit-infra.import') }}" class="ad-badge"
     style="background:rgba(34,211,238,.18);color:var(--text);padding:8px 14px;text-decoration:none">
    + وارد کردنِ VM (اسکنِ Proxmox یا دستی)
  </a>
  <a href="{{ route('admin.exit-upstreams') }}" class="ad-badge"
     style="background:rgba(148,163,184,.14);color:var(--text);padding:8px 14px;text-decoration:none">
    <svg class="icon" style="width:14px;height:14px"><use href="#i-server"/></svg>
    رله و نودهای اکسیت (SSH-VPN / VLESS)
  </a>
</div>

{{-- ── نوارِ سلامت: ضربانِ ایجنت‌ها + وضعیتِ توکن‌ها ── --}}
<div class="ad-panel">
  <div class="ad-panel-h"><h2>سلامتِ زیرساختِ اکسیت</h2></div>
  <p style="padding:0 18px 14px;color:var(--muted);font-size:13px;line-height:1.9">
    میزبانِ ایران هر چند دقیقه «حالتِ مطلوب» را از سرورِ اصلی می‌کشد. اگر ضربانِ
    زیر کهنه شود (بیش از ۵ دقیقه یا هرگز)، یعنی pull-agent نمی‌دود و مسیریابیِ
    خروجِ کشوری و port-forwardها به‌روز نمی‌شوند.
  </p>

  <div style="display:flex;flex-wrap:wrap;gap:10px;padding:0 18px 14px">
    @foreach([['ایجنتِ مسیرِ کشوری', $agents['countryroutes']], ['ایجنتِ port-forward', $agents['portforwards']], ['ایجنتِ شبکهٔ داخلی', $agents['guestpolicy']]] as [$label, $a])
      @php $col = $a['stale'] ? '#ff6b6b' : '#34d399'; @endphp
      <span class="ad-badge" style="background:{{ $col }}22;color:{{ $col }};font-size:12.5px;padding:7px 12px;display:inline-flex;align-items:center;gap:6px">
        <svg class="icon" style="width:14px;height:14px"><use href="#i-{{ $a['stale'] ? 'x' : 'check' }}"/></svg>
        {{ $label }} —
        @if($a['seen'] === null)
          هرگز دیده نشده
        @else
          {{ fa_num($a['minutes']) }} دقیقه پیش
        @endif
      </span>
    @endforeach
  </div>

  {{-- 🔴 «اعمال شد» جدا از «زنده است». ضربانِ بالا فقط می‌گوید عامل می‌دود. --}}
  @php
    $lp = $lanPolicy ?? ['state' => 'never'];
    [$lpCol, $lpText] = match ($lp['state']) {
      'applied' => ['#34d399', 'سیاستِ شبکهٔ داخلی: اعمال شد ✓'],
      'pending' => ['#fbbf24', 'سیاستِ شبکهٔ داخلی: در انتظارِ اعمال'],
      'failed'  => ['#ff6b6b', 'سیاستِ شبکهٔ داخلی: اعمال ناموفق'],
      default   => ['var(--dim)', 'سیاستِ شبکهٔ داخلی: هنوز هیچ عاملی تأیید نکرده'],
    };
  @endphp
  <div style="padding:0 18px 14px">
    <span class="ad-badge" dir="auto"
          style="background:{{ $lpCol }}22;color:{{ $lpCol }};font-size:12.5px;padding:7px 12px">
      {{ $lpText }}
      @if(($lp['revision'] ?? '') !== '')
        <span dir="ltr" style="opacity:.75;margin-inline-start:6px">rev {{ $lp['revision'] }}</span>
      @endif
    </span>
    @if(filled($lp['error'] ?? null))
      <div style="margin-top:7px;color:#ff6b6b;font-size:12px">{{ $lp['error'] }}</div>
    @endif
  </div>

  {{-- 🔴 شکافِ پورت: تا دیروز این کار بی‌صدا داخلِ GETِ عامل انجام می‌شد.
       حالا تخصیص یک عملِ صریح است، پس نبودش هم باید صریح دیده شود. --}}
  @if(($missingPorts ?? 0) > 0)
    <div style="margin:0 18px 14px;padding:11px 14px;border-radius:10px;background:rgba(251,191,36,.10);border:1px solid rgba(251,191,36,.30);display:flex;flex-wrap:wrap;gap:10px;align-items:center">
      <span style="color:#fbbf24;font-size:13px;line-height:1.9">
        {{ fa_num($missingPorts) }} ماشین هنوز پورتِ عمومی ندارد، پس در خروجیِ عامل نیست و از بیرون در دسترس نیست.
      </span>
      <form method="post" action="{{ route('admin.exit-infra.sync-ports') }}" style="margin-inline-start:auto">
        @csrf
        <button type="submit" class="ad-badge"
                style="background:rgba(251,191,36,.20);color:#fbbf24;border:0;cursor:pointer;font-size:12.5px;padding:7px 13px">
          تخصیصِ پورت به این ماشین‌ها
        </button>
      </form>
    </div>
  @endif

  {{-- توکن‌ها، فهرستِ کشورها و آی‌پیِ عمومی --}}
  <div style="display:flex;flex-wrap:wrap;gap:10px;padding:0 18px 18px">
    @foreach([['توکنِ pull-agent', $config['agent_token']], ['توکنِ Proxmox', $config['proxmox_token']]] as [$label, $set])
      @php $col = $set ? '#34d399' : '#fbbf24'; @endphp
      <span class="ad-badge" style="background:{{ $col }}22;color:{{ $col }};font-size:12.5px;padding:7px 12px">
        {{ $label }}: {{ $set ? 'تنظیم‌شده' : 'تنظیم‌نشده' }}
      </span>
    @endforeach
    <span class="ad-badge" dir="ltr" style="background:rgba(148,163,184,.14);color:var(--muted);font-size:12.5px;padding:7px 12px">
      exit countries: {{ $config['exit_countries'] }}
    </span>
    @if($publicIp !== '')
      <span class="ad-badge" dir="ltr" style="background:rgba(148,163,184,.14);color:var(--muted);font-size:12.5px;padding:7px 12px">
        public IP: {{ $publicIp }}
      </span>
    @endif
  </div>
</div>

{{-- ── شمارشِ Exit VPS به تفکیکِ کشورِ خروج ── --}}
@if($total > 0)
<div class="ad-panel" style="margin-top:16px">
  <div class="ad-panel-h"><h3>به تفکیکِ کشورِ خروج ({{ fa_num($total) }})</h3></div>
  <div style="display:flex;flex-wrap:wrap;gap:10px;padding:0 18px 18px">
    @foreach($countrySummary as $c)
      <span class="ad-badge" style="background:rgba(34,211,238,.14);color:var(--text);font-size:13px;padding:8px 13px">
        {{ $c['flag'] }} {{ $c['name'] }} — {{ fa_num($c['count']) }}
      </span>
    @endforeach
  </div>
</div>
@endif

{{-- ── جدولِ Exit VPSها ── --}}
<div class="ad-panel" style="margin-top:16px">
  <div class="ad-panel-h"><h2>Exit VPSها</h2></div>

  @if($total === 0)
    <p style="padding:16px 18px;color:var(--dim);font-size:13.5px">هنوز Exit VPSی نیست.</p>
  @else
    <div class="ex-controls" id="ex-controls" hidden>
      <label>جست‌وجو<input id="ex-search" type="search" placeholder="نام، کد مشتری، IP، پورت یا VMID" autocomplete="off"></label>
      <label>کشور خروج<select id="ex-country"><option value="">همه کشورها</option></select></label>
      <label>وضعیت<select id="ex-status"><option value="">همه وضعیت‌ها</option></select></label>
      <label>گروه ماشین<select id="ex-owner"><option value="">همه ماشین‌ها</option><option value="customer">دارای مشتری</option><option value="none">بدون مشتری</option><option value="protected">محافظت‌شده</option><option value="missing">بدون پورت</option></select></label>
    </div>
    <div class="ex-count" hidden><span id="ex-count" role="status"></span><button type="button" class="ex-reset">پاک کردن فیلترها</button></div>
    <div class="ex-scroll">
      <table class="ad-table" id="ex-list" data-no-enhance aria-label="ماشین‌های اکسیت">
        <thead><tr>
          <th>کشورِ خروج</th><th>آی‌پیِ داخلی</th><th>دسترسیِ عمومی</th><th>پورت</th>
          <th>وضعیت</th><th>مشتری</th><th>شبکهٔ داخلی</th><th>سوییچِ کشور</th><th></th>
        </tr></thead>
        <tbody>
          @foreach($rows as $r)
            <tr data-country="{{ $r['country_name'] }}" data-status="{{ $r['status_label'] }}" data-port="{{ $r['port'] }}" data-flags="{{ filled($r['customer_name']) ? 'customer' : 'none' }} {{ $r['protected'] ? 'protected' : '' }} {{ $r['port'] <= 0 ? 'missing' : '' }}">
              <td data-label="کشور خروج" style="white-space:nowrap">{{ $r['flag'] }} {{ $r['country_name'] }} <small dir="ltr" style="color:var(--muted)">VMID {{ $r['ref'] }}</small>@if($r['protected'])<span title="خطِ‌قرمز" style="color:#ff6b6b"> 🔴</span>@endif</td>
              <td data-label="آی‌پی داخلی" dir="ltr" style="font-size:12.5px">
                {{ $r['ipv4'] !== '' ? $r['ipv4'] : '—' }}
                @if(($r['kind'] ?? 'qemu') === 'lxc')
                  <span dir="rtl" class="ad-badge" style="background:rgba(167,139,250,.16);color:#a78bfa;font-size:11px;margin-inline-start:6px">کانتینر</span>
                @endif
              </td>
              <td data-label="دسترسی عمومی" dir="ltr" style="font-size:12.5px;color:var(--muted)">{{ $r['public_host'] !== '' ? $r['public_host'] : '—' }}</td>
              <td data-label="پورت">
                @if($r['protected'])
                  <span style="font-size:12px;color:var(--dim)">{{ $r['port'] > 0 ? fa_num($r['port']) : '—' }}</span>
                @else
                  <form method="post" action="{{ route('admin.exit-infra.port', $r['id']) }}" style="display:flex;gap:5px;align-items:center">
                    @csrf
                    <input type="number" name="port" min="1" max="65535" value="{{ $r['port'] > 0 ? $r['port'] : '' }}" placeholder="خودکار" dir="ltr"
                           style="width:74px;background:rgba(148,163,184,.10);color:var(--text);border:1px solid rgba(148,163,184,.3);border-radius:7px;padding:5px 7px;font-size:12px">
                    <button type="submit" title="ثبتِ پورت" class="ad-badge"
                            style="background:rgba(148,163,184,.16);color:var(--text);border:0;cursor:pointer;font-size:12px;padding:5px 8px">↵</button>
                  </form>
                @endif
              </td>
              <td data-label="وضعیت"><span class="ad-badge" style="background:{{ $r['status_color'] }}22;color:{{ $r['status_color'] }}">{{ $r['status_label'] }}</span></td>
              <td data-label="مشتری" style="font-size:12.5px">
                @if($r['customer_name'])
                  {{ $r['customer_name'] }}
                  <div dir="ltr" style="font-size:11.5px;color:var(--dim)">{{ $r['customer_code'] }}</div>
                @else
                  <span style="color:var(--dim)">— بی‌مشتری</span>
                @endif
              </td>
              {{-- دسترسی به شبکهٔ داخلی --}}
              <td data-label="شبکه داخلی" style="white-space:nowrap">
                @php $lanLive = ($agents['guestpolicy']['seen'] ?? null) !== null; @endphp
                @if($r['protected'])
                  <span style="font-size:12px;color:var(--dim)">🔴 خطِ‌قرمز</span>
                @elseif(! $lanLive)
                  {{-- 🔴 عاملی این سیاست را نمی‌خوانَد؛ سوییچِ فعال یعنی وعدهٔ دروغ --}}
                  <span class="ad-badge" title="عاملِ میزبان هنوز /agent/guestpolicy را نخوانده است"
                        style="background:rgba(148,163,184,.14);color:var(--dim);font-size:11.5px">اعمال‌نشدنی</span>
                @else
                  <form method="post" action="{{ route('admin.exit-infra.lan', $r['id']) }}" style="display:inline">
                    @csrf
                    <input type="hidden" name="lan" value="{{ $r['lan'] ? 0 : 1 }}">
                    <button type="submit" class="ad-badge"
                            data-confirm="دسترسیِ «{{ $r['ipv4'] ?: $r['id'] }}» به شبکهٔ داخلی {{ $r['lan'] ? 'بسته' : 'باز' }} شود؟"
                            data-confirm-ok="{{ $r['lan'] ? 'ببند' : 'باز کن' }}"
                            style="border:0;cursor:pointer;font-size:11.5px;padding:5px 9px;{{ $r['lan']
                                ? 'background:rgba(52,211,153,.16);color:#34d399'
                                : 'background:rgba(255,107,107,.16);color:#ff6b6b' }}">
                      {{ $r['lan'] ? 'باز' : 'بسته' }}
                    </button>
                  </form>
                  @unless($r['lan_explicit'])
                    <div style="font-size:10.5px;color:var(--dim);margin-top:3px">پیش‌فرض</div>
                  @endunless
                @endif
              </td>
              <td data-label="تغییر کشور">
                @if($r['protected'])
                  <span title="خطِ‌قرمز — از پنل تغییر نمی‌کند" style="font-size:12px;color:#ff6b6b">🔴 قفل</span>
                @else
                  <form method="post" action="{{ route('admin.exit-infra.country', $r['id']) }}"
                        style="display:flex;gap:6px;align-items:center;flex-wrap:nowrap">
                    @csrf
                    <select name="country" dir="ltr"
                            style="background:rgba(148,163,184,.10);color:var(--text);border:1px solid rgba(148,163,184,.3);border-radius:8px;padding:5px 8px;font-size:12.5px">
                      @foreach($exitOptions as $opt)
                        <option value="{{ $opt['code'] }}" @selected($r['exit_cc'] === $opt['code'])>{{ $opt['flag'] }} {{ $opt['name'] }}</option>
                      @endforeach
                    </select>
                    <button type="submit" class="ad-badge"
                            style="background:rgba(34,211,238,.16);color:var(--text);border:0;cursor:pointer;font-size:12.5px;padding:6px 12px">اعمال</button>
                    @if($r['exit_override'])
                      <span title="کشور با override دستی تعیین شده" style="font-size:11px;color:var(--dim)">دستی</span>
                    @endif
                  </form>
                @endif
              </td>
              <td data-label="عملیات">
                @if($r['is_orphan'] && ! $r['protected'])
                  <form method="post" action="{{ route('admin.exit-infra.detach', $r['id']) }}" style="display:inline"
                        data-confirm="«{{ $r['ipv4'] ?: $r['id'] }}» از فهرستِ اکسیت حذف شود؟ (خودِ VM دست‌نخورده می‌ماند)" data-confirm-danger data-confirm-ok="حذف">
                    @csrf
                    <button type="submit" class="ad-badge" title="حذف از فهرست (نه از Proxmox)"
                            style="background:rgba(255,107,107,.13);color:#ff6b6b;border:0;cursor:pointer;font-size:11.5px;padding:5px 9px">حذف از فهرست</button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
<script>
(() => {
  const $ = id => document.getElementById('ex-' + id);
  const table = $('list');
  if (!table) return;
  const body = table.tBodies[0], rows = Array.from(body.rows);
  const digits = s => s.replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15));
  const norm = s => digits(s).toLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\s\u200c]+/g,' ').trim();
  const search = $('search'), country = $('country'), status = $('status'), owner = $('owner');
  const label = (r,i) => r.cells[i].textContent.trim();
  const fill = (el,key) => [...new Set(rows.map(r => r.dataset[key]))].sort((a,b)=>a.localeCompare(b,'fa')).forEach(v=>el.add(new Option(v,v)));
  fill(country,'country'); fill(status,'status');
  const values = new Map(rows.map(r => [r,norm([0,1,2,4,5].map(i=>label(r,i)).join(' ')+' '+r.dataset.port)]));
  const fmt = n => n.toLocaleString('fa-IR');
  function filter(){
    const terms = norm(search.value).split(' ');
    let count = 0;
    rows.forEach(r => {
      const d = r.dataset;
      r.hidden = !(terms.every(t=>values.get(r).includes(t)) && (!country.value || d.country===country.value)
        && (!status.value || d.status===status.value) && (!owner.value || d.flags.split(' ').includes(owner.value)));
      if (!r.hidden) count++;
    });
    $('count').textContent = count ? fmt(count)+' از '+fmt(rows.length)+' ماشین' : 'ماشینی با این مشخصات پیدا نشد';
  }
  $('controls').hidden = $('count').parentElement.hidden = false;
  search.addEventListener('input',filter);
  [country,status,owner].forEach(el=>el.addEventListener('change',filter));
  document.querySelector('.ex-reset').onclick = () => {
    search.value = country.value = status.value = owner.value = '';
    filter(); search.focus();
  };
  const collator = new Intl.Collator('fa',{numeric:true});
  const headers = Array.from(table.tHead.rows[0].cells);
  headers.slice(0,6).forEach((th,i)=>{
    const button = document.createElement('button');
    button.type = 'button'; button.textContent = th.textContent;
    th.replaceChildren(button);
    button.onclick = () => {
      const asc = th.getAttribute('aria-sort') !== 'ascending';
      headers.forEach(h=>h.removeAttribute('aria-sort'));
      th.setAttribute('aria-sort',asc?'ascending':'descending');
      const key = r => i===3 ? r.dataset.port : norm(label(r,i));
      rows.sort((a,b)=>(asc?1:-1)*collator.compare(key(a),key(b))).forEach(r=>body.append(r));
    };
  });
  filter();
})();
</script>
@endsection
