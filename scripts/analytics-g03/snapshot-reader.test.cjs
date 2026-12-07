'use strict';
const assert=require('node:assert/strict');
const {DatabaseSync}=require('node:sqlite');
const fs=require('node:fs'),os=require('node:os'),path=require('node:path');
const {readSyntheticSnapshot:read}=require('./snapshot-reader.cjs');
const {matchSettlementEvidence:match}=require('./settlement-evidence.cjs');
const {projectSettledInvoice:project}=require('./purchase-preview.cjs');
function fixture(){
  const db=new DatabaseSync(':memory:');
  db.exec("CREATE TABLE invoices(id INTEGER,customer_id INTEGER,kind TEXT,status TEXT,currency_code TEXT,subtotal INTEGER,discount INTEGER,tax INTEGER,total INTEGER,paid INTEGER,issued_at TEXT,paid_at TEXT,service_id INTEGER,domain_id INTEGER,number TEXT);"
    +"CREATE TABLE services(id INTEGER,customer_id INTEGER,status TEXT,provision_status TEXT,name TEXT);"
    +"CREATE TABLE payments(id INTEGER,invoice_id INTEGER,customer_id INTEGER,currency_code TEXT,status TEXT,amount INTEGER,gateway TEXT,paid_at TEXT,external_ref TEXT);"
    +"CREATE TABLE business_ledger(id INTEGER,source_type TEXT,source_id INTEGER,kind TEXT,direction TEXT,currency_code TEXT,amount INTEGER,category TEXT,created_by INTEGER,occurred_at TEXT,note TEXT);"
    +"CREATE TABLE marketing_payment_reconciliations(payment_id INTEGER,invoice_id INTEGER);"
    +"CREATE TABLE snapppay_orders(id INTEGER,payment_id INTEGER,invoice_id INTEGER,customer_id INTEGER,state TEXT,amount INTEGER,mobile TEXT);"
    +"CREATE TABLE snapppay_order_events(id INTEGER,snapppay_order_id INTEGER,kind TEXT,ok INTEGER,payload TEXT);"
    +"CREATE TABLE credit_ledger(id INTEGER,source_type TEXT,source_id INTEGER,amount INTEGER,note TEXT,customer_id INTEGER,currency_code TEXT,reason TEXT,created_at TEXT);"
    +"CREATE TABLE invoice_items(id INTEGER,invoice_id INTEGER,quantity INTEGER,line_total INTEGER,discount INTEGER,tax_amount INTEGER,title TEXT);"
    +"INSERT INTO invoices VALUES(42,1,'service','paid','IRT',110000,10000,10000,110000,110000,'2026-12-05T00:00:00Z','2026-12-05T02:00:00Z',7,NULL,'synthetic-private');"
    +"INSERT INTO services VALUES(7,1,'active','done','synthetic-private');"
    +"INSERT INTO payments VALUES(81,42,1,'IRT','paid',55000,'zarinpal','2026-12-05T01:00:00Z','synthetic-private'),(82,42,1,'IRT','paid',55000,'bale','2026-12-05T02:00:00Z','synthetic-private'),(83,42,1,'IRT','expired',55000,'bale',NULL,'synthetic-private');"
    +"INSERT INTO invoice_items VALUES(1,42,1,110000,10000,10000,'synthetic-private');");
  const add=db.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)');
  for(const [id,p] of [[1,81],[3,82]]){
    add.run(id,'App\\Models\\Payment',p,'revenue','in','IRT',50000,null,null,'2026-12-05','synthetic-private');
    add.run(id+1,'App\\Models\\Payment',p,'tax_collected','in','IRT',5000,null,null,'2026-12-05','synthetic-private');
  }
  return db;
}
let checks=0;
function check(name,mutate,validate){
  const db=fixture();
  try{
    mutate(db);db.exec('PRAGMA query_only=ON');
    const r=read(db,42);validate(r);
    assert.equal(db.isTransaction,false,name+' transaction closed');
    assert.equal(db.prepare('PRAGMA query_only').get().query_only,1,name+' read-only preserved');
    checks++;
  }finally{db.close();}
}
const expect=reason=>r=>assert.equal(r.reason,reason);
const syntheticBoundary={cutover:{verified:true,legacy_disabled_at:'2026-12-04T22:00:00Z'},frozen_fx:{invoice_id:42,frozen_at:'2026-12-05T02:00:00Z',quote:{source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',rate_toman:100000,source_at:'2026-12-05T00:00:00Z',at:'2026-12-05T00:30:00Z'}}};
check('positive and no authority',()=>{},r=>{
  assert.equal(r.status,'synthetic_snapshot_only');
  assert.equal(r.snapshot.payments.length,2);
  assert.equal(r.snapshot.entries.length,4);
  assert.equal(JSON.stringify(r).includes('synthetic-private'),false);
  assert.equal('customer_id' in r.snapshot.invoice,false);
  assert.equal('service_id' in r.snapshot.invoice,false);
  assert.equal('cutover' in r.snapshot,false);
  assert.equal('frozen_fx' in r.snapshot,false);
  assert.equal(match(r.snapshot).reason,'legacy_cutover_unverified');
  const m=match({...r.snapshot,...syntheticBoundary});
  assert.equal(m.status,'matched_fixture_evidence');
  assert.equal(project(m.evidence).value_cents,100);
});
check('missing invoice',d=>d.exec('DELETE FROM invoices'),expect('missing_or_duplicate_invoice'));
check('duplicate invoice',d=>d.exec('INSERT INTO invoices SELECT * FROM invoices'),expect('missing_or_duplicate_invoice'));
check('no service',d=>d.exec('UPDATE invoices SET service_id=NULL'),expect('unsupported_invoice_scope'));
check('missing linked service',d=>d.exec('DELETE FROM services'),expect('unverified_invoice_service'));
check('duplicate linked service',d=>d.exec('INSERT INTO services SELECT * FROM services'),expect('unverified_invoice_service'));
check('different service owner',d=>d.exec('UPDATE services SET customer_id=2'),expect('unverified_invoice_service'));
check('unknown service owner',d=>d.exec('UPDATE services SET customer_id=NULL'),expect('unverified_invoice_service'));
check('invalid shared service owner',d=>d.exec('UPDATE services SET customer_id=0; UPDATE invoices SET customer_id=0; UPDATE payments SET customer_id=0'),expect('unverified_invoice_service'));
check('missing services schema',d=>d.exec('DROP TABLE services'),expect('snapshot_read_failed'));
check('service payment does not prove delivery',d=>d.exec("UPDATE services SET status='awaiting_provision',provision_status='failed'"),r=>{
  assert.equal(r.status,'synthetic_snapshot_only');
  assert.equal(match({...r.snapshot,...syntheticBoundary}).status,'matched_fixture_evidence');
  assert.equal('provision_status' in r.snapshot.invoice,false);
  assert.equal('service_id' in r.snapshot.invoice,false);
  assert.equal(JSON.stringify(r).includes('synthetic-private'),false);
});
check('unrelated service ignored',d=>d.exec("INSERT INTO services VALUES(9,2,'active','done','synthetic-private')"),r=>assert.equal(r.status,'synthetic_snapshot_only'));
check('domain overlap',d=>d.exec('UPDATE invoices SET domain_id=10'),expect('unsupported_invoice_scope'));
check('partial',d=>d.exec("UPDATE invoices SET status='partial'"),expect('unsupported_invoice_scope'));
check('foreign customer',d=>d.exec('UPDATE payments SET customer_id=2 WHERE id=81'),expect('ambiguous_payment_attempt'));
check('pending',d=>d.exec("UPDATE payments SET status='pending' WHERE id=83"),expect('ambiguous_payment_attempt'));
check('failed with paid time',d=>d.exec("UPDATE payments SET paid_at='2026-12-05T02:00:00Z' WHERE id=83"),expect('ambiguous_payment_attempt'));
check('failed attempt ledger',d=>d.prepare('UPDATE business_ledger SET source_id=? WHERE id=1').run(83),expect('ledger_on_nonpaid_attempt'));
check('reconciliation linked by payment despite wrong invoice',d=>d.exec('INSERT INTO marketing_payment_reconciliations VALUES(81,99)'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('reconciliation linked by invoice',d=>d.exec('INSERT INTO marketing_payment_reconciliations VALUES(99,42)'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
for(const [type,source] of [['Payment',81],['Payment',83],['Invoice',42],['Service',7]]){
  check('related credit '+type+source,d=>d.prepare('INSERT INTO credit_ledger(id,source_type,source_id,amount,note) VALUES(?,?,?,?,?)').run(1,'App\\Models\\'+type,source,1,'synthetic-private'),expect('related_credit_evidence'));
}
function snappOrder(d){
  d.exec("UPDATE payments SET gateway='snappay' WHERE id=81; INSERT INTO snapppay_orders VALUES(11,81,42,1,'settled',55000,'synthetic-private');");
}
check('settled SnappPay fixture, no private fields',snappOrder,r=>{
  assert.equal(r.status,'synthetic_snapshot_only');
  assert.equal(JSON.stringify(r).includes('synthetic-private'),false);
  assert.equal(match({...r.snapshot,...syntheticBoundary}).status,'matched_fixture_evidence');
});
check('missing SnappPay order',d=>d.exec("UPDATE payments SET gateway='snappay' WHERE id=81"),expect('unverified_snappay_order'));
for(const [field,value] of [['invoice_id','99'],['payment_id','99'],['customer_id','99'],['state',"'canceled'"],['amount','54000']]){
  check('SnappPay mismatched '+field,d=>{snappOrder(d);d.exec('UPDATE snapppay_orders SET '+field+'='+value);},expect('unverified_snappay_order'));
}
check('duplicate SnappPay order',d=>{snappOrder(d);d.exec('INSERT INTO snapppay_orders SELECT id+1,payment_id,invoice_id,customer_id,state,amount,mobile FROM snapppay_orders');},expect('unverified_snappay_order'));
for(const [kind,ok] of [['update',1],['cancel',1],['update',0],['refund',1]]){
  check('SnappPay mutation '+kind+ok,d=>{snappOrder(d);d.prepare('INSERT INTO snapppay_order_events VALUES(?,?,?,?,?)').run(21,11,kind,ok,'synthetic-private');},expect('snappay_mutation_evidence'));
}
check('SnappPay event-linked ledger refund independent of event kind',d=>{
  snappOrder(d);
  d.exec("INSERT INTO snapppay_order_events VALUES(21,11,'check',1,'synthetic-private')");
  d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\SnappPayOrderEvent',21,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private');
},expect('snappay_event_ledger_evidence'));
check('unrelated SnappPay refund ignored',d=>{
  d.exec("INSERT INTO snapppay_orders VALUES(12,99,99,2,'settled',55000,'synthetic-private'); INSERT INTO snapppay_order_events VALUES(21,12,'cancel',1,'synthetic-private')");
  d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\SnappPayOrderEvent',21,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private');
},r=>assert.equal(r.status,'synthetic_snapshot_only'));
check('missing SnappPay event table',d=>d.exec('DROP TABLE snapppay_order_events'),expect('snapshot_read_failed'));
check('invoice refund',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Invoice',42,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('service refund',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Service',7,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('invoice credit sale',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Invoice',42,'revenue','in','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('manual ledger',d=>d.exec('UPDATE business_ledger SET created_by=999 WHERE id=1'),r=>{assert.equal(r.snapshot.entries[0].created_by,1);assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'unexpected_ledger_entry');});
check('missing schema',d=>d.exec('DROP TABLE marketing_payment_reconciliations'),expect('snapshot_read_failed'));
check('missing lines',d=>d.exec('DELETE FROM invoice_items'),expect('unsupported_line_count'));
check('too many attempts',d=>d.exec("WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i+1 FROM n WHERE i<101) INSERT INTO payments SELECT i+100,42,1,'IRT','expired',1,'bale',NULL,NULL FROM n"),expect('unsupported_attempt_count'));
check('unsafe integer',d=>d.exec('UPDATE invoices SET subtotal=9007199254740993'),expect('snapshot_read_failed'));
check('unrelated rows ignored',d=>d.prepare('INSERT INTO credit_ledger(id,source_type,source_id,amount,note) VALUES(?,?,?,?,?)').run(1,'App\\Models\\Invoice',999,1,'synthetic-private'),r=>assert.equal(r.status,'synthetic_snapshot_only'));
const db=fixture();
try{
  assert.equal(read(db,42).reason,'isolated_read_only_connection_required');checks++;
  db.exec('PRAGMA query_only=ON; BEGIN');
  assert.equal(read(db,42).reason,'isolated_read_only_connection_required');
  assert.equal(db.isTransaction,true);db.exec('ROLLBACK');checks++;
  assert.equal(read(db,'42').reason,'invalid_invoice_id');checks++;
}finally{db.close();}
const dir=fs.mkdtempSync(path.join(os.tmpdir(),'g03-synthetic-'));
try{
  const file=new DatabaseSync(path.join(dir,'fixture.sqlite'));
  try{file.exec('PRAGMA query_only=ON');assert.equal(read(file,42).reason,'synthetic_memory_database_required');checks++;}finally{file.close();}
}finally{fs.rmSync(dir,{recursive:true,force:true});}
console.log(checks+' SQL snapshot scenarios passed (synthetic SQLite only)');

 // Integration uses the real synthetic SQL reader, immutable FX journal,
 // projection and durable fixture dispatch journal together, not assembled
 // caller evidence. No live connection or event send is involved.
const {createFixturePipeline}=require('./fixture-pipeline.cjs');
const capture={
  invoice_id:42,paid_at:'2026-12-05T02:00:00Z',captured_at:'2026-12-05T02:00:00Z',
  origin:'committed_setting_fixture',setting_key:'fx_last_usd',
  setting_json:JSON.stringify(syntheticBoundary.frozen_fx.quote)
};
const cutover=syntheticBoundary.cutover;
let integrated=0;
function integration(name,fn){
  const db=fixture(),p=createFixturePipeline();
  try{
    db.exec('PRAGMA query_only=ON');
    fn(db,p);
    assert.equal(db.isTransaction,false,name+' snapshot transaction closed');
    assert.equal(db.prepare('PRAGMA query_only').get().query_only,1,name+' read-only preserved');
    integrated++;
  }finally{try{p.close();}finally{db.close();}}
}
function updateFixture(db,sql){
  db.exec('PRAGMA query_only=OFF');
  try{db.exec(sql);}finally{db.exec('PRAGMA query_only=ON');}
}
function freeze(p,input=capture){assert.equal(p.captureFx(input).status,'fixture_capture_created');}
integration('preview reads actual owned FX and does not claim',(d,p)=>{
  assert.equal(p.preview(d,42,cutover).reason,'missing_historical_capture');
  freeze(p);
  const r=p.preview(d,42,cutover);
  assert.equal(r.status,'preview_only');
  assert.equal(r.transaction_id,'invoice:42');
  assert.equal(r.value_cents,100);
  assert.equal(r.tax_cents,10);
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('no caller FX override',(d,p)=>{
  assert.equal(p.claim(d,42,{...cutover,frozen_fx:syntheticBoundary.frozen_fx}).reason,'missing_historical_capture');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('other invoice capture not usable',(d,p)=>{
  freeze(p,{...capture,invoice_id:99});
  assert.equal(p.claim(d,42,cutover).reason,'missing_historical_capture');
});
integration('capture instant must match settlement',(d,p)=>{
  freeze(p,{...capture,paid_at:'2026-12-05T02:01:00Z',captured_at:'2026-12-05T02:01:00Z'});
  assert.equal(p.claim(d,42,cutover).reason,'missing_frozen_fx');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('unverified cutover cannot claim',(d,p)=>{
  freeze(p);
  assert.equal(p.claim(d,42,{...cutover,verified:false}).reason,'legacy_cutover_unverified');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('partial payment cannot claim',(d,p)=>{
  freeze(p);
  updateFixture(d,'UPDATE invoices SET paid=55000');
  assert.equal(p.claim(d,42,cutover).reason,'invalid_invoice_totals');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('no caller completeness override',(d,p)=>{
  freeze(p);
  updateFixture(d,'INSERT INTO marketing_payment_reconciliations VALUES(81,42)');
  assert.equal(p.claim(d,42,{...cutover,scope:{complete:true,reconciliation_payment_ids:[]}}).reason,'non_sale_or_reconciliation_evidence');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('SnappPay event ledger refund blocks claim and preview',(d,p)=>{
  freeze(p);
  d.exec('PRAGMA query_only=OFF');
  try{
    snappOrder(d);
    d.exec("INSERT INTO snapppay_order_events VALUES(21,11,'check',1,'synthetic-private')");
    d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\SnappPayOrderEvent',21,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private');
  }finally{d.exec('PRAGMA query_only=ON');}
  assert.equal(p.preview(d,42,cutover).reason,'snappay_event_ledger_evidence');
  assert.equal(p.claim(d,42,cutover).reason,'snappay_event_ledger_evidence');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('changed service ownership blocks preview and claim',(d,p)=>{
  freeze(p);
  assert.equal(p.preview(d,42,cutover).status,'preview_only');
  updateFixture(d,'UPDATE services SET customer_id=2');
  assert.equal(p.preview(d,42,cutover).reason,'unverified_invoice_service');
  assert.equal(p.claim(d,42,cutover).reason,'unverified_invoice_service');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('refund blocks integrated claim',(d,p)=>{
  freeze(p);
  updateFixture(d,"UPDATE business_ledger SET kind='refund' WHERE id=1");
  assert.equal(p.claim(d,42,cutover).reason,'non_sale_or_reconciliation_evidence');
  assert.equal(p.inspect(42).reason,'no_fixture_claim');
});
integration('unknown claim never generates another token',(d,p)=>{
  freeze(p);
  const r=p.claim(d,42,cutover);
  assert.equal(r.status,'fixture_claimed_no_dispatch');
  assert.equal(p.claim(d,42,cutover).status,'outcome_unknown_no_retry');
  assert.equal(p.resolveFixture(42,r.token,'unknown').status,'outcome_unknown_no_retry');
  assert.equal(p.claim(d,42,cutover).status,'outcome_unknown_no_retry');
});
integration('confirmed claim remains confirmed across repeat snapshot',(d,p)=>{
  freeze(p);
  const r=p.claim(d,42,cutover);
  assert.equal(p.resolveFixture(42,r.token,'fixture_confirmed').status,'fixture_confirmed_no_dispatch');
  assert.deepEqual(p.claim(d,42,cutover),{status:'fixture_confirmed_no_dispatch'});
});
integration('changed ledger identity cannot silently reuse claim',(d,p)=>{
  freeze(p);
  assert.equal(p.claim(d,42,cutover).status,'fixture_claimed_no_dispatch');
  updateFixture(d,'UPDATE business_ledger SET id=90 WHERE id=1');
  assert.equal(p.claim(d,42,cutover).reason,'immutable_dispatch_conflict');
  assert.equal(p.inspect(42).status,'outcome_unknown_no_retry');
});
integration('changed FX cannot overwrite frozen quote',(d,p)=>{
  freeze(p);
  assert.equal(p.claim(d,42,cutover).status,'fixture_claimed_no_dispatch');
  const q={...syntheticBoundary.frozen_fx.quote,rate_toman:110000};
  assert.equal(p.captureFx({...capture,setting_json:JSON.stringify(q)}).reason,'immutable_capture_conflict');
  assert.equal(p.preview(d,42,cutover).value_cents,100);
  assert.equal(p.claim(d,42,cutover).status,'outcome_unknown_no_retry');
});
integration('close is idempotent and all operations fail closed',(d,p)=>{
  p.close();p.close();
  assert.equal(p.claim(d,42,cutover).reason,'fixture_pipeline_closed');
  assert.equal(p.preview(d,42,cutover).reason,'fixture_pipeline_closed');
  assert.equal(p.captureFx(capture).reason,'fixture_pipeline_closed');
  assert.equal(p.inspect(42).reason,'fixture_pipeline_closed');
  assert.equal(p.resolveFixture(42,'token','unknown').reason,'fixture_pipeline_closed');
});

 // Credit-only settlement from the actual payCredit shape, deliberately no
 // live payment execution. Synthetic fixture identity.
function creditOnly(d){
  d.exec("DELETE FROM payments WHERE id IN (81,83); UPDATE payments SET gateway='credit', amount=110000,external_ref='credit-inv-42' WHERE id=82; DELETE FROM business_ledger WHERE source_id=81; UPDATE business_ledger SET amount=100000 WHERE id=3; UPDATE business_ledger SET amount=10000 WHERE id=4;");
  d.prepare('INSERT INTO credit_ledger VALUES(?,?,?,?,?,?,?,?,?)').run(51,'App\\Models\\Invoice',42,-110000,'synthetic-private',1,'IRT','invoice_payment','2026-12-05T01:59:59Z');
}
integration('wallet debit exactly funds one sale, not a topup',(d,p)=>{
  d.exec('PRAGMA query_only=OFF');try{creditOnly(d);}finally{d.exec('PRAGMA query_only=ON');}
  freeze(p);
  const r=p.preview(d,42,cutover);assert.equal(r.status,'preview_only');assert.equal(r.value_cents,100);assert.equal(r.tax_cents,10);
  assert.equal(p.claim(d,42,cutover).status,'fixture_claimed_no_dispatch');
  assert.equal(p.claim(d,42,cutover).status,'outcome_unknown_no_retry');
  updateFixture(d,'UPDATE credit_ledger SET id=52');
  assert.equal(p.claim(d,42,cutover).reason,'immutable_dispatch_conflict');
});
for(const [name,sql,reason] of [
  ['missing debit','DELETE FROM credit_ledger','related_credit_evidence'],
  ['extra debit','INSERT INTO credit_ledger SELECT 52,source_type,source_id,amount,note,customer_id,currency_code,reason,created_at FROM credit_ledger','related_credit_evidence'],
  ['wrong debit amount','UPDATE credit_ledger SET amount=-109999','unverified_wallet_debit'],
  ['positive credit movement','UPDATE credit_ledger SET amount=110000','unverified_wallet_debit'],
  ['different customer','UPDATE credit_ledger SET customer_id=2','unverified_wallet_debit'],
  ['wrong debit source','UPDATE credit_ledger SET source_id=7, source_type=\'App\\Models\\Service\'','unverified_wallet_debit'],
  ['wrong reason',"UPDATE credit_ledger SET reason='refund'",'unverified_wallet_debit'],
  ['wrong currency',"UPDATE credit_ledger SET currency_code='IRR'",'unverified_wallet_debit'],
  ['after payment',"UPDATE credit_ledger SET created_at='2026-12-05T02:01:00Z'",'unverified_wallet_debit'],
  ['before invoice',"UPDATE credit_ledger SET created_at='2026-12-04T23:59:59Z'",'unverified_wallet_debit'],
  ['wrong external reference',"UPDATE payments SET external_ref='other' WHERE id=82",'unverified_wallet_debit'],
  ['mixed settlement',"INSERT INTO payments VALUES(81,42,1,'IRT','paid',1,'bale','2026-12-05T01:00:00Z','other')",'payment_allocation_mismatch'],
  ['wallet business entry duplication',"INSERT INTO business_ledger VALUES(9,'App\\Models\\CreditEntry',51,'revenue','in','IRT',110000,NULL,NULL,'2026-12-05','synthetic-private')",'unverified_wallet_debit']
]){
  integration('credit only '+name,(d,p)=>{
    d.exec('PRAGMA query_only=OFF');try{creditOnly(d);}finally{d.exec('PRAGMA query_only=ON');}
    freeze(p);updateFixture(d,sql);
    assert.equal(p.claim(d,42,cutover).reason,reason);
    assert.equal(p.inspect(42).reason,'no_fixture_claim');
  });
}
integration('wallet debit snapshot contains no customer or raw reference',(d,p)=>{
  d.exec('PRAGMA query_only=OFF');try{creditOnly(d);}finally{d.exec('PRAGMA query_only=ON');}
  const r=read(d,42);assert.equal(r.status,'synthetic_snapshot_only');
  assert.equal('customer_id' in r.snapshot.scope.wallet_debit,false);
  assert.equal(JSON.stringify(r).includes('synthetic-private'),false);
  assert.equal(JSON.stringify(r).includes('credit-inv-42'),false);
  assert.equal(r.snapshot.scope.wallet_debit.same_customer,true);
});


 // Mixed settlement: a real prior gateway payment and a final wallet
 // debit of the remaining balance. All rows and amounts are synthetic.
function mixedCredit(d){
  d.exec("UPDATE payments SET gateway='credit',external_ref='credit-inv-42' WHERE id=82");
  d.prepare('INSERT INTO credit_ledger VALUES(?,?,?,?,?,?,?,?,?)').run(51,'App\\Models\\Invoice',42,-55000,'synthetic-private',1,'IRT','invoice_payment','2026-12-05T01:59:59Z');
}
function prepareMixed(d,p){
  d.exec('PRAGMA query_only=OFF');try{mixedCredit(d);}finally{d.exec('PRAGMA query_only=ON');}
  freeze(p);
}
integration('mixed final remainder is one purchase, not two',(d,p)=>{
  prepareMixed(d,p);
  const r=p.preview(d,42,cutover);
  assert.equal(r.status,'preview_only');assert.equal(r.value_cents,100);assert.equal(r.tax_cents,10);
  assert.equal(r.transaction_id,'invoice:42');
  const first=p.claim(d,42,cutover);assert.equal(first.status,'fixture_claimed_no_dispatch');
  assert.equal(p.claim(d,42,cutover).status,'outcome_unknown_no_retry');
  updateFixture(d,'UPDATE credit_ledger SET id=52');
  assert.equal(p.claim(d,42,cutover).reason,'immutable_dispatch_conflict');
});
for(const [name,sql,reason] of [
  ['wrong remaining debit','UPDATE credit_ledger SET amount=-55001','unverified_wallet_debit'],
  ['prior payment same time as debit',"UPDATE payments SET paid_at='2026-12-05T01:59:59Z' WHERE id=81",'mixed_credit_order_unverified'],
  ['prior payment same time as credit',"UPDATE payments SET paid_at='2026-12-05T02:00:00Z' WHERE id=81",'mixed_credit_order_unverified'],
  ['debit before gateway',"UPDATE credit_ledger SET created_at='2026-12-05T00:59:59Z'",'mixed_credit_order_unverified'],
  ['credit not final',"UPDATE payments SET paid_at='2026-12-05T01:59:59Z' WHERE id=82; UPDATE payments SET paid_at='2026-12-05T02:00:00Z' WHERE id=81",'mixed_credit_order_unverified'],
  ['second paid credit',"UPDATE payments SET gateway='credit' WHERE id=81",'multiple_credit_payments_unsupported'],
  ['second failed credit attempt',"UPDATE payments SET gateway='credit' WHERE id=83",'multiple_credit_payments_unsupported'],
  ['partial tax rounding gap','UPDATE invoices SET tax=10001,discount=10001','aggregate_ledger_mismatch'],
  ['reconciliation overlap','INSERT INTO marketing_payment_reconciliations VALUES(81,42)','non_sale_or_reconciliation_evidence']
]){
  integration('mixed '+name,(d,p)=>{
    prepareMixed(d,p);updateFixture(d,sql);
    assert.equal(p.claim(d,42,cutover).reason,reason);
    assert.equal(p.inspect(42).reason,'no_fixture_claim');
  });
}

console.log(integrated+' integrated snapshot, FX and dispatch fixture scenarios passed (no send)');
