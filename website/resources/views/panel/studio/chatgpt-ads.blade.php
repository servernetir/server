@extends('panel.layout')
@section('title', __('chatgpt_ads.headline'))
@push('head')
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<style>
.cg-ads{display:grid;gap:18px;line-height:1.75;overflow-wrap:anywhere}
.cg-ads h1,.cg-ads h2,.cg-ads p{margin:0}.cg-ads h1{font-size:1.55rem}.cg-ads h2{font-size:1.05rem}
.cg-ads .cg-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:16px;align-items:start}
.cg-ads .cg-stack{display:grid;gap:14px;min-width:0}
.cg-ads label{display:block;font-size:.92rem}.cg-ads small{font-size:.84rem}
.cg-ads :is(input:not([type=checkbox]),textarea,select){margin-top:5px;border:1px solid var(--line-2);background:var(--surface);font:inherit;color:inherit;border-radius:10px;padding:10px 12px;width:100%;min-width:0}
.cg-ads :is(input,textarea,select):focus-visible{outline:2px solid var(--info);outline-offset:2px}
.cg-ads [aria-invalid=true]{outline:2px solid var(--danger)}
.cg-ads .cg-accent{border-inline-start:4px solid var(--info)}
.cg-ads .cg-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.cg-ads .cg-preview{padding:18px;border:1px solid var(--line-2);border-radius:16px;display:grid;gap:6px;min-height:145px;background:linear-gradient(145deg,#29acfe0f,transparent)}
.cg-ads .cg-preview strong{font-size:1.15rem}.cg-ads .cg-preview p{white-space:pre-wrap}
.cg-ads .cg-values{display:flex;flex-wrap:wrap;gap:20px}.cg-ads dd{margin:0;font-size:1.08rem;font-weight:bold}
.cg-ads .pnl-btn{justify-content:center;cursor:pointer}
</style>
@endpush

@section('panel')
@php($copy = __('chatgpt_ads'))
<div class="cg-ads">
    <header class="pnl-card cg-stack cg-accent">
        <h1>{{ $copy['headline'] }}</h1>
        <p>{{ $copy['intro'] }}</p>
        <div class="cg-row"><span>{{ $copy['authorized'] }} · <bdi dir="ltr">{{ $options['host'] }}</bdi></span>
            <bdi dir="ltr">{{ $options['currency'] }} · {{ $options['timezone'] }}</bdi></div>
    </header>
    @if($unavailable || session('ads_result') || $errors->ads->any())
        <div role="alert" class="pnl-card cg-accent">
            {{ $unavailable ? $copy['unavailable'] : ($errors->ads->any() ? $copy['fix'] : $copy[session('ads_result') === 'sent' ? 'sent' : 'hold']) }}
        </div>
    @endif
    @if($report)
        <section class="pnl-card cg-stack">
            <h2><bdi>{{ $report['name'] }}</bdi> · {{ $copy['days'] }}</h2>
            <dl class="cg-values">
                @foreach(['review','delivery','impressions','clicks','spend'] as $label)
                    <div><dt>{{ $copy[$label] }}</dt>
                    <dd><bdi>{{ $report[$label === 'delivery' ? 'status' : $label] ?? '—' }} {{ $label === 'spend' ? $options['currency'] : '' }}</bdi></dd></div>
                @endforeach
            </dl>
        </section>
    @endif
    <form method="post" class="cg-two" id="cg-form" action="{{ lroute('account.studio.chatgpt-ads.submit') }}">
        @csrf
        <input type="hidden" name="binding" value="{{ $binding }}">
        <div class="pnl-card cg-stack">
            @foreach(['name'=>70,'title'=>50,'body'=>100,'url'=>2048,'image'=>2048,'hints'=>9000] as $field=>$limit)
                @php($urls = in_array($field, ['url','image'], true))
                <label>{{ $copy[$field] }}
                    @if(in_array($field,['title','body'],true)) <small dir="ltr">(<output id="count-{{ $field }}">0</output>/{{ $limit }})</small>@endif
                    @if(in_array($field, ['body','hints'], true))
                        <textarea name="{{ $field }}" rows="3" maxlength="{{ $limit }}" dir="auto" required aria-invalid="{{ $errors->ads->has($field) ? 'true' : 'false' }}">{{ old($field) }}</textarea>
                    @else
                        <input type="{{ $urls ? 'url' : 'text' }}" name="{{ $field }}" dir="{{ $urls ? 'ltr' : 'auto' }}" minlength="{{ $field === 'title' ? 3 : 1 }}" maxlength="{{ $limit }}" placeholder="{{ $urls ? 'https://'.$options['host'].'/' : '' }}" value="{{ old($field) }}" required aria-invalid="{{ $errors->ads->has($field) ? 'true' : 'false' }}">
                    @endif
                </label>
            @endforeach
        </div>
        <div class="pnl-card cg-stack">
            <h2>{{ $copy['preview'] }}</h2>
            <div class="cg-preview">
                <small>{{ $copy['ad'] }} · <bdi>{{ $options['host'] }}</bdi></small>
                <strong id="cg-title" dir="auto">{{ $copy['title'] }}</strong>
                <p id="cg-body" dir="auto">{{ $copy['body'] }}</p>
            </div>
            <label>{{ $copy['country'] }}
                <select name="country" required aria-invalid="{{ $errors->ads->has('country') ? 'true' : 'false' }}">
                    <option value="">—</option>
                    @foreach($options['countries'] as $country)
                        <option value="{{ $country }}" @selected(old('country') === $country)>{{ $country }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ $copy['budget'] }} <bdi dir="ltr">{{ $options['minimum'] }}–{{ $options['maximum'] }} {{ $options['currency'] }}</bdi>
                <input type="number" step="1" min="{{ $options['minimum'] }}" max="{{ $options['maximum'] }}" name="budget" dir="ltr" value="{{ old('budget') }}" required aria-invalid="{{ $errors->ads->has('budget') ? 'true' : 'false' }}">
            </label>
            <small>{{ $copy['warning'] }}</small>
            <label><input type="checkbox" name="consent" value="1" required aria-invalid="{{ $errors->ads->has('consent') ? 'true' : 'false' }}"> {{ $copy['consent'] }}</label>
            <button type="submit" class="pnl-btn primary">{{ $copy['submit'] }}</button>
        </div>
    </form>
    <section class="pnl-card cg-stack">
        <h2>{{ $copy['history'] }}</h2>
        @forelse($recent as $key=>$row)
            <div class="cg-row">
                <bdi>{{ $row['name'] }}</bdi>
                @if($row['phase'] === 'sent')
                    <small>{{ $copy['paid'] }}</small>
                    <a class="pnl-btn" href="{{ lroute('account.studio.chatgpt-ads.report', ['key'=>$key]) }}">{{ $copy['report'] }}</a>
                @else
                    <small>{{ $copy['hold'] }}</small>
                @endif
            </div>
        @empty
            <p>{{ $copy['empty'] }}</p>
        @endforelse
    </section>
</div>
<script>
(() => {
    const form = document.getElementById('cg-form');
    for (const field of ['title','body']) {
        const input = form.elements.namedItem(field);
        const preview = document.getElementById('cg-' + field);
        const placeholder = preview.textContent;
        const update = () => {
            preview.textContent = input.value || placeholder;
            document.getElementById('count-' + field).textContent = Array.from(input.value).length;
        };
        input.addEventListener('input', update);
        update();
    }
    if (typeof Intl.DisplayNames === 'function') {
        const names = new Intl.DisplayNames([document.documentElement.lang || 'en'], {type:'region'});
        for (const item of form.elements.country.options) if (item.value) item.textContent = names.of(item.value) + ' (' + item.value + ')';
    }
})();
</script>
@endsection
