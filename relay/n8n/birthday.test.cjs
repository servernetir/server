const fs=require('node:fs'),crypto=require('node:crypto'), assert=require('node:assert/strict');
const run=new Function('$json',fs.readFileSync(process.argv[2]||__dirname+'/verify-and-map-template.js','utf8'));
const [relaySecret] = [crypto.randomBytes(32).toString("hex")];
function check(template,params,mobile='+989120000000'){
 const payload=Buffer.from(JSON.stringify({version:1,issued_at:Math.floor(Date.now()/1000),template,params,mobile})).toString('base64url');
 const envelope='SMS_RELAY_V1:'+payload+'.'+crypto.createHmac('sha256',relaySecret).update(payload).digest('hex');
 return run({body:{envelope},relaySecret,maxMessageAgeSeconds:180,ipPanelSenderNumber:'test'})[0].json;
}
const row=check('birthday_surprise',{name:'احسان',credit:'0',days:'1'});
assert.equal(row.valid,true);assert.equal(row.ipPanelBody.code,'iraz9p3fwjyum0w');
assert.deepEqual(row.ipPanelBody.params,{name:'احسان'});
assert.equal(check('birthday_surprise',{}).reason,'missing_param');
assert.equal(check('birthday_surprise',{name:'sample'},'').reason,'invalid_mobile');
assert.equal(check('otp',{code:'123456'}).valid,true);
assert.equal(check('welcome',{name:'user'}).valid,true);
console.log('OK: 7 isolated mapping checks');
