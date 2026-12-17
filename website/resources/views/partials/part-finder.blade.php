@push('head')
<style>
  #part-finder,#part-results{scroll-margin-top:8rem}
  #part-finder .hw-selects{grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));max-width:42rem}
  #part-finder.hw-guide{border-radius:22px;border:1px solid #477fbd45;padding:clamp(16px,2.4vw,32px);background:linear-gradient(125deg,#327beb10,transparent 58%,#00aa9812);margin-top:0;box-shadow:0 12px 35px #0e345008}
  .sn-finder-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  #part-finder .sn-finder-head h2{margin:0;font-size:clamp(1.15rem,2vw,1.58rem);line-height:1.55}
  .sn-total{padding:.32rem .8rem;border-radius:20px;background:#15826b16;border:1px solid #15826b44;font-size:.84rem;font-weight:650}
  .sn-total:before{content:"";display:inline-block;background:#169975;width:7px;height:7px;border-radius:50%;margin-inline-end:7px}
  #part-finder-help{margin:8px 0 16px}
  #part-finder .hw-search{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:9px;max-width:none;margin:7px 0 15px}
  #part-finder .hw-search input,#part-finder .hw-selects select{min-width:0;width:100%;height:48px;border-radius:12px;font:inherit;padding-inline:14px}
  #part-finder .hw-search input{font-size:16px;height:54px}
  #part-finder .hw-search .btn{min-height:48px;border-radius:12px}
  #part-finder .hw-selects{max-width:none;gap:14px}
  #part-finder :focus-visible{outline:3px solid #408aec;outline-offset:3px}
  .sn-usecases{display:flex;gap:5px 13px;flex-wrap:wrap;margin:15px 0 7px;font:600 .8rem/2 system-ui}
  .sn-usecases a{border-bottom:1px dotted currentColor;color:inherit}
  #part-finder .hw-related-links{gap:7px;margin:12px 0 0;flex-wrap:wrap}
  #part-finder .hw-related-links a{min-height:36px;border-radius:10px;font-weight:600}
  .sn-parts-intro .sp-lead{max-width:76ch;line-height:1.85}
  @media(max-width:620px){#part-finder .hw-search{grid-template-columns:100%}#part-finder .hw-selects{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}#part-finder .hw-selects label{min-width:0;font-size:.83rem}#part-finder .hw-selects select{font-size:16px;padding-inline:6px}#part-finder .sn-finder-head{gap:6px}#part-finder-help{font-size:.875rem}.sn-parts-intro{padding-block:18px}}
  @media(max-width:375px){#part-finder .hw-selects{grid-template-columns:100%}}
</style>
@endpush
<section class="hw-guide" id="part-finder" aria-labelledby="part-finder-heading">
  <div class="sn-finder-head">
    <h2 id="part-finder-heading">{{ __('part_finder.heading') }}</h2>
    <span class="sn-total">{{ __('ui.parts_count', ['count' => fa_num(array_sum(array_column($categories, 'count')))]) }}</span>
  </div>
  <p id="part-finder-help">{{ __('part_finder.intro') }}</p>
  <form method="get" action="{{ lroute('parts.index').'#part-finder' }}" role="search" aria-labelledby="part-finder-heading">
    <label for="part-finder-q">{{ __('part_finder.label') }}</label>
    <div class="hw-search">
      <input autocapitalize="off" spellcheck="false" enterkeyhint="search" id="part-finder-q" type="search" name="q" dir="auto" maxlength="60" value="{{ $finderQuery }}"
             placeholder="{{ __('part_finder.example') }}" aria-describedby="part-finder-help">
      <button class="btn btn-primary" type="submit">
        <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>{{ __('part_finder.search') }}
      </button>
    </div>
    <div class="hw-selects">
      <label>{{ __('part_finder.category') }}
        <select name="category">
          <option value="">{{ __('part_finder.all_categories') }}</option>
          @foreach($categories as $key => $entry)
            <option value="{{ $key }}" @selected($finderCategory === $key)>{{ $entry['label'] }}</option>
          @endforeach
        </select>
      </label>
      <label>{{ __('part_finder.generation') }}
        <select name="gen">
          <option value="">{{ __('part_finder.all_generations') }}</option>
          @foreach($generations as $key => $entry)
            <option value="{{ $key }}" @selected($finderGeneration === $key)>{{ lc($entry['name']) }}</option>
          @endforeach
        </select>
      </label>
    </div>
  </form>
  @if(!$finderFiltered)
    <nav class="sn-usecases" aria-label="{{ __('part_finder.example') }}">
      @foreach(['DL380 Gen12','DL360 Gen11','Xeon Gold','DDR5','NVMe','L40S'] as $term)
        <a dir="ltr" href="{{ lroute('parts.index').'?q='.rawurlencode($term).'#part-results' }}">{{ $term }}</a>
      @endforeach
    </nav>
  @endif
  @if($finderFiltered)
    <nav class="hw-related-links" aria-label="{{ __('part_finder.heading') }}">
      <a href="{{ lroute('parts.index').'#part-finder' }}">{{ __('part_finder.reset') }}</a>
    </nav>
  @endif
  @if($finderInvalid)
    <p class="hw-note" role="status">{{ __('part_finder.too_short') }}</p>
  @elseif($finderResults === null)
    <nav class="hw-related-links" aria-label="{{ __('part_finder.shortcuts') }}">
      @foreach(array_reverse($generations, true) as $key => $entry)
        <a dir="ltr" href="{{ lroute('servers.generation', $key) }}">HPE {{ ucfirst($key) }}</a>
      @endforeach
      <a href="{{ lroute('parts.category', 'ram') }}">{{ $categories['ram']['label'] }}</a>
      <a href="{{ lroute('parts.category', 'disk') }}">{{ $categories['disk']['label'] }}</a>
      <a href="{{ lroute('parts.category', 'gpu') }}">{{ $categories['gpu']['label'] }}</a>
    </nav>
  @endif
</section>
@if($finderResults !== null)
  <section id="part-results" aria-labelledby="part-results-heading">
    <h2 class="sp-h2" id="part-results-heading">{{ __('part_finder.results', ['count' => fa_num($finderResults->total())]) }}</h2>
    @if($finderGeneration)
      <p class="hw-note">{{ __('part_finder.generation_note') }}</p>
    @endif
    @forelse($finderResults as $part)
      @if($loop->first)<div class="sp-grid">@endif
      @include('partials.part-card', ['part' => $part, 'compare' => true])
      @if($loop->last)</div>@endif
    @empty
      <p class="sp-empty">{{ __('part_finder.no_results') }}
        <a href="{{ lroute('contact').'#form' }}">{{ __('part_finder.ask_sourcing') }}</a>
      </p>
    @endforelse
    @include('partials.hardware-pagination', ['pagination' => $finderResults])
  </section>
@endif
