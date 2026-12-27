// Pass a private directory of Blade-rendered fixtures, named <locale>-<mode>.html.
// Test calendar math, visible text and generated exports without calling analytics.
import fs from 'node:fs';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import path from 'node:path';
const dir=process.argv[2];
let pairs=0, pages=0;
for(const lang of ['fa','en','ar','tr','ru','az','fr']){
 for(let mode=0;mode<4;mode++){
  const html=fs.readFileSync(path.join(dir,lang+'-'+mode+'.html'),'utf8');
  const src=html.match(/<script>\s*([\s\S]*?)<\/script>/)[1];
  new vm.Script(src);
  pages++;
  assert.equal(src.includes('function offerBirthday('),mode<2);
  if(mode>=2)continue;
  const script=src.slice(src.indexOf('function today()'),src.indexOf('function track('))
   +src.slice(src.indexOf('const agendaNames='),src.indexOf('function downloadAgenda('))
   +src.slice(src.indexOf('const B='),src.indexOf('const birthday=q('))
   +src.slice(src.indexOf('function symbols('),src.indexOf('function comparison('));
  const ctx=vm.createContext({lang,unit:86400000,assert,el:()=>({getContext:()=>({
    createLinearGradient:()=>({addColorStop(){}}),beginPath(){},fillRect(){},arc(){},fill(){},stroke(){},
    fillText(t){assert(!/\p{N}|undefined/u.test(t))}
  })})});
  const check=`
    let c=1;
    assert.equal(digits('۰۱٢٣۴۵۶٧٨۹'),'0123456789');
    const leap=day(2024,2,29), t=day(2026,12,27);
    assert.throws(()=>day(2023,2,29));
    assert.equal(numeric(span(leap,t).next,1),'2027/02/28');
    assert.equal(symbols(day(2025,3,21))[0][2],B.animals[5]);
    assert.equal(symbols(day(2025,3,20))[0][2],B.animals[4]);
    assert.equal(symbols(day(2000,1,6))[2][2],B.phases[0]);
    assert.equal(B.signs.length,12);assert.equal(B.animals.length,12);assert.equal(B.phases.length,8);
    const art=story(symbols(leap));assert.equal(art.width,1080);assert.equal(art.height,1920);
    assert(agenda([t],'20261227T010000Z',true).includes('SUMMARY:'+B.celebration+'\\r\\n'));
    assert(agenda([t],'20261227T010000Z').includes('DTEND;VALUE=DATE:20261228'));
    c=0;assert.throws(()=>day(1404,12,30));assert.equal(numeric(day(1403,12,30),1),'2025/03/20');
    for(c=0;c<3;c++){
      for(let i=0;i<24;i++){
        const a=leap-i*129,b=leap-i*235;
        const p=celebration(a,b,t),q=celebration(b,a,t);
        assert.equal(p.event,q.event);assert(p.l>=t&&p.r>=p.l&&p.r-p.l<=183);
        assert(Math.abs(2*p.event-p.l-p.r)<=1);
      }
    }
  `;
  vm.runInContext(script+check,ctx);pairs+=72;
 }
}
console.log({pages,pairs});
