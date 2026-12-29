@extends('panel.layout')
@section('title', __('ui.cs_title'))

@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/service-workspaces.css') }}">
<link rel="stylesheet" href="{{ asset_ver('assets/css/workspace-motion.css') }}">
<link rel="stylesheet" href="{{ asset_ver('assets/css/cloud-request.css') }}">
<script src="{{ asset_ver('assets/js/gpu-request-expiry.js') }}" defer></script>
@endpush

{{-- Live customer server details. Pending requests use their own presentation;
     provider identity remains private throughout this view. --}}

@section('panel')
@include('account.partials.n8n-access')
@if(\App\Services\Cloud\ManagedCommunityCatalog::handles($service))
  <section class="pnl-card" dir="rtl">
    <h2>مدیریت فضای گفت‌وگو</h2>
    @if($service->status === 'active' && $service->provision_status === 'done' && data_get($instance?->meta, 'community.state') === 'ready')
      <p>برای مدیریت کانال‌ها، نقش اعضا و دعوت از دوستان، وارد فضای گفت‌وگوی اختصاصی خودت شو.</p>
      <p dir="ltr"><a class="pnl-btn primary" href="{{ $instance->webUrl() }}" target="_blank" rel="noopener noreferrer">ورود به فضای گفت‌وگو ↗</a>
        <a class="pnl-btn" href="{{ $instance->webUrl() }}/admin" target="_blank" rel="noopener noreferrer">ورود به پنل مدیریت ↗</a></p>
      <p dir="ltr"><code class="cs-copy" data-copy="{{ $instance->webUrl() }}">{{ $instance->webUrl() }}</code></p>
      <form method="post" action="{{ lroute('account.cloud.community-access', $service) }}">@csrf
        <button class="pnl-btn" type="submit">مشاهدهٔ امن اطلاعات ورود مدیر</button>
      </form>
      <p><a href="{{ lroute('community.show') }}#community-downloads">دانلود برنامهٔ ویندوز و اندروید و راهنمای اتصال</a></p>
      <a href="{{ $instance->webUrl() }}/brand/software.html">مجوزهای نرم‌افزار و کد منبع</a>
    @elseif($service->status === 'awaiting_provision')
      <p>فضای گفت‌وگو در حال آماده‌سازی است. پس از بررسی اتصال، نشانی سرور و اطلاعات ورود را همین‌جا می‌بینید.</p>
    @endif
  </section>
@endif

@php
  $inst  = $instance;
  $specs = (array) ($inst->specs ?? []);
  $loc   = $inst?->location();
  $osLbl = $osList->firstWhere('key', $inst?->image_key)?->label
           ?? $appList->firstWhere('key', $inst?->image_key)?->label
           ?? ($inst === null && str_starts_with((string) $service->cloud_image_key, 'gpu-')
               ? \App\Models\CloudImage::where('provider', 'salad')->where('key', $service->cloud_image_key)->value('label') : null)
           ?? ($inst->image_key ?? '—');

  /* ═══ 🔴 «آماده» یک تعریف دارد و از مدل می‌آید ═══
     قبلاً این صفحه فقط `status === 'building'` را «در حالِ ساخت» می‌شمرد. ولی
     زیرساختِ دوم در حینِ ساخت `activating` می‌گوید و نگاشتِ ما هر رشتهٔ ناشناخته
     را `unknown` می‌کند — که در آن شرط **نمی‌افتاد**. نتیجه همان چیزی بود که
     کارفرما دید: پنل چیدمانِ «تحویل‌شده» را با `IP: —` نشان می‌داد در حالی که
     ماشین هنوز ساخته نشده بود.
     حالا وارونه است: صفحه فقط وقتی چیدمانِ تحویل را نشان می‌دهد که مدل بگوید
     تحویل شده (وضعیتِ زندهٔ زیرساخت + وجودِ IP). «نمی‌دانم» ⇒ در حالِ ساخت. */
  $ready    = (bool) $inst?->isDelivered();
  $stage    = $inst?->stage() ?? 'ordered';
  $stageIdx = $inst?->stageIndex() ?? 0;

  /* خطِ GPU: ایمیج باید روی گرهٔ کارت گرافیک دانلود شود — «کمتر از دو دقیقه»ی
     VPS این‌جا دروغ است (واقعیت ۵ تا ۳۰ دقیقه). image_key در لحظهٔ ساخت روی
     نمونه هست؛ اگر هنوز نمونه نداریم از خودِ سرویس می‌خوانیم. */
  $gpuLine = str_starts_with((string) ($inst->image_key ?? $service->cloud_image_key ?? ''), 'gpu-');
  $dedicatedGpu = \App\Services\Cloud\RobotGpuSales::handles($service);
  $capacityOrder = (array) data_get($service->provision_meta, 'gpu_capacity_order', []);
  $capacityDisplayState = \App\Services\Cloud\GpuCapacityOrders::displayState($service);
  $capacityWaiting = ($capacityOrder['version'] ?? null) === 1
      && $service->provision_status === \App\Services\Cloud\GpuCapacityOrders::WAIT;
  $gpuAwaitingInvoice = ($capacityOrder['version'] ?? null) === 1
      && ($capacityOrder['state'] ?? '') === 'awaiting_payment' && $service->status === 'pending';
  if ($capacityWaiting) { $stage = 'allocating'; $stageIdx = 2; }
  $fundingExpired = ($capacityOrder['closed_reason'] ?? '') === 'payment_expired';
  $closed = in_array($service->status, \App\Models\Service::DEAD_STATUSES, true);
  $ready = $ready && ! $closed;
  $deliveryIssue = \App\Services\Cloud\CloudOrderIssue::kind($service, $inst);
  // An unresolved restart may hold a reservation even while status is off.
  // Surface the normal guarded Stop for an already delivered active service;
  // never clear the reservation in the view.
  $pendingGpuRestart = $ready && $inst->isGpuApp()
      && $inst->provider === 'salad' && $inst->status === 'off'
      && $service->status === 'active' && $service->provision_status === 'done'
      && $service->isHourly() && (bool) $service->cloudPlan?->is_interruptible
      && filled($inst->provider_ref) && in_array('off', $powerActions ?? [], true)
      && \App\Services\Cloud\HourlyGpuStart::pending($service) > 0;

  /* مرحله‌ها — هر چهار مرحله از یک واقعیتِ قابلِ اثبات می‌آیند.
     🔴 عمداً هیچ درصدی نیست. مشتری‌ای که روی «۷۰٪» گیر کند نتیجه می‌گیرد سایت
     خراب است؛ همان قاعدهٔ صفحهٔ /status این پروژه. */
  $steps = [
    ['k' => 'ordered',   't' => __('ui.cs_stage_ordered'),   'd' => __('ui.cs_stage_ordered_d')],
    // خطِ GPU ماشینِ مجازی و «نصبِ سیستم‌عامل» ندارد؛ توضیحِ VPS آن‌جا دروغ است
    ['k' => 'building',  't' => __('ui.cs_stage_building'),  'd' => __($gpuLine ? 'ui.cs_stage_building_gpu_d' : 'ui.cs_stage_building_d')],
    ['k' => 'finishing', 't' => __('ui.cs_stage_finishing'), 'd' => __('ui.cs_stage_finishing_d')],
    ['k' => 'ready',     't' => __('ui.cs_stage_ready'),     'd' => __('ui.cs_stage_ready_d')],
  ];
  if ($gpuLine) {
    $steps = collect(['ordered', 'preparing', 'allocating', 'downloading', 'starting', 'ready'])
      ->map(fn($step) => ['k' => $step, 't' => __('ui.cs_stage_'.$step), 'd' => __('ui.cs_gpu_step_'.$step)])->all();
  }
  $gpuIdle = $gpuIdle ?? null;
@endphp

{{-- ═══ رشته‌های JS سه‌زبانه ═══
     پیام‌های داینامیکِ اسکریپتِ پایینِ صفحه از window.T خوانده می‌شوند تا هیچ
     متنِ فارسیِ سخت‌کدی در JS نماند. آرایه را در یک بلوکِ php می‌سازیم (نه
     درون‌خطی در دستورِ json) چون آرایهٔ درون‌خطی پارسرِ Blade را می‌شکند.

     🔴 و نامِ آن دستورها را این‌جا **با علامتِ @ ننویس** — حتی داخلِ همین کامنت.

     نسخهٔ قبلیِ همین توضیح، کلِ سربرگِ صفحه را خورد. Blade پیش از هر کاری
     بلوک‌های خامِ php را بیرون می‌کشد و آن جستجو **داخلِ کامنت‌ها را هم
     می‌بیند**؛ پس نامِ دستور در متنِ توضیح، یک «شروعِ بلوک»ِ واقعی شمرده شد و به
     پایان‌بندِ چند خط پایین‌تر جفت خورد. هرچه بینشان بود بی‌صدا حذف شد: بلوکِ
     رشته‌های JS، اسکریپتِ window.T، و کلِ `<div class="pnl-head">`.

     صفحه ۲۰۰ می‌داد و هیچ خطایی نبود. تنها بازمانده یک `</div>`ِ یتیم بود که
     `.pnl-main` را زودتر می‌بست؛ در نتیجه `</div>`ِ بعدیِ layout به‌جای آن
     `.pnl-layout` را می‌بست و `<aside class="pnl-side">` از گرید بیرون می‌افتاد
     و به تهِ صفحه سُر می‌خورد. کارفرما: «کاملاً بهم خورده».
     نگهبانش: tests/Feature/CloudServerPageLayoutTest.php --}}
@php
  $T = [
    'gpu_phase_checking' => __('ui.cs_gpu_phase_checking'),
    'gpu_phase_pulling_no_pct' => __('ui.cs_gpu_phase_pulling_no_pct'),
    'copied'            => __('ui.cs_js_copied'),
    'pw_show'           => __('ui.cs_pw_show'),
    'pw_hide'           => __('ui.cs_pw_hide'),
    'last_check_now'    => __('ui.cs_js_last_check_now'),
    'traffic_month'     => __('ui.cs_js_traffic_month'),
    'chart_aria'        => __('ui.cs_js_chart_aria'),
    'chart_none'        => __('ui.cs_js_chart_none'),
    'chart_unavailable' => __('ui.cs_js_chart_unavailable'),
    'last_value'        => __('ui.cs_js_last_value'),
    'pct'               => __('ui.cs_js_pct'),
    // ── ریزمرحله‌های ساختِ GPU (از دادهٔ زندهٔ زیرساخت، نه حدس) ──
    'gpu_phase_pulling'     => __('ui.cs_gpu_phase_pulling'),
    'gpu_phase_allocating'  => __('ui.cs_gpu_phase_allocating'),
    'gpu_phase_downloading' => __('ui.cs_gpu_phase_downloading'),
    'gpu_phase_downloading_pct' => __('ui.cs_gpu_phase_downloading_pct'),
    'gpu_phase_creating'    => __('ui.cs_gpu_phase_creating'),
    'gpu_phase_starting'    => __('ui.cs_gpu_phase_starting'),
    'gpu_phase_gateway'     => __('ui.cs_gpu_phase_gateway'),
    'gpu_elapsed'           => __('ui.cs_gpu_elapsed'),
    'idle_running'          => __('gpu-idle.running'),
    'idle_checking'         => __('gpu-idle.checking'),
    'idle_countdown'        => __('gpu-idle.countdown'),
    'idle_preview'          => __('gpu-idle.preview'),
    'idle_due'              => __('gpu-idle.due'),
    'idle_remaining'        => __('gpu-idle.remaining'),
  ];
@endphp
<script>window.T = @json($T);</script>

@php
  $swReady = $ready && ! $deliveryIssue;
  $irWorkspace = $inst?->provider === 'arvan' && \App\Services\Customer\PersianCloudSales::allows();
  $irLocked = $inst?->provider === 'arvan' && (in_array($reinstallState ?? null, ['pending','review'], true) || !empty($inRescue));
  $swRenew = $swReady && app(\App\Services\Billing\ServiceRenewals::class)->eligible($service);
  $swBilling = !empty($cycleConvert) || !empty($creditOut);
@endphp
<div class="sn-workbench sw-cloud">
  <header class="sw-hero">
    <div class="pnl-head">
      <div class="sw-intro">
        <nav class="blog-crumbs">
      {{-- ⚠️ `lroute` و نه `route`: نسخهٔ خام، مشتریِ /en و /tr را به پنلِ
           فارسی می‌انداخت. --}}
      <a href="{{ lroute('account.home') }}">{{ __('ui.cs_crumb_panel') }}</a><span>/</span>
      <a href="{{ lroute('account.servers') }}">{{ __('ui.cs_crumb_services') }}</a><span>/</span>
      <span>{{ __('ui.cs_crumb_cloud') }}</span>
    </nav>
        <div class="sw-title">
          <h1>{{ \App\Support\PanelText::text($service->name) }}</h1>
          <span class="pnl-pill {{ ($deliveryIssue || (! $closed && ($capacityWaiting || $gpuAwaitingInvoice))) ? 'warn' : ($inst?->status === 'running' ? 'ok' : '') }}" id="st-pill" role="status"
        style="font-size:12.5px;padding:7px 15px;color:{{ ($deliveryIssue || (! $closed && ($capacityWaiting || $gpuAwaitingInvoice))) ? 'var(--warn)' : ($inst?->statusColor() ?? 'var(--dim)') }}">
    {{-- تا پیش از تحویل، نشانگر **مرحله** را می‌گوید نه رشتهٔ خامِ زیرساخت؛
         وگرنه مشتری روی سرورِ در حالِ ساخت کلمهٔ «نامشخص» می‌دید. --}}
    {{ $deliveryIssue ? __('cloud-order.'.$deliveryIssue.'.label') : ($closed ? __($fundingExpired ? 'ui.gpu_order_expired' : 'ui.cs_closed_h') : (($capacityWaiting || $gpuAwaitingInvoice) ? __('ui.gpu_order_'.$capacityDisplayState) : ($ready ? $inst->statusLabel() : ($inst ? __('ui.cs_stage_'.$stage) : __('ui.cs_status_preparing'))))) }}
  </span>
        </div>
        <p>
      {{-- برای GPU نشانیِ دروازه، نه `ssh_ip`ِ زیرساخت (بدنهٔ صفحه از قبل
           پشتِ $gpuApp بود ولی همین سربرگ جا مانده بود). --}}
      @if($inst?->isGpuApp())
        @if(! \App\Services\Cloud\GpuWorkspace::isNotebook($inst) && $inst->accessHost())<span dir="ltr">{{ $inst->accessHost() }}</span> · @endif
      @elseif($inst?->address())<span dir="ltr">{{ $inst->address() }}</span> · @endif
      @if($loc){{ $loc->label() }} · @endif{{ \App\Support\PanelText::text($osLbl) }}
    </p>
        @if($swReady)
          <nav class="sw-jump" aria-label="{{ __('ui.pnl_quick') }}">
            @if($irWorkspace)<a href="#sn-recovery"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9a9 9 0 1 1 1 9M3 3v6h6M12 8v5l3 2"/></svg>نصب و بازیابی</a>@endif
            <a href="#sw-access"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM7 8l4 4-4 4m6 0h4"/></svg>{{ __('ui.cs_access_h') }}</a>
            <a href="#sw-controls"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v9M6.5 5a9 9 0 1 0 11 0"/></svg>{{ __('ui.cs_ctrl_h') }}</a>
            @if($swRenew)<a href="#billing-renewal"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2 7M3 5v6h6M12 7v5l3 2"/></svg>{{ __('ui.sr_title') }}</a>@endif
            @if($swBilling)<a href="#billing-mode"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zM2 10h20M6 15h4"/></svg>{{ __('panel.cycle_convert_h') }}</a>@endif
            @if($caps['metrics'] ?? false)<a href="#sw-monitor"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12h5l4-9 4 18 3-9h4"/></svg>{{ __('ui.cs_cpu_usage_h') }}</a>@endif
          </nav>
        @endif
      </div>
      <svg class="sw-art" viewBox="0 0 254 154" fill="none" aria-hidden="true">
        <defs>
          <linearGradient id="sw-edge" x2="1" y2="1"><stop stop-color="#66f3d9"/><stop offset="1" stop-color="#458eff"/></linearGradient>
          <linearGradient id="sw-glass" x2=".8" y2=".6"><stop stop-color="#2abbd8" stop-opacity=".85"/><stop offset="1" stop-color="#143a6b" stop-opacity=".93"/></linearGradient>
          <g id="sw-layer" stroke="url(#sw-edge)" stroke-width="1.5" stroke-linejoin="round">
            <path d="M66 39v17l61 29 61-29V39Z" fill="#123255"/>
            <path d="M66 39l61-29 61 29-61 29z" fill="url(#sw-glass)"/>
            <path d="M127 68v17m-53-33 22 10m45 5 36-17" stroke-linecap="round"/>
            <path d="M104 66l.4.2m6 2.8.4.2" stroke="#75f7d1" stroke-width="3.5" stroke-linecap="round"/>
          </g>
        </defs>
        <g stroke="url(#sw-edge)" stroke-linejoin="round" stroke-width="1.4">
          <path d="M53 109l74 36 74-36-74-36z" opacity=".53"/>
          <path class="wm-wire" d="M6 73l51 24m-31 34 31-15M193 75l46-22m-44 51 35 17M46 35l23 11" stroke-dasharray="3 5"/>
          <path d="M39 66l29 14m121 6 37-18m-99 61v15"/>
        </g>
        <use href="#sw-layer" y="46"/><use href="#sw-layer" y="23"/><use href="#sw-layer"/>
        <g fill="#91ffed" class="wm-leds">
          <circle cx="111" cy="69" r="3.6"/>
          <circle cx="111" cy="92" r="3.6"/>
          <circle cx="111" cy="115" r="3.6"/>
        </g>
        <g stroke="#aefff9" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
          <path d="M105 42h38q11-2 7-8-3-4-10-4-4-6-15-5-8 1-11 6-14 0-14 6 0 4 5 5Z" fill="#51eeda" fill-opacity=".09" transform="translate(0 5)"/>
        </g>
        <g fill="#44dbc9"><circle cx="40" cy="66" r="3.2"/><circle class="wm-halo wm-offset" cx="40" cy="66" r="8" opacity=".15"/><circle cx="230" cy="121" r="3"/>
          <circle cx="127" cy="145" r="3"/><circle cx="226" cy="68" r="3.3"/><circle class="wm-halo" cx="226" cy="68" r="9" opacity=".16"/></g>
      </svg>
    </div>
    @if($swReady)
      <dl class="sw-specs" aria-label="{{ __('ui.cs_specs_h') }}">
        <div>
          <dt><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM9 9h6v6H9zM8 1v3m8-3v3M8 20v3m8-3v3M1 8h3m-3 8h3M20 8h3m-3 8h3"/></svg>{{ __('ui.cs_cpu') }}</dt>
          <dd>{{ isset($specs['vcpu']) ? fa_num($specs['vcpu']).' '.__('ui.cs_cores') : '—' }}</dd>
        </div>
        <div>
          <dt><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 5h20v12H2zM6 9v4m4-4v4m4-4v4m4-4v4M5 17v3m4-3v3m6-3v3m4-3v3"/></svg>{{ __('ui.cs_ram') }}</dt>
          <dd><bdi dir="ltr">{{ isset($specs['ram_mb']) ? fa_num(round($specs['ram_mb'] / 1024, 1)).' GB' : '—' }}</bdi></dd>
        </div>
        <div>
          <dt><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14l3 10v4a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-4zM2 14h20M6 17h1m3 0h1"/></svg>{{ __('ui.cs_disk') }}</dt>
          <dd><bdi dir="ltr">{{ isset($specs['disk_gb']) ? fa_num($specs['disk_gb']).' GB '.strtoupper($specs['disk_type'] ?? '') : '—' }}</bdi></dd>
        </div>
        <div>
          <dt><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 20V4m-5 5 5-5 5 5m5-5v16m5-5-5 5-5-5"/></svg>{{ __('ui.cs_traffic') }}</dt>
          <dd><bdi dir="ltr" id="tr-used">{{ !isset($specs['traffic_gb']) ? '—' : ($specs['traffic_gb'] > 0 ? fa_num(round($specs['traffic_gb'] / 1024, 1)).' TB' : __('ui.cs_traffic_fair')) }}</bdi></dd>
        </div>
      </dl>
      <div class="sw-account">
        @if($service->isHourly())
          <span><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2"/></svg>{{ __('ui.srv_hourly') }}
            @if(($service->hourly_rate_irt ?? 0) > 0)<b>{{ cloud_hourly_price((int) $service->hourly_rate_irt) }}{{ __('ui.cvb_hourly_per') }}</b>@endif
          </span>
        @else
          <span><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2"/></svg>{{ __('ui.cs_next_due') }} <b>{{ $service->next_due_at ? sdate($service->next_due_at) : '—' }}</b></span>
        @endif
        <a href="{{ lroute('account.invoices') }}"><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h12v20l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6M9 15h3"/></svg>{{ __('ui.cs_invoices') }}</a>
      </div>
    @endif
  </header>

{{-- همان قالبِ اعلانِ بقیهٔ صفحاتِ پنل (pnl-sec با رنگِ حاشیه) — کلاسِ تازه
     نمی‌سازیم چون کلاسِ نبود، بی‌هیچ خطایی بی‌استایل رندر می‌شود. --}}
@if(session('ok'))
  <div class="pnl-sec" style="border-color:var(--ok-line)">
    <div class="pnl-sec-b" style="color:var(--ok);font-size:13.5px">{{ \App\Support\PanelText::text(session('ok')) }}</div>
  </div>
@endif
{{-- ReleaseGate renders every sitemap URL in-process; keep this partial safe when
     a caller has no web-session error bag (for example CLI audits). --}}
@if(isset($errors) && $errors->any())
  <div class="pnl-sec" style="border-color:var(--danger-line)">
    <div class="pnl-sec-b" style="color:var(--danger);font-size:13.5px;line-height:2">{{ \App\Support\PanelText::text($errors->first()) }}</div>
  </div>
@endif

@if($gpuIdle)
<section class="pnl-sec" id="gpu-idle-retention">
  <div class="pnl-sec-h"><h2>{{ __('gpu-idle.title') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="dm-note">{{ __(config('gpu_idle.enforce', false) ? 'gpu-idle.policy' : 'gpu-idle.preview_policy') }}</p>
    <p id="gpu-idle-state" aria-live="polite" style="margin:12px 0 6px">{{ __('gpu-idle.checking') }}</p>
    <div id="gpu-idle-clock-wrap" hidden>
      <output id="gpu-idle-clock" style="font-size:22px;font-weight:700;font-variant-numeric:tabular-nums;color:var(--warn)"></output>
      <p class="dm-note" style="margin-top:8px">{{ __('gpu-idle.delete_at') }} <time id="gpu-idle-date"></time></p>
    </div>
  </div>
</section>
@endif

{{-- ═══ سرور در حالِ ساخت — تجربهٔ زنده ═══
     مشتری پول داده و چیزی نمی‌بیند؛ اگر این حالت را صریح نگوییم، فکر می‌کند
     خرید ناموفق بوده و تیکت می‌زند.

     ⚠️ همان الگوی پنلِ پرداختِ رمزارز (`cy-box` در account/invoice.blade.php):
     صفحه **خودش تصمیم نمی‌گیرد** آماده شده یا نه — فقط وضعیتی را که سرور
     می‌گوید نشان می‌دهد. حکم مالِ زیرساخت است. الگوی دوم نمی‌سازیم. --}}
@if($closed)
  <section class="pnl-sec" data-gpu-closed>
    <div class="pnl-sec-h"><h2>{{ __($fundingExpired ? 'ui.gpu_request_expired_h' : 'ui.cs_closed_h') }}</h2></div>
    <div class="pnl-sec-b">
      <p class="cb-lead">{{ __($fundingExpired ? 'ui.gpu_request_expired_p' : (data_get($service->provision_meta, 'gpu_delivery_recovery') ? 'ui.cs_closed_refund_p' : 'ui.cs_closed_p')) }}</p>
      <a class="pnl-btn" href="{{ lroute('account.services') }}">{{ __('ui.svc_page_title') }}</a>
    </div>
  </section>
@elseif($deliveryIssue)
  @include('account.partials.cloud-order-issue', ['orderIssue' => $deliveryIssue, 'issueService' => $service])
@elseif(! $ready && $gpuAwaitingInvoice)
  <section class="pnl-sec" data-gpu-payment-wait>
    <div class="pnl-sec-h"><h2>{{ __('ui.gpu_order_awaiting_payment') }}</h2></div>
    <div class="pnl-sec-b">
      <p>{{ __('ui.gpu_wait_cycle') }}</p>
      @php $capacityInvoice = $service->invoices()->whereIn('status', \App\Models\Invoice::OPEN_STATUSES)->latest()->first(); @endphp
      @if($capacityInvoice)
        <a class="pnl-btn" href="{{ lroute('account.invoice', $capacityInvoice) }}">{{ __('ui.gpu_pay_invoice') }}</a>
      @endif
    </div>
  </section>
@elseif(! $ready && $capacityWaiting)
  @include('account.partials.gpu-capacity-wait')
@elseif(! $ready && $service->provision_status === 'manual')
  {{-- ═══ 🔴 نگه‌داشته‌شده برای بازبینی ═══

       چهار جملهٔ بلوکِ «در حالِ ساخت» برای این حالت **وعدهٔ دروغ** بودند:
       «کمتر از دو دقیقه»، «وضعیت زنده به‌روز می‌شود»، «به‌محضِ آماده شدن ایمیل
       می‌رود»، «می‌توانید صفحه را ببندید». محافظ پیش از هر تماسی برمی‌گردد، پس
       هیچ‌کدام اتفاق نمی‌افتد و هیچ‌چیز هم زنده به‌روز نمی‌شود.

       ⚠️ علتِ محافظ این‌جا **نوشته نمی‌شود** — عددِ سقف نباید به بیرون درز کند.
       فقط مدیر آن را در اعلان و در تاریخچهٔ سرویس می‌بیند. --}}
  <section class="pnl-sec">
    <div class="pnl-sec-h">
      <h2>{{ __('ui.cs_hold_h') }}</h2>
    </div>
    <div class="pnl-sec-b">
      <p class="cb-lead">{{ __('ui.cs_hold_p') }}</p>
      <p class="cb-foot">{{ __('ui.cs_hold_next') }}</p>
    </div>
  </section>
@elseif(! $ready)
  <section class="pnl-sec">
    <div class="pnl-sec-h">
      <h2>{{ __('ui.cs_building_h') }}</h2>
      <span class="cb-live"><i></i>{{ __('ui.cs_build_live') }}</span>
    </div>
    <div class="pnl-sec-b">
      @if(app()->getLocale() === 'fa' && \App\Services\Cloud\ManagedCommunityCatalog::handles($service))
        <p class="cb-lead">سرور اختصاصی شما در حال آماده‌سازی است. راه‌اندازی برنامه، تنظیم آدرس و HTTPS و بررسی دسترسی مدیر چند مرحله دارد. پس از تأیید آماده‌بودن سرویس، اطلاعات ورود در همین صفحه نمایش داده می‌شود.</p>
      @else
      <p class="cb-lead">{!! __($dedicatedGpu ? 'dedicated_gpu.delivery_wait' : ($gpuLine ? (\App\Services\Cloud\GpuCapacityOrders::unpaid($service) ? 'ui.gpu_building_unpaid' : 'ui.cs_building_gpu_p') : 'ui.cs_building_p')) !!}</p>
      @endif

      <ol class="cb-steps" id="cb-steps" data-stage="{{ $stageIdx }}"
          data-status-url="{{ lroute('account.cloud.status', $service) }}">
        @foreach($steps as $i => $st)
          @php
            /* حالتِ اولیه در سمتِ سرور ساخته می‌شود، نه با جاوااسکریپت: اگر JS
               نرسد یا بلاک شود، مشتری باید همین حالا مرحلهٔ درست را ببیند. */
            $cls = $i < $stageIdx ? 'is-done' : ($i === $stageIdx ? 'is-now' : 'is-todo');
          @endphp
          <li class="cb-step {{ $cls }}" data-i="{{ $i }}">
            <span class="cb-dot" aria-hidden="true"></span>
            <span class="cb-txt">
              <b>{{ $st['t'] }}</b>
              <small>{{ $st['d'] }}</small>
            </span>
          </li>
        @endforeach
      </ol>

      @if($gpuLine)
        @php
          $initialBuild = (array) data_get($inst?->meta, 'gpu_build', []);
          $initialPhase = $initialBuild['phase'] ?? 'checking';
          $initialPct = $initialBuild['pull_pct'] ?? null;
          $initialKey = 'ui.cs_gpu_phase_'.$initialPhase;
          if ($initialPhase === 'pulling' && !is_int($initialPct)) { $initialKey = 'ui.cs_gpu_phase_pulling_no_pct'; }
          if ($initialPhase === 'downloading' && is_int($initialPct)) { $initialKey .= '_pct'; }
        @endphp
        {{-- ═══ پیشرفتِ زندهٔ ساختِ GPU ═══
             نوار و برچسب فقط از دادهٔ واقعیِ وضعیت پر می‌شوند
             (فیلدِ `build` پاسخِ status): درصدِ pulling عیناً از زیرساخت
             می‌آید و فازهای گره از state خودِ نمونه. تا دادهٔ تازه نرسد،
             چیزی جز زمانِ سپری‌شده نشان داده نمی‌شود — نه درصدِ حدسی. --}}
        <div id="gpu-prog" data-started="{{ $inst?->created_at?->timestamp ?? '' }}"
             style="margin-top:14px;padding:12px 14px;border:1px solid var(--line);border-radius:10px">
          <div style="display:flex;justify-content:space-between;gap:10px;font-size:12.5px;margin-bottom:8px">
            <span id="gpu-prog-label" style="color:var(--muted)">{{ __($initialKey, ['pct' => $initialPct]) }}</span>
            <span id="gpu-prog-elapsed" dir="auto" style="color:var(--dim);white-space:nowrap"></span>
          </div>
          <div style="height:8px;border-radius:6px;background:var(--line);overflow:hidden" role="progressbar"
               aria-label="{{ __('ui.cs_building_h') }}" aria-valuemin="0" aria-valuemax="100" id="gpu-prog-track" hidden>
            <i id="gpu-prog-bar" style="display:block;height:100%;width:0%;border-radius:6px;background:linear-gradient(90deg,#22d3ee,#34d399);transition:width .8s ease"></i>
          </div>
        </div>
      @endif

      <p class="cb-foot">{{ __('ui.cs_build_leave') }}</p>

      @if($inst?->last_error)
        <p class="cb-warn">{{ __('ui.cs_building_delay') }}</p>
      @endif
    </div>
  </section>
@else

<div @class(['sw-core', 'sw-stacked' => $gpuLine])>
<section class="pnl-sec" id="sw-access">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM7 8l4 4-4 4m6 0h4"/></svg>{{ __('ui.cs_access_h') }}</h2></div>
  <div class="pnl-sec-b">
    @php
      /*
      | خطِ GPU: برنامهٔ آماده روی دروازهٔ HTTPS — نه ماشینِ SSHدار.
      | نمایشِ «root» و فرمانِ ssh این‌جا دروغ است: نه رمزِ root وجود دارد نه
      | راهِ SSH. نشانی از accessHost می‌آید (برندشده اگر تنظیم شده باشد).
      */
      $gpuApp = str_starts_with((string) ($inst->image_key ?? ''), 'gpu-');
      $gpuHost = $gpuApp ? $inst->accessHost() : null;
      $notebook = \App\Services\Cloud\GpuWorkspace::isNotebook($inst);
      $gpuTok  = $gpuApp && ! $notebook ? $inst->accessToken() : null;
      $gpuUrl = $gpuHost ? 'https://'.$gpuHost : null;
      $windows = ! $gpuApp && $inst->isWindows();
      $windowsConsoleSetup = $windows && $inst->provider === 'arvan' && ! $inst->hasPassword()
          && ($caps['console'] ?? false)
          && $inst->arvanWindowsConsoleAvailable();
    @endphp

    @if($irLocked)
      <p role="status">{{ !empty($inRescue) ? 'حالت نجات فعال است. پس از خروج، دسترسی معمول سرور برمی‌گردد.' : (($reinstallState ?? null) === 'review' ? 'نتیجهٔ عملیات قطعی نیست. برای بررسی با پشتیبانی تماس بگیرید.' : 'عملیات سرور در حال بررسی است. دسترسی پس از تأیید نتیجه نمایش داده می‌شود.') }}</p>
      @if($irWorkspace)<a class="pnl-btn" href="#sn-recovery">مشاهدهٔ وضعیت</a>@endif
    @else
    @if($notebook)
      @include('account.partials.gpu-workspace')
    @elseif($gpuApp)
      <div class="cs-grid">
        <div class="cs-kv" style="grid-column:1/-1"><small>{{ __('ui.cs_gpu_endpoint') }}</small>
          @if($gpuUrl)
            <b dir="ltr" class="cs-copy" data-copy="{{ $gpuUrl }}">{{ $gpuUrl }}</b>
          @else
            <b>{{ __('ui.cs_gpu_endpoint_wait') }}</b>
          @endif
        </div>
        <div class="cs-kv"><small>{{ __('ui.cs_location') }}</small><b>@if($loc)@include('partials.flag', ['flagSrc' => $loc->flagSvg(), 'flagEmoji' => $loc->flagEmoji(), 'flagSize' => 18]) @endif{{ $loc?->label() ?? '—' }}</b></div>
      </div>

      @if($gpuUrl && $inst->status !== 'running')
        <p class="cb-warn" style="margin-top:12px">{{ __($pendingGpuRestart ? 'ui.cs_gpu_restart_pending_access' : 'ui.cs_gpu_access_off') }}</p>
      @elseif($gpuUrl)
        @if($gpuTok)
          <p class="cb-foot">{{ __('ui.cs_gpu_protected_address') }}</p>
        @endif
        <div class="cs-ssh" style="margin-top:12px">
          <small>{{ __('ui.cs_gpu_use_h') }}</small>
          @if($inst->image_key === 'gpu-ollama')
            @php
              // بدنه با json_encode ساخته می‌شود، نه رشتهٔ دست‌نویس — کوتیشن‌های
              // تو در تو یک بار همین‌جا صفحه را ۵۰۰ کرد. مدل همان پیش‌بارِ بوت
              // است تا مثال روی سرورِ تازه بی‌pull جواب بدهد.
              $gpuBody = json_encode(['model' => \App\Services\Cloud\SaladClient::OLLAMA_PRELOAD_MODEL, 'messages' => [['role' => 'user', 'content' => __('panel.sample_hello')]]], JSON_UNESCAPED_UNICODE);
              $gpuHdr  = $gpuTok ? " -H 'X-SN-Token: ".$gpuTok."'" : '';
              $gpuCmd = 'curl '.$gpuUrl.'/api/chat'.$gpuHdr." -d '".$gpuBody."'";
            @endphp
            <p style="margin:6px 0 8px;font-size:12.5px;color:var(--muted);line-height:1.9">{{ __('ui.cs_gpu_ollama_d') }}</p>
            <code dir="ltr" class="cs-copy" data-copy="{{ $gpuCmd }}" style="white-space:pre-wrap;word-break:break-all">{{ $gpuCmd }}</code>
          @elseif($inst->image_key === 'gpu-comfyui')
            @php
              // این ایمیج فقط API است (رَپرِ comfyui-api روی پورت ۳۰۰۰)؛ ریشهٔ
              // نشانی در مرورگر 404 می‌دهد — راهنمای «در مرورگر باز کن» یک بار
              // خودِ کارفرما را هم گمراه کرد. بدنه با json_encode، نه دست‌نویس.
              $gpuBody = json_encode(['input' => ['prompt' => 'a red apple on a wooden table']], JSON_UNESCAPED_SLASHES);
              $gpuHdr  = $gpuTok ? " -H 'X-SN-Token: ".$gpuTok."'" : '';
              $gpuCmd = 'curl '.$gpuUrl."/workflow/sd1.5/txt2img -H 'Content-Type: application/json'".$gpuHdr." -d '".$gpuBody."'";
            @endphp
            <p style="margin:6px 0 8px;font-size:12.5px;color:var(--muted);line-height:1.9">{{ __('ui.cs_gpu_comfy_d') }}</p>
            <code dir="ltr" class="cs-copy" data-copy="{{ $gpuCmd }}" style="white-space:pre-wrap;word-break:break-all">{{ $gpuCmd }}</code>
            <a class="btn btn-glass" dir="ltr" href="{{ $gpuUrl }}/docs{{ $gpuTok ? '?sn_token='.$gpuTok : '' }}" target="_blank" rel="noopener" style="margin-top:8px">{{ __('ui.cs_gpu_docs') }}</a>
          @else {{-- Generic GPU application, without notebook credentials. --}}
            <p style="margin:6px 0 0;font-size:12.5px;color:var(--muted);line-height:1.9">{{ __('ui.cs_gpu_generic_d') }}</p>
          @endif
        </div>
        @if($gpuTok)
          <div class="cs-ssh" style="margin-top:10px">
            <small>{{ __('ui.cs_gpu_gate_token') }}</small>
            <code dir="ltr" class="cs-copy" data-copy="{{ $gpuTok }}" style="white-space:pre-wrap;word-break:break-all">{{ $gpuTok }}</code>
          </div>
        @endif
        <p style="margin:10px 0 0;font-size:12px;color:var(--dim);line-height:1.9">{{ __('ui.cs_gpu_first_slow') }}</p>
      @endif
    @else
    <div class="cs-grid">
      {{-- 🔴 آدرسِ **قابلِ استفاده**، نه هر چه در ستونِ ipv4 نشسته.
           ماشینِ پشتِ NAT آدرسِ خصوصی دارد و دسترسیِ عمومی‌اش از پورت‌فوروارد
           می‌آید؛ چاپِ `10.10.10.x` یعنی وعدهٔ چیزی که وجود ندارد — همان تیکتِ
           «آی‌پی خصوصی است». تا وقتی فوروارد ساخته نشده «—» نشان می‌دهیم. --}}
      @php $addr = $inst->address(); @endphp
      <div class="cs-kv"><small>{{ $inst->hasPrivateIp() ? __('ui.cs_address') : 'IPv4' }}</small><b dir="ltr" class="cs-copy" data-copy="{{ $addr }}">{{ $addr ?: '—' }}</b></div>
      @if($inst->ipv6)
        <div class="cs-kv"><small>IPv6</small><b dir="ltr" class="cs-copy" data-copy="{{ $inst->ipv6 }}">{{ $inst->ipv6 }}</b></div>
      @endif
      @if($inst->webUrl())
        {{-- نشانیِ سایت با نشانیِ SSH یکی نیست؛ مشتری هر دو را لازم دارد و
             یکی‌گرفتنشان همان سردرگمیِ تیکتِ «پورت ۸۰» بود. --}}
        <div class="cs-kv"><small>{{ __('ui.cs_weburl') }}</small><b dir="ltr" class="cs-copy" data-copy="{{ $inst->webUrl() }}">{{ $inst->webUrl() }}</b></div>
      @endif
      <div class="cs-kv"><small>{{ __('ui.cs_user') }}</small><b dir="ltr">{{ $windows ? 'Administrator' : 'root' }}</b></div>
      <div class="cs-kv"><small>{{ __('ui.cs_location') }}</small><b>@if($loc)@include('partials.flag', ['flagSrc' => $loc->flagSvg(), 'flagEmoji' => $loc->flagEmoji(), 'flagSize' => 18]) @endif{{ $loc?->label() ?? '—' }}</b></div>
    </div>
    @endif

    @php $connectCmd = $windows ? $inst->rdpCommand() : $inst->sshCommand(); @endphp
    @if(! $gpuApp && $connectCmd)
      {{-- ⚠️ رشته در **مدل** ساخته می‌شود نه در قالب: اگر «root» و آکولاد با یک
           @ به هم بچسبند، Blade آن را دستورِ فرار می‌فهمد و به‌جای آدرس، خودِ
           عبارتِ آکولادی را چاپ می‌کند — تلهٔ آشنای این پروژه. و `-p` فقط
           وقتی می‌آید که پورت غیرِ استاندارد باشد. --}}
      <div class="cs-ssh">
        <small>{{ __($windows ? 'ui.cs_rdp_label' : 'ui.cs_ssh_label') }}</small>
        <code dir="ltr" class="cs-copy" data-copy="{{ $connectCmd }}">{{ $connectCmd }}</code>
      </div>
    @endif

    {{-- Credentials stay hidden until an explicit, repeatable owner request. --}}
    @if($notebook)
      {{-- The managed notebook handles its own login, including the no-JavaScript fallback. --}}
    @elseif($password)
      {{--
        رمز **پنهان** نشان داده می‌شود؛ چشم بازش می‌کند، کپی می‌بردش.

        ⚠️ چرا پنهانِ پیش‌فرض: صفحهٔ بازِ پنل
        روی لپ‌تاپِ مشترک یا وسطِ اشتراکِ صفحه، رمزِ root را به هر بیننده‌ای
        می‌دهد. حالا کاربر می‌تواند کپی کند **بی‌آنکه** رمز روی صفحه دیده شود.

        ⚠️ `data-copy` روی خودِ عنصر می‌مانَد (نه فقط متنِ دیده‌شده) تا کپی
        وقتی رمز پنهان است هم کار کند.
      --}}
      <div class="cs-pw">
        <div style="min-width:0">
          <small>{{ __($inst->image_key === 'gpu-jupyter' ? 'ui.cs_gpu_token_label' : ($windows ? 'ui.cs_windows_pw_label' : 'ui.cs_pw_label')) }}</small>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <code dir="ltr" class="cs-pw-val is-masked" data-pw="{{ $password }}">••••••••••••</code>

            <button type="button" class="cs-pw-btn" data-pw-eye aria-label="{{ __('ui.cs_pw_show') }}" title="{{ __('ui.cs_pw_show') }}">
              <svg class="icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>

            <button type="button" class="cs-pw-btn cs-copy" data-copy="{{ $password }}" aria-label="{{ __('ui.cs_pw_copy') }}" title="{{ __('ui.cs_pw_copy') }}">
              <svg class="icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>
              </svg>
            </button>
          </div>
        </div>
        <span>{!! __('ui.cs_pw_once') !!}</span>
      </div>

      {{--
        ⚠️ مشتری رمز را گرفت ولی ممکن است نداند با آن چه کند. لینکِ آموزش
        همین‌جا، نه در گوشهٔ صفحه: لحظهٔ نیاز همین لحظه است.

        ⚠️ `lroute('docs', …)` و نه `route`: مقاله در هر سه زبان وجود دارد
        (`/docs/…`، `/en/docs/…`، `/tr/docs/…` — هر سه ۲۰۰ تأیید شد) و
        `route`ِ خام مشتریِ انگلیسی را به نسخهٔ فارسی می‌انداخت.

        ⚠️ اسلاگ **راستی‌آزمایی شده** است، نه حدس. نسخهٔ اولِ همین خط
        `docs.show` را صدا می‌زد که اصلاً نامِ روتِ موجود نیست، و اسلاگی داشت
        که هیچ مقاله‌ای با آن نبود — یعنی یک لینکِ ۴۰۴ در لحظه‌ای که مشتری
        بیشترین نیاز را به راهنما دارد. تستِ همراهش همین را قفل می‌کند.
      --}}
      @unless($gpuApp)
      <p style="margin:10px 0 0;font-size:12.5px;line-height:1.9">
        @if($windows)
          {{ __('ui.cs_rdp_guide') }}
        @else
          <a href="{{ lroute('docs', 'connecting-to-linux-server-ssh') }}" style="color:#22d3ee">{{ __('ui.cs_ssh_guide') }}</a>
        @endif
      </p>
      @endunless
    @elseif($canReveal ?? false)
      {{-- The existing owner-only POST and CSRF token also permit later re-display. --}}
      <form method="post" action="{{ lroute('account.cloud.reveal', $service) }}" style="margin:14px 0 0">
        @csrf
        <button class="btn btn-glass" type="submit">{{ __('ui.cs_pw_reveal') }}</button>
        <p style="margin:8px 0 0;font-size:12px;color:var(--dim);line-height:1.9">{!! __('ui.cs_pw_once') !!}</p>
      </form>
    @elseif($inst->hasPassword())
      <p style="margin:14px 0 0;font-size:12.5px;color:var(--dim);line-height:1.9">
        {{ __('ui.cs_pw_hidden') }}
      </p>
    @elseif(($caps['reset_password'] ?? false) && blank($service->cloud_ssh_key_id))
      {{-- سروری که هیچ رمزی ندارد و کلیدِ SSH هم انتخاب نشده: مشتری سرور دارد و
           راهی به داخلش ندارد. سکوت این‌جا یعنی تیکتِ «سرورم کار نمی‌کند» —
           ایمیلِ تحویل هم عمداً رمز ندارد، پس این تنها راهنمای اوست. --}}
      <p style="margin:14px 0 0;font-size:12.5px;color:var(--warn);line-height:1.9">
        {{ __('ui.cs_pw_missing') }}
      </p>
    @elseif($windowsConsoleSetup)
      <div class="dm-note" style="margin-top:14px" data-windows-console-setup>
        <strong>{{ __('ui.cs_windows_console_setup_h') }}</strong>
        <ol style="margin:8px 0;padding-inline-start:22px;line-height:1.9">
          <li>{{ __('ui.cs_windows_console_setup_password') }}</li>
          <li>{{ __('ui.cs_windows_console_setup_rdp') }}</li>
        </ol>
        <p style="margin:8px 0;font-size:12.5px;line-height:1.9">{{ __('ui.cs_windows_console_setup_note') }}</p>
        <form method="post" action="{{ lroute('account.cloud.console', $service) }}" target="_blank" rel="noopener noreferrer">
          @csrf<button class="pnl-btn" type="submit"><svg class="icon"><use href="#i-monitor"/></svg>{{ __('ui.cs_console') }}</button>
        </form>
      </div>
    @elseif($windows && ! $inst->hasPassword())
      <p style="margin:14px 0 0;font-size:12.5px;color:var(--warn);line-height:1.9">
        {{ __('ui.cs_windows_pw_unavailable') }}
      </p>
    @endif
    @endif
  </div>
</section>

{{-- ═══ کنترل ═══ --}}
<section class="pnl-sec" id="sw-controls">
  <div class="pnl-sec-h">
    <h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v9M6.5 5a9 9 0 1 0 11 0"/></svg>{{ __('ui.cs_ctrl_h') }}</h2>
    <span style="font-size:12px;color:var(--dim)" id="st-seen">
      @if($inst->synced_at) {{ __('ui.cs_last_check') }} {{ $inst->synced_at->diffForHumans() }} @endif
    </span>
  </div>
  <div class="pnl-sec-b">
    @php
      /*
      | 🔴 خاموش‌کردن صورت‌حساب را متوقف نمی‌کند — و هیچ‌جای پنل این را نمی‌گفت.
      |
      | رخداد (۱۵ شهریور ۱۴۰۵، مشتریِ SN-593484): سرورش را خاموش کرد، در پنلِ
      | زیرساخت هم خاموش بود، و اعتبارش همچنان ساعتی کم می‌شد. حق داشت گیج
      | شود: این صفحه «خاموش» می‌گفت و `/account/servers` «فعال» — یکی وضعیتِ
      | **برقِ ماشین** است و دیگری وضعیتِ **اشتراک**، ولی مشتری آن دو کلمه را
      | کنارِ هم متناقض می‌خوانَد.
      |
      | ⚠️ کسر **درست** بود، نه باگ: اجارهٔ ماشینِ رزروشده را ما همچنان به
      | زیرساخت می‌دهیم و فقط **حذف** آن را قطع می‌کند
      | (`CloudMeterHourly::billable()` — همان‌جا هم صریح نوشته شده).
      |
      | پس رفع، برداشتنِ کسر نیست؛ **گفتنِ حقیقت پیش از کلیک** است. هزینهٔ
      | نگفتنش یک تیکت و یک اعتبارِ حسنِ نیت بود، و بدون این هشدار مشتریِ بعدی
      | هم دقیقاً همان را می‌خرد.
      |
      | ⚠️ پلنِ `is_interruptible` (GPU روی ظرفیتِ توزیع‌شده) استثناست: آن‌جا
      | ماشینِ خاموش واقعاً برای ما هزینه ندارد و متر هم نمی‌شمارد، پس این
      | هشدار **نباید** نشان داده شود وگرنه دروغ می‌گوید.
      */
      $billsWhileOff = $service->isHourly() && ! (bool) $service->cloudPlan?->is_interruptible;
    @endphp

    @if($billsWhileOff && $inst->status !== 'running')
      <p class="dm-note warn">{{ __('ui.cs_off_still_billed') }}</p>
    @endif

    @if($inst->provider === 'lightnode' && $inst->status !== 'off')
      <p class="dm-note warn">{{ __('ui.cs_lightnode_stop_first') }}</p>
    @endif

    @if($pendingGpuRestart)
      <p class="dm-note warn" data-gpu-restart-pending>{{ __('ui.cs_gpu_restart_pending') }}</p>
    @endif

    <div class="pnl-acts">
      @if($pendingGpuRestart)
        <form method="post" action="{{ lroute('account.cloud.power', $service) }}"
              data-confirm="{{ __('ui.cs_gpu_restart_pending_confirm') }}" data-confirm-danger data-gpu-restart-cancel>
          @csrf<input type="hidden" name="action" value="off">
          <button class="pnl-btn danger"><svg class="icon"><use href="#i-zap"/></svg>{{ __('ui.cs_gpu_restart_pending_stop') }}</button>
        </form>
      @elseif($inst->status !== 'running' && in_array('on', $powerActions ?? [], true))
        <form method="post" action="{{ lroute('account.cloud.power', $service) }}">
          @csrf<input type="hidden" name="action" value="on">
          <button class="pnl-btn"><svg class="icon"><use href="#i-zap"/></svg>{{ __('ui.cs_power_on') }}</button>
        </form>
      @elseif($inst->status === 'running')
        @if(in_array('reboot', $powerActions ?? [], true))
        <form method="post" action="{{ lroute('account.cloud.power', $service) }}">
          @csrf<input type="hidden" name="action" value="reboot">
          <button class="pnl-btn"><svg class="icon"><use href="#i-restore"/></svg>{{ __('ui.cs_reboot') }}</button>
        </form>
        @endif
        {{-- ⚠️ حلِ تداخلِ merge: هر دو تغییر لازم‌اند و هیچ‌کدام جایگزینِ
             دیگری نیست. `lroute()` از develop می‌آید (پنل داخلِ closureِ
             `$site` است، پس `route()` پیشوندِ زبان را می‌انداخت و مشتریِ
             en/tr را به نسخهٔ فارسی پرت می‌کرد)، و متنِ دوشاخهٔ تأیید از
             این شاخه (خاموشیِ سرورِ ساعتی هزینه دارد و باید صریح گفته
             شود — مگر روی پلنِ interruptible که واقعاً رایگان است). --}}
        @if(in_array('off', $powerActions ?? [], true))
        <form method="post" action="{{ lroute('account.cloud.power', $service) }}"
              data-confirm="{{ $billsWhileOff ? __('ui.cs_confirm_off_billed') : ($gpuIdle && config('gpu_idle.enforce', false) ? __('gpu-idle.confirm_off') : __('ui.cs_confirm_off')) }}" data-confirm-danger>
          @csrf<input type="hidden" name="action" value="off">
          <button class="pnl-btn danger"><svg class="icon"><use href="#i-zap"/></svg>{{ __('ui.cs_power_off') }}</button>
        </form>
        @endif
      @endif

      @if($caps['console'] ?? false)
        <form method="post" action="{{ lroute('account.cloud.console', $service) }}" @if($inst->provider === 'arvan') target="_blank" rel="noopener noreferrer" @endif>
          @csrf<button class="pnl-btn"><svg class="icon"><use href="#i-monitor"/></svg>{{ __('ui.cs_console') }}</button>
        </form>
      @endif

      @if($caps['reset_password'] ?? false)
        <form method="post" action="{{ lroute('account.cloud.password', $service) }}"
              data-confirm="{{ __('ui.cs_confirm_pw') }}">
          @csrf<button class="pnl-btn" @disabled($inst->provider === 'lightnode' && $inst->status !== 'off')><svg class="icon"><use href="#i-key"/></svg>{{ __('ui.cs_new_pw') }}</button>
        </form>
      @endif
    </div>

    @if($windows && $inst->hasPassword() && ! ($caps['console'] ?? false))
      <p class="dm-note" style="margin-top:12px">{{ __('ui.cs_console_unavailable_rdp') }}</p>
    @endif

    <p style="margin-top:14px;font-size:12.5px;color:var(--dim);line-height:1.9">
      {{ __('ui.cs_ctrl_note') }}
    </p>
  </div>
</section>

</div>

{{-- ═══ نحوهٔ پرداخت: ساعتی → دوره‌ای (TK-261018-5379) ═══
     دکمه فقط وقتی دیده می‌شود که تبدیل واقعاً شدنی است (HourlyCycleConverter::blocker)؛
     دکمه‌ای که بعد از کلیک خطا بدهد همان تیکتی را می‌سازد که این بخش برای حذفش است. --}}
@if($swRenew)
<section class="pnl-sec" id="billing-renewal">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2 7M3 5v6h6M12 7v5l3 2"/></svg>{{ __('ui.sr_title') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="dm-note">{{ __('renewal.cloud_manage') }}</p>
    <a class="pnl-btn primary" href="{{ lroute('account.services.renew', $service) }}">{{ __('ui.sr_title') }}</a>
  </div>
</section>
@endif

@if($swBilling)
<section class="pnl-sec" id="billing-mode">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zM2 10h20M6 15h4"/></svg>{{ __('panel.cycle_convert_h') }}</h2></div>
  <div class="pnl-sec-b">
    @if(! empty($cycleConvert))
      @if($cycleConvert['pending'] && $cycleConvert['pendingInvoice'])
        @php
          $ccPending = $cycleConvert['pending'];
          $ccUntil = sdate(\Illuminate\Support\Carbon::parse($ccPending['expires_at']));
        @endphp
        <p class="dm-note warn" data-cycle-pending>
          {{ __('panel.cycle_convert_pending', [
              'cycle' => \App\Models\Service::labelFor((string) $ccPending['cycle']),
              'amount' => cloud_price((int) $ccPending['price']),
              'until' => $ccUntil,
          ]) }}
          <a href="{{ lroute('account.invoice', $cycleConvert['pendingInvoice']) }}">{{ __('panel.cycle_convert_pay_invoice') }}</a>
        </p>
      @endif

      <p style="margin:0 0 12px;font-size:13px;color:var(--muted);line-height:1.9">{{ __('panel.cycle_convert_intro') }}</p>

      <form method="post" action="{{ lroute('account.cloud.convert-cycle', $service) }}"
            data-confirm="{{ __('panel.cycle_convert_confirm') }}">
        @csrf
        <div class="pnl-acts" style="align-items:center">
          <select name="cycle" aria-label="{{ __('panel.cycle_convert_choose') }}">
            @foreach($cycleConvert['quotes'] as $ccCycle => $ccQuote)
              @php
                $ccLabel = \App\Models\Service::labelFor($ccCycle).' — '.cloud_price($ccQuote['price']);
                if ($ccQuote['discount'] > 0) {
                    $ccLabel .= ' ('.__('panel.cycle_convert_save', ['pct' => fa_num((string) $ccQuote['discount'])])
                        .' · '.__('panel.cycle_convert_per_month', ['amount' => cloud_price($ccQuote['monthly'])]).')';
                }
              @endphp
              <option value="{{ $ccCycle }}" data-price="{{ $ccQuote['price'] }}">{{ $ccLabel }}</option>
            @endforeach
          </select>
          <button class="pnl-btn">{{ __('panel.cycle_convert_btn') }}</button>
        </div>
      </form>

      <p class="dm-note" style="margin-top:12px">
        {{ __('panel.cycle_convert_wallet', ['amount' => cloud_price((int) $cycleConvert['spendable'])]) }}
      </p>
    @endif

    @if($service->isHourly() && (bool) $service->cloudPlan?->is_interruptible)
      @unless($gpuIdle)
        <p class="dm-note">{{ __('ui.gpu_hourly_lifecycle') }}</p>
      @endunless
    @elseif(! empty($creditOut))
      <form method="post" action="{{ lroute('account.cloud.credit-out', $service) }}" style="margin-top:16px">
        @csrf
        <div class="pnl-acts" style="align-items:center">
          <label for="credit-out-mode" style="font-size:13px">{{ __('panel.credit_out_label') }}</label>
          <select name="on_credit_out" id="credit-out-mode">
            @foreach(['suspend', 'convert', 'terminate'] as $coMode)
              <option value="{{ $coMode }}" @selected($creditOut === $coMode)>{{ __('ui.cvb_hourly_end_'.$coMode) }}</option>
            @endforeach
          </select>
          <button class="pnl-btn">{{ __('panel.credit_out_save') }}</button>
        </div>
      </form>
    @endif
  </div>
</section>
@endif

{{-- ═══ کشورِ خروج (فازِ A) — فقط اگر سرور اکسیتِ کشوری داشته باشد ═══ --}}
@if($exitCapable ?? false)
<section class="pnl-sec">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12a10 10 0 1 1 20 0 10 10 0 1 1-20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20"/></svg>{{ __('ui.cxp_egress_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p style="margin:0 0 12px;font-size:12.5px;color:var(--dim);line-height:1.9">
      {{ __('ui.cxp_egress_note') }}
    </p>
    @if(count($exitOptions ?? []) <= 1)
      <p style="margin:0 0 12px;color:var(--dim);font-size:12.5px">
        {{ match(app()->getLocale()) {
          'en' => 'No verified dedicated foreign exit is available right now; local egress remains available.',
          'tr' => 'Şu anda doğrulanmış özel yabancı çıkış yok; yerel çıkış kullanılabilir.',
          default => 'در حال حاضر اکسیت خارجی اختصاصیِ تأییدشده‌ای موجود نیست؛ خروج عادی ایران در دسترس است.',
        } }}
      </p>
    @endif
    @if(! in_array($exitCurrent, array_column($exitOptions ?? [], 'code'), true))
      <p style="margin:0 0 12px;color:var(--warn);font-size:12.5px">
        {{ match(app()->getLocale()) {
          'en' => 'Current egress (not available for new selection): ',
          'tr' => 'Mevcut çıkış (yeniden seçilemez): ',
          default => 'خروج فعلی (برای انتخاب جدید در دسترس نیست): ',
        } }} <b dir="ltr">{{ strtoupper((string) $exitCurrent) }}</b>
      </p>
    @endif
    <form method="post" action="{{ lroute('account.cloud.exit-country', $service) }}"
          style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      @csrf
      <select name="country" dir="ltr"
              style="min-width:210px;padding:9px 12px;border-radius:10px;background:rgba(148,163,184,.10);color:var(--text);border:1px solid rgba(148,163,184,.28);font-size:13px">
        @foreach($exitOptions as $opt)
          <option value="{{ $opt['code'] }}" @selected(($exitCurrent ?? '') === $opt['code'])>{{ $opt['flag'] }} {{ $opt['name'] }}</option>
        @endforeach
      </select>
      <button type="submit" class="pnl-btn">{{ __('ui.cxp_egress_btn') }}</button>
    </form>
  </div>
</section>
@endif

{{-- ═══ اکانت‌های اتصال (WireGuard روی TCP) ═══ --}}
@if($tunnel ?? null)
<section class="pnl-sec" id="tunnel">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12a10 10 0 1 1 20 0 10 10 0 1 1-20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20"/></svg>{{ __('ui.cxp_tun_h') }}</h2></div>
  <div class="pnl-sec-b">

    <p style="margin:0 0 14px;font-size:12.5px;color:var(--dim);line-height:1.9">
      {{ __('ui.cxp_tun_note') }}
      (<span dir="ltr">{{ $tunnel->routerAddress() }}</span>).
    </p>

    {{-- نشانیِ بازنشسته — بعد از انتقالِ سرور به آی‌پیِ تازه --}}
    @if(count($tunnel->retiredHosts()))
      <div style="margin:0 0 14px;padding:12px 14px;border-radius:10px;border:1px solid rgba(148,163,184,.28);background:rgba(148,163,184,.08)">
        <p style="margin:0;font-size:12.5px;line-height:1.9;color:var(--dim)">
          {{ __('ui.cxp_retired_a') }} <b dir="ltr">{{ $tunnel->str('host') }}</b>{{ __('ui.cxp_retired_b') }}
          @foreach($tunnel->retiredHosts() as $rh)<span dir="ltr" style="text-decoration:line-through;opacity:.75">{{ $rh }}</span>@if(! $loop->last)، @endif @endforeach
        </p>
      </div>
    @endif

    {{-- ══ ایجنتِ روتر — «خودش بسازد» ══
         بی‌ایجنت، ساختِ اکانت دو گام دارد و گامِ دوم دستِ انسان است. با
         ایجنت، همان گام خودکار می‌شود. ⚠️ متنِ این بخش عمداً می‌گوید «نصب
         شده» و «آخرین تماس» را جدا — ایجنتی که سه روز است خبری ازش نیست از
         نظرِ مشتری کار نمی‌کند، و یک برچسبِ واحد آن را پنهان می‌کرد. --}}
    @php($tnAgentOk = ($tunnelAgent ?? null) && $tunnelAgent->isAlive())
    <div style="margin:0 0 16px;padding:13px 15px;border-radius:11px;border:1px solid {{ $tnAgentOk ? 'var(--ok-line)' : 'rgba(148,163,184,.28)' }};background:rgba(148,163,184,.06)">
      <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;justify-content:space-between">
        <div style="font-size:12.5px;line-height:1.9">
          @if(! ($tunnelAgent ?? null))
            <b>{{ __('ui.cxp_ag_off_h') }}</b>
            <span style="color:var(--dim)">{{ __('ui.cxp_ag_off_b', ['s' => fa_num(30)]) }}</span>
          @elseif($tnAgentOk)
            <b style="color:var(--ok)">{{ __('ui.cxp_ag_on_h') }}</b>
            <span style="color:var(--dim)">{{ __('ui.cxp_ag_last') }} {{ sdate($tunnelAgent->last_seen_at, true) }}
            @if(($tunnelPending ?? 0) > 0) · <b>{{ fa_num($tunnelPending) }}</b> {{ __('ui.cxp_ag_queue') }} @endif</span>
          @else
            <b style="color:var(--danger)">{{ __('ui.cxp_ag_dead_h') }}</b>
            <span style="color:var(--dim)">
              @if($tunnelAgent->last_seen_at)
                {{ __('ui.cxp_ag_last') }} {{ sdate($tunnelAgent->last_seen_at, true) }}.
              @else
                {{ __('ui.cxp_ag_never') }}
              @endif
              {{ __('ui.cxp_ag_dead_b') }}
              @if(($tunnelPending ?? 0) > 0) <b>{{ fa_num($tunnelPending) }}</b> {{ __('ui.cxp_ag_queue') }} @endif
            </span>
          @endif
        </div>
        {{-- ⚠️ گفت‌وگوی تأییدِ بومیِ مرورگر در این پروژه ممنوع است و تستِ محافظ
             دارد: قابلِ استایل نیست و روی موبایل رفتارِ متفاوتی دارد. قرارداد
             `data-confirm` است. --}}
        <form method="post" action="{{ lroute('account.cloud.tunnel.agent', $service) }}"
              @if($tunnelAgent ?? null) data-confirm="{{ __('ui.cxp_ag_reissue_confirm') }}" data-confirm-danger data-confirm-title="{{ __('ui.cxp_ag_reissue_title') }}" data-confirm-ok="{{ __('ui.cxp_ag_reissue_ok') }}" @endif>
          @csrf
          <button class="pnl-btn" type="submit">{{ ($tunnelAgent ?? null) ? __('ui.cxp_ag_reissue_title') : __('ui.cxp_ag_btn_new') }}</button>
        </form>
      </div>
    </div>

    {{-- دو خطِ نصب — فقط یک بار، بلافاصله پس از صدور. توکن دیگر بازیابی نمی‌شود. --}}
    @if(session('tunnel_agent'))
      @php($tnAg = session('tunnel_agent'))
      <div class="pnl-sec" style="border-color:var(--ok-line);margin:0 0 16px">
        <div class="pnl-sec-b">
          <p style="margin:0 0 8px;font-size:12.5px;color:var(--ok)">
            {{ __('ui.cxp_ag_lines_note') }}
            @if($tnAg['replaced'] ?? false) {{ __('ui.cxp_ag_replaced') }} @endif
          </p>
          <pre id="tn-agent" dir="ltr" style="margin:0;padding:12px;border-radius:10px;background:rgba(148,163,184,.10);border:1px solid rgba(148,163,184,.22);font-size:12px;line-height:1.8;overflow-x:auto;white-space:pre-wrap;word-break:break-all">{{ implode("\n", $tnAg['lines'] ?? []) }}</pre>
          <button type="button" class="pnl-btn" data-tn-copy="tn-agent" style="margin-top:8px">{{ __('ui.cxp_ag_copy2') }}</button>
          <p style="margin:10px 0 0;font-size:11.5px;color:var(--dim);line-height:1.9">
            {{ __('ui.cxp_ag_first_note') }}
          </p>
        </div>
      </div>
    @endif

    @if($tunnelIssued ?? null)
      <div class="pnl-sec" style="border-color:var(--ok-line);margin:0 0 16px">
        <div class="pnl-sec-b">
          <p style="margin:0 0 10px;font-size:13px;color:var(--ok)">
            «{{ $tunnelIssued['name'] }}» ({{ $tunnelIssued['ip'] }}) {{ __('ui.cxp_tun_created') }}
          </p>

          <p style="margin:14px 0 6px;font-size:12.5px;color:var(--dim)">
            {{ __('ui.cxp_step1') }}
          </p>
          <div style="position:relative">
            <pre id="tn-cmd" dir="ltr" style="margin:0;padding:12px;border-radius:10px;background:rgba(148,163,184,.10);border:1px solid rgba(148,163,184,.22);font-size:12px;line-height:1.7;overflow-x:auto;white-space:pre-wrap;word-break:break-all">{{ $tunnelIssued['command'] }}</pre>
            <button type="button" class="pnl-btn" data-tn-copy="tn-cmd" style="margin-top:8px">{{ __('ui.cxp_copy_cmd') }}</button>
          </div>

          <p style="margin:18px 0 6px;font-size:12.5px;color:var(--dim)">
            {{ __('ui.cxp_step2_a') }} <span dir="ltr">{{ $tunnelIssued['file'] }}</span>
            {{ __('ui.cxp_step2_b') }}
          </p>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 8px">
            <button type="button" class="pnl-btn" id="tn-fmt-new" style="opacity:1">{{ __('ui.cxp_fmt_new') }}</button>
            <button type="button" class="pnl-btn" id="tn-fmt-old" style="opacity:.55">{{ __('ui.cxp_fmt_old') }}</button>
          </div>
          <pre id="tn-cfg" dir="ltr" style="margin:0;padding:12px;border-radius:10px;background:rgba(148,163,184,.10);border:1px solid rgba(148,163,184,.22);font-size:11.5px;line-height:1.65;max-height:280px;overflow:auto">{{ $tunnelIssued['config'] }}</pre>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
            <button type="button" class="pnl-btn" data-tn-copy="tn-cfg">{{ __('ui.cxp_copy_cfg') }}</button>
            <button type="button" class="pnl-btn" id="tn-dl">{{ __('ui.cxp_dl_file') }}</button>
          </div>
          @php($tnData = ['new' => $tunnelIssued['config'], 'old' => $tunnelIssued['legacy'], 'file' => $tunnelIssued['file']])
          <script type="application/json" id="tn-data">@json($tnData)</script>
        </div>
      </div>
    @endif

    @if(session('tunnel_removed'))
      <div class="pnl-sec" style="border-color:var(--danger-line);margin:0 0 16px">
        <div class="pnl-sec-b">
          <p style="margin:0 0 8px;font-size:12.5px;color:var(--dim)">
            {{ __('ui.cxp_revoke_note') }}
          </p>
          <pre id="tn-del" dir="ltr" style="margin:0;padding:12px;border-radius:10px;background:rgba(148,163,184,.10);border:1px solid rgba(148,163,184,.22);font-size:12px;overflow-x:auto;white-space:pre-wrap;word-break:break-all">{{ session('tunnel_removed') }}</pre>
          <button type="button" class="pnl-btn" data-tn-copy="tn-del" style="margin-top:8px">{{ __('ui.cxp_copy_cmd') }}</button>
        </div>
      </div>
    @endif

    @if($tunnelNextIp)
      <form method="post" action="{{ lroute('account.cloud.tunnel.issue', $service) }}"
            style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
        @csrf
        <label style="display:flex;flex-direction:column;gap:6px;font-size:12px;color:var(--dim)">
          {{ __('ui.cxp_acct_name') }}
          <input type="text" name="name" dir="ltr" value="{{ old('name', $tunnelNextName) }}"
                 maxlength="24" required
                 style="min-width:180px;padding:9px 12px;border-radius:10px;background:rgba(148,163,184,.10);color:var(--text);border:1px solid rgba(148,163,184,.28);font-size:13px">
        </label>
        <label style="display:flex;flex-direction:column;gap:6px;font-size:12px;color:var(--dim)">
          {{ __('ui.cxp_acct_ip') }}
          <input type="text" name="ip" dir="ltr" value="{{ old('ip', $tunnelNextIp) }}"
                 maxlength="15" required
                 style="min-width:150px;padding:9px 12px;border-radius:10px;background:rgba(148,163,184,.10);color:var(--text);border:1px solid rgba(148,163,184,.28);font-size:13px">
        </label>
        <button type="submit" class="pnl-btn">{{ __('ui.cxp_create_btn') }}</button>
      </form>
    @else
      <p style="margin:0;font-size:12.5px;color:var(--dim)">
        {{ __('ui.cxp_range_full') }}
      </p>
    @endif

    @if(count($tunnelPeers ?? []))
      <div style="overflow-x:auto;margin-top:18px">
        <table style="width:100%;border-collapse:collapse;font-size:12.5px">
          <thead>
            <tr style="color:var(--dim);font-size:11.5px">
              <th style="text-align:right;padding:8px 6px;border-bottom:1px solid rgba(148,163,184,.20)">{{ __('ui.cxp_th_name') }}</th>
              <th style="text-align:right;padding:8px 6px;border-bottom:1px solid rgba(148,163,184,.20)">{{ __('ui.cxp_th_ip') }}</th>
              <th style="text-align:right;padding:8px 6px;border-bottom:1px solid rgba(148,163,184,.20)">{{ __('ui.cxp_th_pub') }}</th>
              <th style="text-align:right;padding:8px 6px;border-bottom:1px solid rgba(148,163,184,.20)">{{ __('ui.cxp_th_status') }}</th>
              <th style="text-align:right;padding:8px 6px;border-bottom:1px solid rgba(148,163,184,.20)"></th>
            </tr>
          </thead>
          <tbody>
            @foreach($tunnelPeers as $peer)
              <tr>
                <td dir="ltr" style="text-align:right;padding:9px 6px;border-bottom:1px solid rgba(148,163,184,.12)">{{ $peer['name'] }}</td>
                <td dir="ltr" style="text-align:right;padding:9px 6px;border-bottom:1px solid rgba(148,163,184,.12)">{{ $peer['ip'] }}</td>
                <td dir="ltr" style="text-align:right;padding:9px 6px;border-bottom:1px solid rgba(148,163,184,.12);color:var(--dim)">{{ \Illuminate\Support\Str::limit($peer['pub'], 14, '…') }}</td>
                {{-- 🔴 وضعیتِ **تحویل**، نه وضعیتِ ردیف. اکانتی که در فهرست هست
                     ولی هنوز روی روتر ننشسته، از نظرِ کاربر وصل نمی‌شود — و
                     نشان‌دادنش به‌عنوانِ «فعال» همان دروغی است که این صف برای
                     رفعش ساخته شد. اکانت‌های پیش از این صف ردیفی ندارند و
                     عمداً «فعال»اند، نه «نامعلوم». --}}
                @php($tnSt = ($tunnelStates ?? [])[strtolower($peer['name'])] ?? 'active')
                <td style="text-align:right;padding:9px 6px;border-bottom:1px solid rgba(148,163,184,.12)">
                  @if($tnSt === 'pending')
                    <span style="color:var(--warn)">{{ __('ui.cxp_st_pending') }}</span>
                  @elseif($tnSt === 'failed')
                    <span style="color:var(--danger)">{{ __('ui.cxp_st_failed') }}</span>
                  @else
                    <span style="color:var(--ok)">{{ __('ui.cxp_st_active') }}</span>
                  @endif
                </td>
                <td style="text-align:left;padding:9px 6px;border-bottom:1px solid rgba(148,163,184,.12)">
                  <form method="post" action="{{ lroute('account.cloud.tunnel.remove', $service) }}"
                        data-confirm="{{ __('ui.cxp_del_confirm') }}" data-confirm-danger
                        data-confirm-title="{{ __('ui.cxp_del_title') }}" data-confirm-ok="{{ __('ui.cxp_delete') }}" style="margin:0">
                    @csrf
                    <input type="hidden" name="name" value="{{ $peer['name'] }}">
                    <button type="submit" class="pnl-btn" style="padding:5px 12px;font-size:12px">{{ __('ui.cxp_delete') }}</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

  </div>
</section>
@endif

{{-- ═══ نمودارِ مصرف ═══ فقط اگر واقعاً در دسترس باشد --}}
@if($caps['metrics'] ?? false)
<section class="pnl-sec" id="sw-monitor">
  <div class="pnl-sec-h">
    <h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12h5l4-9 4 18 3-9h4"/></svg>{{ __('ui.cs_cpu_usage_h') }}</h2>
    <span style="font-size:12px;color:var(--dim)">{{ __('ui.cs_last_24h') }}</span>
  </div>
  <div class="pnl-sec-b">
    <div id="cpu-wrap" style="min-height:96px">
      <p style="color:var(--dim);font-size:12.5px;margin:0">{{ __('ui.cs_chart_loading') }}</p>
    </div>
  </div>
</section>
@endif

{{-- ═══ نصبِ دوباره ═══
     عملِ برگشت‌ناپذیر، عمداً **آخرِ صفحه** و جدا از دکمه‌های عادی، بسته در
     details و با تأییدِ تایپی. یک کلیکِ اشتباه نباید دادهٔ مشتری را ببرد. --}}
@if($irWorkspace)
  @include('account.partials.iran-workspace')
  @include('account.partials.iran-disk')
@elseif($inst->provider !== 'arvan' && ($caps['rebuild'] ?? false))
<section class="pnl-sec cs-danger">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8a10 10 0 0 1 17 0m0-5v5h-5m6 8a10 10 0 0 1-17 0m0 5v-5h5"/></svg>{{ __('ui.cs_rebuild_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p style="font-size:13px;color:var(--warn);line-height:1.9;margin:0 0 12px">
      {!! __('ui.cs_rebuild_warn') !!}
    </p>

    <details class="cs-rb">
      <summary>{{ __('ui.cs_rebuild_summary') }}</summary>

      <form method="post" action="{{ lroute('account.cloud.rebuild', $service) }}" class="cs-rb-f">
        @csrf

        <label>{{ __('ui.cs_os') }}
          <select name="image" required>
            <optgroup label="{{ __('ui.cs_os') }}">
              @foreach($osList as $os)
                <option value="{{ $os->key }}" @selected($os->key === $inst->image_key)>
                  {{ $os->icon() }} {{ \App\Support\PanelText::text($os->label) }}
                </option>
              @endforeach
            </optgroup>
            @if($appList->isNotEmpty())
              <optgroup label="{{ __('ui.cs_os_app_group') }}">
                @foreach($appList as $app)
                  <option value="{{ $app->key }}" @selected($app->key === $inst->image_key)>
                    {{ $app->icon() }} {{ \App\Support\PanelText::text($app->label) }}
                  </option>
                @endforeach
              </optgroup>
            @endif
          </select>
        </label>

        <label>{{ __('ui.cs_confirm_type_pre') }} <b dir="ltr">DELETE</b> {{ __('ui.cs_confirm_type_post') }}
          <input type="text" name="confirm" required dir="ltr" autocomplete="off" placeholder="DELETE">
        </label>

        <button class="pnl-btn danger" type="submit" @disabled($inst->provider === 'lightnode' && $inst->status !== 'off')>
          <svg class="icon"><use href="#i-restore"/></svg>{{ __('ui.cs_rebuild_submit') }}
        </button>
      </form>
    </details>
  </div>
</section>
@endif

@endif {{-- پایانِ حالتِ آماده --}}

@unless($closed)
@if($capacityWaiting)
<section class="pnl-sec cr-cancel" id="service-lifecycle" aria-labelledby="gpu-cancel-heading">
  <div class="cr-cancel-copy">
    <h2 id="gpu-cancel-heading">{{ __('ui.gpu_request_cancel_heading') }}</h2>
    <p>{{ __('ui.gpu_request_cancel_hint') }}</p>
  </div>
  @include('account.partials.svc-actions', ['s' => $service, 'kind' => 'server', 'hideRenewal' => true])
</section>
@else
<section class="pnl-sec cs-danger" id="service-lifecycle">
  <div class="pnl-sec-h"><h2><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M6 6l1 15h10l1-15M10 10v7m4-7v7M9 6V3h6v3"/></svg>{{ __('ui.svc_terminate') }}</h2></div>
  <div class="pnl-sec-b">
    @include('account.partials.svc-actions', ['s' => $service, 'kind' => 'server', 'hideRenewal' => true])
  </div>
</section>
@endif
@endunless
</div>

<style>
.cs-grid{ display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px }
.cs-kv{ background:var(--bg2); border:1px solid var(--line); border-radius:12px; padding:12px 14px }
.cs-kv small{ display:block; color:var(--dim); font-size:11.5px; margin-bottom:5px }
.cs-kv b{ font-size:14px }
.cs-copy{ cursor:pointer; border-bottom:1px dashed var(--line) }
.cs-copy:hover{ color:var(--info) }
.cs-ssh{ margin-top:14px; background:var(--bg2); border:1px solid var(--line); border-radius:12px; padding:12px 14px }
.cs-ssh small{ display:block; color:var(--dim); font-size:11.5px; margin-bottom:6px }
.cs-ssh code{ font-size:13px; display:inline-block }
.cs-pw-val{ font-family:ui-monospace,monospace; letter-spacing:.5px; user-select:all }
.cs-pw-val.is-masked{ letter-spacing:2px; user-select:none }
.cs-pw-btn{ display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px;
  border:1px solid var(--line); border-radius:8px; background:var(--bg2); color:var(--muted); cursor:pointer }
.cs-pw-btn:hover{ color:var(--text) }
.cs-pw-btn.is-done{ color:#34d399; border-color:rgba(52,211,153,.5) }
.cs-pw{ margin-top:14px; background:rgba(52,211,153,.08); border:1px solid rgba(52,211,153,.28); border-radius:12px; padding:14px }
.cs-pw small{ display:block; color:#34d399; font-size:12px; margin-bottom:7px }
.cs-pw code{ font-size:15px; letter-spacing:.4px }
.cs-pw span{ display:block; margin-top:9px; font-size:12px; color:var(--muted); line-height:1.8 }
.cs-danger{ border-color:rgba(255,107,107,.3) }
.cs-rb summary{ cursor:pointer; font-size:13px; color:#ff6b6b; padding:6px 0 }
.cs-rb summary::-webkit-details-marker{ display:none }
.cs-rb-f{ display:grid; gap:13px; max-width:460px; margin-top:12px }
.cs-rb-f label{ display:flex; flex-direction:column; gap:6px; font-size:12.5px; color:var(--muted) }
.cs-rb-f select, .cs-rb-f input{ background:var(--bg2); border:1px solid var(--line); border-radius:10px; color:var(--text); padding:10px 12px; font:inherit; font-size:13px }
.pnl-acts form{ display:inline }
</style>

<script>
(function(){
  'use strict';

  var T = window.T || {};

  // ── کپی با یک کلیک ──
  document.querySelectorAll('.cs-copy').forEach(function(el){
    if (!el.matches('button, a') && el.getAttribute('data-copy') && navigator.clipboard) {
      el.setAttribute('role', 'button');
      el.tabIndex = 0;
      el.title = @json(__('ui.svc_copy_title'));
      el.addEventListener('keydown', function(ev) {
        if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); el.click(); }
      });
    }
    var feedback;
    el.addEventListener('click', function(){
      var v = el.getAttribute('data-copy') || el.textContent.trim();
      if (!navigator.clipboard) { return; }
      navigator.clipboard.writeText(v).then(function(){
        clearTimeout(feedback);
        el.classList.add('is-done');
        if (window.snToast) window.snToast(T.copied, 'ok');
        feedback = setTimeout(function(){ el.classList.remove('is-done'); }, 1400);
      }).catch(function(){
        if (!el.matches('button, a') && window.getSelection()) window.getSelection().selectAllChildren(el);
      });
    });
  });

  /* ── چشم: رمز پیش‌فرض پنهان است ──
   *
   * مقدار در `data-pw` می‌مانَد و متنِ دیده‌شده نقاب است؛ پس کپی حتی وقتی رمز
   * پنهان است هم کار می‌کند و کاربر می‌تواند بدونِ نمایشِ رمز روی صفحه، آن را
   * بردارد — همان چیزی که وسطِ اشتراکِ صفحه اهمیت دارد. */
  document.querySelectorAll('[data-pw-eye]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var val = btn.parentNode.querySelector('.cs-pw-val');
      if (!val) { return; }

      var masked = val.classList.toggle('is-masked');
      val.textContent = masked ? '••••••••••••' : (val.getAttribute('data-pw') || '');
      btn.setAttribute('aria-label', masked ? T.pw_show : T.pw_hide);
      btn.title = masked ? T.pw_show : T.pw_hide;
    });
  });

  var pill = document.getElementById('st-pill');
  if (!pill) { return; }
  if ({{ $closed ? 'true' : 'false' }}) { return; }

  var statusUrl = {{ Illuminate\Support\Js::from(lroute('account.cloud.status', $service)) }};
  var building  = {{ $ready ? 'false' : 'true' }};
  var initialGpuStatus = {{ Illuminate\Support\Js::from($gpuLine ? $inst?->status : null) }};
  var steps     = document.getElementById('cb-steps');

  // The browser only displays the server's absolute deadline. Never trigger
  // release from a tab and never continue a stale countdown after verification
  // expires, a failed status request, or a new running/building state.
  var idleCard = document.getElementById('gpu-idle-retention');
  var idleState = document.getElementById('gpu-idle-state');
  var idleWrap = document.getElementById('gpu-idle-clock-wrap');
  var idleClock = document.getElementById('gpu-idle-clock');
  var idleDate = document.getElementById('gpu-idle-date');
  var idleSnapshot = null;
  var idleReceived = 0;
  var idleLocale = document.documentElement.lang || 'en';
  function setIdle(snapshot) {
    if (!idleCard) { return; }
    idleSnapshot = snapshot;
    idleReceived = performance.now();
    paintIdle();
  }
  function paintIdle() {
    if (!idleCard) { return; }
    var d = idleSnapshot;
    var phase = d ? d.phase : 'checking';
    var showClock = d && (phase === 'countdown' || phase === 'preview')
      && Number.isFinite(d.deadline) && Number.isFinite(d.server_now) && Number.isFinite(d.valid_until);
    var serverNow = showClock ? d.server_now + Math.max(0, performance.now() - idleReceived) / 1000 : 0;
    if (showClock && serverNow >= d.valid_until) { showClock = false; phase = 'checking'; }
    var remaining = showClock ? Math.max(0, Math.ceil(d.deadline - serverNow)) : 0;
    var label = (showClock && remaining === 0 && phase === 'countdown') ? T.idle_due
      : (T['idle_' + phase] || T.idle_checking);
    if (idleState.textContent !== label) { idleState.textContent = label; }
    idleWrap.hidden = !showClock;
    if (!showClock) { return; }
    var days = Math.floor(remaining / 86400);
    var hours = Math.floor(remaining / 3600) % 24;
    var minutes = Math.floor(remaining / 60) % 60;
    var secs = remaining % 60;
    var number = new Intl.NumberFormat(idleLocale, {useGrouping:false});
    var digits = new Intl.NumberFormat(idleLocale, {useGrouping:false, minimumIntegerDigits:2});
    var clock = [hours, minutes, secs].map(function(v){ return digits.format(v); }).join(':');
    idleClock.textContent = T.idle_remaining.replace(':days', number.format(days)).replace(':clock', clock);
    var date = new Date(d.deadline * 1000);
    idleDate.dateTime = date.toISOString();
    idleDate.textContent = date.toLocaleString(idleLocale, {dateStyle:'medium', timeStyle:'short'});
  }
  if (idleCard) {
    setIdle({{ Illuminate\Support\Js::from($gpuIdle) }});
    setInterval(paintIdle, 1000);
  }

  /* ── نوارِ مرحله‌ها ──
     🔴 هیچ عددی این‌جا ساخته نمی‌شود. تنها کاری که می‌کند این است که کلاسِ
     مرحله‌ها را با شمارهٔ مرحله‌ای که **سرور** گفته هم‌تراز کند. اگر روزی
     مرحله‌ای اضافه شد، فقط سمتِ سرور عوض می‌شود. */
  function paintStage(idx){
    if (!steps || typeof idx !== 'number') { return; }
    steps.dataset.stage = String(idx);

    steps.querySelectorAll('.cb-step').forEach(function(li){
      var i = parseInt(li.dataset.i, 10);
      li.classList.remove('is-done', 'is-now', 'is-todo');
      li.classList.add(i < idx ? 'is-done' : (i === idx ? 'is-now' : 'is-todo'));
    });
  }

  /* ── پیشرفتِ زندهٔ ساختِ GPU ──
     درصدِ فازِ pulling **واقعی** است (عیناً از زیرساخت)؛ جایگاهِ فازها روی
     نوار فقط ترتیبِ واقعی‌شان است: pulling تا ۶۰، بعد گره ۶۵/۷۵/۹۰.
     دادهٔ نبود ⇒ نوار دست نمی‌خورد — هیچ خزشِ ساختگی. */
  var prog       = document.getElementById('gpu-prog');
  var progBar    = document.getElementById('gpu-prog-bar');
  var progLabel  = document.getElementById('gpu-prog-label');
  var progTrack  = document.getElementById('gpu-prog-track');
  var progTime   = document.getElementById('gpu-prog-elapsed');
  var startedAt  = prog ? parseInt(prog.dataset.started || '0', 10) : 0;
  var lastPct    = 0;

  function paintElapsed(){
    if (!progTime || !startedAt) { return; }
    var m = Math.max(0, Math.floor(Date.now() / 1000 / 60 - startedAt / 60));
    progTime.textContent = (T.gpu_elapsed || '').replace(':m', String(m));
  }

  function paintBuild(b){
    if (!prog) { return; }
    paintElapsed();

    if (!b || !b.phase) { return; }

    // Only the current download's measured percentage belongs on the bar.
    var pct = null;
    var hasPct = typeof b.pull_pct === 'number';
    if ((b.phase === 'pulling' || b.phase === 'downloading') && hasPct) { pct = b.pull_pct; }
    // Each download has its own real percentage. A reallocation may reset it.
    lastPct = pct === null ? 0 : Math.max(0, Math.min(100, pct));

    if (progBar)   { progBar.style.width = lastPct + '%'; }
    if (progTrack) { progTrack.hidden = pct === null; progTrack.setAttribute('aria-valuenow', String(lastPct)); }

    var key = b.phase === 'pulling' && !hasPct ? 'gpu_phase_pulling_no_pct' : 'gpu_phase_' + b.phase;
    if (b.phase === 'downloading' && hasPct && T[key + '_pct']) { key += '_pct'; }

    var label = T[key] || '';
    if (label && progLabel) {
      progLabel.textContent = label.replace(':pct', String(b.pull_pct || 0));
    }
  }

  paintBuild(@json((array) data_get($inst?->meta, 'gpu_build', [])));

  // ── وضعیتِ زنده ──
  // در حالتِ «در حالِ ساخت» تندتر می‌پرسیم، چون مشتری منتظرِ همان است؛ بعد از
  // آماده شدن، آرام‌تر تا سهمیهٔ API زیرساخت بی‌دلیل خرج نشود.
  // ⚠️ ۵ ثانیه بی‌خطر است: پاسخِ وضعیت سمتِ سرور ۲۰ ثانیه کش می‌شود، پس تندتر
  // پرسیدن سهمیهٔ زیرساخت را خرج نمی‌کند.
  var capacityWaiting = {{ ($capacityWaiting || $gpuAwaitingInvoice) ? 'true' : 'false' }};
  var capacityState = {{ Illuminate\Support\Js::from($capacityDisplayState) }};
  var deliveryIssue = {{ Illuminate\Support\Js::from($deliveryIssue) }};
  var tick = capacityWaiting ? 60000 : (building ? 5000 : 30000);
  var recovery = {{ Illuminate\Support\Js::from($reinstallState ?? null) }};
  if (recovery === 'pending') tick = 8000;
  var tries = 0;
  // Fetch an initial notebook sample promptly, then resume the usual cadence.
  if (document.getElementById('gpu-workspace')) tick = 800;

  function poll(){
    if (++tries > 120) { return; }              // سقفِ ایمنی: تبِ رهاشده تا ابد نپرسد

    if (document.getElementById('gpu-workspace')) tick = 30000;
    fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d) { return; }
        if (Object.prototype.hasOwnProperty.call(d, 'reinstall_state') && recovery !== d.reinstall_state) {
          window.location.reload();
          return;
        }
        if (d.closed === true) {
          window.location.reload();
          return;
        }
        setIdle(d.ok === true ? (d.gpu_idle || null) : null);
        if (document.getElementById('gpu-workspace')) document.dispatchEvent(new CustomEvent('gpu:sample', {detail:d.ok ? d.gpu_usage : null}));
        // The customer may be watching while provisioning fails or recovers.
        // Reload once when the safe issue code changes, then keep polling so
        // an admin reconciliation can restore the normal delivery screen.
        if ((d.delivery_issue || null) !== deliveryIssue) {
          window.location.reload();
          return;
        }
        if (capacityWaiting && (d.waiting_capacity !== true || d.capacity_state !== capacityState)) {
          window.location.reload();
          return;
        }

        if (d.label) { pill.textContent = d.label; }
        if (d.color) { pill.style.color = d.color; }

        var seen = document.getElementById('st-seen');
        if (seen) { seen.textContent = T.last_check_now; }

        paintStage(d.stage_index);
        paintBuild(d.ok === false ? {phase:'checking', pull_pct:null} : d.build);

        /* تازه آماده شد → یک بار بازخوانی تا رمز (که فقط یک بار نشان داده
           می‌شود) و مشخصاتِ کامل بیاید.
           ⚠️ شرط `d.ready` است، نه «دیگر building نیست». پیش از این هر وضعیتِ
           غیرِ building (از جمله `unknown`ِ حاصلِ `activating`) صفحه را بازخوانی
           می‌کرد و مشتری چیدمانِ تحویل‌شده را با IPِ خالی می‌دید. */
        if (building && d.ready === true) {
          window.location.reload();
          return;
        }
        // Do not leave the active application links visible after a confirmed
        // stop or access-readiness change, or hide them after a restart.
        if (initialGpuStatus && d.ok === true && d.status && d.status !== initialGpuStatus) {
          window.location.reload();
          return;
        }

        var tr = document.getElementById('tr-used');
        if (tr && d.traffic !== null && typeof d.traffic !== 'undefined') {
          tr.setAttribute('title', T.traffic_month + ' ' + d.traffic + ' GB');
        }

        setTimeout(poll, tick);
      })
      .catch(function(){
        if (document.getElementById('gpu-workspace')) document.dispatchEvent(new CustomEvent('gpu:sample', {detail:null}));
        setIdle(null); setTimeout(poll, tick * 2);
      });
  }

  setTimeout(poll, tick);
  paintElapsed();

  // ── نمودارِ پردازنده ── SVG ساده، بی‌کتابخانه (CSP هر منبعِ خارجی را می‌بندد)
  var wrap = document.getElementById('cpu-wrap');
  if (!wrap) { return; }

  fetch({{ Illuminate\Support\Js::from(lroute('account.cloud.metrics', $service)) }} + '?window=24h',
        { headers: { 'Accept': 'application/json' } })
    .then(function(r){ return r.json(); })
    .then(function(d){
      var pts = (d && d.ok && d.series && d.series.cpu) ? d.series.cpu : [];

      if (!pts.length) {
        wrap.innerHTML = '<p style="color:var(--dim);font-size:12.5px;margin:0">' + T.chart_none + '</p>';
        return;
      }

      var W = 640, H = 96, max = 100, n = pts.length;
      var path = '';

      for (var i = 0; i < n; i++) {
        var x = (i / (n - 1 || 1)) * W;
        var v = Math.max(0, Math.min(max, Number(pts[i][1]) || 0));
        var y = H - (v / max) * (H - 8) - 4;
        path += (i === 0 ? 'M' : 'L') + x.toFixed(1) + ' ' + y.toFixed(1);
      }

      var last = Math.round(Number(pts[n - 1][1]) || 0);

      var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" ' +
                'style="width:100%;height:96px;display:block" role="img" aria-label="' + T.chart_aria + '">' +
                '<path d="' + path + '" fill="none" stroke="#22d3ee" stroke-width="2" ' +
                'stroke-linejoin="round" stroke-linecap="round"/></svg>' +
                '<p style="margin:8px 0 0;font-size:12.5px;color:var(--muted)">' + T.last_value + ' ' + last + T.pct + '</p>';

      wrap.innerHTML = svg;
    })
    .catch(function(){
      wrap.innerHTML = '<p style="color:var(--dim);font-size:12.5px;margin:0">' + T.chart_unavailable + '</p>';
    });
})();
</script>

{{-- اکانت‌های تونل: کپی، دانلود و جابه‌جاییِ نسخهٔ کانفیگ --}}
<script>
(function () {
  var data = document.getElementById('tn-data');

  document.querySelectorAll('[data-tn-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var el = document.getElementById(btn.getAttribute('data-tn-copy'));
      if (!el || !navigator.clipboard) { return; }
      var old = btn.textContent;
      navigator.clipboard.writeText(el.textContent).then(function () {
        btn.textContent = @json(__('ui.cs_js_copied'));
        setTimeout(function () { btn.textContent = old; }, 1500);
      });
    });
  });

  if (!data) { return; }

  var cfg = JSON.parse(data.textContent);
  var pre = document.getElementById('tn-cfg');
  var bNew = document.getElementById('tn-fmt-new');
  var bOld = document.getElementById('tn-fmt-old');

  function pick(which) {
    pre.textContent = which === 'old' ? cfg.old : cfg.new;
    bNew.style.opacity = which === 'old' ? '.55' : '1';
    bOld.style.opacity = which === 'old' ? '1' : '.55';
  }

  bNew.addEventListener('click', function () { pick('new'); });
  bOld.addEventListener('click', function () { pick('old'); });

  var dl = document.getElementById('tn-dl');

  if (dl) {
    dl.addEventListener('click', function () {
      var blob = new Blob([pre.textContent], { type: 'application/json' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = cfg.file;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
    });
  }
})();
</script>

@endsection
