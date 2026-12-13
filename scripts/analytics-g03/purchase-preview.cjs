'use strict';

// Offline contract preview only. Never import from web routes or settlement code.
function projectSettledInvoice(evidence) {
  const block = reason => ({status: 'blocked', reason});
  const skip = reason => ({status: 'not_purchase', reason});
  const integer = n => Number.isSafeInteger(n) && n >= 0;
  const sum = xs => xs.reduce((a,b)=>a+b,0n);
  const utc = s => {
    if(typeof s !== 'string' || !/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/.test(s)) return null;
    const t=Date.parse(s);
    return Number.isFinite(t) && new Date(t).toISOString()===s.slice(0,-1)+'.000Z' ? t : null;
  };
  // Integer largest-remainder allocation. Ties follow stable ascending line ID order.
  const allocate = (amount, weights) => {
    const total=sum(weights);
    if(total===0n) return weights.map(()=>0n);
    const rows=weights.map((w,i)=>({i,part:amount*w/total,rem:amount*w%total}));
    let remainder=amount-sum(rows.map(r=>r.part));
    const ordered=[...rows].sort((a,b)=>a.rem===b.rem?a.i-b.i:a.rem>b.rem?-1:1);
    for(const row of ordered) if(remainder>0n){row.part++;remainder--;}
    return rows.map(r=>r.part);
  };
  if(!evidence || typeof evidence!=='object') return block('missing_evidence');
  const {invoice, lines, ledger, fx, classification}=evidence;
  if(!invoice || typeof invoice!=='object') return block('missing_invoice');
  if(invoice.kind==='topup') return skip('wallet_funding');
  if(['canceled','refunded'].includes(invoice.status)) return skip('closed_invoice');
  if(invoice.status==='partial') return skip('partial_payment_not_purchase');
  if(invoice.status!=='paid') return skip('not_fully_settled');
  // Adapter must prove allocation, ledger completeness and cutover; flags are fixture inputs, not authority.
  if(!classification || classification.invoiceSale!==true || classification.settlementMatched!==true
      || classification.ledgerComplete!==true || classification.noReconciliationOrSurplus!==true
      || classification.newContractEligible!==true) return block('unverified_settlement_or_cutover');
  if(!['IRT','IRR'].includes(invoice.currency_code)) return block('native_currency_unit_not_verified');
  if(!integer(invoice.id) || invoice.id===0 || !['subtotal','discount','tax','total','paid'].every(k=>integer(invoice[k]))) return block('invalid_invoice_amounts');
  const subtotal=BigInt(invoice.subtotal), discount=BigInt(invoice.discount), tax=BigInt(invoice.tax), net=subtotal-discount;
  if(discount>subtotal || net+tax!==BigInt(invoice.total) || invoice.total!==invoice.paid || invoice.total===0) return block('invoice_totals_mismatch');
  const paidAt=utc(invoice.paid_at);
  if(paidAt===null) return block('missing_settlement_time');
  if(!ledger || ledger.currency_code!==invoice.currency_code || !integer(ledger.revenue) || !integer(ledger.tax_collected)
      || BigInt(ledger.revenue)!==net || BigInt(ledger.tax_collected)!==tax) return block('ledger_mismatch');
  if(!Array.isArray(lines)||lines.length===0||lines.length>100) return block('missing_or_oversized_lines');
  if(lines.some(l=>!l || !['id','quantity','line_total','discount','tax_amount'].every(k=>integer(l[k])) || !l.id || !l.quantity || l.discount>l.line_total)) return block('invalid_line');
  const rows=[...lines].sort((a,b)=>a.id-b.id);
  if(new Set(rows.map(l=>l.id)).size!==rows.length) return block('duplicate_line');
  const gross=rows.map(l=>BigInt(l.line_total)), lineDiscount=rows.map(l=>BigInt(l.discount));
  if(sum(gross)!==subtotal || sum(rows.map(l=>BigInt(l.tax_amount)))!==tax) return block('line_totals_mismatch');
  const lineDiscountSum=sum(lineDiscount);
  if(lineDiscountSum!==0n && lineDiscountSum!==discount) return block('discount_mismatch');
  const discounts=lineDiscountSum===0n?allocate(discount,gross):lineDiscount;
  const netRows=gross.map((v,i)=>v-discounts[i]);
  if(sum(netRows)!==net || netRows.some(x=>x<0n)) return block('net_allocation_mismatch');
  if(!fx || fx.source!=='navasan.net' || fx.source_item!=='usd_shakhs' || fx.currency!=='USD' || fx.unit!=='IRT'
      || !integer(fx.rate_toman) || fx.rate_toman<20000 || fx.rate_toman>5000000) return block('missing_verified_fx');
  const sourceAt=utc(fx.source_at), observedAt=utc(fx.at);
  const maxAge=48*60*60*1000;
  if(sourceAt===null || observedAt===null || sourceAt>observedAt || observedAt>paidAt || paidAt-sourceAt>maxAge || paidAt-observedAt>maxAge) return block('fx_time_invalid');
  const denominator=BigInt(fx.rate_toman)*(invoice.currency_code==='IRR'?10n:1n);
  const cents=amount=>(amount*100n+denominator/2n)/denominator;
  const netCents=cents(net), taxCents=cents(tax);
  if(netCents===0n || netCents+taxCents>BigInt(Number.MAX_SAFE_INTEGER)) return block('unreportable_converted_value');
  const convertedRows=allocate(netCents,netRows);
  // Preserve actual quantity even where an indivisible cent must be split across otherwise identical units.
  const items=[];
  rows.forEach((row,i)=>{
    const quantity=BigInt(row.quantity), unit=convertedRows[i]/quantity, extra=convertedRows[i]%quantity;
    if(quantity-extra>0n) items.push({item_id:'invoice_item:'+row.id,quantity:Number(quantity-extra),price_cents:Number(unit)});
    if(extra>0n) items.push({item_id:'invoice_item:'+row.id,quantity:Number(extra),price_cents:Number(unit+1n)});
  });
  return {status:'preview_only',transaction_id:'invoice:'+invoice.id,currency:'USD',value_cents:Number(netCents),tax_cents:Number(taxCents),items};
}

module.exports = { projectSettledInvoice };
