@php
    // Use only the already priced public shelf, including its Shahkar-aware destinations.
    $irChoices = collect($vpsRows)
        ->filter(fn ($row) => $row['country'] === 'IR' && $row['monthly'] > 0
            && (!empty($row['monthly_url']) || !empty($row['verification_url'])))
        ->sortBy('monthly')->values()
        ->map(fn ($row) => \Illuminate\Support\Arr::only($row, [
            'name', 'city', 'cpu', 'ram_mb', 'ram', 'disk', 'traffic', 'monthly', 'monthly_label',
            'setup_label', 'monthly_url', 'verification_url',
        ]));
@endphp
@if($irChoices->isNotEmpty())
<section id="ir-vps-picker" dir="rtl" aria-labelledby="ir-picker-heading" hidden>
    <div class="irp-filters">
        <h2 id="ir-picker-heading">چه سروری برای کارتان مناسب است؟</h2>
        <p>حداقل منابع را مشخص کنید تا ارزان‌ترین گزینه‌های ماهانه را کنار هم ببینید.</p>
        <div class="irp-pair">
            <label>پردازنده
                <select data-native-select data-min-cpu>
                    @foreach($irChoices->pluck('cpu')->unique()->sort() as $cpu)
                        <option value="{{ $cpu }}">{{ fa_num($cpu) }} هسته</option>
                    @endforeach
                </select>
            </label>
            <label>حافظهٔ رم
                <select data-native-select data-min-ram dir="ltr">
                    @foreach($irChoices->unique('ram_mb')->sortBy('ram_mb') as $choice)
                        <option value="{{ $choice['ram_mb'] }}">{{ $choice['ram'] }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @if($irChoices->unique('city')->count() > 1)
            <label>شهر
                <select data-native-select data-city-choice>
                    <option value="">همهٔ شهرها</option>
                    @foreach($irChoices->pluck('city')->unique() as $city)
                        <option value="{{ $city }}">{{ $city }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button type="button" class="irp-reset">بازنشانی انتخاب‌ها</button>
    </div>
    <div class="irp-result">
        <p role="status" aria-live="polite" aria-atomic="true"></p>
        <div class="irp-comparison"></div>
        <small>مبنای مقایسه، قیمت ماهانه پیش از مالیات و هزینهٔ راه‌اندازی است. مبلغ نهایی در زمان سفارش مشخص می‌شود.</small>
    </div>
    <template>
        <article>
            <span class="irp-tag"></span>
            <h3><bdi data-plan-name></bdi> · <span data-plan-city></span></h3>
            <dl>
                <div><dt>پردازنده</dt><dd data-plan-cpu></dd></div>
                <div><dt>رم</dt><dd data-plan-ram dir="ltr"></dd></div>
                <div><dt>دیسک</dt><dd data-plan-disk dir="ltr"></dd></div>
                <div><dt>ترافیک</dt><dd data-plan-traffic></dd></div>
            </dl>
            <strong><bdi data-plan-price></bdi> <small>در ماه</small></strong>
            <small data-plan-setup></small>
            <a rel="nofollow" class="btn"></a>
        </article>
    </template>
</section>
<style>
#ir-vps-picker[hidden]{display:none}
#ir-vps-picker{display:grid;grid-template-columns:minmax(230px,1fr) minmax(0,2fr);gap:clamp(16px,3vw,34px);padding:clamp(16px,3vw,32px);margin:0 0 24px;border-radius:24px;background:radial-gradient(ellipse at 98% 0%,#19495b,transparent 58%),#0c2038;color:#f7fbff;line-height:1.75}
#ir-vps-picker :where(h2,h3,p,dl,dd){margin:0;color:inherit}
#ir-vps-picker h2{font-size:clamp(1.2rem,2vw,1.52rem);line-height:1.65}
#ir-vps-picker p{font-size:.94rem;color:#d4e5f4}
#ir-vps-picker .irp-filters,#ir-vps-picker .irp-result{display:flex;flex-direction:column;gap:12px;min-width:0}
#ir-vps-picker .irp-pair,#ir-vps-picker .irp-comparison{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
#ir-vps-picker label{font-size:.88rem;color:#e0f3ff}
#ir-vps-picker select{margin-block-start:5px;width:100%;border:1px solid #6f90ac;background:#0d2841;color:#fff;padding:6px;border-radius:10px;font:inherit;min-height:44px}
#ir-vps-picker .irp-reset{align-self:flex-start;border:0;background:transparent;color:#9ff4dc;cursor:pointer;text-decoration:underline;text-underline-offset:.28em;padding:8px 0;font:inherit;font-size:.86rem}
#ir-vps-picker :focus-visible{outline:3px solid #ffde83;outline-offset:3px}
#ir-vps-picker article{display:flex;flex-direction:column;gap:8px;padding:16px;border:1px solid #42657f;border-radius:16px;background:#132e48;overflow-wrap:anywhere;min-width:0}
#ir-vps-picker article:only-child{grid-column:1/-1}
#ir-vps-picker article:first-child{border-color:#67dcc4;background:#123d47}
#ir-vps-picker h3{font-size:1.03rem}
#ir-vps-picker .irp-tag{font-size:.83rem;color:#a6f6e2}
#ir-vps-picker dl div{display:flex;align-items:baseline;justify-content:space-between;gap:10px;padding-block:4px;border-block-end:1px solid #ffffff25;font-size:.9rem}
#ir-vps-picker dt,#ir-vps-picker small{color:#c6dfed;font-weight:400;font-size:.82rem}
#ir-vps-picker .btn{width:100%;min-height:44px;margin-block-start:auto;background:#254e70;color:#fff;white-space:normal;text-align:center}
#ir-vps-picker article:first-child .btn{background:#87eed3;color:#0b2940}
#ir-vps-picker .btn:hover{text-decoration:underline}
@media(max-width:890px){#ir-vps-picker{grid-template-columns:minmax(0,1fr)}}
@media(max-width:570px){#ir-vps-picker .irp-comparison{grid-template-columns:minmax(0,1fr)}}
</style>
<script>
(() => {
    const picker = document.getElementById('ir-vps-picker');
    const choices = {{ \Illuminate\Support\Js::from($irChoices) }};
    const cpu = picker.querySelector('[data-min-cpu]');
    const ram = picker.querySelector('[data-min-ram]');
    const city = picker.querySelector('[data-city-choice]');
    const results = picker.querySelector('.irp-comparison');
    const status = picker.querySelector('[role=status]');
    const number = new Intl.NumberFormat('fa-IR');
    const apply = () => {
        const matches = choices.filter(plan => plan.cpu >= Number(cpu.value) && plan.ram_mb >= Number(ram.value)
            && (!city || !city.value || plan.city === city.value));
        const first = matches[0];
        const next = matches.find(p => p.cpu !== first.cpu || p.ram_mb !== first.ram_mb
            || p.disk !== first.disk || p.city !== first.city || p.traffic !== first.traffic);
        const fragment = document.createDocumentFragment();
        [first, next].filter(Boolean).forEach((plan, index) => {
            const card = picker.querySelector('template').content.firstElementChild.cloneNode(true);
            const put = (selector, value) => { card.querySelector(selector).textContent = value; };
            const delta = plan.monthly - first.monthly;
            put('.irp-tag', !index ? 'کمترین قیمت ماهانه' : (delta ? number.format(delta) + ' تومان بیشتر در ماه' : 'هم‌قیمت با گزینهٔ اول'));
            put('[data-plan-name]', plan.name);
            put('[data-plan-city]', plan.city);
            put('[data-plan-cpu]', number.format(plan.cpu) + ' هسته');
            for (const field of ['ram', 'disk', 'traffic']) put('[data-plan-' + field + ']', plan[field]);
            put('[data-plan-price]', plan.monthly_label);
            put('[data-plan-setup]', plan.setup_label ? 'راه‌اندازی ' + plan.setup_label : '');
            const link = card.querySelector('a');
            link.href = plan.monthly_url || plan.verification_url;
            link.textContent = plan.monthly_url ? 'تنظیم و سفارش ماهانه' : 'احراز هویت برای خرید';
            link.setAttribute('aria-label', link.textContent + '، ' + plan.name + '، ' + plan.city);
            fragment.append(card);
        });
        results.replaceChildren(fragment);
        status.textContent = matches.length
            ? number.format(matches.length) + ' پلن با منابع درخواستی شما پیدا شد.'
            : 'با این ترکیب پلنی موجود نیست. حداقل منابع را تغییر دهید یا انتخاب‌ها را بازنشانی کنید.';
    };
    picker.addEventListener('change', apply);
    picker.querySelector('.irp-reset').addEventListener('click', () => {
        for (const field of picker.querySelectorAll('select')) field.selectedIndex = 0;
        apply();
        cpu.focus();
    });
    apply();
    picker.hidden = false;
})();
</script>
@endif
