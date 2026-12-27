(() => {
    'use strict';
    const normalize = value => value.toLowerCase().replace(/[۰-۹٠-٩]/g, n => n.charCodeAt(0) & 15).trim();
    for (const root of document.querySelectorAll('.lp-root')) {
        for (const copy of root.querySelectorAll('[data-lp-copy]')) {
            const ip = copy.parentElement.querySelector('bdi');
            const note = copy.nextElementSibling;
            let reset;
            copy.hidden = false;
            copy.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(ip.textContent);
                    note.textContent = copy.dataset.ok;
                } catch {
                    const range = document.createRange();
                    range.selectNodeContents(ip);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                    note.textContent = copy.dataset.manual;
                }
                clearTimeout(reset);
                reset = setTimeout(() => { note.textContent = ''; }, 2800);
            });
        }
        const tools = root.querySelector('[data-lp-tools]');
        if (!tools) continue;
        const buttons = tools.querySelectorAll('[data-filter]');
        const input = tools.querySelector('input');
        const cards = [...root.querySelectorAll('[data-license-card]')];
        const none = root.querySelector('[data-lp-none]');
        let selected = 'all';
        function update() {
            const query = normalize(input.value);
            let shown = 0;
            for (const card of cards) {
                card.hidden = (selected !== 'all' && selected !== card.dataset.group)
                    || !normalize(card.dataset.search).includes(query);
                if (!card.hidden) shown++;
            }
            none.hidden = shown !== 0;
            for (const button of buttons) {
                button.setAttribute('aria-pressed', String(selected === button.dataset.filter));
            }
        }
        function clear() {
            selected = 'all';
            input.value = '';
            update();
        }
        input.addEventListener('input', update);
        for (const button of buttons) button.addEventListener('click', () => {
            selected = button.dataset.filter;
            update();
        });
        none.querySelector('button').addEventListener('click', () => { clear(); input.focus(); });
        window.addEventListener('hashchange', () => {
            const target = cards.find(card => '#' + card.id === location.hash);
            if (target) {
                clear();
                target.scrollIntoView({block: 'center'});
            }
        });
        tools.hidden = false;
        update();
    }
})();
