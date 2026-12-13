const test = require('node:test');
const assert = require('node:assert/strict');
const {compileFunction} = require('node:vm');
const {readFileSync} = require('node:fs');
const filename = require('node:path').join(__dirname, '../../public/assets/js/finance-tax-review.js');
const holder = {exports:{}};
compileFunction(readFileSync(filename,'utf8'), ['module'], {filename})(holder);
const {reconcile,parse,headers}=holder.exports;
const id='ABCDEF1234567890123456';
const p={ref_id:'001',invoice:'INV-01',invoice_status:'paid',advance:'0',paid_parts:'1',gross_irr:'1100',fee_irr:'10',status:'unmatched',paid_tehran:'2026-10-31 13:15:00'};
const a={...p,ref_id:'002',invoice:'INV-02',advance:'1',gross_irr:'500',fee_irr:'5'};
const b={invoice:p.invoice,kind:'service',status:'paid',gross_irr:'1100',tax_irr:'100'};
const lines=['001,ABC,1100,10\n002,ABC,500,5','ABC,2026-11-01,1585','INV-01,'+id+',1100,100,system','ABCDEE1234567890123456,550,50,accepted,eligible','1404-q1,2026-11-30,180,10,20'];
const run=(updates={},pay=[p,a],bills=[b])=>reconcile(pay,bills,lines.map((l,i)=>i in updates&&updates[i]===''?'':headers[i]+'\n'+(updates[i]??l)),'2026-12-01');
test('one verified batch links one sale and excludes a wallet advance',()=>{
    const r=run();assert.deepEqual(r.stats,[2,1600n,500n,1585n,100n,100n,50n,50n,1,1,170n]);
    assert.deepEqual(r.lines.map(x=>x[0]),[6,9]);
});
test('a short, reused, earlier or duplicated settlement cannot verify any bill',()=>{
    for(const diff of [{0:lines[0].split('\n')[0]},{1:'ABC,2026-10-30,1585'},{1:lines[1]+'\n'+lines[1]},
        {0:lines[0]+'\n001,ABC,1100,10'},{1:'ABC,2026-11-01,1584'}]){
        assert.equal(run(diff).stats[9],0);
    }
    for(const pv of [{fee_irr:null},{status:'matched'},{status:'partial'},{paid_parts:'2'},{invoice_status:'refunded'}]) {
        assert.equal(run({},[{...p,...pv},a]).stats[9],0);
    }
});
test('missing files, duplicate codes and non-final invoices never reconcile',()=>{
    assert.deepEqual(run({0:'',1:'',2:'',3:'',4:''}).stats,[2,1600n,500n,null,100n,null,null,null,0,0,null]);
    for(const diff of [{2:lines[2]+'\n'+lines[2]},{2:lines[2].replace('system','rejected')},{3:lines[3].replace('ABCDEE','ABCDEF')},{2:lines[2].replace('1100','1099')}]){
        assert.equal(run(diff).stats[8],0);assert.equal(run(diff).stats[9],0);
    }
    assert.equal(run({},[p,a],[{...b,status:'refunded'}]).stats[4],0n);
    assert.equal(run({},[p,a],[{...b,kind:'topup'}]).stats[8],0);
});
test('holds assets, personal, pending and duplicated purchases',()=>{
    for(const r of ['private','review','asset'])assert.equal(run({3:lines[3].replace('eligible',r)}).stats[6],0n);
    assert.equal(run({3:lines[3].replace('accepted','pending')}).stats[6],0n);
    assert.equal(run({3:lines[3]+'\n'+lines[3]}).stats[6],0n);
});
test('rejects malformed or duplicate obligations, accepts Persian digits, flags upcoming dates',()=>{
    assert.equal(run({0:lines[0].replace('1100','۱۱۰۰')}).stats[9],1);
    assert.throws(()=>run({4:lines[4]+'\n'+lines[4]}));
    assert.throws(()=>run({4:'Q1,2026-02-29,100,30,0'}));
    assert.throws(()=>run({4:'Q1,-,100,30,190'}));
    assert.equal(run({4:'Q1,2026-12-08,100,0,50'}).lines.at(-1)[0],10);
    assert.throws(()=>parse('not-a-header\n1,1,2,3',0));
    assert.throws(()=>run({0:'=SUM(A1),ABC,1100,10'}));
    assert.throws(()=>run({0:'001,ABC,110e1,10'}));
});
