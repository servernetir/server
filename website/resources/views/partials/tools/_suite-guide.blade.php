@php
    [$sxTo, $sxTitle] = match ($suite) {
        'dns', 'domain-ideas' => [lroute('tools','whois'), __('ui.tl_whois_t')],
        'blacklist' => [lroute('lookup','email'), __('ui.tb_email')],
        'network','email','ip' => [lroute('hub.dns'), __('ui.tb_dns')],
        'global-ping' => [lroute('lookup','global-http'), __('ui.tb_ghttp')],
        'global-http' => [lroute('lookup','pagespeed'), __('ui.tb_cwv')],
        'speedtest' => [lroute('lookup','global-ping'), __('ui.tb_gping')],
        'meet','remote' => [lroute('tools','speedtest'), __('ui.tb_spt')],
        'solutions' => [lroute('tools','meet'), __('ui.tl_meet_t')],
        'bpmn-designer' => [lroute('solutions.index'), __('ui.sol_h1')],
        default => [lroute('tools','seo'), __('ui.tl_seo_t')],
    };
@endphp
<aside class="sx-guide" id="sx-guide" aria-labelledby="sx-tip">
    <div><h2 id="sx-tip"><svg class="icon" aria-hidden="true"><use href="#i-sparkles"/></svg>{{ $sx['tip'] }}</h2>
    <p>{{ $sx['tips'][$suite] }}</p></div>
    <a class="sx-next" href="{{ $sxTo }}"><small>{{ $sx['next'] }}</small><b>{{ $sxTitle }} <svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg></b></a>
</aside>
