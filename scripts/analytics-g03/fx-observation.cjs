'use strict';
// Rehearsal only: owns its own synthetic in-memory SQLite journal.
// No production adapter, network, credentials, rate refresh or dispatch.
const {DatabaseSync}=require('node:sqlite');
const block=reason=>({status:'blocked',reason});
const pos=n=>Number.isSafeInteger(n)&&n>0;
const fields=['at','currency','rate_toman','source','source_at','source_item','unit'];
const maxAge=48*60*60*1000;
function utc(v){
  if(typeof v!=='string')return null;
  const m=/^(\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d)(Z|[+-]\d\d:\d\d)$/.exec(v);
  if(!m)return null;
  const wall=Date.parse(m[1]+'Z');
  if(!Number.isFinite(wall)||new Date(wall).toISOString()!==m[1]+'.000Z')return null;
  if(m[2]!=='Z'&&(+m[2].slice(1,3)>14||+m[2].slice(4)>59||(+m[2].slice(1,3)===14&&+m[2].slice(4)!==0)))return null;
  const t=Date.parse(v);
  if(!Number.isFinite(t))return null;
  const out=new Date(t).toISOString();
  return /^\d{4}-/.test(out)?out.replace('.000Z','Z'):null;
}
function validateFixtureCapture(input){
  if(!input||!pos(input.invoice_id))return block('invalid_invoice_identity');
  const paid=utc(input.paid_at),captured=utc(input.captured_at);
  // A later observation cannot be represented as a contemporaneous freeze.
  // Caller-provided times are synthetic, NOT evidence of a trusted live clock.
  if(!paid||!captured||captured!==paid)return block('not_contemporaneous_capture');
  if(input.setting_key!=='fx_last_usd'||input.origin!=='committed_setting_fixture')
    return block('unsupported_quote_origin');
  if(typeof input.setting_json!=='string'||input.setting_json.length>4096)
    return block('invalid_quote_shape');
  let q;
  try{q=JSON.parse(input.setting_json);}catch{return block('invalid_quote_shape');}
  if(!q||typeof q!=='object'||Array.isArray(q)||Object.keys(q).sort().join(',')!==fields.join(','))
    return block('invalid_quote_shape');
  // ExchangeRate::refreshLocked persists exactly this producer row.
  // Prepared/cache-only values and last-known display wrappers are not a durable capture.
  if(q.source!=='navasan.net'||q.source_item!=='usd_shakhs'||q.currency!=='USD'||q.unit!=='IRT'||
    !pos(q.rate_toman)||q.rate_toman<20000||q.rate_toman>5000000)return block('invalid_quote_provenance');
  const upstream=utc(q.source_at),observed=utc(q.at);
  if(!upstream||!observed||upstream>observed||observed>captured||
    Date.parse(captured)-Date.parse(upstream)>maxAge)return block('invalid_quote_time');
  return {status:'fixture_capture_valid',frozen_fx:{
    invoice_id:input.invoice_id,frozen_at:paid,
    quote:{source:'navasan.net',source_item:'usd_shakhs',currency:'USD',unit:'IRT',
      rate_toman:q.rate_toman,source_at:upstream,at:observed}
  }};
}
function createFixtureFxJournal(){
  const db=new DatabaseSync(':memory:');
  db.exec('CREATE TABLE frozen_fx(invoice_id INTEGER PRIMARY KEY, evidence TEXT NOT NULL)');
  const find=db.prepare('SELECT evidence FROM frozen_fx WHERE invoice_id=?');
  const insert=db.prepare('INSERT INTO frozen_fx(invoice_id,evidence) VALUES(?,?) ON CONFLICT(invoice_id) DO NOTHING');
  let closed=false;
  function read(id){
    if(closed)return block('journal_closed');
    if(!pos(id))return block('invalid_invoice_identity');
    try{
      const row=find.get(id);
      return row?{status:'fixture_frozen_fx_only',frozen_fx:JSON.parse(row.evidence)}:block('missing_historical_capture');
    }catch{return block('fixture_read_failed');}
  }
  function freeze(input){
    if(closed)return block('journal_closed');
    const candidate=validateFixtureCapture(input);
    if(candidate.status!=='fixture_capture_valid')return candidate;
    const fx=candidate.frozen_fx,body=JSON.stringify(fx);
    let own=false;
    try{
      db.exec('BEGIN IMMEDIATE');own=true;
      const changes=insert.run(fx.invoice_id,body).changes;
      const stored=find.get(fx.invoice_id);
      if(!stored||stored.evidence!==body){
        db.exec('ROLLBACK');own=false;
        return block('immutable_capture_conflict');
      }
      db.exec('COMMIT');own=false;
      return {status:changes===1?'fixture_capture_created':'fixture_capture_unchanged',frozen_fx:JSON.parse(body)};
    }catch{
      if(own)try{db.exec('ROLLBACK');}catch{closed=true;try{db.close();}catch{}}
      return block('fixture_capture_failed');
    }
  }
  return {read,freeze,close(){if(!closed){db.close();closed=true;}}};
}
module.exports={validateFixtureCapture,createFixtureFxJournal};
