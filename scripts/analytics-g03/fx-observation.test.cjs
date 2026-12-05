'use strict';
const assert=require('node:assert/strict');
const {validateFixtureCapture:validate,createFixtureFxJournal:create}=require('./fx-observation.cjs');
const {matchSettlementEvidence:match}=require('./settlement-evidence.cjs');
const {projectSettledInvoice:project}=require('./purchase-preview.cjs');
const q={source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',rate_toman:100000,
  source_at:'2026-12-05T00:00:00Z',at:'2026-12-05T00:30:00Z'};
const capture=(patch={},quote={})=>({invoice_id:42,paid_at:'2026-12-05T02:00:00Z',captured_at:'2026-12-05T02:00:00Z',
  setting_key:'fx_last_usd',origin:'committed_setting_fixture',setting_json:JSON.stringify({...q,...quote}),...patch});
let n=0;
function check(name,fn){try{fn();n++;}catch(e){throw new Error(name,{cause:e});}}
function rejects(name,patch,quote,reason){check(name,()=>assert.equal(validate(capture(patch,quote)).reason,reason));}
check('exact producer row',()=>assert.equal(validate(capture()).status,'fixture_capture_valid'));
rejects('wrong id',{invoice_id:0},{},'invalid_invoice_identity');
rejects('unsafe id',{invoice_id:Number.MAX_SAFE_INTEGER+1},{},'invalid_invoice_identity');
rejects('post settlement capture',{captured_at:'2026-12-05T02:00:01Z'},{},'not_contemporaneous_capture');
rejects('pre settlement capture',{captured_at:'2026-12-05T01:59:59Z'},{},'not_contemporaneous_capture');
rejects('no timezone',{paid_at:'2026-12-05T02:00:00'},{},'not_contemporaneous_capture');
rejects('invalid calendar',{paid_at:'2026-02-30T02:00:00Z',captured_at:'2026-02-30T02:00:00Z'},{},'not_contemporaneous_capture');
rejects('invalid offset',{captured_at:'2026-12-05T16:01:00+14:01'},{},'not_contemporaneous_capture');
rejects('prepared cache origin',{origin:'prepared_cache'},{},'unsupported_quote_origin');
rejects('wrong key',{setting_key:'fx_last_eur'},{},'unsupported_quote_origin');
rejects('missing JSON',{setting_json:null},{},'invalid_quote_shape');
rejects('malformed JSON',{setting_json:'{'},{},'invalid_quote_shape');
rejects('oversized JSON',{setting_json:' '.repeat(4097)},{},'invalid_quote_shape');
rejects('array JSON',{setting_json:'[]'},{},'invalid_quote_shape');
rejects('last known wrapper',{}, {stale:true},'invalid_quote_shape');
rejects('missing unit',{}, {unit:undefined},'invalid_quote_shape');
rejects('relabel currency',{}, {currency:'EUR'},'invalid_quote_provenance');
rejects('tether as dollar',{}, {source_item:'usd_usdt'},'invalid_quote_provenance');
rejects('rial as toman',{}, {unit:'IRR'},'invalid_quote_provenance');
rejects('unknown source',{}, {source:'manual'},'invalid_quote_provenance');
rejects('string rate',{}, {rate_toman:'100000'},'invalid_quote_provenance');
rejects('decimal rate',{}, {rate_toman:100000.5},'invalid_quote_provenance');
rejects('out of range',{}, {rate_toman:19999},'invalid_quote_provenance');
rejects('future source',{}, {source_at:'2026-12-05T00:31:00Z'},'invalid_quote_time');
rejects('future observation',{}, {at:'2026-12-05T02:00:01Z'},'invalid_quote_time');
rejects('stale upstream',{}, {source_at:'2026-12-03T01:59:59Z'},'invalid_quote_time');
rejects('relative time',{}, {source_at:'now'},'invalid_quote_time');
check('48 hour boundary inclusive',()=>assert.equal(validate(capture({}, {source_at:'2026-12-03T02:00:00Z'})).status,'fixture_capture_valid'));
check('offset equivalent normalizes',()=>assert.deepEqual(validate(capture({paid_at:'2026-12-05T05:30:00+03:30',captured_at:'2026-12-05T02:00:00Z'},{at:'2026-12-05T04:00:00+03:30'})),validate(capture())));
const journal=create();
try{
  check('never infer old quote',()=>assert.equal(journal.read(42).reason,'missing_historical_capture'));
  check('first capture',()=>assert.equal(journal.freeze(capture()).status,'fixture_capture_created'));
  check('exact replay',()=>assert.equal(journal.freeze(capture()).status,'fixture_capture_unchanged'));
  check('rate conflict',()=>assert.equal(journal.freeze(capture({}, {rate_toman:120000})).reason,'immutable_capture_conflict'));
  check('settlement time conflict',()=>assert.equal(journal.freeze(capture({paid_at:'2026-12-05T02:01:00Z',captured_at:'2026-12-05T02:01:00Z'})).reason,'immutable_capture_conflict'));
  check('later observation cannot overwrite',()=>assert.equal(journal.freeze(capture({captured_at:'2026-12-05T03:00:00Z'})).reason,'not_contemporaneous_capture'));
  check('original value preserved',()=>assert.deepEqual(journal.read(42).frozen_fx,validate(capture()).frozen_fx));
  check('other invoice distinct',()=>{assert.equal(journal.freeze(capture({invoice_id:43}, {rate_toman:120000})).status,'fixture_capture_created');assert.equal(journal.read(42).frozen_fx.quote.rate_toman,100000);});
  check('no reference mutation',()=>{const r=journal.read(42);r.frozen_fx.quote.rate_toman=20000;assert.equal(journal.read(42).frozen_fx.quote.rate_toman,100000);});
  check('no hidden dispatch authority',()=>assert.deepEqual(Object.keys(journal.read(42)).sort(),['frozen_fx','status']));
  check('existing matcher integration',()=>{
    const paid='2026-12-05T02:00:00Z';
    const matched=match({invoice:{id:42,kind:'service',status:'paid',currency_code:'IRT',subtotal:110000,discount:10000,tax:10000,total:110000,paid:110000,issued_at:'2026-12-05T00:00:00Z',paid_at:paid},
      payments:[{id:81,invoice_id:42,currency_code:'IRT',status:'paid',amount:110000,gateway:'zarinpal',paid_at:paid}],
      entries:[{id:1,source_type:'App\\Models\\Payment',source_id:81,kind:'revenue',direction:'in',currency_code:'IRT',amount:100000,created_by:null,occurred_at:'2026-12-05'},
        {id:2,source_type:'App\\Models\\Payment',source_id:81,kind:'tax_collected',direction:'in',currency_code:'IRT',amount:10000,created_by:null,occurred_at:'2026-12-05'}],
      lines:[{id:1,invoice_id:42,quantity:1,line_total:110000,discount:10000,tax_amount:10000}],
      scope:{invoice_id:42,complete:true,ledger_timezone:'Asia/Tehran',reconciliation_payment_ids:[],adjustment_payment_ids:[],credit_sale_invoice_ids:[],refund_source_ids:[]},
      cutover:{verified:true,legacy_disabled_at:'2026-12-04T22:00:00Z'},frozen_fx:journal.read(42).frozen_fx});
    assert.equal(matched.status,'matched_fixture_evidence');
    const p=project(matched.evidence);assert.equal(p.status,'preview_only');assert.equal(p.value_cents,100);assert.equal(p.tax_cents,10);
  });
}finally{journal.close();}
check('closed journal',()=>assert.equal(journal.read(42).reason,'journal_closed'));
console.log(n+' FX observation and immutable capture fixture checks passed');
