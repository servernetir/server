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
    +"CREATE TABLE payments(id INTEGER,invoice_id INTEGER,customer_id INTEGER,currency_code TEXT,status TEXT,amount INTEGER,gateway TEXT,paid_at TEXT,external_ref TEXT);"
    +"CREATE TABLE business_ledger(id INTEGER,source_type TEXT,source_id INTEGER,kind TEXT,direction TEXT,currency_code TEXT,amount INTEGER,category TEXT,created_by INTEGER,occurred_at TEXT,note TEXT);"
    +"CREATE TABLE marketing_payment_reconciliations(payment_id INTEGER,invoice_id INTEGER);"
    +"CREATE TABLE credit_ledger(id INTEGER,source_type TEXT,source_id INTEGER,amount INTEGER,note TEXT);"
    +"CREATE TABLE invoice_items(id INTEGER,invoice_id INTEGER,quantity INTEGER,line_total INTEGER,discount INTEGER,tax_amount INTEGER,title TEXT);"
    +"INSERT INTO invoices VALUES(42,1,'service','paid','IRT',110000,10000,10000,110000,110000,'2026-12-05T00:00:00Z','2026-12-05T02:00:00Z',7,NULL,'synthetic-private');"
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
check('domain overlap',d=>d.exec('UPDATE invoices SET domain_id=10'),expect('unsupported_invoice_scope'));
check('partial',d=>d.exec("UPDATE invoices SET status='partial'"),expect('unsupported_invoice_scope'));
check('foreign customer',d=>d.exec('UPDATE payments SET customer_id=2 WHERE id=81'),expect('ambiguous_payment_attempt'));
check('pending',d=>d.exec("UPDATE payments SET status='pending' WHERE id=83"),expect('ambiguous_payment_attempt'));
check('failed with paid time',d=>d.exec("UPDATE payments SET paid_at='2026-12-05T02:00:00Z' WHERE id=83"),expect('ambiguous_payment_attempt'));
check('failed attempt ledger',d=>d.prepare('UPDATE business_ledger SET source_id=? WHERE id=1').run(83),expect('ledger_on_nonpaid_attempt'));
check('reconciliation linked by payment despite wrong invoice',d=>d.exec('INSERT INTO marketing_payment_reconciliations VALUES(81,99)'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('reconciliation linked by invoice',d=>d.exec('INSERT INTO marketing_payment_reconciliations VALUES(99,42)'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
for(const [type,source] of [['Payment',81],['Payment',83],['Invoice',42],['Service',7]]){
  check('related credit '+type+source,d=>d.prepare('INSERT INTO credit_ledger VALUES(?,?,?,?,?)').run(1,'App\\Models\\'+type,source,1,'synthetic-private'),expect('related_credit_evidence'));
}
check('invoice refund',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Invoice',42,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('service refund',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Service',7,'refund','out','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('invoice credit sale',d=>d.prepare('INSERT INTO business_ledger VALUES(?,?,?,?,?,?,?,?,?,?,?)').run(9,'App\\Models\\Invoice',42,'revenue','in','IRT',1,null,null,'2026-12-05','synthetic-private'),r=>assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'non_sale_or_reconciliation_evidence'));
check('manual ledger',d=>d.exec('UPDATE business_ledger SET created_by=999 WHERE id=1'),r=>{assert.equal(r.snapshot.entries[0].created_by,1);assert.equal(match({...r.snapshot,...syntheticBoundary}).reason,'unexpected_ledger_entry');});
check('missing schema',d=>d.exec('DROP TABLE marketing_payment_reconciliations'),expect('snapshot_read_failed'));
check('missing lines',d=>d.exec('DELETE FROM invoice_items'),expect('unsupported_line_count'));
check('too many attempts',d=>d.exec("WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i+1 FROM n WHERE i<101) INSERT INTO payments SELECT i+100,42,1,'IRT','expired',1,'bale',NULL,NULL FROM n"),expect('unsupported_attempt_count'));
check('unsafe integer',d=>d.exec('UPDATE invoices SET subtotal=9007199254740993'),expect('snapshot_read_failed'));
check('unrelated rows ignored',d=>d.prepare('INSERT INTO credit_ledger VALUES(?,?,?,?,?)').run(1,'App\\Models\\Invoice',999,1,'synthetic-private'),r=>assert.equal(r.status,'synthetic_snapshot_only'));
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
