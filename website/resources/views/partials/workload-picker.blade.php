@php
    $gpuMode = $productType === 'gpu';
    $words = \Illuminate\Support\Facades\Lang::get('workload', [], app()->getLocale(), false);
    $options = $gpuMode
        ? ['gpu-comfyui' => ['art', 'image'], 'gpu-jupyter' => ['code', 'code'], 'gpu-ollama' => ['models', 'cpu']]
        : ['wsgi' => ['web', 'globe'], 'asgi' => ['api', 'code'], 'jobs' => ['worker', 'flow']];
    if ($gpuMode) {
        $options = array_filter($options, fn ($key) => isset($apps[$key])
            && collect($cards)->contains(fn ($card) => in_array($key, $card['apps'], true)), ARRAY_FILTER_USE_KEY);
    }
@endphp
@if(is_array($words) && $options)
<section class="sn-fit" id="workload-picker" aria-labelledby="fit-title">
  <div class="sn-fit-heading">
    <svg viewBox="0 0 86 42" width="86" height="42" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6">
      <path d="M3 6H14L23 15H35 M3 21H35 M3 36H14L23 27H35 M51 21H82" opacity=".3"/>
      <path class="sn-fit-trace" d="M3 6H14L23 15H35 M3 21H35 M3 36H14L23 27H35 M51 21H82"/>
      <rect x="34" y="10" width="20" height="22" rx="5"/>
      <path d="M40 16L45 21L40 26 M46 26H50" stroke-linecap="round"/>
      <g fill="currentColor"><circle cx="3" cy="6" r="2"/><circle cx="3" cy="21" r="2"/><circle cx="3" cy="36" r="2"/><circle cx="82" cy="21" r="2"/></g>
    </svg>
    <h2 id="fit-title">{{ $words[$productType.'_heading'] }}</h2>
  </div>
  <div class="sn-fit-body">
    <div class="sn-fit-choices" role="group" aria-labelledby="fit-title" hidden>
      @foreach($options as $key => [$task, $icon])
        <button type="button" data-fit-key="{{ $key }}" aria-controls="fit-{{ $task }}" aria-pressed="false">
          <svg class="icon" aria-hidden="true"><use href="#i-{{ $icon }}"/></svg>
          <span>{{ $words[$task] }}</span>
        </button>
      @endforeach
    </div>
    <div class="sn-fit-panels" aria-live="polite">
      @foreach($options as $key => [$task, $icon])
        <article class="sn-fit-panel" id="fit-{{ $task }}">
          <h3><bdi>{{ $gpuMode ? $apps[$key]['label'] : $words[$task] }}</bdi></h3>
          <p>{{ $words[$task.'_help'] }}</p>
          @if($gpuMode)
            <div class="sn-fit-pair" hidden>
              <div class="sn-fit-rate">
                <label for="fit-card-{{ $task }}">{{ $words['card'] }}</label>
                <output for="fit-card-{{ $task }}" dir="auto"></output>
              </div>
              <select id="fit-card-{{ $task }}" dir="ltr">
                @foreach($cards as $card)
                  @if(in_array($key, $card['apps'], true))
                    <option value="{{ $card['slug'] }}" data-rate-label="{{ $card['hourly'] }}" @selected($card['slug'] === $selectedCard['slug'])>{{ $card['gpu_count'] > 1 ? $card['gpu_count'].' × ' : '' }}{{ $card['gpu'] }} · {{ $card['hourly'] }} {{ __('ui.gpu_per_hour') }}</option>
                  @endif
                @endforeach
              </select>
              <button type="button" class="sn-fit-next">{{ $words['review'] }}</button>
            </div>
          @else
            <a class="sn-fit-next" href="{{ $key === 'wsgi' ? '#pricing' : '#python-fit' }}">{{ $words[$key === 'wsgi' ? 'plans' : 'compare'] }}</a>
          @endif
        </article>
      @endforeach
    </div>
  </div>
</section>
<style>
.sn-fit{--tone:var(--info);--tint:color-mix(in srgb,var(--tone) 10%,transparent);box-sizing:border-box;width:min(1080px,100%);margin:24px auto;padding:clamp(16px,2.4vw,28px);border:1px solid var(--line);border-radius:24px;background:radial-gradient(ellipse at 92% 10%,var(--tint),transparent 55%),var(--surface);color:var(--text);overflow-wrap:anywhere;scroll-margin-top:100px}
.sn-fit *, .sn-fit *::before{box-sizing:border-box}
.sn-fit [hidden]{display:none!important}
.sn-fit-heading,.sn-fit-choices button,.sn-fit-next{display:flex;align-items:center;gap:12px}
.sn-fit-heading{margin-bottom:18px}
.sn-fit-heading svg{flex:none;color:var(--tone)}
.sn-fit-heading h2{margin:0;font-size:clamp(19px,2.2vw,25px);line-height:1.45;letter-spacing:normal}
.sn-fit-body{display:grid;align-items:start;gap:18px}
.sn-fit[data-ready] .sn-fit-body{grid-template-columns:minmax(0,1fr) minmax(0,2fr)}
.sn-fit-choices,.sn-fit-panels{display:grid;gap:8px;min-width:0}
.sn-fit button,.sn-fit select,.sn-fit a{font:inherit;font-size:14px;cursor:pointer;min-height:44px;padding:10px 14px;border:1px solid var(--line);border-radius:12px;color:inherit;background:var(--surface);line-height:1.55;max-width:100%}
.sn-fit-choices button{min-width:0;text-align:start;font-weight:600;justify-content:flex-start}
.sn-fit-choices svg{width:20px;height:20px;flex-shrink:0}
.sn-fit-choices button[aria-pressed=true]{border-color:var(--tone);background:var(--tint);box-shadow:inset 0 0 0 1px var(--tone)}
.sn-fit-choices button[aria-pressed=true] svg{color:var(--tone)}
.sn-fit :is(a,button,select):hover{border-color:var(--tone)}
.sn-fit :focus-visible{outline:3px solid var(--tone);outline-offset:3px}
.sn-fit-panel{min-width:0;padding:16px 18px;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.sn-fit-panel h3{margin:0 0 6px;font-size:18px;line-height:1.4}
.sn-fit-panel p{margin:0 0 12px;color:color-mix(in srgb,var(--text) 45%,var(--muted));font-size:15px;line-height:1.8}
.sn-fit-pair{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:center}
.sn-fit-pair output{font-variant-numeric:tabular-nums;color:var(--text);font-size:16px;font-weight:700}
.sn-fit-rate{display:flex;flex-wrap:wrap;gap:4px 12px;align-items:center;justify-content:space-between;grid-column:1/-1;font-size:13px;font-weight:600}
.sn-fit-pair select option{background:var(--bg);color:var(--text)}
.sn-fit-pair select{min-width:0;width:100%;text-overflow:ellipsis}
.sn-fit .sn-fit-next{width:fit-content;justify-content:center;text-align:center;background:var(--tint);color:var(--text);font-weight:700;text-decoration:none;border-color:var(--tone)}
.sn-fit-trace{stroke-dasharray:6 32;stroke-linecap:round}
@media(min-width:761px){.sn-fit[data-ready] .sn-fit-panel{min-height:166px}}
@media(max-width:760px){.sn-fit[data-ready] .sn-fit-body{grid-template-columns:minmax(0,1fr);gap:12px}.sn-fit-choices{grid-auto-flow:column;grid-auto-columns:minmax(0,1fr)}.sn-fit-choices button{flex-direction:column;justify-content:center;gap:6px;padding:10px 6px;text-align:center;font-size:13px}.sn-fit-pair{grid-template-columns:minmax(0,1fr)}.sn-fit .sn-fit-next{width:100%}.sn-fit-heading svg{width:52px}.sn-fit-panel{padding:14px}}
@media(max-width:480px){.sn-fit-heading{gap:8px}.sn-fit-choices button{min-width:0}.sn-fit-choices button span{max-width:100%}}
@media(max-width:379px){.sn-fit-choices{grid-auto-flow:row;grid-template-columns:minmax(0,1fr)}.sn-fit-choices button{flex-direction:row;justify-content:flex-start;gap:10px;padding:9px 12px;text-align:start}}
@media(prefers-reduced-motion:reduce){.sn-fit,.sn-fit *,.sn-fit *::after,.sn-fit *::before{animation:none!important;transition:none!important}}
@media(prefers-reduced-motion:no-preference){
 .sn-fit-choices button{transition:background .18s,border-color .18s}
 .sn-fit[data-active] .sn-fit-panel:not([hidden]){animation:sn-fit-slide .28s ease-out}
 .sn-fit[data-active="a"] .sn-fit-trace{animation:sn-fit-pulse .85s linear 2}
 .sn-fit[data-active="b"] .sn-fit-trace{animation:sn-fit-back .85s linear 2}
 .sn-fit-choices button[aria-pressed=true] svg{animation:sn-fit-lift .38s ease-out}
 .gpu-experience:is([data-motion-paused],[data-motion-away]) .sn-fit *{animation:none!important;transition:none!important}
}
@keyframes sn-fit-lift{50%{transform:translateY(-3px) rotate(-8deg) scale(1.13)}}
@keyframes sn-fit-slide{from{opacity:.5;transform:translateY(6px)}to{opacity:1;transform:none}}
@keyframes sn-fit-back{from{stroke-dashoffset:38}}
@keyframes sn-fit-pulse{to{stroke-dashoffset:-38}}
</style>
<script>
(function () {
  'use strict';
  const root = document.getElementById('workload-picker');
  if (!root || root.hasAttribute('data-ready')) return;
  const choices = root.querySelector('.sn-fit-choices');
  const buttons = Array.from(choices.querySelectorAll('button'));
  const panels = buttons.map(button => document.getElementById(button.getAttribute('aria-controls')));
  if (!buttons.length || panels.some(panel => !panel)) return;
  function show(index) {
    buttons.forEach((button, i) => {
      button.setAttribute('aria-pressed', String(i === index));
      panels[i].hidden = i !== index;
    });
  }
  buttons.forEach((button, i) => {
    button.addEventListener('click', () => {
      if (!panels[i].hidden) return;
      root.dataset.active = root.dataset.active === 'a' ? 'b' : 'a';
      show(i);
    });
  });
  show(0);
  root.setAttribute('data-ready', '');
  choices.hidden = false;
  if (!root.querySelector('.sn-fit-pair')) return;
  function bindCards() {
    const form = document.getElementById('gpu-configure');
    if (!form) return;
    const plans = Array.from(form.querySelectorAll('input[type="radio"][name="plan"]'));
    const apps = Array.from(form.querySelectorAll('input[type="radio"][name="image"]'));
    const initial = buttons.findIndex(button => apps.some(app => app.checked && app.value === button.dataset.fitKey));
    if (initial >= 0 && !root.hasAttribute('data-active')) show(initial);
    panels.forEach((panel, i) => {
      const pair = panel.querySelector('.sn-fit-pair');
      const select = pair.querySelector('select');
      const app = apps.find(input => input.value === buttons[i].dataset.fitKey);
      if (!app || !select.options.length) return;
      const rate = pair.querySelector('output');
      function preview() {
        rate.textContent = select.selectedOptions[0].dataset.rateLabel;
      }
      preview();
      select.addEventListener('change', preview);
      pair.querySelector('button').addEventListener('click', () => {
        const card = plans.find(input => input.value === select.value);
        if (!card || card.disabled) return;
        const search = document.getElementById('gpu-search');
        if (search && search.value) {
          search.value = '';
          search.dispatchEvent(new Event('input', {bubbles:true}));
        }
        // The existing change handler owns eligibility, quotes and totals.
        card.click();
        if (card.checked && !app.disabled) app.click();
        card.focus({preventScroll:true});
        card.scrollIntoView({block:'center', behavior:'instant'});
      });
      pair.hidden = false;
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindCards, {once:true});
  else bindCards();
})();
</script>
@endif
