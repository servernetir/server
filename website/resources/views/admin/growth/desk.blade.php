@extends('admin.layout')
@section('title', 'رشد و ارتباطات')
@section('nav_desk', 'on')
@section('content')
@php
    $workLinks = \App\Services\Growth\GrowthDesk::links();
    $last = $supervisor['latest_run']['growth_desk']['observed_at'] ?? null;
    $purpose = [
        'ai_growth'=>'موضوع و پیش‌نویس بسازید، کیفیت را بررسی و زمان انتشار را تعیین کنید.',
        'blog'=>'مقاله‌های تازه و تحلیل‌های فنی سایت را ویرایش کنید.',
        'kb'=>'به سؤال‌های پرتکرار مشتریان با راهنمای قدم‌به‌قدم پاسخ دهید.',
        'comments'=>'بازخورد خوانندگان را بررسی کنید و به سؤال‌ها پاسخ دهید.',
        'occasions'=>'زمان نمایش رویدادهای سایت و پنل را تنظیم کنید.',
        'marketing'=>'مشتریان بالقوه، مرحلهٔ فروش و پیگیری بعدی را مدیریت کنید.',
        'mail'=>'ایمیل‌های پشتیبانی و فروش را بخوانید و پیگیری کنید.',
        'email_marketing'=>'برای مشترکان دارای رضایت، کمپین ایمیلی طراحی کنید.',
    ];
    $actions = [
        'results_requiring_reconciliation'=>'بررسی وضعیت پیام‌های بازاریابی',
        'unknown'=>'تطبیق تحویل ایمیل پیش از ارسال مجدد',
        'uncertain_cost_jobs'=>'بررسی هزینهٔ نامشخص تولید محتوا',
        'failures_today'=>'خطای امروز در تولید محتوا',
        'business_threads_over_one_day'=>'پاسخ به ایمیل‌های بیش از یک روز',
        'pending_moderation'=>'بررسی دیدگاه‌های منتظر تأیید',
        'starting_week'=>'مرور مناسبت‌های هفت روز آینده',
        'waiting_editor'=>'مطلب آمادهٔ بررسی شما',
        'late'=>'گذشته از موعد انتشار بیش از یک ساعت',
    ];
    $metrics = [
        'ai_growth'=>['waiting_editor'=>'منتظر تصمیم شما','scheduled'=>'زمان‌بندی شده'],
        'blog'=>['published'=>'منتشر شده','scheduled_future'=>'برای آینده'],
        'kb'=>['published'=>'منتشر شده','scheduled_future'=>'برای آینده'],
        'comments'=>['pending_moderation'=>'در انتظار تأیید','approved_without_reply'=>'بدون پاسخ پس از تأیید'],
        'occasions'=>['active'=>'رویداد فعال','starting_week'=>'شروع در هفت روز آینده'],
        'marketing'=>['replied_leads'=>'سرنخ پاسخ‌داده','queued_messages'=>'پیام در صف'],
        'email_marketing'=>['draft'=>'کمپین پیش‌نویس','unknown'=>'تحویل نامشخص'],
        'mail'=>['business_threads_needing_reply'=>'نیازمند پاسخ فروش یا پشتیبانی','business_threads_over_one_day'=>'بیش از یک روز'],
    ];
@endphp
@include('admin.growth.pulse')
<div class="sn-work">
    <aside class="sn-priority">
        <div class="sn-bot"><svg class="icon"><use href="#i-bot"/></svg><strong>آراز · هرمس</strong>
            <span class="sn-state {{ $supervisor['active'] ? 'answered' : '' }}">{{ ['ready'=>'نظارت فعال','paused'=>'متوقف','delegation_missing'=>'نیازمند تعیین مدیر'][$supervisor['state']] ?? 'وضعیت نامشخص' }}</span>
        </div>
        <h2>اولویت‌های پیگیری</h2>
        <small>وضعیت فعلی صف‌ها · {{ sdate_full(now()) }}</small>
        <div class="sn-task-list">
        @foreach($desk['priorities'] as $task)
            @if(isset($workLinks[$task['section']]))
            <a href="{{ match ($task['metric']) {
                'waiting_editor'=>'/admin/ai-growth?status=review',
                'failures_today'=>'/admin/ai-growth?tab=automation',
                default=>$workLinks[$task['section']][0],
            } }}">
                <b>{{ fa_num($task['count']) }}</b>
                <span>{{ $actions[$task['metric']] }}<small>{{ $workLinks[$task['section']][1] }}</small></span>
                <svg class="icon"><use href="#i-arrow"/></svg>
            </a>
            @endif
        @endforeach
        @if(empty($desk['priorities']))<p>در صف‌های قابل بررسی موردی برای پیگیری پیدا نشد.</p>@endif
        </div>
        <p>{{ $last ? 'آخرین گزارش هشت بخش · '.sdate_full(\Illuminate\Support\Carbon::parse($last)) : 'گزارش ساعتی جدید هنوز ثبت نشده است.' }}</p>
        <small>هرمس صف‌ها را پایش می‌کند. ارسال پیام، انتشار و هزینه‌کرد تابع مجوزهای قبلی است.</small>
        <a class="btn btn-glass" href="/admin/ai-growth?tab=hermes">گزارش و تنظیمات هرمس</a>
    </aside>
    <div>
        @foreach(['محتوا و انتشار'=>['ai_growth','blog','kb','occasions'], 'ارتباط با مخاطب'=>['comments','mail','marketing','email_marketing']] as $group=>$keys)
        <h2>{{ $group }}</h2>
        <div class="sn-work-grid">
        @foreach($keys as $key)
            @continue(!isset($workLinks[$key]))
            @php [$href, $label, $icon] = $workLinks[$key]; @endphp
            <a class="sn-work-tile" href="{{ $href }}">
                <strong><svg class="icon"><use href="#i-{{ $icon }}"/></svg>{{ $label }}</strong>
                <small>{{ $purpose[$key] }}</small>
                @if(isset($desk['counts'][$key]))
                @foreach($metrics[$key] as $metric=>$description)
                    <span>{{ $description }}<b>{{ fa_num(number_format($desk['counts'][$key][$metric])) }}</b></span>
                @endforeach
                @else
                    <span>آمار در دسترس نیست</span>
                @endif
            </a>
        @endforeach
        </div>
        @endforeach
        <div class="sn-shortcuts">
        @can('marketing.manage')<a href="/admin/marketing/campaigns">کمپین‌ها و تخفیف‌ها</a>@endcan
        <a href="/admin/ai-growth?tab=calendar">تقویم محتوا</a>
        <a href="/admin/ai-growth?tab=automation">خودکارسازی</a>
        <a href="/admin/ai-growth?tab=costs">هزینه‌های رشد</a>
        </div>
    </div>
</div>
@endsection
