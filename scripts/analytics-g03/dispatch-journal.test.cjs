'use strict';
const assert=require('node:assert/strict');
const {createFixtureDispatchJournal:create}=require('./dispatch-journal.cjs');
function fixture(){
  return {
    invoice:{id:42,kind:'service',status:'paid',currency_code:'IRT',subtotal:110000,discount:10000,tax:10000,total:110000,paid:110000,issued_at:'2026-12-05T00:00:00Z',paid_at:'2026-12-05T02:00:00Z'},
    payments:[{id:81,invoice_id:42,currency_code:'IRT',status:'paid',amount:55000,gateway:'zarinpal',paid_at:'2026-12-05T01:00:00Z'},
      {id:82,invoice_id:42,currency_code:'IRT',status:'paid',amount:55000,gateway:'bale',paid_at:'2026-12-05T02:00:00Z'}],
    entries:[[81,1],[82,3]].flatMap(([source_id,id])=>[
      {id,source_type:'App\\Models\\Payment',source_id,kind:'revenue',direction:'in',currency_code:'IRT',amount:50000,category:null,created_by:null,occurred_at:'2026-12-05'},
      {id:id+1,source_type:'App\\Models\\Payment',source_id,kind:'tax_collected',direction:'in',currency_code:'IRT',amount:5000,category:null,created_by:null,occurred_at:'2026-12-05'}]),
    lines:[{id:1,invoice_id:42,quantity:1,line_total:110000,discount:10000,tax_amount:10000}],
    scope:{invoice_id:42,complete:true,ledger_timezone:'Asia/Tehran',reconciliation_payment_ids:[],adjustment_payment_ids:[],credit_sale_invoice_ids:[],refund_source_ids:[]},
    cutover:{verified:true,legacy_disabled_at:'2026-12-04T22:00:00Z'},
    frozen_fx:{invoice_id:42,frozen_at:'2026-12-05T02:00:00Z',quote:{source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',rate_toman:100000,source_at:'2026-12-05T00:00:00Z',at:'2026-12-05T00:30:00Z'}}
  };
}
let checks=0;
function check(name,fn){const j=create();try{fn(j);checks++;}catch(e){throw new Error(name,{cause:e});}finally{j.destroy();}}
const unknown='outcome_unknown_no_retry',confirmed='fixture_confirmed_no_dispatch',claimed='fixture_claimed_no_dispatch';
const start=(c,x=fixture())=>{const r=c.claim(x);assert.equal(r.status,claimed);assert.equal(r.invoice_id,x.invoice.id);assert.equal(typeof r.token,'string');return r.token;};
check('first claim',j=>{const c=j.open();assert.equal(c.inspect(42).reason,'no_fixture_claim');start(c);assert.deepEqual(c.inspect(42),{status:unknown});});
check('second connection',j=>{const a=j.open(),b=j.open();start(a);assert.deepEqual(b.claim(fixture()),{status:unknown});});
check('reopen without resolution',j=>{const a=j.open();start(a);a.close();const b=j.open();assert.deepEqual(b.claim(fixture()),{status:unknown});});
check('confirmation survives close',j=>{const a=j.open(),token=start(a);assert.equal(a.resolveFixture(42,token,'fixture_confirmed').status,confirmed);a.close();const b=j.open();assert.deepEqual(b.claim(fixture()),{status:confirmed});});
check('explicit unknown terminal',j=>{const a=j.open(),token=start(a);assert.equal(a.resolveFixture(42,token,'unknown').status,unknown);assert.equal(a.resolveFixture(42,token,'fixture_confirmed').reason,'claim_token_or_state_mismatch');assert.equal(a.claim(fixture()).status,unknown);});
check('wrong token',j=>{const a=j.open();start(a);assert.equal(a.resolveFixture(42,'other','fixture_confirmed').reason,'claim_token_or_state_mismatch');assert.equal(a.inspect(42).status,unknown);});
check('resolution before claim',j=>assert.equal(j.open().resolveFixture(42,'other','fixture_confirmed').reason,'claim_token_or_state_mismatch'));
check('invalid resolution',j=>{const a=j.open(),t=start(a);assert.equal(a.resolveFixture(42,t,'google_accepted').reason,'invalid_fixture_resolution');});
check('repeated resolution',j=>{const a=j.open(),t=start(a);a.resolveFixture(42,t,'fixture_confirmed');assert.equal(a.resolveFixture(42,t,'fixture_confirmed').reason,'claim_token_or_state_mismatch');assert.equal(a.inspect(42).status,confirmed);});
check('same rounded cents changed FX',j=>{const a=j.open();start(a);const x=fixture();x.frozen_fx.quote.rate_toman++;assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');assert.equal(a.inspect(42).status,unknown);});
check('changed payment identity',j=>{const a=j.open();start(a);const x=fixture();x.payments[0].id=91;for(const e of x.entries)if(e.source_id===81)e.source_id=91;assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');});
check('reordered evidence',j=>{const a=j.open();start(a);const x=fixture();x.payments.reverse();x.entries.reverse();assert.equal(a.claim(x).status,unknown);});
check('normalized timezone',j=>{const a=j.open();start(a);const x=fixture();x.cutover.legacy_disabled_at='2026-12-05T01:30:00+03:30';assert.equal(a.claim(x).status,unknown);});
check('changed cutover',j=>{const a=j.open();start(a);const x=fixture();x.cutover.legacy_disabled_at='2026-12-04T21:59:59Z';assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');});
check('legacy boundary blocks',j=>{const a=j.open(),x=fixture();x.cutover.legacy_disabled_at=x.invoice.issued_at;assert.equal(a.claim(x).reason,'legacy_cutover_unverified');assert.equal(a.inspect(42).reason,'no_fixture_claim');});
check('unverified cutover',j=>{const a=j.open(),x=fixture();x.cutover.verified=false;assert.equal(a.claim(x).reason,'legacy_cutover_unverified');});
check('partial payment',j=>{const a=j.open(),x=fixture();x.invoice.status='partial';assert.equal(a.claim(x).reason,'not_fully_settled');});
check('wallet topup',j=>{const a=j.open(),x=fixture();x.invoice.kind='topup';assert.equal(a.claim(x).reason,'wallet_funding');});
check('refund',j=>{const a=j.open(),x=fixture();x.scope.refund_source_ids=[99];assert.equal(a.claim(x).reason,'non_sale_or_reconciliation_evidence');});
check('missing capture',j=>{const a=j.open(),x=fixture();delete x.frozen_fx;assert.equal(a.claim(x).reason,'missing_frozen_fx');});
check('other invoice independent',j=>{const a=j.open();start(a);const x=fixture();x.invoice.id=43;x.scope.invoice_id=43;x.frozen_fx.invoice_id=43;for(const p of x.payments)p.invoice_id=43;for(const l of x.lines)l.invoice_id=43;start(a,x);assert.equal(a.inspect(42).status,unknown);});
check('raw extra fields not exposed',j=>{const a=j.open(),x=fixture();x.invoice.customer_name='synthetic-private';x.payments[0].reference='synthetic-private';const r=a.claim(x);assert.equal(JSON.stringify(r).includes('synthetic-private'),false);assert.equal(JSON.stringify(a.inspect(42)).includes('synthetic-private'),false);});
check('closed connection',j=>{const a=j.open();a.close();assert.equal(a.claim(fixture()).reason,'fixture_closed');assert.equal(a.inspect(42).reason,'fixture_closed');});
check('invalid identity',j=>assert.equal(j.open().inspect('42').reason,'invalid_invoice_identity'));
check('destroy closes clients',j=>{const a=j.open();j.destroy();assert.equal(a.inspect(42).reason,'fixture_closed');assert.throws(()=>j.open(),/fixture destroyed/);});
check('changed issued instant conflicts without regrant',j=>{const a=j.open();start(a);const x=fixture();x.invoice.issued_at='2026-12-05T00:00:01Z';assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');assert.equal(a.inspect(42).status,unknown);});
check('equivalent issued instant is an exact retry',j=>{const a=j.open();start(a);const x=fixture();x.invoice.issued_at='2026-12-05T03:30:00+03:30';assert.deepEqual(a.claim(x),{status:unknown});});
check('replaced revenue row identity conflicts despite same net value',j=>{const a=j.open();start(a);const x=fixture();x.entries[0].id=901;assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');assert.equal(a.inspect(42).status,unknown);});
check('changed fee evidence does not grant another dispatch',j=>{const a=j.open();const x=fixture();x.entries.push({id:9,source_type:'App\\Models\\Payment',source_id:81,kind:'expense',direction:'out',currency_code:'IRT',amount:100,category:'payment_fee',created_by:null,occurred_at:'2026-12-05'});start(a,x);x.entries.at(-1).amount++;assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');});
check('unrelated ledger metadata does not change fingerprint',j=>{const a=j.open();start(a);const x=fixture();x.entries[0].description='synthetic extra';assert.deepEqual(a.claim(x),{status:unknown});});
check('confirmed claim still conflicts on changed ledger identity',j=>{const a=j.open(),token=start(a);assert.equal(a.resolveFixture(42,token,'fixture_confirmed').status,confirmed);const x=fixture();x.entries[1].id=902;assert.equal(a.claim(x).reason,'immutable_dispatch_conflict');assert.equal(a.inspect(42).status,confirmed);});
console.log(checks+' durable dispatch state scenarios passed (synthetic only, no sender)');
