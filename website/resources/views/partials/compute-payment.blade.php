<section class="container cg-payment" id="compute-payment" aria-labelledby="compute-payment-heading">
  <div>
    <h2 id="compute-payment-heading">{{ __('compute-guide.'.$computeService.'_title') }}</h2>
    <p>{{ __('compute-guide.'.$computeService.'_body', ['hours' => $minHours ?? '']) }}</p>
    <p>{{ __('compute-guide.network') }}</p>
  </div>
  <div>
    <a class="btn btn-primary" href="{{ $computeService === 'gpu' ? '#gpu-configure' : '#configure' }}">{{ __('compute-guide.'.$computeService.'_action') }} ↑</a>
    @if($guideLink = \App\Support\ComputeGuide::cryptoUrl())
      <a href="{{ $guideLink }}#crypto-guide">{{ __('crypto-vps.how') }} ↗</a>
    @endif
  </div>
</section>
<style>
.cg-payment{display:flex;flex-wrap:wrap;align-items:center;gap:1.2rem 2rem;border:1px solid #5495e450;border-inline-start:4px solid #4187ea;padding:clamp(18px,3vw,34px);border-radius:20px;margin-block:2rem;background:linear-gradient(115deg,#4187ea12,#48c2b309);overflow-wrap:anywhere}
.cg-payment>div:first-child{flex:1 1 32rem;min-width:0}.cg-payment>div+div{display:grid;gap:14px;text-align:center}.cg-payment h2{margin:0;font-size:clamp(1.2rem,2vw,1.65rem);line-height:1.4}.cg-payment p{line-height:1.75;margin:.4rem 0 0}.cg-payment a{white-space:normal}
</style>
