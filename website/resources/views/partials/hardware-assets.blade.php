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
.sn-part-plate{display:grid;place-items:center;gap:16px;text-align:center;position:relative;max-width:90%;padding:1rem;overflow-wrap:anywhere;font-weight:600}
.sn-part-plate .icon{width:62px;height:62px;color:#408ade}.sn-part-plate strong{font:700 clamp(1.05rem,2.1vw,1.65rem)/1.45 ui-monospace,monospace;min-width:0;max-width:100%;unicode-bidi:plaintext}
.sn-guides{flex-wrap:wrap;margin:8px 0 24px}
@supports(content-visibility:auto){.sp-grid .sp-card:nth-child(n+7){content-visibility:auto;contain-intrinsic-size:auto 370px}}
@media(max-width:650px){.sp-shell .sp-grid{grid-template-columns:minmax(0,1fr)}.sp-shell .sp-cat-grid,.sp-shell .sp-gen-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.sp-cat-card,.sp-gen-card{overflow-wrap:anywhere;min-width:0}.sp-shell .sp-gen-top{flex-wrap:wrap;gap:4px}.sp-main .hw-pages{flex-wrap:wrap;gap:5px}.sp-main .hw-pages a{min-width:36px;min-height:40px}}
@media(max-width:420px){.sp-shell .sp-gen-grid{grid-template-columns:minmax(0,1fr)}}
</style>
@endpush
