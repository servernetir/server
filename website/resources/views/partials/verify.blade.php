@push('head')
<style>
.snv{display:grid;gap:22px;line-height:1.75;overflow-wrap:anywhere;min-width:0}
.snv-hero,.snv-steps article,.snv-price{border:1px solid var(--line);border-radius:24px;padding:clamp(20px,3vw,48px);background:var(--surface)}
.snv-hero{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1fr);align-items:center;gap:32px;background:radial-gradient(ellipse at 92% 20%,#13bac022,transparent 58%),linear-gradient(120deg,#6277ee0c,var(--surface))}
.snv h1{font-size:clamp(1.7rem,3.35vw,3.4rem);line-height:1.22;letter-spacing:-.025em;margin:18px 0}
.snv h2{font-size:1.18rem;line-height:1.45;margin:10px 0}
.snv p{color:var(--muted);max-width:70ch;margin:0 auto 0 0}
.snv small,.snv-steps b{color:var(--info);font-weight:700}
.snv a{display:inline-flex;align-items:center;gap:14px;background:var(--grad);color:white;padding:13px 22px;border-radius:13px;font-weight:700;margin-block:22px 10px}
.snv .snv-review{font-size:.85rem}
.snv-device{display:grid;gap:20px;justify-items:center;max-width:380px;width:100%;margin:auto;border-radius:24px;background:linear-gradient(145deg,#172e49,#101728);color:#eafaff;border:1px solid #6aaaff52;padding:32px 12px;box-shadow:0 20px 50px #001c3d1a}
.snv-device svg{width:72px;color:#62e8dd}
.snv-device div{display:flex;gap:6px;max-width:100%}
.snv-device i{display:grid;place-items:center;width:clamp(24px,3.5vw,42px);height:52px;color:#70e6f4;border:1px solid #ffffff27;background:#ffffff09;border-radius:10px;font-size:1.7rem}
.snv-steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,245px),1fr));gap:18px}
.snv-steps article{padding:24px}
.snv-price{display:flex;gap:20px;flex-wrap:wrap;justify-content:space-between;align-items:center}
.snv-price>div{flex:1 1 400px}
.snv-price a{margin:0}
@media(max-width:850px){.snv-hero{grid-template-columns:1fr}.snv-device{padding:18px 12px;gap:12px}.snv-device svg{width:50px}}
</style>
@endpush
<section class="snv" lang="{{ $vl }}" dir="{{ $vl==='ar'?'rtl':'ltr' }}">
 <div class="snv-hero">
  <div>
   <small><bdi>ServerNet Verify</bdi> · {{ $vc['pilot'] }}</small>
   <h1>{{ $vc['title'] }}</h1><p>{{ $vc['lead'] }}</p>
   <a href="{{ $verifyLink }}">{{ $vc['cta'] }} ↗</a>
   <p class="snv-review">{{ $vc['review'] }}</p>
  </div>
  <div class="snv-device" dir="ltr" aria-hidden="true">
   <svg viewBox="0 0 64 68" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M32 4 57 13v19Q57 52 32 64 7 52 7 32V13Z"/><path d="m20 32 8 8 17-17"/></svg>
   <strong>ServerNet Verify</strong><div>@for($i=0;$i<6;$i++)<i>•</i>@endfor</div>
   <span>SMS　 ·　 WhatsApp</span>
  </div>
 </div>
 <div class="snv-steps">
  @foreach(['first','second','third'] as $step)
    <article><b dir="ltr">0{{ $loop->iteration }}</b><h2>{{ $vc[$step] }}</h2><p>{{ $vc[$step.'Text'] }}</p></article>
  @endforeach
 </div>
 @include('partials.verify-rates')
 <section class="snv-price"><div><h2>{{ $vc['price'] }}</h2><p>{{ $vc['priceText'] }}</p></div><a href="{{ $verifyLink }}">{{ $vc['cta'] }} ↗</a></section>
</section>
