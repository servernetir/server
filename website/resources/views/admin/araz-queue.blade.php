@php
    $phaseNames=['pending'=>'منتظر فعال شدن تیم','queued'=>'در صف','running'=>'در حال بررسی','revision'=>'بازبینی','delegated'=>'منتظر مدیران','accepted'=>'پیشنهاد آمادهٔ بازبینی','review'=>'منتظر نظر شما','archived'=>'نیازمند بازبینی','blocked'=>'مانع اجرایی','rejected'=>'رد شده','cancelled'=>'متوقف','unknown'=>'رسید نامعلوم'];
    $ago=static fn($t)=>fa_num(max(0,(int)floor((now()->timestamp-$t)/60))).' دقیقه';
@endphp
<section id="araz-queue" class="box" style="scroll-margin-top:100px">
    <div class="row between">
        <h2 class="heading">در دست پیگیری</h2>
        <span>{{ fa_num($flow['active']) }} مأموریت مستقل · {{ fa_num(count($flow['design'])) }} پروندهٔ طراحی · {{ is_null($flow['waiting'])?'وضعیت تیکت‌ها نامشخص':fa_num($flow['waiting']).' تیکت منتظر تیم' }}</span>
    </div>
    <p class="muted">هر پرونده یک‌بار شمرده می‌شود. مراحل واگذاری و گزارش رها به تعداد تیکت‌ها اضافه نمی‌شوند. تأیید گزارش، مدرک تحویل یا رفع مشکل نیست.</p>
    @if(!$flow['open'])
        <p>{{ $flow['waiting']===null?'اطلاعات تیکت‌ها به‌روز نیست.':'صف جاری خالی است.' }} {{ $flow['running']?'جمع‌بندی در جریان است.':'آخرین پایش و زمان بررسی بعدی هر مدیر را در بخش تیم ببینید.' }}</p>
    @endif
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:10px">
        @foreach($flow['design'] as $key=>$row)
            <a class="ao-link" style="display:block;white-space:normal;padding:14px;border-inline-start:3px solid #ff7b32" href="{{ route('admin.araz-org',['marketing'=>1,'item'=>$key]) }}">
                <b>{{ $row['label'] }} ←</b><br>
                {{ $phaseNames[$row['phase']]??'نیازمند بررسی' }} · {{ $ago($row['at']) }} از ثبت نظر<br>
                <small>نیلا و درسا · مشاهدهٔ نسخه و تصمیم</small>
            </a>
        @endforeach
        @foreach($flow['work'] as $stage)
            <div style="background:var(--surface2);padding:12px;border-radius:12px;overflow-wrap:anywhere">
                <b>{{ $desk['people'][$stage['role']]['name']??'آراز' }} · {{ $phaseNames[$stage['phase']] }}</b>
                <small> · {{ $ago($stage['at']) }}</small><br>{{ $stage['topic'] }}
            </div>
        @endforeach
    </div>
    @if($flow['alerts'])
        <p class="hold" role="status">{{ implode(' • ',$flow['alerts']) }}</p>
    @endif
    <p>گزارش‌های پذیرفته‌شده در ۲۴ ساعت اخیر {{ fa_num($flow['day']) }} و در ۷ روز اخیر {{ fa_num($flow['week']) }} مورد است. {{ fa_num($flow['review']) }} مورد منتظر نظر شماست.</p>
    <div class="row">
        <a class="ao-link" href="{{ route('admin.araz-org',['status'=>'blocked']) }}#ao-jobs">مشاهدهٔ موانع</a>
        <a class="ao-link" href="{{ route('admin.araz-org',['status'=>'rejected']) }}#ao-jobs">گزارش‌های ردشده</a>
        <small>مجموع توقف و رد در ۷ روز گذشته · {{ fa_num($flow['blocked']) }} مأموریت اصلی</small>
    </div>
    @foreach($flow['resources'] as $jid=>$render)
        <details data-key="gpu-{{ $jid }}" class="box">
            <summary>درسا · بررسی نیاز به GPU · {{ $render['created'] }}</summary>
            <p>{{ $render['answer'] }}</p>
            @if(isset($render['resource']))
                <p>درخواست بررسی به کاوه رسید. سقف پیشنهادی {{ fa_num($render['resource']['limit_minutes']) }} دقیقه و {{ fa_num(number_format($render['resource']['ceiling_irt'])) }} تومان است. هیچ منبعی رزرو نشده.</p>
                @if($sample=$render['estimate_result']??null)
                    <p>استعلام ComfyUI برای یک گزینه · {{ $ago($sample['at']) }} پیش
                        @if(now()->timestamp-$sample['at']>=60) · نرخ و موجودی نیاز به استعلام دوباره دارند @endif
                    </p>
                    @if(isset($sample['base_irt']))
                        <p>کارت {{ $sample['model'] }} · هزینهٔ پایهٔ ساعتی {{ fa_num(number_format($sample['hourly_irt'])) }} تومان · برای زمان انتخابی {{ fa_num(number_format($sample['base_irt'])) }} تومان</p>
                        <p>{{ $sample['status']==='over'?'هزینهٔ پایه به‌تنهایی از سقف شما بیشتر است.':'مقایسهٔ قطعی با سقف شما هنوز ممکن نیست.' }}
                            برآورد متناسب با دقیقه است. مالیات، گرد کردن صورتحساب، آماده‌سازی و زمان لازم برای توقف قطعی بررسی نشده‌اند.</p>
                    @elseif($sample['status']==='no_capacity')
                        <p>برای کارت {{ $sample['model'] }} در زمان بررسی ظرفیت آزاد گزارش نشد.</p>
                    @else
                        <p>نرخ و ظرفیت قابل تأیید نبود. هزینه را نامعلوم در نظر بگیرید.</p>
                    @endif
                    <small>این بررسی فقط برای پردازش سازگار با ComfyUI است. دسترسی به نرم‌افزارهای ادوبی و توقف خودکار صورتحساب فراهم نشده‌اند.</small>
                @endif
            @else
                <form action="{{ route('admin.araz-org.action') }}" method="post" class="row">
                    @csrf
                    <input type="hidden" name="action" value="resource"><input type="hidden" name="id" value="{{ $jid }}">
                    <label>حداکثر زمان به دقیقه<select name="minutes">@foreach([30,60,90,120,180] as $t)<option value="{{ $t }}">{{ fa_num($t) }}</option>@endforeach</select></label>
                    <label>سقف کل با مالیات به تومان<input name="ceiling" type="number" step="1" min="1" max="999999999" required></label>
                    <button name="choice" value="estimate">فقط بررسی فنی و برآورد</button>
                    <button name="choice" value="dismiss" formnovalidate>رد درخواست</button>
                </form>
            @endif
        </details>
    @endforeach
    <details data-key="learning" style="margin-top:16px">
        <summary>تمرین امروز مدیران و دسترسی ابزارها</summary>
        <p class="muted">در بررسی‌های مرتبط، مدیر روی موضوع روز تمرین می‌کند. آراز نمونه را ارزیابی می‌کند. امتیاز تمرین گواه تسلط به نرم‌افزار نیست.</p>
        @foreach($flow['byRole'] as $role=>$lesson)
            <p><b>{{ $desk['people'][$role]['name'] }}</b> · {{ $lesson }}</p>
        @endforeach
        <p><b>درسا</b> · برای رندر سنگین، درخواست برآورد در همین بخش نمایش داده می‌شود. پیش از اجرا باید نرخ، سقف هزینه، زمان توقف، حفظ فایل و توقف صورتحساب تأیید شود. اجارهٔ خودکار غیرفعال است.</p>
        <p><b>نیلا</b> · پیش‌نویس و تقویم خصوصی فعال است. این پنل به حساب‌های اجتماعی برای لایک، پاسخ یا انتشار دسترسی تأییدشده ندارد.</p>
        <a class="ao-link" href="{{ route('admin.araz-org',['marketing'=>1,'item'=>'d02']) }}">مشاهدهٔ پیش‌نویس و مدارک محتوا</a>
    </details>
</section>
