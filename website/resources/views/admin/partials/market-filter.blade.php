@php
    $types = match($tab){
        'products'=>$products->filter(fn($p)=>$p->group)->mapWithKeys(fn($p)=>[$p->group=>$p->groupLabel()]),
        'servers'=>$servers->mapWithKeys(fn($s)=>[$s->type=>$s->typeLabel()]),
        default=>collect($report['rows'])->pluck('group','group'),
    };
@endphp
<div class="mk-filter" data-mk-filter>
  <input type="search" data-query aria-label="{{ __('market.search') }}" placeholder="{{ __('market.search') }}">
  <select data-type aria-label="{{ __('market.groupsAll') }}">
    <option value="">{{ __('market.groupsAll') }}</option>
    @foreach($types as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
  </select>
  <select data-kind aria-label="{{ __('market.status') }}">
    <option value="">{{ __('market.all') }}</option>
    @foreach(($tab==='market'?['below','band','above','limited','missing']:['active','off']) as $kind)
      <option value="{{ $kind }}">{{ __('market.'.$kind) }}</option>
    @endforeach
  </select>
  <span aria-live="polite"><b data-n></b> {{ __('market.showing') }}</span>
  <div data-none hidden>{{ __('market.empty') }}</div>
</div>
