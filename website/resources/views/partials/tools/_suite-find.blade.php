<div class="sx-find">
    <div class="docs-search">
        <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>
        <input type="search" dir="auto" id="wt-q" autocomplete="off" placeholder="{{ $sxSearch }}" aria-label="{{ $sxSearch }}" aria-controls="sx-results">
    </div>
    <div class="sx-quick" hidden>
        @foreach($suite === 'webtools' ? ['JSON','CSS','HTML','URL'] : ['BPMN', 'Remote', 'SEO'] as $term)
            <button type="button" dir="ltr" data-term="{{ $term }}">{{ $term }}</button>
        @endforeach
    </div>
    <div class="sx-controls">
        <button type="button" class="sx-button" data-reset hidden>{{ $sx['clear'] }}</button>
        <a class="sx-button" href="#sx-results" data-jump>{{ $sx['show'] }} <bdi id="sx-count">{{ $isFa ? fa_num($total) : $total }}</bdi> ↓</a>
        <span id="sx-status" role="status" data-none="{{ $sx['empty'] }}"></span>
    </div>
</div>
