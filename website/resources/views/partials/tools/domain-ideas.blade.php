{{-- پیشنهادگر نام دامنه — توصیف کسب‌وکار → نام‌های برنددار + وضعیت ثبت --}}
<section class="hero hero-sub" style="padding-bottom:40px">
  <div class="container">
    <div class="hero-sub-inner" style="max-width:760px">
      <span class="badge reveal"><span class="pulse"></span><span>{{ __('ui.nav_tools') }} · {{ __('ui.nav_free') }}</span></span>
      <h1 class="reveal" style="transition-delay:.08s">{{ __('ui.tl_ideas_h1a') }} <span class="grad">{{ __('ui.tl_ideas_h1b') }}</span></h1>
      <p class="lead reveal" style="transition-delay:.16s">{{ __('ui.tl_ideas_lead') }}</p>
      <form class="tool-search reveal" id="ideas-form" style="transition-delay:.24s"
            data-endpoint="{{ lroute('api.ideas') }}">
        <svg class="icon"><use href="#i-search"/></svg>
        <input type="text" id="ideas-input" dir="auto" aria-label="{{ __('domain-ideas-guide.label') }}" aria-describedby="ideas-error" placeholder="{{ __('ui.tl_ideas_ph') }}" autocomplete="off" maxlength="300" required>
        <button class="btn btn-primary" type="submit"><span class="tsb-label">{{ __('ui.tl_ideas_btn') }}</span><span class="dr-spin" hidden></span></button>
      </form>
      <div class="tool-error" id="ideas-error" role="alert" hidden></div>
      <div id="ideas-examples" hidden>
        <div class="di-picks" role="group" aria-labelledby="di-prompt">
          <span id="di-prompt">{{ __('domain-ideas-guide.start') }}</span>
          @foreach(['shop' => 'box', 'app' => 'smartphone', 'studio' => 'image'] as $topic => $icon)
            <button type="button" aria-pressed="false" aria-controls="di-preview"
                    data-example="{{ __('domain-ideas-guide.'.$topic.'_example') }}">
              <svg class="icon" aria-hidden="true"><use href="#i-{{ $icon }}"/></svg>
              {{ __('domain-ideas-guide.'.$topic) }}
            </button>
          @endforeach
        </div>
        <div id="di-preview" hidden>
          <p aria-live="polite"></p>
          <div class="di-picks">
            <button type="button" id="di-use">{{ __('domain-ideas-guide.use') }}</button>
            <button type="button" id="di-undo" hidden>{{ __('domain-ideas-guide.undo') }}</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="tool-result-wrap">
      <aside id="ideas-shortlist" aria-labelledby="di-title" hidden
             data-save="{{ __('domain-ideas-guide.save') }}" data-remove="{{ __('domain-ideas-guide.remove') }}">
        <h2 id="di-title">{{ __('domain-ideas-guide.title') }} <span id="di-count" aria-live="polite"></span></h2>
        <p>{{ __('domain-ideas-guide.hint') }}</p>
        <ul id="di-list"></ul>
      </aside>
      <div id="ideas-result" hidden>
        <div class="lk-grid" id="ideas-grid"></div>
        <p class="lkr-note">{{ __('ui.tl_ideas_note') }}</p>
      </div>
    </div>
  </div>
</section>

<style>
#ideas-examples,#ideas-shortlist{color:var(--text);font-size:14px;overflow-wrap:anywhere;line-height:1.75}
#ideas-examples{max-width:620px;margin:16px auto 0}
#ideas-examples [hidden],#ideas-examples[hidden],#ideas-shortlist[hidden]{display:none!important}
.di-picks,#di-list,#di-list li,.di-picks button,.di-toggle{display:flex;align-items:center;justify-content:center;gap:8px}
.di-picks,#di-list{flex-wrap:wrap}
.di-picks button,.di-toggle,#di-list button{font:inherit;font-weight:600;min-height:44px;min-width:44px;padding:8px 14px;cursor:pointer;background:var(--surface);color:var(--text);border:1px solid var(--line-2);border-radius:14px;overflow-wrap:anywhere}
.di-picks button .icon{width:18px;height:18px;color:var(--info)}
.di-picks button:is(:hover,[aria-pressed=true]),#di-use,.di-toggle:is(:hover,[aria-pressed=true]),#di-list button:hover{border-color:var(--info);background:color-mix(in srgb,var(--info) 10%,transparent)}
#ideas-examples button:focus-visible,#ideas-grid :focus-visible,#ideas-shortlist :focus-visible{outline:3px solid var(--info);outline-offset:3px}
#di-preview,#ideas-shortlist{border:1px solid var(--line-2);border-radius:18px;padding:18px;background:radial-gradient(ellipse at 85% 0%,color-mix(in srgb,var(--info) 12%,transparent),transparent 80%),var(--surface)}
#di-preview{margin:12px auto}
#di-preview p,#ideas-shortlist p{margin:0 0 12px}
#ideas-shortlist{margin-bottom:20px}
#ideas-shortlist h2{margin:0 0 6px;font-size:19px}
#di-count{color:var(--info);font-variant-numeric:tabular-nums}
#di-list{list-style:none;padding:0;margin:0;justify-content:flex-start}
#di-list li{max-width:100%;border:1px solid var(--line-2);border-radius:12px;background:var(--surface)}
#di-list li a{color:inherit;text-decoration:underline;text-underline-offset:4px;padding:10px 12px;min-width:0}
#di-list button{font-size:18px;padding:0;border-color:transparent}
#ideas-result,#ideas-shortlist{scroll-margin-top:106px}
#ideas-grid{grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr))}
#ideas-grid .lk-tile{min-width:0;flex-wrap:wrap;justify-content:center;overflow-wrap:anywhere;text-align:center;padding:14px 10px}
#ideas-grid .lk-tile small{flex-basis:100%}
.di-option{display:grid;grid-template-rows:1fr auto;gap:5px;min-width:0}
.di-toggle{font-size:13px;width:100%;line-height:1.5}
.di-toggle::before{content:"+";font-size:18px;line-height:1}
.di-toggle[aria-pressed=true]::before{content:"✓"}
@media(max-width:600px){#di-prompt{width:100%}.di-picks button{font-size:13px;gap:5px;padding:8px 10px}#ideas-form button{white-space:normal}}
@media(prefers-reduced-motion:no-preference){
 .di-picks button[aria-pressed=true] .icon{animation:di-hop .4s ease-out}
 #di-preview:not([hidden]),#di-list li:last-child,.di-option{animation:di-open .24s ease-out}
 .di-toggle[aria-pressed=true]::before{animation:di-hop .34s ease-out}
}
@media(prefers-reduced-motion:reduce){
 #ideas-examples *,#ideas-shortlist *,#ideas-grid *,#ideas-grid *::before{animation:none!important;transition:none!important}
 #ideas-grid .lk-tile:hover{transform:none}
}
@keyframes di-open{from{opacity:.6;transform:translateY(7px)}}
@keyframes di-hop{50%{transform:translateY(-3px) rotate(-8deg) scale(1.16)}}
</style>

<script>
window.IDEAS_META = {
  fa: {{ $isFa ? 'true' : 'false' }},
  i18n: {
    short: @json(__('ui.tl_ideas_short')), empty: @json(__('ui.tl_ideas_empty')), generic: @json(__('ui.chat_error')),
    taken: @json(__('ui.tl_ideas_taken')), check: @json(__('ui.tl_ideas_check')),
    more: @json(__('ui.tl_ideas_again')),
    checkUrl: @json(lroute('domain.search').'?q='),
  },
};
</script>
