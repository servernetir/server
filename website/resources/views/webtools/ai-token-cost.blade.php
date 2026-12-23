@php
$v=$t['copy'];
$kind=array_search($slug,['comfyui-gpu-cost','ai-token-cost','vps-hourly-vs-monthly'],true);
$defaults=[[1,15,105,40],[1000,800,200,1,4],[0.05,20,160]][$kind];
$start=[2,9,17][$kind];
$base=app()->getLocale()==='fa' ? '/' : '/'.app()->getLocale().'/';
@endphp
<style>
#sncost{padding:clamp(12px,3vw,30px);border:1px solid #728cb750;border-radius:20px;background:linear-gradient(125deg,#4887f512,#14b89910)}
#sncost .fields,#sncost .results{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:18px;margin-block:20px}
#sncost label{display:flex;flex-direction:column;justify-content:space-between;gap:8px;font-size:15px}
#sncost input{width:100%;box-sizing:border-box;font:600 18px system-ui;color:inherit;background:#8399b412;padding:12px;border:1px solid #8299ba80;border-radius:10px}
#sncost .results{background:#10243e;color:white;border-radius:15px;padding:20px}
#sncost output{display:block;color:#70f0d7;font:700 clamp(19px,3vw,28px) system-ui;margin-top:8px;overflow-wrap:anywhere}
</style>
<div id="sncost">
<p>{{ $v[22] }}</p>
<div class="fields">
@foreach($defaults as $j=>$num)
<label>{{ $v[$start+$j] }}<input type="number" dir="ltr" required min="{{ ($kind===0 && $j===3)||($kind===1 && $j===0)?1:($kind===2 && $j===0?'0.000000001':0) }}" max="{{ $kind===2 && $j===2?744:1000000000000 }}" step="{{ ($kind===0 && $j===3)||($kind===1 && $j===0)?1:'any' }}" value="{{ $num }}"></label>
@endforeach
</div>
<div class="results" aria-live="polite">
@foreach(($kind===2?[$v[17].' × '.$v[19],$v[18],$v[20]]:[$v[21],$v[$kind===0?6:14]]) as $label)
<div>{{ $label }}<output dir="ltr"></output></div>
@endforeach
</div>
<div style="display:flex;gap:1rem;flex-wrap:wrap">
<button type="button" class="btn btn-glass">{{ $v[23] }}</button>
<a class="btn btn-primary" href="{{ $base.(['gpu','ai','vps/hourly'][$kind]) }}">{{ $v[24] }}</a>
</div>
</div>
<script>
(()=>{
const root=document.getElementById('sncost'), k={{ $kind }}, fields=[...root.querySelectorAll('input')],fmt=new Intl.NumberFormat(document.documentElement.lang,{maximumSignificantDigits:9});
function update(){
const [a,b,c,d,e]=fields.map(x=>x.valueAsNumber),ok=fields.every(x=>x.validity.valid);
const gpu=a*(b+c)/60,api=(b*d+c*e)/1000000;
const values=k===0?[gpu,gpu/d]:k===1?[a*api,api]:[a*c,b,b/a];
root.querySelectorAll('output').forEach((el,i)=>el.value=ok?fmt.format(values[i]):'—');
}
root.addEventListener('input',update);
root.querySelector('button').onclick=()=>{fields.forEach(x=>x.value=x.defaultValue);update()};
update();
})();
</script>
