@php
  $advice = in_array($slug, ['python','linux','windows','wordpress','woocommerce','backup','email'],true) ? $slug : 'reseller';
@endphp
<section class="hs-runbook">
  <div><h2>{{ __('hosting-store.studio') }}</h2><p>{{ __('hosting-store.'.$advice) }}</p></div>
  <div>
    <h2>{{ __('hosting-store.launch') }}</h2>
    @if(!empty($orderable))
    <ol>
      <li>{{ __($slug === 'backup' ? 'hosting-store.storage_setup' : 'hosting-store.setup') }}</li>
      <li>{{ __('hosting-store.confirm') }}</li>
      <li>{{ __('hosting-store.delivery') }}</li>
    </ol>
    @else
    <p>{{ ($iranPurchaseRestricted ?? false) ? __('iran-sales.required') : __('hosting-store.unavailable') }}</p>
    @endif
  </div>
</section>
<script>
(() => {
  const section = document.querySelector('.hs-shop #pricing');
  const rail = section?.querySelector('#plans.hs-scroll');
  if (!rail) return;
  const buttons = section.querySelectorAll('[data-bill]');
  const cards = Array.from(rail.querySelectorAll('article.plan'));
  const nav = section.querySelector('.hs-plans-nav');
  const rtl = document.documentElement.dir === 'rtl';
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const sign = rtl ? -1 : 1;
  const width = () => (cards[0]?.offsetWidth || 0) + (parseFloat(getComputedStyle(rail).columnGap)||0);
  function update() {
    const max = rail.scrollWidth - rail.clientWidth;
    const distance = Math.abs(rail.scrollLeft);
    nav.hidden = max <= 1;
    nav.querySelector('[data-step="-1"]').disabled = distance < 2;
    nav.querySelector('[data-step="1"]').disabled = distance >= max-2;
  }
  function move(step) {
    rail.scrollBy({left: step * sign * width(), behavior: reduce.matches ? 'instant' : 'smooth'});
  }
  nav.addEventListener('click', e => {
    const control=e.target.closest('[data-step]');
    if(control) move(Number(control.dataset.step));
  });
  rail.addEventListener('keydown', e => {
    if (e.target !== rail || !['ArrowRight','ArrowLeft'].includes(e.key)) return;
    e.preventDefault(); move((e.key === 'ArrowRight' ? 1 : -1)*sign);
  });
  rail.addEventListener('scroll', update, {passive:true});
  window.addEventListener('resize',update,{passive:true});
  if ('ResizeObserver' in window) new ResizeObserver(update).observe(rail);
  update();
  const choose = term => {
    buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.bill===term)));
    for(const a of rail.querySelectorAll('a[data-hosting-order]')){
      const link = new URL(a.href);
      if (term === 'yearly') link.searchParams.set('term','yearly');
      else link.searchParams.delete('term');
      a.href=link.href;
    }
  };
  for(const b of buttons) b.addEventListener('click',()=>choose(b.dataset.bill));
  choose(section.querySelector('[data-bill].active')?.dataset.bill || 'monthly');
})();
</script>
