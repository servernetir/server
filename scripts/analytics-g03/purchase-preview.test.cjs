'use strict';
const {projectSettledInvoice} = require('./purchase-preview.cjs');

function contractTests(project) {
  const baseline=()=>({
    invoice:{id:42,kind:'service',status:'paid',currency_code:'IRT',subtotal:200000,discount:20000,tax:18000,total:198000,paid:198000,paid_at:'2026-12-05T04:00:00Z'},
    lines:[{id:2,quantity:3,line_total:150000,discount:0,tax_amount:13500,title:'synthetic private text'},{id:1,quantity:1,line_total:50000,discount:0,tax_amount:4500}],
    ledger:{currency_code:'IRT',revenue:180000,tax_collected:18000},
    fx:{source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',rate_toman:100000,source_at:'2026-12-05T00:00:00Z',at:'2026-12-05T00:05:00Z'},
    classification:{invoiceSale:true,settlementMatched:true,ledgerComplete:true,noReconciliationOrSurplus:true,newContractEligible:true}
  });
  let count=0;
  const check=(name,fn)=>{if(!fn())throw new Error('failed: '+name);count++};
  const reason=(name,mutate,expected)=>check(name,()=>{let x=baseline();mutate(x);return project(x).reason===expected});
  const a=project(baseline());
  check('full invoice net and tax distinct',()=>a.status==='preview_only'&&a.value_cents===180&&a.tax_cents===18&&a.currency==='USD');
  check('item extended cents sum',()=>a.items.reduce((s,i)=>s+i.price_cents*i.quantity,0)===a.value_cents);
  check('actual quantity preserved',()=>a.items.reduce((s,i)=>s+i.quantity,0)===4);
  check('stable ID and repeat',()=>a.transaction_id==='invoice:42'&&JSON.stringify(a)===JSON.stringify(project(baseline())));
  check('order invariant',()=>{let x=baseline();x.lines.reverse();return JSON.stringify(project(x))===JSON.stringify(a)});
  check('no freeform title or FX source leakage',()=>!JSON.stringify(a).includes('synthetic private')&&!JSON.stringify(a).includes('navasan'));
  reason('wallet topup',x=>x.invoice.kind='topup','wallet_funding');
  reason('partial',x=>x.invoice.status='partial','partial_payment_not_purchase');
  reason('canceled',x=>x.invoice.status='canceled','closed_invoice');
  reason('refunded',x=>x.invoice.status='refunded','closed_invoice');
  reason('unpaid',x=>x.invoice.status='unpaid','not_fully_settled');
  reason('surplus or late reconciliation',x=>x.classification.noReconciliationOrSurplus=false,'unverified_settlement_or_cutover');
  reason('pre-cutover replay',x=>x.classification.newContractEligible=false,'unverified_settlement_or_cutover');
  reason('incomplete ledger',x=>x.classification.ledgerComplete=false,'unverified_settlement_or_cutover');
  reason('unknown USD storage units',x=>x.invoice.currency_code='USD','native_currency_unit_not_verified');
  reason('unpaid amount mismatch',x=>x.invoice.paid--,'invoice_totals_mismatch');
  reason('tax mismatch',x=>x.ledger.tax_collected--,'ledger_mismatch');
  reason('revenue mismatch',x=>x.ledger.revenue++,'ledger_mismatch');
  reason('currency mismatch',x=>x.ledger.currency_code='USD','ledger_mismatch');
  reason('duplicate line',x=>x.lines[0].id=x.lines[1].id,'duplicate_line');
  reason('line sum mismatch',x=>x.lines[0].line_total++,'line_totals_mismatch');
  reason('discount mismatch',x=>x.lines[0].discount=1,'discount_mismatch');
  reason('missing rate',x=>x.fx=null,'missing_verified_fx');
  reason('wrong source',x=>x.fx.source='manual','missing_verified_fx');
  reason('wrong currency',x=>x.fx.currency='EUR','missing_verified_fx');
  reason('stale rate',x=>x.fx.source_at='2026-12-01T04:00:00Z','fx_time_invalid');
  reason('future rate',x=>x.fx.at='2026-12-05T05:00:00Z','fx_time_invalid');
  reason('source after fetch',x=>x.fx.source_at='2026-12-05T00:10:00Z','fx_time_invalid');
  reason('relative date',x=>x.fx.at='now','fx_time_invalid');
  reason('invalid date',x=>x.invoice.paid_at='2026-02-30T04:00:00Z','missing_settlement_time');
  check('IRR exact factor ten',()=>{let x=baseline();x.invoice.currency_code=x.ledger.currency_code='IRR';for(let k of ['subtotal','discount','tax','total','paid'])x.invoice[k]*=10;for(let l of x.lines)for(let k of ['line_total','discount','tax_amount'])l[k]*=10;x.ledger.revenue*=10;x.ledger.tax_collected*=10;return JSON.stringify(project(x))===JSON.stringify(a)});
  check('explicit line discount not deducted twice',()=>{let x=baseline();x.lines[0].discount=15000;x.lines[1].discount=5000;return JSON.stringify(project(x))===JSON.stringify(a)});
  check('cent remainder preserves quantity and net',()=>{let x=baseline();x.fx.rate_toman=99000;let r=project(x);return r.status==='preview_only'&&r.items.reduce((s,i)=>s+i.price_cents*i.quantity,0)===r.value_cents&&r.items.reduce((s,i)=>s+i.quantity,0)===4});
  check('zero net not monetized',()=>{let x=baseline();x.invoice.discount=x.invoice.subtotal;x.invoice.total=x.invoice.paid=x.invoice.tax;x.ledger.revenue=0;return project(x).reason==='unreportable_converted_value'});
  check('source data unchanged',()=>{let x=baseline(),before=JSON.stringify(x);project(x);return JSON.stringify(x)===before});
  return count;
}
console.log(`Passed ${contractTests(projectSettledInvoice)} synthetic contract checks`);
