// Mobile IMEs edit an input buffer. noVNC only listens to physical keys on its canvas.
const keysyms = {
    Enter: 0xff0d, Backspace: 0xff08, Delete: 0xffff, Escape: 0xff1b, Tab: 0xff09,
    ArrowLeft: 0xff51, ArrowUp: 0xff52, ArrowRight: 0xff53, ArrowDown: 0xff54,
};

export function attachConsoleInput(rfb, { needsShift, reviewPaste }) {
    const byId = id => document.getElementById('vnc-' + id);
    const wrap = byId('wrap');
    const screen = byId('screen');
    const input = byId('input');
    const toggle = byId('keyboard');
    const keys = byId('keys');
    const fieldset = byId('controls');
    const viewport = window.visualViewport;
    const touch = matchMedia('(pointer: coarse)').matches ||
        (navigator.maxTouchPoints > 0 && matchMedia('(max-width: 1024px)').matches);
    let online = false;
    let busy = false;
    let observer;
    let sentReturn = false;
    const available = () => online && !busy && byId('paste-box').hidden;

    function syncControls() {
        fieldset.disabled = !available();
        byId('cad').disabled = !available();
        byId('paste').disabled = !online || busy;
        byId('paste-send').disabled = !online || busy;
        byId('paste-cancel').disabled = busy;
    }

    function key(name) {
        if (!available()) return;
        if (name === 'interrupt') {
            rfb.sendKey(0xffe3, 'ControlLeft', true);
            try {
                rfb.sendKey(0x63, 'KeyC');
            } finally {
                rfb.sendKey(0xffe3, 'ControlLeft', false);
            }
        } else if (Object.hasOwn(keysyms, name)) {
            rfb.sendKey(keysyms[name], name);
        }
    }

    function typeChar(ch) {
        if (ch === '\n' || ch === '\r') return key('Enter');
        if (ch === '\t') return key('Tab');
        const cp = ch.codePointAt(0);
        const shift = needsShift(ch);
        if (shift) rfb.sendKey(0xffe1, 'ShiftLeft', true);
        try {
            rfb.sendKey(cp < 0x100 ? cp : 0x01000000 + cp, null);
        } finally {
            if (shift) rfb.sendKey(0xffe1, 'ShiftLeft', false);
        }
    }

    // Keep a disposable prefix so Backspace works even when the IME has no history.
    // IMEs may replace a composing word several times before committing it.
    const prefix = ' ';
    let previous = [];
    function reset() {
        previous = [];
        input.value = prefix;
        input.setSelectionRange(1, 1);
    }

    input.addEventListener('keydown', e => {
        if (!available() || e.isComposing || e.keyCode === 229 || !e.key) return;
        if (e.ctrlKey && e.key.toLowerCase() === 'c') {
            e.preventDefault();
            key('interrupt');
        } else if (Object.hasOwn(keysyms, e.key)) {
            e.preventDefault();
            key(e.key);
        }
    });
    input.addEventListener('beforeinput', e => {
        if (!available() || e.isComposing || !e.cancelable) return;
        if (e.inputType === 'insertParagraph' || e.inputType === 'insertLineBreak') {
            e.preventDefault();
            key('Enter');
        } else if (e.inputType === 'deleteContentBackward' && !previous.length) {
            e.preventDefault();
            key('Backspace');
        }
    });
    input.addEventListener('input', e => {
        if (!available() || document.activeElement !== input) return reset();
        const raw = input.value;
        const next = Array.from(raw.startsWith(prefix) ? raw.slice(1) : raw);
        if (!raw && !previous.length && e.inputType === 'deleteContentBackward') key('Backspace');
        let common = 0;
        while (common < previous.length && previous[common] === next[common]) common++;
        for (let i = common; i < previous.length; ++i) key('Backspace');
        for (const ch of next.slice(common)) typeChar(ch);
        if (e.isComposing) previous = next;
        else reset();
    });
    input.addEventListener('compositionend', reset);
    input.addEventListener('paste', e => {
        e.preventDefault();
        if (available()) reviewPaste(e.clipboardData?.getData('text/plain') || '');
    });

    // Keep the floating help button reachable whenever it does not cover the console.
    const chat = document.getElementById('chat-fab');
    function avoidOverlap() {
        if (!chat) return;
        const a = chat.getBoundingClientRect();
        const b = wrap.getBoundingClientRect();
        const covered = a.top < b.bottom && a.bottom > b.top && a.left < b.right && a.right > b.left;
        chat.classList.toggle('vnc-overlap', covered);
    }
    if (chat) window.addEventListener('scroll', avoidOverlap, {passive: true});

    function fit() {
        const height = Math.round(viewport?.height || window.innerHeight);
        wrap.style.setProperty('--vnc-height', height + 'px');
        wrap.style.setProperty('--vnc-top', Math.round(viewport?.offsetTop || 0) + 'px');
        wrap.classList.toggle('vnc-short', height < 320);
        avoidOverlap();
    }
    viewport?.addEventListener('resize', fit);
    viewport?.addEventListener('scroll', fit);
    window.addEventListener('resize', fit);
    fit();

    function keyboard(show) {
        const enabled = show && available();
        rfb.focusOnClick = !enabled;
        wrap.classList.toggle('vnc-typing', enabled);
        toggle.setAttribute('aria-pressed', String(enabled));
        if (enabled) {
            fit();
            if (document.activeElement !== input) reset();
            // Safari and Chrome require focus inside the original tap, before any await.
            input.focus({ preventScroll: true });
            if (document.activeElement !== input) keyboard(false);
        } else {
            input.blur();
            reset();
            avoidOverlap();
        }
    }
    input.addEventListener('blur', () => {
        if (wrap.classList.contains('vnc-typing')) keyboard(false);
    });
    keys.addEventListener('mousedown', e => {
        if (document.activeElement === input) e.preventDefault();
    });
    toggle.addEventListener('click', () => keyboard(document.activeElement !== input));
    keys.addEventListener('click', e => {
        const button = e.target.closest('[data-key]');
        if (!button || !available()) return;
        key(button.dataset.key);
        if (document.activeElement !== input && !touch) rfb.focus({ preventScroll: true });
    });

    // noVNC recognises taps itself and cancels native click. Listen to the one-finger
    // gesture on the canvas, without turning a pan, pinch or long press into a key.
    function connected() {
        if (online) return;
        online = true;
        syncControls();
        if (touch && !sentReturn) {
            sentReturn = true;
            key('Enter');
        }
        const canvas = screen.querySelector('canvas');
        if (!canvas) return;
        const fitRatio = () => {
            if (canvas.width && canvas.height) {
                screen.style.setProperty('--vnc-aspect', canvas.width + ' / ' + canvas.height);
            }
        };
        fitRatio();
        avoidOverlap();
        observer = new MutationObserver(() => { fitRatio(); avoidOverlap(); });
        observer.observe(canvas, { attributes: true, attributeFilter: ['width', 'height'] });
        canvas.addEventListener('gesturestart', e => {
            if (e.detail?.type === 'onetap' && available()) keyboard(true);
        });
    }

    function disconnected() {
        online = false;
        busy = false;
        keyboard(false);
        observer?.disconnect();
        syncControls();
    }

    return {
        connected, disconnected,
        setBusy(value) { busy = value; syncControls(); },
        closeKeyboard() { keyboard(false); },
        available, syncControls,
    };
}
