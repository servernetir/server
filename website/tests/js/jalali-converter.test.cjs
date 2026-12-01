const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(path.resolve(__dirname, '../../resources/views/webtools/jalali-converter.blade.php'), 'utf8');
const weekdays = ['Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
const script = view.match(/<script>([\s\S]*?)<\/script>/)[1]
    .replace('@json($jcDays)', JSON.stringify(weekdays))
    .replace(/@json\(__\('([^']+)'\)\)/g, (_, key) => JSON.stringify(key));
assert.ok(!script.includes('@json('), 'Every Blade serialization must be covered by the fixture');

function mount() {
    const nodes = Object.fromEntries(['jy', 'jm', 'jd', 'gy', 'gm', 'gd', 'd-today', 'd-msg', 'd-out'].map(id => [id, {
        value: '', innerHTML: '', textContent: '', className: '',
        callbacks: {}, addEventListener(event, listener) { this.callbacks[event] = listener; },
        click() { this.onclick(); },
    }]));
    vm.runInNewContext(script, { document: { getElementById: id => nodes[id] }, Date });
    const ids = prefix => [prefix + 'y', prefix + 'm', prefix + 'd'];
    const set = (prefix, values) => {
        ids(prefix).forEach((id, i) => { nodes[id].value = String(values[i]); });
        nodes[prefix + 'd'].callbacks.input();
    };
    const read = prefix => ids(prefix).map(id => String(nodes[id].value));
    const error = () => nodes['d-msg'].textContent;
    const output = () => nodes['d-out'].innerHTML;
    return { set, read, error, output, nodes };
}

const reference = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
    year: 'numeric', month: 'numeric', day: 'numeric', weekday: 'short', timeZone: 'UTC',
});

function expected(gy, gm, gd) {
    const parts = Object.fromEntries(reference.formatToParts(new Date(Date.UTC(gy, gm - 1, gd, 12)))
        .map(part => [part.type, part.value]));
    return { jalali: [parts.year, parts.month, parts.day], weekday: parts.weekday };
}

test('real civil dates, leap boundaries and weekday agree in both directions', () => {
    const ui = mount();
    const cases = [
        [1900, 3, 1], [2000, 2, 29], [2024, 3, 20], [2024, 12, 31],
        [2025, 1, 1], [2025, 2, 28], [2025, 3, 20], [2025, 3, 21],
        [2026, 3, 20], [2026, 3, 21], [2026, 12, 1],
    ];
    for (const date of cases) {
        const wanted = expected(...date);
        ui.set('g', date);
        assert.deepEqual(ui.read('j'), wanted.jalali, date.join('-'));
        assert.equal(ui.error(), '');
        assert.ok(ui.output().includes('>' + wanted.weekday + '</b>'), date.join('-'));
        ui.set('j', wanted.jalali);
        assert.deepEqual(ui.read('g'), date.map(String), date.join('-'));
        assert.equal(ui.error(), '');
    }
});

test('invalid days, fractions and unsupported years are rejected and do not leave a stale conversion', () => {
    const ui = mount();
    const cases = [
        ['g', [2025, 2, 29]], ['g', [1900, 2, 29]], ['g', [2024, 4, 31]],
        ['g', [2024, 1, 1.5]], ['g', [622, 1, 1]], ['g', [2322, 12, 31]],
        ['j', [1404, 12, 30]], ['j', [1403, 7, 31]], ['j', [1403, 1.5, 1]],
        ['j', [1701, 1, 1]], ['j', [0, 1, 1]],
    ];
    for (const [prefix, date] of cases) {
        ui.set('g', [2024, 3, 20]);
        ui.set(prefix, date);
        assert.equal(ui.error(), 'ui.wt_date_err', prefix + ' ' + date.join('-'));
        assert.equal(ui.output(), '');
        assert.deepEqual(ui.read(prefix === 'g' ? 'j' : 'g'), ['', '', '']);
    }
});

test('both boundary years round-trip and partial input clears the old output', () => {
    const ui = mount();
    for (const date of [[1, 1, 1], [1700, 12, 29]]) {
        ui.set('j', date);
        assert.equal(ui.error(), '');
        const g = ui.read('g');
        ui.set('g', g);
        assert.deepEqual(ui.read('j'), date.map(String));
    }
    ui.set('g', [2024, 3, 20]);
    ui.set('g', [2024, '', 20]);
    assert.equal(ui.output(), '');
    assert.equal(ui.error(), '');
    assert.deepEqual(ui.read('j'), ['', '', '']);
    ui.nodes['d-today'].click();
    assert.ok(ui.output());
});

test('calendar model round-trips the beginning and end of all 1700 supported Jalali years', () => {
    const ui = mount();
    for (let year = 1; year <= 1700; year++) {
        for (const [month, day] of [[1, 1], [6, 31], [7, 1], [12, 29]]) {
            const j = [year, month, day];
            ui.set('j', j);
            assert.equal(ui.error(), '', j.join('-'));
            const g = ui.read('g');
            ui.set('g', g);
            assert.deepEqual(ui.read('j'), j.map(String), j.join('-'));
        }
    }
});

test('a range of modern Gregorian month boundaries agrees with the independent Intl calendar', () => {
    const ui = mount();
    for (let year = 2000; year <= 2030; year++) {
        for (let month = 1; month <= 12; month++) {
            const lastDay = new Date(Date.UTC(year, month, 0)).getUTCDate();
            for (const day of [1, lastDay]) {
                ui.set('g', [year, month, day]);
                const wanted = expected(year, month, day);
                assert.deepEqual(ui.read('j'), wanted.jalali, [year, month, day].join('-'));
                assert.ok(ui.output().includes('>' + wanted.weekday + '</b>'));
            }
        }
    }
});
