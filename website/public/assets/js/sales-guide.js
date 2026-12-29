/* Progressive controls. Original forms, stock, prices and URLs stay on the original nodes. */
(() => {
    'use strict';
    const root = document.getElementById('main');
    const guide = document.getElementById('sg-guide');
    if (!guide || !root || !root.contains(guide) || guide.dataset.enhanced) return;
    const ui = guide.dataset;
    const rtl = document.documentElement.dir === 'rtl';
    const format = new Intl.NumberFormat(document.documentElement.lang);
    const make = (tag, cls, label) => {
        const el = document.createElement(tag);
        el.className = cls;
        if (label) el.textContent = label;
        if (tag === 'button') el.type = 'button';
        return el;
    };
    const one = selector => root.querySelector(selector);
    const choices = guide.querySelector('.sg-choices');
    const buttons = [...choices.querySelectorAll('button')];
    const panels = [...guide.querySelectorAll('.sg-result')];
    const select = index => {
        for (const [i, button] of buttons.entries()) {
            button.setAttribute('aria-pressed', String(index === i));
            panels[i].hidden = index !== i;
        }
    };
    for (const [i, button] of buttons.entries()) {
        button.addEventListener('click', () => select(i));
        button.addEventListener('keydown', e => {
            const step = {ArrowUp:-1, ArrowDown:1, ArrowLeft:rtl ? 1 : -1, ArrowRight:rtl ? -1 : 1}[e.key];
            if (!step) return;
            e.preventDefault();
            const j = (i + step + buttons.length) % buttons.length;
            select(j);
            buttons[j].focus({preventScroll: true});
        });
    }
    const groupTarget = one('#storage-offers,#community-plans,#pricing,#gpu-configure,#configure,#builder,#packages,#plans,#sb-start,#dm-form,#locations,#sx-results,#ai-platform,#request,#steps,.dt-form');
    for (const a of guide.querySelectorAll('a[href^="#"]')) {
        const id = a.getAttribute('href').slice(1);
        if (id !== 'main' && document.getElementById(id)) continue;
        if (groupTarget?.id) {
            a.href = '#' + groupTarget.id;
            a.querySelector('span').textContent = ui.jump;
        } else {
            a.href = '#main';
            a.querySelector('span').textContent = ui.top;
        }
    }
    const selected = panels.findIndex(panel => panel.querySelector('a[href^="#"]'));
    select(Math.max(0,selected));
    guide.dataset.enhanced = 'true';
    choices.hidden = false;
    const laneSelector = '.plans:not(.hs-scroll),.sn-storage-grid,.community-plan-grid,.sol-plans,.trv-plans,.n8n-packages';
    const lanes = [...root.querySelectorAll(laneSelector)];
    const contactOnly = lanes.some(lane => lane.matches('.plans,.trv-plans') &&
        lane.querySelector('a[href^="tel:"]') && !lane.querySelector('a[href]:not([href^="tel:"]),form'))
        || !!one('[data-ordering="closed"]');
    if (contactOnly) {
        const intro = guide.querySelector('.sg-intro');
        intro.querySelector('.sg-kicker').lastChild.textContent = ui.others;
        intro.append(make('p','sg-notice',ui.quote));
        // These plans have no automatic order action. Do not promise instant setup.
        const strip = one('#pricing .inc-strip');
        if (strip) strip.hidden = true;
        const alternative = panels.findIndex(p => p.querySelector('a:not([href^="#"])'));
        if (alternative >= 0) select(alternative);
    }

    // Keep the first decision (search, configure or choose an offer) above the guide.
    let anchor = groupTarget;
    if (anchor && !anchor.matches('section,#storage-offers')) anchor = anchor.closest('section') || anchor;
    if (!anchor) anchor = one(':scope > section:first-of-type');
    if (anchor) {
        while (anchor.parentElement !== root && anchor.parentElement) anchor = anchor.parentElement;
        if (anchor.parentElement === root && !anchor.contains(guide)) {
            if (anchor.matches('section') && anchor.id === 'pricing' && contactOnly) anchor.before(guide);
            else anchor.after(guide);
        }
    }
    const linkRow = one('.hero-sub-inner .hero-actions,.hero-sub-inner .btn-row,.gpu-hero-links,.sn-storage-nav,.n8n-hero-actions');
    if (linkRow && !linkRow.closest('form') && !linkRow.querySelector('a[href="#sg-guide"]')) {
        const help = make('a','sg-shortcut',guide.querySelector('.sg-kicker').textContent.trim());
        help.href = '#sg-guide';
        linkRow.append(help);
    }

    function estimator(lane, cards) {
        const tpl = document.getElementById('sg-size-template');
        if (!tpl || !lane.dataset.capacityUnit) return;
        const bar = tpl.content.firstElementChild.cloneNode(true);
        const input = bar.querySelector('input');
        const error = bar.querySelector('[role="alert"]');
        const unit = lane.dataset.capacityUnit;
        bar.querySelector('bdi').textContent = unit;
        input.setAttribute('aria-label',bar.querySelector('label').textContent+' ('+unit+')');
        const rows = cards.map(card => {
            const el = make('output','sg-fit');
            el.setAttribute('for',input.id);
            el.hidden = true;
            card.querySelector('dl').after(el);
            return [Number(card.dataset.storageCapacity), el];
        });
        function calculate() {
            const raw = input.value.trim().replace(/[۰-۹٠-٩]/g,d=>String(d.charCodeAt(0)&15)).replace(/[٫,]/g,'.');
            const size = Number(raw);
            const valid = /^\d{1,10}(\.\d{1,6})?$/.test(raw) && size > 0;
            error.hidden = valid || !raw;
            input.setAttribute('aria-invalid',String(!error.hidden));
            for (const [capacity,el] of rows) {
                el.hidden = !valid || !(capacity > 0);
                if (el.hidden) { el.textContent = ''; continue; }
                const count = Math.floor((capacity * .8 / size) + 1e-10);
                el.classList.toggle('sg-small', count < 1);
                el.textContent = count > 0 ? bar.dataset.fits.replace(':n',format.format(count)) : bar.dataset.small;
            }
        }
        lane.before(bar);
        input.addEventListener('input',calculate);
        calculate();
    }
    function enhance(lane,index) {
        const linked = lane.matches('.n8n-packages');
        const cards = [...lane.children].filter(c => c.matches('article,.plan,.sol-plan,.sn-storage-card,.n8n-package,.community-plan'));
        if (!cards.length || cards.length !== lane.children.length) return;
        if (lane.id === 'storage-offers') estimator(lane,cards);
        if (cards.length < 2) return;
        const tools = make('div','sg-tools');
        const previous = make('button','sg-prev',rtl ? '→' : '←');
        const next = make('button','sg-next',rtl ? '←' : '→');
        lane.id ||= 'sg-lane-' + index;
        lane.tabIndex = 0;
        lane.classList.add('sg-lane');
        lane.setAttribute('role','region');
        lane.setAttribute('aria-label',ui.compare);
        for (const [el, label, step] of [[previous,ui.prev,-1],[next,ui.next,1]]) {
            el.setAttribute('aria-label',label);
            el.title = label;
            el.setAttribute('aria-controls',lane.id);
            el.addEventListener('click',()=>{
                const card = cards.find(c => c.getClientRects().length);
                if (!card) return;
                const delta = card.offsetWidth + (parseFloat(getComputedStyle(lane).columnGap)||0);
                lane.scrollBy({left:step*delta*(rtl?-1:1)});
            });
        }
        const status = make('span','sg-count');
        status.setAttribute('role','status');
        const only = make('button','sg-only',ui.only);
        only.setAttribute('aria-controls',lane.id);
        const selected = new Set();
        let filtered = false;
        const update = () => {
            const max = lane.scrollWidth - lane.clientWidth;
            previous.disabled = Math.abs(lane.scrollLeft) < 2;
            next.disabled = Math.abs(lane.scrollLeft) >= max-2;
            previous.hidden = next.hidden = max <= 2;
        };
        const draw = () => {
            if (selected.size < 2) filtered = false;
            const size = filtered ? selected.size : cards.length;
            lane.style.setProperty('--sg-size',Math.min(size,linked?3:4));
            for (const card of cards) {
                card.classList.toggle('sg-excluded', filtered && !selected.has(card));
                card.classList.toggle('sg-selected',selected.has(card));
            }
            only.disabled = selected.size < 2;
            only.textContent = filtered ? ui.reset : ui.only;
            only.setAttribute('aria-pressed',String(filtered));
            status.textContent = ui.selected.replace(':n',format.format(selected.size));
            update();
        };
        const canCompare = !linked && cards.every(c=>!c.matches('a,button,label') && !c.closest('form'));
        if (canCompare) {
            for (const [i,card] of cards.entries()) {
                const b = make('button','sg-select',ui.compare);
                const name = card.querySelector('h2,h3,h4,strong')?.textContent.trim() || format.format(i+1);
                b.setAttribute('aria-label',ui.pick+' · '+name);
                b.setAttribute('aria-pressed','false');
                b.addEventListener('click',()=>{
                    if (selected.has(card)) { selected.delete(card); filtered = false; }
                    else selected.add(card);
                    b.setAttribute('aria-pressed',String(selected.has(card)));
                    draw();
                    card.scrollIntoView({block:'nearest',inline:'nearest'});
                });
                card.append(b);
            }
            only.addEventListener('click',()=>{
                filtered = !filtered;
                lane.scrollLeft = 0;
                draw();
            });
            tools.append(status,only);
        }
        tools.append(previous,next);
        lane.before(tools);
        draw();
        if (linked) {
            const chosen = lane.querySelector('.is-selected');
            if (chosen) {
                const item = chosen.getBoundingClientRect(), deck = lane.getBoundingClientRect();
                lane.scrollLeft += rtl ? item.right-deck.right : item.left-deck.left;
            }
        }
        lane.addEventListener('scroll',update,{passive:true});
        if ('ResizeObserver' in window) new ResizeObserver(update).observe(lane);
        else window.addEventListener('resize',update,{passive:true});
        requestAnimationFrame(update);
    }
    lanes.forEach(enhance);
})();
