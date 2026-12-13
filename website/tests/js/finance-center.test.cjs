const test = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const {compileFunction} = require('node:vm');

// The site serves a classic script, while package.json treats .js files as ESM.
const filename = join(__dirname, '../../public/assets/js/finance-center.js');
const scriptModule = {exports: {}};
compileFunction(readFileSync(filename, 'utf8'), ['module'], {filename})(scriptModule);
const {quote, compare} = scriptModule.exports;

const payments = [
    {payment_id:'1',ref_id:'10',gross_irr:'1050',fee_irr:'50',status:'unmatched',paid_tehran:'2026-11-10 10:00:00'},
    {payment_id:'2',ref_id:'11',gross_irr:'2000',fee_irr:'0',status:'unmatched',paid_tehran:'2026-11-10 11:00:00'}
];
const b = {bank_id:'2',bank_reference:'AB',credit_irr:'3000',used:'0',date:'2026-11-11'};
const input = "ref_id,bank_reference,gross_irr,fee_irr\n10,AB,1050,50\n11\tAB\t2000\t0";
const match = (credits,rows=payments,txt=input) => compare('zarinpal',txt,rows,credits);
test('Persian input, six-place currency and half-up rounding, without binary floats', () => {
    assert.equal(quote('EUR','۱۲٫۵۰','۱۰۱').toman,126n);
    assert.equal(quote('USD','1.25','100').toman,13n);
    assert.equal(quote('USDT','0.000005','1000000').toman,1n);
    assert.equal(quote('TRY','5000000000.01','30001').toman,15000500000030n);
    for (const bad of ['1.234','-3','1,200','1e8','0','000.00']) assert.equal(quote('EUR',bad,'10'),null);
});
test('whole batch in IRR matches exactly and does not change inputs', () => {
    const original = JSON.stringify(payments);
    assert.equal(match([b]).same.length,2);
    assert.equal(JSON.stringify(payments),original);
    assert.equal(match([b],payments,'10,AB,1050,50').same.length,0);
});
test('duplicate, missing, allocated, earlier and imprecise credits cannot match', () => {
    for (const list of [[],[b,b],[{...b,used:'1'}],[{...b,date:'2026-11-09'}],[{...b,credit_irr:'3001'}]]) {
        assert.equal(match(list).review.length,2);
    }
    assert.equal(match([b],payments.concat(payments[0])).same.length,0);
    assert.equal(match([b],[payments[0],{...payments[1],status:'fee_review'}]).same.length,0);
    assert.throws(() => match([b],payments,'10,AB,1e6,50'));
    assert.equal(match([{...b,credit_irr:'4000'}],payments,input+'\n10,AB,1050,50').same.length,0);
});
test('invoice comparison flags duplicates, unpaid, unmatched, missing and foreign rows', () => {
    const i = {invoice:'INV01',status:'paid',gross_irr:'110',tax_irr:'10'};
    const check = (list,txt='INV01,A,110,10') => compare('invoices',txt,list);
    assert.deepEqual(check([i]).same,['INV01']);
    assert.equal(check([i,{...i,invoice:'INV02'}],'INV01,A,110,10\nINV02,A,110,10').review.length,2);
    for (const row of [{...i,status:'refunded'},{...i,tax_irr:null},{...i,tax_irr:'11'}]) assert.equal(check([row]).same.length,0);
    assert.deepEqual(check([i],'INV02,A,110,10').missing,['INV01']);
});
