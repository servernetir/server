@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/hardware-shop.css') }}?v=20261014-2">
<link rel="stylesheet" href="{{ asset('assets/css/datacenter-equipment.css') }}?v=20261124-1">
<style>
.sp-main,.sp-grid>.sp-card,.sp-card-main{min-width:0}
.sp-card h3,.sp-card .sp-tag,.sp-detail-name,.pv-specs td{overflow-wrap:anywhere}
.sp-card .sp-card-foot{flex-wrap:wrap;gap:6px}
.sp-card .sp-price{font-variant-numeric:tabular-nums}
.sp-card .sp-cmp{min-height:42px}
.sp-card .sp-card-main:focus-visible,.sp-cat-card:focus-visible,.sp-gen-card:focus-visible{outline:3px solid #4991ef;outline-offset:-3px}
.sn-part-number{display:flex;justify-content:space-between;align-items:center;gap:8px;border-block-end:1px solid #3279c424;margin-bottom:.75rem;padding:.45rem 0 .85rem;font:600 .87rem/1.5 ui-monospace,monospace;overflow-wrap:anywhere}
.sn-part-number .icon{width:26px;height:26px;color:#3581cf;flex:none}
/* The sidebar's sticky top offset must not move this in-flow purchase panel. */
.pv .pv-info>.sp-buy{inset:auto;top:auto;min-width:0}
.pv .pv-buy-actions{grid-template-columns:minmax(0,1.4fr) minmax(0,1fr)}
.pv .pv-buy-actions>.btn{min-width:0;white-space:normal;text-align:center;overflow-wrap:anywhere;line-height:1.55}
.pv .pv-info .pv-price-note{font-size:.8rem;line-height:1.85}
.pv .pv-stage.pv-stage-empty:has(.sn-part-plate){
 aspect-ratio:auto;min-height:clamp(280px,32vw,460px);padding:clamp(18px,3vw,38px);
 background:radial-gradient(ellipse at 70% 8%,#ccf6ff80,transparent 58%),linear-gradient(145deg,#f8fcff,#e0ecf7);
}
.pv .sn-part-plate{
 display:grid;place-items:center;gap:12px;position:relative;isolation:isolate;text-align:center;
 width:min(100%,25rem);max-width:100%;min-width:0;overflow-wrap:anywhere;line-height:1.5;
 border:1px solid #c1d9e8;border-radius:20px;padding:clamp(18px,2.2vw,32px) 16px;
 background:linear-gradient(128deg,#fff,#f8fcffeb);color:#123758;box-shadow:0 12px 38px #20486e1a;
}
.pv .sn-part-plate>.icon{width:clamp(54px,5vw,72px);height:clamp(54px,5vw,72px);box-sizing:border-box;padding:12px;color:#0b6480;background:#e2f6fb;border:1px solid #c1e6f4;border-radius:18px}
.pv .sn-part-plate>span{font-size:.94rem;color:#175875;font-weight:700;max-width:100%}
.pv .sn-part-plate>span:empty{display:none}
.pv .sn-part-plate>strong{font:700 clamp(1.05rem,2.15vw,1.76rem)/1.4 ui-monospace,monospace;color:#092c4a;min-width:0;max-width:100%;unicode-bidi:plaintext}
.pv .sn-part-plate>strong+span{border-top:1px solid #dce8f2;width:85%;padding-top:12px;color:#175576;letter-spacing:.03em}
@media(max-width:520px){.pv .pv-info .pv-buy-actions{grid-template-columns:minmax(0,1fr)}.pv .pv-buy-actions>.btn{min-height:46px}.pv .sn-part-plate>strong{font-size:1.1rem}}
.sn-guides{flex-wrap:wrap;margin:8px 0 24px}
@supports(content-visibility:auto){.sp-grid .sp-card:nth-child(n+7){content-visibility:auto;contain-intrinsic-size:auto 370px}}
@media(max-width:650px){.sp-shell .sp-grid{grid-template-columns:minmax(0,1fr)}.sp-shell .sp-cat-grid,.sp-shell .sp-gen-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.sp-cat-card,.sp-gen-card{overflow-wrap:anywhere;min-width:0}.sp-shell .sp-gen-top{flex-wrap:wrap;gap:4px}.sp-main .hw-pages{flex-wrap:wrap;gap:5px}.sp-main .hw-pages a{min-width:36px;min-height:40px}}
@media(max-width:420px){.sp-shell .sp-gen-grid{grid-template-columns:minmax(0,1fr)}}
</style>
@endpush
