<script>
(() => {
    const side = document.getElementById('ad-side');
    const nav = side.querySelector('.ad-nav');
    const burger = document.getElementById('ad-burger');
    const scrim = document.getElementById('ad-scrim');
    const find = document.getElementById('sn-find');
    if (/Mac|iPhone|iPad/.test(navigator.platform)) side.querySelector('kbd').textContent = '⌘ K';
    const media = matchMedia('(max-width:820px)');
    const main = document.querySelector('.ad-main');
    const links = [...nav.querySelectorAll('a')];
    const groups = [];
    const key = 'sn.admin.groups.v1';
    let saved = {};
    try { saved = JSON.parse(sessionStorage.getItem(key)) || {}; } catch {}
    const normalize = s => s.toLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\s\u200c\u064b-\u065f]/g,'');
    const selected = nav.querySelector('a.on, a.active, a[aria-current]');
    links.forEach(a => {
        if (a.classList.contains('on') || a.classList.contains('active') ||
            (!selected && !a.search && a.pathname === location.pathname && a.origin === location.origin)) {
            a.setAttribute('aria-current','page');
            a.classList.add('on');
        }
    });
    for (const sep of nav.querySelectorAll('.ad-nav-sep')) {
        const name = sep.textContent.trim();
        const group = document.createElement('details');
        const title = document.createElement('summary');
        group.className = 'sn-branch';
        sep.before(group);
        group.append(title);
        let next = sep.nextElementSibling;
        while (next && next.matches('a')) {
            group.append(next);
            next = sep.nextElementSibling;
        }
        sep.remove();
        if (!group.querySelector('a')) { group.remove(); continue; }
        if (group.querySelectorAll('a').length === 1) {
            group.replaceWith(group.querySelector('a'));
            continue;
        }
        const icon = group.querySelector('.icon')?.cloneNode(true);
        if (icon) title.append(icon);
        title.append(document.createTextNode(name));
        const active = !!group.querySelector('a.on, a[aria-current]');
        const initial = active || (saved[name] ?? ['کسب‌وکار','پشتیبانی'].includes(name));
        group.open = initial;
        group.classList.toggle('sn-here', active);
        const info = {group,name,expanded:initial};
        groups.push(info);
        group.addEventListener('toggle', () => {
            if (find.value || group.open === info.expanded) return;
            info.expanded = group.open;
            saved[name] = group.open;
            try { sessionStorage.setItem(key,JSON.stringify(saved)); } catch {}
        });
    }
    const filter = () => {
        const q = normalize(find.value);
        links.forEach(a => {
            const heading = a.closest('details')?.querySelector('summary')?.textContent || '';
            a.hidden = !normalize(heading + ' ' + a.textContent + ' ' + a.pathname + a.search).includes(q);
        });
        groups.forEach(({group,expanded}) => {
            group.hidden = !group.querySelector('a:not([hidden])');
            group.open = q ? !group.hidden : expanded;
        });
        document.getElementById('sn-no-result').hidden = links.some(a => !a.hidden);
    };
    find.addEventListener('input', filter);
    const set = open => {
        open = open && media.matches;
        document.body.classList.toggle('nav-open', open);
        scrim.hidden = !open;
        burger.setAttribute('aria-expanded', String(open));
        side.inert = media.matches && !open;
        main.inert = open;
        if (open) {
            side.scrollTop = 0;
            side.querySelector('.sn-close').focus({preventScroll:true});
        } else {
            if (find.value) { find.value=''; filter(); }
            if (media.matches && side.contains(document.activeElement)) burger.focus();
        }
    };
    set(false);
    media.addEventListener('change', () => set(false));
    window.addEventListener('pageshow', () => set(false));
    burger.addEventListener('click', () => set(scrim.hidden));
    side.querySelector('.sn-close').addEventListener('click', () => {set(false); burger.focus();});
    scrim.addEventListener('click', () => { set(false); burger.focus(); });
    side.addEventListener('click', e => { if (e.target.closest('a') && media.matches) set(false); });
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (media.matches) set(true);
            find.focus(); find.select();
        } else if (e.key === 'Escape' && (side.contains(e.target) || !scrim.hidden)) {
            if (find.value) { e.preventDefault(); find.value=''; filter(); find.focus(); }
            else if (!scrim.hidden) {set(false); burger.focus();}
        } else if (e.key === 'Enter' && e.target === find && find.value) {
            nav.querySelector('a:not([hidden])')?.click();
        } else if (e.key === 'Tab' && !scrim.hidden) {
            const items = [...side.querySelectorAll('input,button,summary,a')].filter(a => a.getClientRects().length);
            if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items.at(-1).focus(); }
            else if (!e.shiftKey && document.activeElement === items.at(-1)) { e.preventDefault(); items[0].focus(); }
        }
    });
    // Retain original headers for sorting. Use the same localized labels in narrow cards.
    document.querySelectorAll('.em-dashboard .ad-table,.gc .gc-table-wrap table').forEach(table => {
        const headers = [...(table.tHead?.rows[0]?.cells || [])].map(cell => cell.textContent.trim());
        if (!headers.length) return;
        for (const body of table.tBodies) {
            for (const row of body.rows) {
                if (row.cells.length !== headers.length) continue;
                [...row.cells].forEach((cell, index) => cell.dataset.snLabel = headers[index]);
            }
        }
        table.classList.add('sn-mobile-rows');
    });
    const tabs = document.querySelector('.gc-tabs');
    if (tabs) {
        const select = document.createElement('select');
        select.setAttribute('aria-label','ابزارهای مرکز رشد');
        select.className = 'sn-mobile-tools';
        select.dataset.snSwitch = '';
        for (const a of tabs.querySelectorAll('a')) select.add(new Option(a.textContent.trim(),a.href,false,a.classList.contains('on')));
        tabs.before(select);
        tabs.classList.add('sn-replaced');
    }
    document.querySelectorAll('[data-sn-switch]').forEach(s => s.addEventListener('change', () => location.assign(s.value)));
})();
</script>
