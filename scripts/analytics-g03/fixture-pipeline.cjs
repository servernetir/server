'use strict';
// Integrated synthetic rehearsal only. No live adapter, sender, production
// authorization, persistent production path, network or Google receipt.
const {readSyntheticSnapshot}=require('./snapshot-reader.cjs');
const {createFixtureFxJournal}=require('./fx-observation.cjs');
const {createFixtureDispatchJournal}=require('./dispatch-journal.cjs');
const {matchSettlementEvidence}=require('./settlement-evidence.cjs');
const {projectSettledInvoice}=require('./purchase-preview.cjs');
const block=reason=>({status:'blocked',reason});

function createFixturePipeline(){
  const fx=createFixtureFxJournal();
  let dispatch, connection;
  try{
    dispatch=createFixtureDispatchJournal();
    connection=dispatch.open();
  }catch(error){
    try{dispatch?.destroy();}finally{fx.close();}
    throw error;
  }
  let closed=false;
  function collect(db,id,cutover){
    if(closed)return block('fixture_pipeline_closed');
    const snapshot=readSyntheticSnapshot(db,id);
    if(snapshot.status!=='synthetic_snapshot_only')return snapshot;
    const rate=fx.read(id);
    if(rate.status!=='fixture_frozen_fx_only')return rate;
    // Do not accept caller-supplied rows, completeness flags or frozen FX
    // through this boundary. Cutover is still explicitly synthetic; its
    // caller-supplied verification flag does not establish a real cutover.
    return {status:'fixture_pipeline_input',input:{
      ...snapshot.snapshot,
      cutover:{verified:cutover?.verified,legacy_disabled_at:cutover?.legacy_disabled_at},
      frozen_fx:rate.frozen_fx
    }};
  }
  function preview(db,id,cutover){
    const c=collect(db,id,cutover);
    if(c.status!=='fixture_pipeline_input')return c;
    const matched=matchSettlementEvidence(c.input);
    if(matched.status!=='matched_fixture_evidence')return matched;
    return projectSettledInvoice(matched.evidence);
  }
  function claim(db,id,cutover){
    const c=collect(db,id,cutover);
    return c.status==='fixture_pipeline_input'?connection.claim(c.input):c;
  }
  return {
    captureFx(input){return closed?block('fixture_pipeline_closed'):fx.freeze(input);},
    preview,claim,
    inspect(id){return closed?block('fixture_pipeline_closed'):connection.inspect(id);},
    resolveFixture(id,token,outcome){
      return closed?block('fixture_pipeline_closed'):connection.resolveFixture(id,token,outcome);
    },
    close(){
      if(closed)return;
      closed=true;
      try{dispatch.destroy();}finally{fx.close();}
    }
  };
}
module.exports={createFixturePipeline};
