'use strict';
// Synthetic dispatch-state rehearsal only. No external path, sender, production
// integration, runtime authority, network, or Google acceptance.
const {DatabaseSync}=require('node:sqlite');
const {createHash,randomUUID}=require('node:crypto');
const fs=require('node:fs'),os=require('node:os'),path=require('node:path');
const {matchSettlementEvidence}=require('./settlement-evidence.cjs');
const {projectSettledInvoice}=require('./purchase-preview.cjs');
const block=reason=>({status:'blocked',reason});
const canonical=v=>Array.isArray(v)?v.map(canonical):v&&typeof v==='object'?
  Object.fromEntries(Object.keys(v).sort().map(k=>[k,canonical(v[k])])):v;
const digest=v=>createHash('sha256').update(JSON.stringify(canonical(v))).digest('hex');
function candidate(input){
  try{
    const matched=matchSettlementEvidence(input);
    if(matched.status!=='matched_fixture_evidence')return block(matched.reason);
    const e=matched.evidence;
    const projected=projectSettledInvoice(e);
    if(projected.status!=='preview_only')return block(projected.reason);
    // Keep only an immutable fingerprint, never the invoice, quote or payload.
    // Bind the normalized evidence and exact payment identity set, not just
    // rounded USD cents; a changed quote that rounds alike is still a conflict.
    const normalized={...e,lines:[...e.lines].sort((a,b)=>a.id-b.id)};
    const payments=input.payments.map(p=>({id:p.id,amount:p.amount,
      paid_at:new Date(p.paid_at).toISOString(),gateway:p.gateway})).sort((a,b)=>a.id-b.id);
    // The matcher returns monetary totals, not source ledger row identities or
    // invoice issue time. Bind these validated facts as well so replacing a
    // ledger row or moving the issuance instant cannot look like an exact retry.
    // Only the fingerprint is persisted; unrelated row metadata is excluded.
    const ledgerRows=input.entries.map(r=>({id:r.id,source_id:r.source_id,
      kind:r.kind,amount:r.amount,occurred_at:r.occurred_at})).sort((a,b)=>a.id-b.id);
    return {status:'fixture_candidate',id:e.invoice.id,fingerprint:digest({
      contract:'g03-fixture-v2',legacy_disabled_at:new Date(input.cutover.legacy_disabled_at).toISOString(),
      invoice_issued_at:new Date(input.invoice.issued_at).toISOString(),
      // Only already-validated wallet debit identity and facts, never customer data.
      walletDebit:input.scope.wallet_debit==null?null:(({id,source_type,source_id,currency_code,amount,reason,created_at})=>({id,source_type,source_id,currency_code,amount,reason,created_at:new Date(created_at).toISOString()}))(input.scope.wallet_debit),
      evidence:normalized,payments,ledgerRows,projected
    })};
  }catch{return block('fixture_candidate_invalid');}
}
function createFixtureDispatchJournal(){
  const dir=fs.mkdtempSync(path.join(os.tmpdir(),'g03-dispatch-fixture-'));
  const filename=path.join(dir,'state.sqlite');
  const connections=new Set();
  let destroyed=false;
  const init=new DatabaseSync(filename);
  try{
    init.exec("PRAGMA journal_mode=WAL; PRAGMA synchronous=FULL; CREATE TABLE claims(invoice_id INTEGER PRIMARY KEY, fingerprint TEXT NOT NULL, token TEXT NOT NULL UNIQUE, state TEXT NOT NULL CHECK(state IN ('claimed','unknown','fixture_confirmed')))");
  }finally{init.close();}
  function open(){
    if(destroyed)throw new Error('fixture destroyed');
    const db=new DatabaseSync(filename);
    db.exec('PRAGMA busy_timeout=1000; PRAGMA synchronous=FULL');
    let closed=false;
    const find=db.prepare('SELECT fingerprint,token,state FROM claims WHERE invoice_id=?');
    const insert=db.prepare("INSERT INTO claims VALUES(?,?,?,'claimed') ON CONFLICT(invoice_id) DO NOTHING");
    const finish=db.prepare("UPDATE claims SET state=? WHERE invoice_id=? AND token=? AND state='claimed'");
    const observe=row=>row?{status:row.state==='fixture_confirmed'?'fixture_confirmed_no_dispatch':'outcome_unknown_no_retry'}:
      block('no_fixture_claim');
    function inspect(id){
      if(closed)return block('fixture_closed');
      if(!Number.isSafeInteger(id)||id<=0)return block('invalid_invoice_identity');
      try{return observe(find.get(id));}catch{return block('fixture_read_failed');}
    }
    function claim(input){
      if(closed)return block('fixture_closed');
      const c=candidate(input);
      if(c.status!=='fixture_candidate')return c;
      const token=randomUUID();
      let own=false;
      try{
        db.exec('BEGIN IMMEDIATE');own=true;
        const changes=insert.run(c.id,c.fingerprint,token).changes;
        const row=find.get(c.id);
        if(!row||row.fingerprint!==c.fingerprint){
          db.exec('ROLLBACK');own=false;
          return block('immutable_dispatch_conflict');
        }
        db.exec('COMMIT');own=false;
        // Only a successful first commit grants a simulated claim. A lost
        // response must be reconciled, never grant a new token on retry.
        return changes===1?{status:'fixture_claimed_no_dispatch',invoice_id:c.id,token}:observe(row);
      }catch{
        if(own)try{db.exec('ROLLBACK');}catch{close();}
        return block('fixture_claim_outcome_unknown');
      }
    }
    function resolveFixture(id,token,outcome){
      if(closed)return block('fixture_closed');
      if(!Number.isSafeInteger(id)||id<=0||typeof token!=='string'||
         !['unknown','fixture_confirmed'].includes(outcome))return block('invalid_fixture_resolution');
      try{
        const changes=finish.run(outcome,id,token).changes;
        return changes===1?observe(find.get(id)):block('claim_token_or_state_mismatch');
      }catch{return block('fixture_resolution_outcome_unknown');}
    }
    function close(){
      if(!closed){closed=true;connections.delete(close);db.close();}
    }
    connections.add(close);
    return {claim,inspect,resolveFixture,close};
  }
  return {open,destroy(){
    if(destroyed)return;
    for(const close of [...connections])close();
    destroyed=true;fs.rmSync(dir,{recursive:true,force:true});
  }};
}
module.exports={createFixtureDispatchJournal};
