'use strict';
const assert=require('node:assert/strict');
const {matchSettlementEvidence}=require('./settlement-evidence.cjs');
const {projectSettledInvoice}=require('./purchase-preview.cjs');
function runChecks(match,assert){
  const fresh=()=>({
    invoice:{id:42,kind:'service',status:'paid',currency_code:'IRT',subtotal:110000,discount:10000,tax:10000,total:110000,paid:110000,issued_at:'2026-12-05T00:00:00Z',paid_at:'2026-12-05T02:00:00Z',number:'synthetic-secret'},
    payments:[{id:81,invoice_id:42,currency_code:'IRT',status:'paid',amount:55000,gateway:'zarinpal',paid_at:'2026-12-05T01:00:00Z'},{id:82,invoice_id:42,currency_code:'IRT',status:'paid',amount:55000,gateway:'bale',paid_at:'2026-12-05T02:00:00Z'}],
    entries:[[81,1],[82,3]].flatMap(([source_id,id])=>[{id,source_id,source_type:'App\\Models\\Payment',kind:'revenue',direction:'in',currency_code:'IRT',amount:50000,created_by:null,occurred_at:'2026-12-05',note:'synthetic-private'},{id:id+1,source_id,source_type:'App\\Models\\Payment',kind:'tax_collected',direction:'in',currency_code:'IRT',amount:5000,created_by:null,occurred_at:'2026-12-05'}]),
    lines:[{id:1,invoice_id:42,quantity:1,line_total:110000,discount:10000,tax_amount:10000,title:'synthetic-private'}],
    scope:{invoice_id:42,complete:true,ledger_timezone:'Asia/Tehran',reconciliation_payment_ids:[],adjustment_payment_ids:[],credit_sale_invoice_ids:[],refund_source_ids:[]},
    cutover:{verified:true,legacy_disabled_at:'2026-12-04T22:00:00Z'},
    frozen_fx:{invoice_id:42,frozen_at:'2026-12-05T02:00:00Z',quote:{source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',rate_toman:100000,source_at:'2026-12-05T03:30:00+03:30',at:'2026-12-05T00:30:00+00:00'}}
  });
  const cases=[
    ['complete',x=>{},'matched_fixture_evidence'],
    ['topup',x=>x.invoice.kind='topup','wallet_funding'],
    ['partial',x=>x.invoice.status='partial','not_fully_settled'],
    ['credit-only',x=>x.payments=[],'unsupported_payment_set'],
    ['unknown kind',x=>x.invoice.kind='unknown','sale_kind_not_supported'],
    ['incomplete',x=>x.scope.complete=false,'incomplete_snapshot'],
    ['reconciliation',x=>x.scope.reconciliation_payment_ids=[81],'non_sale_or_reconciliation_evidence'],
    ['adjustment',x=>x.scope.adjustment_payment_ids=[82],'non_sale_or_reconciliation_evidence'],
    ['credit sale overlap',x=>x.scope.credit_sale_invoice_ids=[42],'non_sale_or_reconciliation_evidence'],
    ['refund',x=>x.scope.refund_source_ids=[81],'non_sale_or_reconciliation_evidence'],
    ['cutover',x=>x.cutover.verified=false,'legacy_cutover_unverified'],
    ['crosscutover',x=>x.cutover.legacy_disabled_at=x.invoice.issued_at,'legacy_cutover_unverified'],
    ['duplicate payment',x=>x.payments.push({...x.payments[0]}),'unsupported_or_duplicate_payment'],
    ['currency',x=>x.payments[0].currency_code='IRR','unsupported_or_duplicate_payment'],
    ['invoice',x=>x.payments[0].invoice_id=43,'unsupported_or_duplicate_payment'],
    ['late payment',x=>x.payments[1].paid_at='2026-12-05T03:00:00Z','invalid_payment_time'],
    ['final time',x=>x.invoice.paid_at='2026-12-05T02:01:00Z','final_settlement_time_mismatch'],
    ['overpayment',x=>x.payments[1].amount+=1,'payment_allocation_mismatch'],
    ['missing revenue',x=>x.entries.shift(),'payment_ledger_mismatch'],
    ['duplicate ledger',x=>x.entries.push({...x.entries[0],id:99}),'duplicate_ledger_source_kind'],
    ['duplicate ledger ID',x=>x.entries[1].id=1,'unexpected_ledger_entry'],
    ['wrong morph',x=>x.entries[0].source_type='App\\Models\\Invoice','unexpected_ledger_entry'],
    ['wrong source',x=>x.entries[0].source_id=999,'unexpected_ledger_entry'],
    ['manual ledger',x=>x.entries[0].created_by=2,'unexpected_ledger_entry'],
    ['direction',x=>x.entries[0].direction='out','ledger_direction_mismatch'],
    ['accounting date',x=>x.entries[0].occurred_at='2026-12-04','ledger_date_mismatch'],
    ['tax misallocation',x=>{x.entries[0].amount++;x.entries[1].amount--;},'payment_ledger_mismatch'],
    ['partial rounding',x=>{x.invoice.tax=10001;x.invoice.discount=10001;},'aggregate_ledger_mismatch'],
    ['no frozen quote',x=>delete x.frozen_fx,'missing_frozen_fx'],
    ['future quote',x=>x.frozen_fx.quote.at='2026-12-05T02:01:00Z','invalid_frozen_fx'],
    ['invalid date',x=>x.frozen_fx.quote.at='2026-02-30T00:00:00Z','invalid_frozen_fx'],
    ['stale quote',x=>x.frozen_fx.quote.source_at='2026-12-01T00:00:00Z','invalid_frozen_fx'],
    ['foreign line',x=>x.lines[0].invoice_id=9,'line_scope_mismatch'],
    ['wrong FX source',x=>x.frozen_fx.quote.source='manual','invalid_frozen_fx'],
    ['wrong frozen invoice',x=>x.frozen_fx.invoice_id=99,'missing_frozen_fx']
  ];
  let count=0;
  for(const [name,mutate,expected] of cases){
    const fixture=fresh();mutate(fixture);const r=match(fixture);assert(r.reason??r.status,expected,name);count++;
  }
  const r=match(fresh());
  assert(r.evidence.fx.source_at,'2026-12-05T00:00:00Z','Carbon offset');count++;
  assert(r.evidence.ledger.revenue,100000,'net ledger sum');count++;
  assert(r.evidence.ledger.tax_collected,10000,'tax ledger sum');count++;
  assert(JSON.stringify(r).includes('synthetic-private'),false,'privacy allowlist');count++;
  assert(JSON.stringify(r).includes('synthetic-secret'),false,'invoice number excluded');count++;
  return {count,fixture:fresh()};
}
const r=runChecks(matchSettlementEvidence,assert.equal);
const projected=projectSettledInvoice(matchSettlementEvidence(r.fixture).evidence);
assert.equal(projected.status,'preview_only');assert.equal(projected.value_cents,100);assert.equal(projected.tax_cents,10);assert.equal(projected.transaction_id,'invoice:42');
console.log(`${r.count+4} settlement evidence checks passed (synthetic only)`);
