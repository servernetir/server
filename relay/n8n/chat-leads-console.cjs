'use strict';
// Only registration metadata is sent. The n8n header-auth credential holds the secret.
const endpoint = 'https://console.servernet.cloud/api/internal/chat-leads';
const payloadExpression = "={{ JSON.stringify({external_id:'chat_leads:'+$json.id,ticket:String($json.ticket||'').slice(0,80),name:String($json.name||'').slice(0,120),phone:String($json.phone||'').slice(0,40),email:String($json.email||'').trim().slice(0,190),locale:['fa','en','tr'].includes($json.locale)?$json.locale:'fa',summary:String($json.request||'درخواست تماس از طریق دستیار سایت').slice(0,10000),occurred_at:$json.createdAt||null,notify:true}) }}";
function callback(credentialId) {
  return {
    id: 'servernet-console-chat-lead', name: 'Sync Console Lead',
    type: 'n8n-nodes-base.httpRequest', typeVersion: 4.2, position: [740, 180],
    retryOnFail: true, maxTries: 2, waitBetweenTries: 1000,
    parameters: {
      method: 'POST', url: endpoint, authentication: 'genericCredentialType', genericAuthType: 'httpHeaderAuth',
      sendHeaders: true, headerParameters: {parameters: [{name: 'Accept', value: 'application/json'}]},
      sendBody: true, specifyBody: 'json', jsonBody: payloadExpression,
      options: {timeout: 10000, redirect: {redirect: {followRedirects: false}}, batching: {batch: {batchSize: 1, batchInterval: 1000}}},
    },
    credentials: {httpHeaderAuth: {id: credentialId, name: 'ServerNet Console Chat Leads'}},
  };
}
function patchProcessor(workflow, credentialId) {
  const copy = JSON.parse(JSON.stringify(workflow));
  if (copy.nodes.some(n => n.name === 'Sync Console Lead')) throw Error('Already installed');
  const edges = copy.connections['Save Lead']?.main;
  if (!edges || edges.length !== 1 || edges[0].length !== 1 || edges[0][0].node !== 'Internal Lead Email') throw Error('Unexpected lead processor topology');
  const node = callback(credentialId);
  // Existing emails, SMS, and the final tool result keep their original chain.
  node.onError = 'continueRegularOutput';
  copy.nodes.push(node);
  copy.connections['Save Lead'].main = [[{node:node.name,type:'main',index:0}]];
  copy.connections[node.name] = {main:edges};
  const settings = {...(copy.settings || {})};
  delete settings.binaryMode; // Runtime metadata is read-only in the public API.
  return {name:copy.name,nodes:copy.nodes,connections:copy.connections,settings};
}
// Production n8n persists workflow static data only after a successful run.
// Keep only stable numeric row IDs and expiry times. An empty store safely replays.
function pendingRows() {
  const rows = $input.all();
  const receipts = $getWorkflowStaticData('global').chatLeadReceipts || {};
  const now = Date.now();
  const seen = new Set();
  const pending = [];
  for (const [index, item] of rows.entries()) {
    const id = String(item.json.id);
    if (!/^[1-9][0-9]{0,16}$/.test(id) || seen.has(id)) throw Error('Invalid chat lead identity');
    seen.add(id);
    const expires = receipts[id];
    if (Number.isSafeInteger(expires) && expires > now && expires <= now + 86400000) continue;
    pending.push({json:item.json, pairedItem:{item:index}});
  }
  return pending;
}
function confirmRows() {
  const rows = $('Pending Console Leads').all();
  const replies = $input.all();
  const now = Date.now();
  if (!rows.length || rows.length !== replies.length || !replies.every(({json:r}) =>
      r && r.ok === true && typeof r.created === 'boolean' && /^CHAT-[1-9][0-9]*$/.test(r.reference))) {
    throw Error('No complete console acknowledgement');
  }
  const state = $getWorkflowStaticData('global');
  const receipts = Object.fromEntries(Object.entries(state.chatLeadReceipts || {}).filter(([id,expires]) =>
      /^[1-9][0-9]{0,16}$/.test(id) && Number.isSafeInteger(expires) && expires > now && expires <= now + 86400000));
  // Distribute periodic repair reads across the 288 five-minute slots in a day.
  for (const {json:row} of rows) {
    const slot = Number(row.id) % 288;
    const current = Math.floor(now / 300000);
    receipts[row.id] = (current + ((slot - current%288 + 287)%288 + 1)) * 300000;
  }
  state.chatLeadReceipts = receipts;
  return [{json:{confirmed:rows.length}}];
}
function codeStep(id,name,x,fn) {
  return {id,name,type:'n8n-nodes-base.code',typeVersion:2,position:[x,0],
    parameters:{mode:'runOnceForAllItems',jsCode:'return ('+fn.toString()+')();'}};
}
function reconciliation(credentialId) {
  return {
    name:'ServerNet Chat Leads — Console Reconciliation',
    nodes:[
      {id:'chat-sync-schedule',name:'Every Five Minutes',type:'n8n-nodes-base.scheduleTrigger',typeVersion:1.2,position:[0,0],parameters:{rule:{interval:[{field:'minutes',minutesInterval:5}]}}},
      {id:'chat-sync-rows',name:'Read Saved Chat Leads',type:'n8n-nodes-base.dataTable',typeVersion:1,position:[250,0],parameters:{operation:'get',dataTableId:{__rl:true,mode:'id',value:'uAkkCEvWgAQf87Z3'},returnAll:true}},
      {...callback(credentialId),position:[750,0]},
      codeStep('chat-sync-pending','Pending Console Leads',500,pendingRows),
      codeStep('chat-sync-receipt','Confirm Console Leads',1000,confirmRows),
    ],
    connections:{'Every Five Minutes':{main:[[{node:'Read Saved Chat Leads',type:'main',index:0}]]},'Read Saved Chat Leads':{main:[[{node:'Pending Console Leads',type:'main',index:0}]]},
      'Pending Console Leads':{main:[[{node:'Sync Console Lead',type:'main',index:0}]]},
      'Sync Console Lead':{main:[[{node:'Confirm Console Leads',type:'main',index:0}]]}},
    settings:{executionOrder:'v1'},
  };
}
module.exports={callback,patchProcessor,reconciliation,payloadExpression};
