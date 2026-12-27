const test=require('node:test');const assert=require('node:assert/strict');const vm=require('node:vm');
const {patchProcessor,reconciliation,payloadExpression}=require('./chat-leads-console.cjs');
test('callback serializes arbitrary customer strings safely and uses stable row identity',()=>{
 const row={id:73,ticket:'SN-123456',name:'Customer "quoted"',phone:'09120000000',email:'a@example.test',locale:'fa',request:'نیاز ERP\n<script>" & test',createdAt:'2026-10-25T10:00:00Z'};
 const raw=payloadExpression.slice(3,-3).trim(); const p=JSON.parse(vm.runInNewContext(raw,{$json:row}));
 assert.equal(p.external_id,'chat_leads:73');assert.equal(p.summary,row.request);assert.equal(p.name,row.name);assert.equal(p.notify,true);assert.equal(p.occurred_at,row.createdAt);
 assert.equal(JSON.parse(vm.runInNewContext(raw,{$json:{id:74,locale:'invalid'}})).locale,'fa');
});
test('processor preserves every original node and downstream email/SMS/result edge',()=>{
 const before={name:'processor',nodes:[{name:'Save Lead'},{name:'Internal Lead Email'},{name:'Result'}],connections:{'Save Lead':{main:[[{node:'Internal Lead Email',type:'main',index:0}]]},'Internal Lead Email':{main:[[{node:'Result',type:'main',index:0}]]}},settings:{executionOrder:'v1',binaryMode:'separate',availableInMCP:true}};
 const result=patchProcessor(before,'credential-ref');assert.deepEqual(result.nodes.slice(0,-1),before.nodes);assert.deepEqual(result.connections['Internal Lead Email'],before.connections['Internal Lead Email']);assert.deepEqual(result.connections['Sync Console Lead'],before.connections['Save Lead']);assert.equal(result.nodes.at(-1).onError,'continueRegularOutput');assert.equal(before.nodes.length,3);
 assert.equal(result.settings.binaryMode,undefined);assert.equal(result.settings.availableInMCP,true);assert.equal(result.nodes.at(-1).parameters.options.redirect.redirect.followRedirects,false);
 assert.throws(()=>patchProcessor(result,'ref'),/Already installed/);assert.throws(()=>patchProcessor({...before,connections:{}},'ref'),/Unexpected/);
});
test('reconciliation reads durable rows and uses credential-backed callback without customer messages',()=>{
 const w=reconciliation('credential-ref');assert.equal(w.nodes[0].parameters.rule.interval[0].minutesInterval,5);assert.equal(w.nodes[1].parameters.returnAll,true);assert.equal(w.nodes[1].parameters.operation,'get');assert.equal(w.nodes[2].credentials.httpHeaderAuth.id,'credential-ref');assert.equal(w.nodes[2].onError,undefined);
 assert.equal(w.nodes.filter(n=>/emailSend|sms|agent/.test(n.type)).length,0);assert(!JSON.stringify(w).includes('Bearer '));
});

function syncTest() {
 const w=reconciliation('ref');
 const state={};
 const rows=Array.from({length:133},(_,i)=>({json:{id:i+1,name:'private'}}));
 const run=(i,input,prior=[])=>vm.runInNewContext('(function(){'+w.nodes[i].parameters.jsCode+'})()',{
   $input:{all:()=>input},$getWorkflowStaticData:()=>state,
   $:name=>{assert.equal(name,'Pending Console Leads');return {all:()=>prior}},
   Date:{now:()=>clock}
 });
 let clock=1800000000000;
 const queue=()=>run(3,rows);
 const ok={json:{ok:true,created:false,reference:'CHAT-1'}};
 return {state,rows,w,queue,ok,ack:(pending,input)=>run(4,input,pending),advance:n=>clock+=n};
}
test('a complete acknowledgement suppresses repeated history but never new rows',()=>{
 const {state,rows,w,queue,ok,ack,advance}=syncTest();
 assert.equal(w.connections['Read Saved Chat Leads'].main[0][0].node,'Pending Console Leads');
 assert.equal(w.connections['Pending Console Leads'].main[0][0].node,'Sync Console Lead');
 assert.equal(w.connections['Sync Console Lead'].main[0][0].node,'Confirm Console Leads');
 const batch=queue(); assert.equal(batch.length,133);
 ack(batch,batch.map(()=>ok));assert.equal(queue().length,0);
 assert.equal(JSON.stringify(state).includes('private'),false);
 rows.push({json:{id:502}}); assert.equal(queue().length,1); assert.equal(queue()[0].pairedItem.item,133);
 ack(queue(),[{json:{...ok.json,created:true}}]);assert.equal(queue().length,0);
 advance(300000);assert.ok(queue().length<=2);advance(86400000);assert.equal(queue().length,134);
});
test('partial, malformed and failed callbacks remain retryable without changing receipts',()=>{
 const {state,queue,ok,ack,rows}=syncTest();const batch=queue();
 for (const bad of [[],[ok],batch.map(()=>({json:{ok:false}})),batch.map(()=>({json:{ok:true,created:true}}))]){
   assert.throws(()=>ack(batch,bad),/acknowledgement/);assert.deepEqual(state,{});assert.equal(queue().length,133);
 }
 rows.push(rows[0]);assert.throws(()=>queue(),/identity/);rows.pop();
 rows.push({json:{id:'__proto__'}});assert.throws(()=>queue(),/identity/);
});
