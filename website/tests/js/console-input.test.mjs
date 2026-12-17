// Run with node --test tests/js/console-input.test.mjs from website (Node 22+).
// Exercise the distributed noVNC gesture handler and both wire encodings, offline.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { attachConsoleInput } from '../../public/assets/js/console-input.js';

class Element extends EventTarget {
    style = { setProperty: (k, v) => { this.style[k] = v; } };
    classList = { toggle() {}, contains() { return false; } };
    hidden = true;
    width = 1280;
    height = 720;
    setAttribute() {}
    setSelectionRange() {}
    appendChild(o) { o.parentNode = this; }
    removeChild() {}
    focus() { document.activeElement = this; }
    blur() { if (document.activeElement === this) document.activeElement = null; }
    emit(type, props = {}) {
        return this.dispatchEvent(Object.assign(new Event(type, {cancelable: true}), props));
    }
}
const elements = new Map();
const el = id => elements.get(id);
globalThis.document = {
    createElement: () => new Element(), documentElement: {}, body: new Element(),
    getElementById: id => el(id.slice(4)),
};
globalThis.window = Object.assign(new EventTarget(), { innerHeight: 760, devicePixelRatio: 1 });
globalThis.MutationObserver = class { observe() {} disconnect() {} };
const {default: RFB} = await import('../../public/assets/js/novnc/core/rfb.js');
const {default: GestureHandler} = await import('../../public/assets/js/novnc/core/input/gesturehandler.js');

function fixture({touch=true, qemu=false}={}) {
    for (const id of ['screen','input','wrap','keyboard','keys','controls','paste-box','paste','paste-send','paste-cancel','cad','canvas']) {
        elements.set(id, new Element());
    }
    const canvas = el('canvas');
    el('screen').querySelector = () => canvas;
    const gestures = new GestureHandler();
    gestures.attach(canvas);
    globalThis.matchMedia = query => ({ matches: touch && query.includes('coarse') });
    const output = [];
    let frame = [];
    const sock = {
        sQpush8(v) { frame.push(v & 255); },
        sQpush16(v) { this.sQpush8(v >> 8); this.sQpush8(v); },
        sQpush32(v) { this.sQpush16(v >> 16); this.sQpush16(v); },
        flush() { output.push(Buffer.from(frame).toString('hex')); frame = []; },
    };
    const rfb = Object.assign(Object.create(RFB.prototype), {
        _sock: sock, _rfbConnectionState: 'connected', _viewOnly: false,
        _qemuExtKeyEventSupported: qemu, _canvas: canvas,
    });
    let pasted = '';
    const controls = attachConsoleInput(rfb, {
        needsShift: ch => /[A-Z_]/.test(ch),
        reviewPaste: text => { pasted = text; },
    });
    const click = key => {
        el('keys').closest = () => ({dataset: { key }});
        el('keys').emit('click');
    };
    const tap = () => {
        const changedTouches = [{ identifier: 1, clientX: 120, clientY: 70 }];
        canvas.emit('touchstart', {changedTouches});
        canvas.emit('touchend', {changedTouches});
    };
    return { controls, click, tap, output, pasted: () => pasted };
}

test('Return exactly once on mobile connect, never on a tap, rotation, or desktop connection', () => {
    const { controls, click, tap, output } = fixture();
    click('interrupt');
    assert.deepEqual(output, []);
    controls.connected();
    controls.connected();
    tap();
    assert.equal(document.activeElement, el('input'));
    window.dispatchEvent(new Event('resize'));
    el('keyboard').emit('click');
    assert.equal(document.activeElement, null);
    el('keyboard').emit('click');
    assert.equal(document.activeElement, el('input'));
    assert.deepEqual(output, ['040100000000ff0d','040000000000ff0d']);
    controls.disconnected();
    assert.equal(el('controls').disabled, true);
    assert.equal(document.activeElement, null);
    const desktop = fixture({touch:false});
    desktop.controls.connected();
    assert.deepEqual(desktop.output, []);
});
test('Ctrl+C is an actual modifier chord and releases both keys in both RFB protocols', () => {
    for (const qemu of [false,true]) {
        const {controls, click, output} = fixture({qemu});
        controls.connected();
        output.length = 0;
        click('interrupt');
        assert.deepEqual(output, qemu ? [
            'ff0000010000ffe30000001d','ff000001000000630000002e',
            'ff000000000000630000002e','ff0000000000ffe30000001d',
        ] : ['040100000000ffe3','0401000000000063','0400000000000063','040000000000ffe3']);
        output.length = 0;
        controls.setBusy(true);
        click('Enter');
        controls.disconnected();
        click('interrupt');
        assert.deepEqual(output, []);
    }
});
test('composing text, soft Backspace, soft Enter, arrow keys and explicit paste review', () => {
    const {controls, click, output, tap, pasted} = fixture();
    controls.connected();
    output.length = 0;
    tap();
    const input = el('input');
    for (const word of ['p','pi','pin','ping']) {
        input.value = ' ' + word;
        input.emit('input', {isComposing:true, inputType:'insertCompositionText'});
    }
    input.emit('compositionend');
    assert.equal(input.value, ' ');
    assert.equal(input.emit('beforeinput', {inputType:'deleteContentBackward'}), false);
    assert.equal(input.emit('beforeinput', {inputType:'insertLineBreak'}), false);
    click('ArrowUp');
    click('Tab');
    click('Escape');
    assert.equal(input.emit('paste', {clipboardData:{getData: () => 'echo test\n'}}), false);
    assert.equal(pasted(), 'echo test\n');
    assert.deepEqual(output.filter((_,i)=>i%2===0).map(v=>parseInt(v.slice(8),16)),
        [112,105,110,103,0xff08,0xff0d,0xff52,0xff09,0xff1b]);
});
