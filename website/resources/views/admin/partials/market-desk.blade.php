@php
    $isMarket = $tab === 'market';
    $paths = ['products'=>'/admin/products','servers'=>'/admin/servers','market'=>'/admin/products/market'];
    $numbers = match($tab){
        'products'=>['count'=>$products->count(),'active'=>$products->where('is_active',true)->count(),'groups'=>$groups->count(),'off'=>$products->where('is_active',false)->count()],
        'servers'=>['countServers'=>$servers->count(),'active'=>$servers->where('status','active')->count(),'capacity'=>$servers->sum('services_count'),'rent'=>$servers->whereNull('monthly_cost')->count()],
        default=>['brands'=>$report['brands']??0,'samples'=>$report['samples']??0,'direct'=>$report['direct']??0,'below'=>collect($report['rows']??[])->where('status','below')->count()],
    };
@endphp
<div class="mk-top">
  <div class="mk-bar">
    <div><small>{{ __('market.admin') }}</small><h2>{{ __('market.'.($isMarket?'priceMonitor':'desk')) }}</h2></div>
    <div class="mk-actions">
    @if($isMarket)
      @if($report)<a class="mk-btn" href="/admin/products/market/export?report={{ $report['id'] }}">↓ {{ __('market.csv') }}</a>@endif
      <form method="post" action="/admin/products/market/collect">@csrf
        <button type="submit" class="mk-btn mk-fill" @disabled(in_array($state['status'],['queued','running']) && time()-$state['time']<900)>↻ {{ __('market.scan') }}</button>
      </form>
    @elseif(!$notReady)
      @if($tab==='products')<a class="mk-btn" href="#mk-bulk">{{ __('market.bulk') }}</a>@endif
      <a class="mk-btn mk-fill" href="#mk-add">＋ {{ __('market.'.($tab==='products'?'newProduct':'newServer')) }}</a>
    @endif
    </div>
  </div>
  <nav aria-label="{{ __('market.desk') }}" class="mk-tabs">
    @foreach($paths as $key=>$url)
      <a href="{{ $url }}" @if($key===$tab)aria-current="page"@endif>
        <svg class="icon" aria-hidden="true"><use href="#i-{{ ['products'=>'box','servers'=>'server','market'=>'coins'][$key] }}"/></svg>
        {{ __('market.'.$key) }}
      </a>
    @endforeach
  </nav>
</div>
<div class="mk-kpis">
  @foreach($numbers as $key=>$num)
  <div><span>{{ __('market.'.$key) }}</span><strong @class(['mk-warn'=>in_array($key,['rent','below']) && $num>0])>{{ fa_num(number_format($num)) }}</strong></div>
  @endforeach
</div>
@include('admin.partials.market-style')
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const area=document.querySelector('[data-mk-filter]');
  if(!area)return;
  const by=k=>area.querySelector('[data-'+k+']');
  const norm=s=>s.toLowerCase().replace(/[۰-۹]/g,c=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(c)).replace(/[ي]/g,'ی').replace(/ك/g,'ک').replace(/[\s‌\-]/g,'');
  const rows=Array.from(document.querySelectorAll('[data-mk-row]'));
  function filter(){
    let n=0; const q=norm(by('query').value);
    for(const row of rows){
      const on=norm(row.dataset.search).includes(q)&&(!by('kind').value||row.dataset.state===by('kind').value)&&(!by('type').value||row.dataset.group===by('type').value);
      row.hidden=!on;
      if(row.nextElementSibling?.hasAttribute('data-mk-edit'))row.nextElementSibling.hidden=!on;
      if(on)n++;
    }
    by('n').textContent=n.toLocaleString(document.documentElement.lang);
    by('none').hidden=!!n;
  }
  area.addEventListener('input',filter);area.addEventListener('change',filter);filter();
  const focusPlan=()=>{
    if(!/^#mk-(peer|plan)-[a-z0-9-]+$/.test(location.hash))return;
    const target=document.getElementById(location.hash.slice(1));
    if(!target)return;
    if(target.matches('details.mk-plan'))target.open=true;
    target.scrollIntoView({block:'start',inline:'nearest'});
  };
  window.addEventListener('hashchange',focusPlan);focusPlan();
});
</script>
