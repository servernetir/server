'use strict';
// Offline fixture matcher only. Not a database reader or dispatch gate.
function matchSettlementEvidence(input) {
  const block=reason=>({status:'blocked',reason});
  const skip=reason=>({status:'not_purchase',reason});
  const pos=n=>Number.isSafeInteger(n)&&n>0;
  const nn=n=>Number.isSafeInteger(n)&&n>=0;
  const utc=v=>{
    if(typeof v!=='string')return null;
    const m=/^(\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d)(Z|[+-]\d\d:\d\d)$/.exec(v);
    if(!m)return null;
    const wall=Date.parse(m[1]+'Z');
    if(!Number.isFinite(wall)||new Date(wall).toISOString()!==m[1]+'.000Z')return null;
    if(m[2]!=='Z'&&(+m[2].slice(1,3)>14||+m[2].slice(4)>59||(+m[2].slice(1,3)===14&&+m[2].slice(4)!==0)))return null;
    const t=Date.parse(v);
    return Number.isFinite(t)?new Date(t).toISOString().replace('.000Z','Z'):null;
  };
  if(!input||!input.invoice)return block('missing_invoice');
  const {invoice,payments,entries,lines,scope,cutover,frozen_fx}=input;
  if(invoice.kind==='topup')return skip('wallet_funding');
  if(invoice.status!=='paid')return skip('not_fully_settled');
  // Narrow initial adapter; never infer eligibility for other invoice kinds.
  if(invoice.kind!=='service')return block('sale_kind_not_supported');
  if(!pos(invoice.id)||!['IRT','IRR'].includes(invoice.currency_code)||
     !['subtotal','discount','tax','total','paid'].every(k=>nn(invoice[k]))||
     !pos(invoice.total)||invoice.paid!==invoice.total||invoice.discount>invoice.subtotal||
     BigInt(invoice.subtotal)-BigInt(invoice.discount)+BigInt(invoice.tax)!==BigInt(invoice.total))return block('invalid_invoice_totals');
  const paid=utc(invoice.paid_at),issued=utc(invoice.issued_at);
  if(!paid||!issued||issued>paid)return block('invalid_invoice_time');
  // Fixture-only prerequisites for future consistent, private evidence collection.
  const exclusions=['reconciliation_payment_ids','adjustment_payment_ids','credit_sale_invoice_ids','refund_source_ids'];
  if(!scope||scope.invoice_id!==invoice.id||scope.complete!==true||scope.ledger_timezone!=='Asia/Tehran'||
     exclusions.some(k=>!Array.isArray(scope[k])))return block('incomplete_snapshot');
  if(exclusions.some(k=>scope[k].length))return block('non_sale_or_reconciliation_evidence');
  const boundary=utc(cutover?.legacy_disabled_at);
  if(!boundary||cutover?.verified!==true||issued<=boundary)return block('legacy_cutover_unverified');
  if(!Array.isArray(payments)||!payments.length||payments.length>100)return block('unsupported_payment_set');
  // A credit payment represents a sale only with the separately matched
  // invoice debit, not with a wallet funding event. For mixed fixtures only
  // the single credit payment that demonstrably settles the final remainder
  // is eligible; same-second ordering is ambiguous and remains blocked.
  const creditPayments=payments.filter(p=>p?.gateway==='credit');
  const debit=scope.wallet_debit;
  if(creditPayments.length){
    if(creditPayments.length!==1)return block('multiple_credit_payments_unsupported');
    const p=creditPayments[0],debitAt=utc(debit?.created_at);
    const creditAt=utc(p.paid_at);
    if(invoice.currency_code!=='IRT'||scope.credit_payment_reference_verified!==true||
       !debit||!pos(debit.id)||debit.source_type!=='App\\Models\\Invoice'||
       debit.source_id!==invoice.id||debit.same_customer!==true||debit.currency_code!=='IRT'||
       debit.reason!=='invoice_payment'||!Number.isSafeInteger(debit.amount)||
       !pos(p.amount)||debit.amount!==-p.amount||!debitAt||!creditAt||debitAt<issued||debitAt>creditAt||
       scope.credit_business_entry_absent!==true)return block('unverified_wallet_debit');
  }else if(debit!=null)return block('unexpected_wallet_debit');
  const ids=new Map();
  for(const p of payments){
    if(!p||!pos(p.id)||ids.has(p.id)||p.invoice_id!==invoice.id||p.currency_code!==invoice.currency_code||
      p.status!=='paid'||!pos(p.amount)||!['zarinpal','bale','snappay','credit'].includes(p.gateway))return block('unsupported_or_duplicate_payment');
    const t=utc(p.paid_at);
    if(!t||t<=boundary||t<issued||t>paid)return block('invalid_payment_time');
    ids.set(p.id,{p,t});
  }
  if([...ids.values()].map(x=>x.t).sort().at(-1)!==paid)return block('final_settlement_time_mismatch');
  if([...ids.values()].reduce((s,x)=>s+BigInt(x.p.amount),0n)!==BigInt(invoice.total))return block('payment_allocation_mismatch');
  if(creditPayments.length&&payments.length>1){
    const credit=ids.get(creditPayments[0].id), debitAt=utc(debit.created_at);
    const prior=[...ids.values()].filter(x=>x.p.gateway!=='credit');
    // payCredit debits the outstanding balance before creating/settling the
    // credit Payment. No ambiguous chronological ties or later gateway payment.
    if(credit.t!==paid||prior.some(x=>x.t>=debitAt||x.t>=credit.t))return block('mixed_credit_order_unverified');
    const remaining=BigInt(invoice.total)-prior.reduce((sum,x)=>sum+BigInt(x.p.amount),0n);
    if(remaining!==BigInt(credit.p.amount))return block('mixed_credit_remainder_mismatch');
  }
  if(!Array.isArray(entries)||!entries.length||entries.length>300)return block('missing_ledger_entries');
  const matched=new Map(),ledgerIds=new Set();
  for(const e of entries){
    if(!e||!pos(e.id)||ledgerIds.has(e.id)||e.source_type!=='App\\Models\\Payment'||!ids.has(e.source_id)||
      !['revenue','tax_collected','expense'].includes(e.kind)||!pos(e.amount)||e.currency_code!==invoice.currency_code||e.created_by!==null)
      return block('unexpected_ledger_entry');
    ledgerIds.add(e.id);
    // BusinessLedger::post stores the local accounting date, not the UTC instant.
    const parts=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date(ids.get(e.source_id).t)).map(x=>[x.type,x.value]));
    if(e.occurred_at!==`${parts.year}-${parts.month}-${parts.day}`)return block('ledger_date_mismatch');
    const key=e.source_id+':'+e.kind;
    if(matched.has(key))return block('duplicate_ledger_source_kind');
    matched.set(key,e);
    if(e.kind==='expense'){
      if(e.category!=='payment_fee'||e.direction!=='out')return block('unexpected_expense');
    }else if(e.direction!=='in')return block('ledger_direction_mismatch');
  }
  let revenue=0n,tax=0n;
  for(const {p} of ids.values()){
    const r=BigInt(matched.get(p.id+':revenue')?.amount??0),t=BigInt(matched.get(p.id+':tax_collected')?.amount??0);
    if(t!==BigInt(invoice.tax)*BigInt(p.amount)/BigInt(invoice.total)||r+t!==BigInt(p.amount))return block('payment_ledger_mismatch');
    revenue+=r;tax+=t;
  }
  if(revenue!==BigInt(invoice.subtotal)-BigInt(invoice.discount)||tax!==BigInt(invoice.tax))return block('aggregate_ledger_mismatch');
  if(!frozen_fx||frozen_fx.invoice_id!==invoice.id||utc(frozen_fx.frozen_at)!==paid||!frozen_fx.quote)return block('missing_frozen_fx');
  const q=frozen_fx.quote,source_at=utc(q.source_at),at=utc(q.at);
  if(!source_at||!at||source_at>at||at>paid||Date.parse(paid)-Date.parse(source_at)>172800000||
    q.source!=='navasan.net'||q.source_item!=='usd_shakhs'||q.currency!=='USD'||q.unit!=='IRT'||
    !pos(q.rate_toman)||q.rate_toman<20000||q.rate_toman>5000000)return block('invalid_frozen_fx');
  if(!Array.isArray(lines)||!lines.length||lines.length>100||lines.some(l=>!l||l.invoice_id!==invoice.id))return block('line_scope_mismatch');
  const allowed=(obj,keys)=>Object.fromEntries(keys.map(k=>[k,obj[k]]));
  return {status:'matched_fixture_evidence',evidence:{
    invoice:{...allowed(invoice,['id','kind','status','currency_code','subtotal','discount','tax','total','paid']),paid_at:paid},
    lines:lines.map(l=>allowed(l,['id','quantity','line_total','discount','tax_amount'])),
    ledger:{currency_code:invoice.currency_code,revenue:Number(revenue),tax_collected:Number(tax)},
    fx:{...allowed(q,['source','source_item','currency','unit','rate_toman']),source_at,at},
    classification:{invoiceSale:true,settlementMatched:true,ledgerComplete:true,noReconciliationOrSurplus:true,newContractEligible:true}
  }};
}
module.exports={matchSettlementEvidence};
