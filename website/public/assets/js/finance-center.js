/* Data entered here stays in the browser. No POST, storage or analytics. */
(function () {
    'use strict';
    const ascii = s => s.replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15));
    const max = 1000000000000000n;

    function quote(code, value, price) {
        const exp = code === 'USDT' ? 6 : 2;
        const amount = ascii(value.trim()).replace('٫', '.');
        const rate = ascii(price.trim());
        if (!['EUR','USD','TRY','GBP','USDT'].includes(code) || !/^\d{1,16}(\.\d{1,6})?$/.test(amount)
            || !/^\d{1,16}$/.test(rate)) return null;
        const [units, fraction = ''] = amount.split('.');
        if (fraction.length > exp || BigInt(rate) <= 0n) return null;
        const minor = BigInt(units + fraction.padEnd(exp, '0'));
        const divisor = 10n ** BigInt(exp);
        if (!minor || minor > max) return null;
        // Round exactly once to the whole toman required by the existing journal.
        const raw = minor * BigInt(rate);
        const toman = (raw + divisor * 5n) / (divisor * 10n);
        if (!toman || toman > max) return null;
        return {amount, rate, toman, exact: raw % (divisor * 10n) === 0n};
    }

    function index(rows, name) {
        const map = new Map();
        for (const row of rows) {
            const key = String(row[name] || '').trim();
            if (key) map.set(key, map.has(key) ? null : row);
        }
        return map;
    }

    // Strict four-column Excel paste or plain CSV. Reject ambiguous numbers,
    // duplicate references, incomplete batches and previously allocated credits.
    function compare(mode, text, records, credits = []) {
        const settlement = mode === 'zarinpal';
        const header = settlement ? 'ref_id,bank_reference,gross_irr,fee_irr' : 'invoice,tax_id,gross_irr,tax_irr';
        const lines = text.trim().split(/\r?\n/);
        if (lines.length > 10001 || text.length > 1000000) throw Error('size');
        if (lines[0].replace(/\t/g, ',') === header) lines.shift();
        if (!lines.length) throw Error('empty');
        const rows = lines.map((line, i) => {
            const fields = line.split(line.includes('\t') ? '\t' : ',').map(x => ascii(x.trim()));
            const [key, ref, gross, tax] = fields;
            if (fields.length !== 4 || ![key, ref].every(x => /^[A-Za-z0-9._:/-]{1,150}$/.test(x))
                || ![gross, tax].every(x => /^\d{1,18}$/.test(x)) || !BigInt(gross) || BigInt(tax) >= BigInt(gross)) {
                throw Error('row ' + (i + 1));
            }
            return {key, ref, gross:BigInt(gross), tax:BigInt(tax)};
        });
        const source = index(records, settlement ? 'ref_id' : 'invoice');
        const unique = index(rows, 'key');
        const external = index(rows, 'ref');
        const bank = index(credits, 'bank_reference');
        const batches = new Map();
        for (const row of rows) {
            const item = source.get(row.key);
            row.ok = Boolean(item && unique.get(row.key) && item.gross_irr != null && row.gross === BigInt(item.gross_irr));
            if (!settlement) {
                row.ok = Boolean(row.ok && external.get(row.ref) && item.tax_irr != null && row.tax === BigInt(item.tax_irr)
                    && item.status === 'paid');
                continue;
            }
            const batch = batches.get(row.ref) || {sum:0n, ok:true};
            const b = bank.get(row.ref);
            batch.ok = Boolean(batch.ok && row.ok && item.status === 'unmatched'
                && item.fee_irr != null && row.tax === BigInt(item.fee_irr)
                && b && b.used === '0' && b.date >= item.paid_tehran.slice(0,10));
            batch.sum += row.gross - row.tax;
            batches.set(row.ref, batch);
        }
        const same = [], review = [], missing = [];
        for (const row of rows) {
            const item = source.get(row.key);
            if (settlement) {
                const b = bank.get(row.ref), batch = batches.get(row.ref);
                row.ok = batch.ok && batch.sum === BigInt(b.credit_irr);
            }
            if (!row.ok) review.push(row.key);
            else same.push(settlement ? '#' + item.payment_id + ' → #' + bank.get(row.ref).bank_id + ' · ' + (row.gross-row.tax) + ' IRR + ' + row.tax + ' IRR' : row.key);
        }
        for (const item of records) {
            const key = settlement ? item.ref_id : item.invoice;
            if (!unique.has(key) && (!settlement || item.status !== 'matched')) missing.push(key || '#' + item.payment_id);
        }
        return {same, review, missing};
    }

    if (typeof module !== 'undefined' && module.exports) module.exports = {quote, compare};
    if (typeof document === 'undefined') return;

    async function read(url) {
        const target = new URL(url, location.href);
        if (target.origin !== location.origin) throw Error('origin');
        const response = await fetch(target, {cache:'no-store', credentials:'same-origin', redirect:'error', headers:{Accept:'application/json'}});
        if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) throw Error('response');
        const rows = await response.json();
        if (!Array.isArray(rows)) throw Error('format');
        return rows;
    }
    for (const box of document.querySelectorAll('.fc-compare')) {
        const d = box.dataset, area = box.querySelector('textarea'), out = box.querySelector('pre');
        const button = box.querySelector('button');
        area.addEventListener('input', () => { out.textContent = ''; });
        button.addEventListener('click', async () => {
            button.disabled = true;
            area.readOnly = true;
            out.textContent = d.busy;
            try {
                const [data, bank] = await Promise.all([read(d.feed), d.bank ? read(d.bank) : []]);
                const {same, review, missing} = compare(d.mode, area.value, data, bank);
                const line = (label, list) => label + ' (' + list.length + ')\n' + list.join('\n');
                out.textContent = [line(d.review, review),line(d.ready, same),line(d.extra, missing)].join('\n\n');
            } catch (_) {
                out.textContent = d.fail;
            } finally {
                button.disabled = false;
                area.readOnly = false;
            }
        });
    }
    for (const box of document.querySelectorAll('.fc-exchange')) {
        const el = key => box.querySelector('[data-fx="' + key + '"]');
        const button = box.querySelector('button'), out = box.querySelector('output');
        function update() {
            const val = quote(el('currency').value, el('amount').value, el('rate').value);
            button.disabled = !val || !el('basis').value.trim();
            out.textContent = val ? (val.exact ? '= ' : '≈ ') + val.toman.toLocaleString('en-US') + ' IRT' : box.dataset.invalid;
            return val;
        }
        box.addEventListener('input', update);
        box.addEventListener('change', update);
        button.addEventListener('click', () => {
            const value = update();
            if (!value || button.disabled) return;
            const form = document.querySelector('form[data-finance-voucher]');
            if (!form) return;
            const c = el('currency').value;
            const data = {original_currency:c, original_amount:value.amount, amount_irt:value.toman.toString(),
                fx_basis:'1 '+c+' = '+value.rate+' IRR | '+el('basis').value.trim()};
            for (const [field, v] of Object.entries(data)) {
                const input = form.elements.namedItem(field);
                input.value = v;
                input.dispatchEvent(new Event('input',{bubbles:true}));
                input.dispatchEvent(new Event('change',{bubbles:true}));
            }
            out.textContent += ' · ' + box.dataset.done;
        });
    }
})();
