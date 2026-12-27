(() => {
  'use strict';
  const root = document.querySelector('[data-license-directory]');
  if (!root) return;
  const one = selector => root.querySelector(selector);
  const ip = one('[name="server_ipv4"]');
  const validate = () => {
    const value = ip.value.trim();
    const [a,b,c] = value.split('.').map(Number);
    const valid = value.split('.').length === 4 && value.split('.').every(x => /^(0|[1-9]\d{0,2})$/.test(x) && Number(x)<256)
      && a>0 && a<224 && a!==10 && a!==127 && !(a===100 && b>=64 && b<=127)
      && !(a===169 && b===254) && !(a===172 && b>=16 && b<=31)
      && !(a===192 && (b===168 || (b===0 && (c===0 || c===2))))
      && !(a===198 && (b===18 || b===19 || (b===51 && c===100))) && !(a===203 && b===0 && c===113);
    ip.setCustomValidity(!value || valid ? '' : ip.dataset.error);
  };
  ip.addEventListener('input',validate);
  ip.addEventListener('change',validate);
  const checkout = one('form[data-prices]');
  let refreshPrice = () => {};
  if (checkout) {
    const prices = JSON.parse(checkout.dataset.prices);
    const start = checkout.action;
    refreshPrice = () => {
      const fields = new FormData(checkout);
      const amount = prices[fields.get('license')]?.[fields.get('term')];
      one('[data-total]').textContent = amount || checkout.dataset.unavailable;
      one('[data-next-text]').textContent = amount ? checkout.dataset.next : checkout.dataset.unavailable;
      ip.required = !!amount;
      checkout.action = amount ? start : checkout.dataset.quote;
    };
    checkout.addEventListener('change', refreshPrice);
    window.addEventListener('pageshow', refreshPrice);
    refreshPrice();
  }
  const search = one('.lc-search input');
  if (!search) return;
  const list = [...root.querySelectorAll('[data-sku]')];
  const filters = [...root.querySelectorAll('[data-filter]')];
  const normalize = s => s.toLowerCase().replace(/[\s‌\-_.]/g,'').replace(/ي/g,'ی').replace(/ك/g,'ک');
  const jump = one('.lc-jump');
  let group = 'all';
  const selected = () => one('[name=license]:checked').closest('[data-sku]');
  function refresh(animate) {
    const card = selected();
    const label = card.querySelector('bdi').textContent;
    one('[data-picked]').textContent = label;
    one('[data-guide]').href = card.querySelector('a').href;
    one('[data-summary]').textContent = card.dataset.info;
    jump.querySelector('bdi').textContent = label;
    jump.hidden = card.hidden;
    if (animate) {
      const area=one('.lc-choice');
      area.classList.remove('is-changed');
      requestAnimationFrame(() => area.classList.add('is-changed'));
    }
  }
  function apply() {
    const q=normalize(search.value);
    const visible = list.filter(card => {
      const match = (group==='all'||group===card.dataset.group)
        && normalize(card.dataset.sku+' '+card.querySelector('bdi').textContent).includes(q);
      card.hidden=!match;
      return match;
    });
    for (const section of root.querySelectorAll('.lc-set')) {
      const count = visible.filter(x=>section.contains(x)).length;
      section.hidden = !count;
      section.querySelector('h3 span').textContent=count;
    }
    one('output').textContent=visible.length;
    one('.lc-empty').hidden=visible.length!==0;
    one('.lc-tray').hidden=one('.lc-detail').hidden=visible.length===0;
    one('[type=submit]').disabled=visible.length===0;
    filters.forEach(btn=>btn.setAttribute('aria-pressed',String(btn.dataset.filter===group)));
    if (selected().hidden && visible.length) visible[0].querySelector('input').checked=true;
    refresh(false);
    refreshPrice();
  }
  filters.forEach(btn=>btn.addEventListener('click',()=>{group=btn.dataset.filter;apply()}));
  one('.lc-empty button').addEventListener('click',()=>{search.value='';group='all';apply();search.focus()});
  one('#pricing').addEventListener('change',event=>{
    if(event.target.matches('input[type=radio]')) refresh(true);
  });
  search.addEventListener('input',apply);
  search.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault()});
  one('.lc-search').hidden=one('.lc-filters').hidden=false;
  window.addEventListener('pageshow',apply);
  apply();
})();
