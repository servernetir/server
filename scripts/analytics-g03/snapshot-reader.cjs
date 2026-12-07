'use strict';
// A database-backed rehearsal, explicitly limited to synthetic in-memory SQLite.
// No production connector, credentials, file path, FX capture, or dispatch authority.
const PAYMENT='App\\Models\\Payment', INVOICE='App\\Models\\Invoice', SERVICE='App\\Models\\Service';
const block=reason=>({status:'blocked',reason});
function readSyntheticSnapshot(db, id) {
  if(!Number.isSafeInteger(id)||id<=0)return block('invalid_invoice_id');
  let own=false,result;
  try {
    const databases=db.prepare('PRAGMA database_list').all();
    if(databases.length!==1||databases[0].name!=='main'||databases[0].file!=='')
      return block('synthetic_memory_database_required');
    if(db.isTransaction!==false||db.prepare('PRAGMA query_only').get().query_only!==1)
      return block('isolated_read_only_connection_required');
    db.exec('BEGIN DEFERRED TRANSACTION'); own=true;
    result=readRows(db,id);
  } catch {
    // Never return the driver's error text, SQL, or data.
    result=block('snapshot_read_failed');
  } finally {
    if(own)try{db.exec('ROLLBACK');}catch{result=block('snapshot_cleanup_failed');}
  }
  return result;
}
function readRows(db,id) {
  const all=(sql,...args)=>db.prepare(sql).all(...args).map(row=>({...row}));
  const invoices=all('SELECT id,kind,status,currency_code,subtotal,discount,tax,total,paid,issued_at,paid_at,service_id,domain_id FROM invoices WHERE id=? LIMIT 2',id);
  if(invoices.length!==1)return block('missing_or_duplicate_invoice');
  const {service_id,domain_id,...invoice}=invoices[0];
  if(invoice.kind!=='service'||invoice.status!=='paid'||!Number.isSafeInteger(service_id)||service_id<=0||domain_id!==null)
    return block('unsupported_invoice_scope');
  // Invoice::service and Service::customer define ownership independently of
  // provisioning status. A deleted, missing or transferred service cannot be
  // attributed from this narrow fixture; do not infer delivery from payment.
  const services=all('SELECT CASE WHEN s.customer_id=i.customer_id AND s.customer_id>0 THEN 1 ELSE 0 END AS same_customer FROM services s JOIN invoices i ON i.id=? WHERE s.id=? LIMIT 2',id,service_id);
  if(services.length!==1||services[0].same_customer!==1)return block('unverified_invoice_service');
  const attempts=all('SELECT p.id,p.invoice_id,p.currency_code,p.status,p.amount,p.gateway,p.paid_at,CASE WHEN p.customer_id=i.customer_id THEN 1 ELSE 0 END AS same_customer FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE p.invoice_id=? ORDER BY p.id LIMIT 101',id);
  if(!attempts.length||attempts.length>100)return block('unsupported_attempt_count');
  if(attempts.some(p=>p.same_customer!==1||(!['paid','failed','expired','canceled'].includes(p.status))||(p.status!=='paid'&&p.paid_at!==null)))
    return block('ambiguous_payment_attempt');
  const paidIds=new Set(attempts.filter(p=>p.status==='paid').map(p=>p.id));
  const payments=attempts.filter(p=>paidIds.has(p.id)).map(({same_customer,...p})=>p);
  // BusinessLedger::recordRefundFor uses SnappPayOrderEvent as its source,
  // not the invoice/payment. Inspect both directions of the order link,
  // before classifying a paid invoice as complete. Never read payloads,
  // transaction IDs, mobile numbers or remote payment tokens.
  const orderScope='(o.invoice_id=? OR o.payment_id IN (SELECT id FROM payments WHERE invoice_id=?))';
  const snappOrders=all('SELECT o.id,o.invoice_id,o.payment_id,o.state,o.amount,CASE WHEN o.customer_id=i.customer_id THEN 1 ELSE 0 END AS same_customer FROM snapppay_orders o JOIN invoices i ON i.id=? WHERE '+orderScope+' ORDER BY o.id LIMIT 101',id,id,id);
  if(snappOrders.length>100)return block('oversized_snappay_scope');
  const snappPaid=payments.filter(p=>p.gateway==='snappay');
  const seenOrders=new Set(),seenPayments=new Set();
  for(const o of snappOrders){
    const p=snappPaid.find(p=>p.id===o.payment_id);
    if(!Number.isSafeInteger(o.id)||o.id<=0||seenOrders.has(o.id)||seenPayments.has(o.payment_id)||
      !p||o.invoice_id!==id||o.same_customer!==1||o.state!=='settled'||o.amount!==p.amount)
      return block('unverified_snappay_order');
    seenOrders.add(o.id);seenPayments.add(o.payment_id);
  }
  if(seenPayments.size!==snappPaid.length)return block('unverified_snappay_order');
  // A mutation attempt is ambiguous even if its audit row reports failure:
  // remote success and local bookkeeping are not an atomic transaction.
  // Any event-linked business ledger entry also requires reconciliation.
  if(all("SELECT 1 AS found FROM snapppay_order_events e JOIN snapppay_orders o ON o.id=e.snapppay_order_id WHERE "+orderScope+" AND (e.kind IS NULL OR lower(e.kind) IN ('update','cancel','refund')) LIMIT 1",id,id).length)
    return block('snappay_mutation_evidence');
  if(all('SELECT 1 AS found FROM business_ledger b JOIN snapppay_order_events e ON b.source_id=e.id JOIN snapppay_orders o ON o.id=e.snapppay_order_id WHERE b.source_type=? AND '+orderScope+' LIMIT 1','App\\Models\\SnappPayOrderEvent',id,id).length)
    return block('snappay_event_ledger_evidence');
  const related='((source_type=? AND source_id IN (SELECT id FROM payments WHERE invoice_id=?)) OR (source_type=? AND source_id=?) OR (source_type=? AND source_id=?))';
  const relatedArgs=[PAYMENT,id,INVOICE,id,SERVICE,service_id];
  // Query ALL related source rows, including failed attempts, not just revenue rows.
  const entries=all('SELECT id,source_type,source_id,kind,direction,currency_code,amount,category,CASE WHEN created_by IS NULL THEN NULL ELSE 1 END AS created_by,occurred_at FROM business_ledger WHERE '+related+' ORDER BY id LIMIT 301',...relatedArgs);
  if(entries.length>300)return block('oversized_ledger_scope');
  if(entries.some(e=>e.source_type===PAYMENT&&!paidIds.has(e.source_id)))
    return block('ledger_on_nonpaid_attempt');
  const recon=all('SELECT payment_id FROM marketing_payment_reconciliations WHERE invoice_id=? OR payment_id IN (SELECT id FROM payments WHERE invoice_id=?) ORDER BY payment_id LIMIT 101',id,id);
  if(recon.length>100)return block('oversized_reconciliation_scope');
  // Support only the exact invoice-linked debit produced by payCredit;
  // the matcher must prove any preceding gateway payments and final remainder.
  // All other linked credit movements remain ambiguous. No notes, balance
  // or customer identifier is returned from the read-only fixture.
  const credits=payments.filter(p=>p.gateway==='credit');
  let wallet_debit=null,credit_payment_reference_verified=false,credit_business_entry_absent=false;
  if(credits.length){
    if(credits.length!==1||attempts.filter(p=>p.gateway==='credit').length!==1)return block('multiple_credit_payments_unsupported');
    const references=all("SELECT 1 AS matched FROM payments WHERE id=? AND invoice_id=? AND external_ref=('credit-inv-' || CAST(invoice_id AS TEXT)) LIMIT 2",credits[0].id,id);
    credit_payment_reference_verified=references.length===1;
    const debits=all('SELECT c.id,c.source_type,c.source_id,c.currency_code,c.amount,c.reason,c.created_at,CASE WHEN c.customer_id=i.customer_id THEN 1 ELSE 0 END AS same_customer FROM credit_ledger c JOIN invoices i ON i.id=? WHERE '+related+' ORDER BY c.id LIMIT 2',id,...relatedArgs);
    if(debits.length!==1)return block('related_credit_evidence');
    const d=debits[0];
    wallet_debit={...d,same_customer:d.same_customer===1};
    // The existing business ledger records invoice_payment through Payment,
    // never again through CreditEntry. Any linked business row blocks the preview.
    credit_business_entry_absent=!all('SELECT 1 AS found FROM business_ledger WHERE source_type=? AND source_id=? LIMIT 1','App\\Models\\CreditEntry',d.id).length;
  }else if(all('SELECT 1 AS found FROM credit_ledger WHERE '+related+' LIMIT 1',...relatedArgs).length)
    return block('related_credit_evidence');
  const nonPayment=entries.filter(e=>e.source_type!==PAYMENT);
  if(nonPayment.some(e=>e.kind!=='refund'&&!(e.source_type===INVOICE&&['revenue','tax_collected'].includes(e.kind))))
    return block('nonpayment_ledger_evidence');
  const lines=all('SELECT id,invoice_id,quantity,line_total,discount,tax_amount FROM invoice_items WHERE invoice_id=? ORDER BY id LIMIT 101',id);
  if(!lines.length||lines.length>100)return block('unsupported_line_count');
  return {status:'synthetic_snapshot_only',snapshot:{
    invoice,payments,entries:entries.filter(e=>e.source_type===PAYMENT),lines,
    // Complete ONLY for these controlled fixture tables. Never promote this
    // envelope to production completeness or accept it as dispatch evidence.
    scope:{invoice_id:id,complete:true,ledger_timezone:'Asia/Tehran',
      wallet_debit,credit_payment_reference_verified,credit_business_entry_absent,
      reconciliation_payment_ids:recon.map(e=>e.payment_id),adjustment_payment_ids:[],
      credit_sale_invoice_ids:nonPayment.filter(e=>e.source_type===INVOICE&&['revenue','tax_collected'].includes(e.kind)).map(e=>e.source_id),
      refund_source_ids:entries.filter(e=>e.kind==='refund').map(e=>e.id)}
  }};
}
module.exports={readSyntheticSnapshot};
