@push('head')
<style>
.sn-region{--rg-line:color-mix(in srgb,var(--text) 14%,transparent);--rg-tint:color-mix(in srgb,#679dff 9%,transparent);--rg-ink:color-mix(in srgb,var(--text) 56%,#4485ff);font-variant-numeric:tabular-nums}
.sn-region [hidden]{display:none!important}
.sn-region :is(section,[id]){scroll-margin-top:110px}
.sn-region :is(.container,.sn-cmetal>.container,.vpsc-plans>.container){width:94%;max-width:1660px;margin-inline:auto;padding-inline:0;min-width:0}
.sn-region :is(a,select,button,summary):focus-visible{outline:3px solid #e69e32;outline-offset:4px}
.sn-region .rg-front{padding-block:clamp(95px,8vw,127px) 0}
.rg-nav,.rg-locations,.rg-jump,.rg-actions,.rg-quote-top,.rg-buys,.rg-actions a,.rg-switch{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.rg-nav{font-size:13px;color:var(--muted);margin-block:0 18px}
.rg-nav a:hover,.rg-jump a:hover{text-decoration:underline;text-underline-offset:5px}
.rg-hero{display:grid;grid-template-columns:1.12fr 1fr;align-items:center;isolation:isolate;overflow:hidden;position:relative;border-radius:clamp(20px,2.5vw,36px);color:#f7fbff;background:radial-gradient(ellipse at 80% 25%,#223b86 0%,transparent 48%),linear-gradient(123deg,#091531 20%,#122551 65%,#0d1741);border:1px solid #6175b749;box-shadow:0 16px 50px -28px #0a184c80;--rg-pad:clamp(26px,4.8vw,84px)}
[dir=rtl] .rg-hero{background:radial-gradient(ellipse at 20% 25%,#223b86 0%,transparent 48%),linear-gradient(-123deg,#091531 20%,#122551 65%,#0d1741)}
.rg-hero::before{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(#b2c6ff33 .85px,transparent 1.1px) 0 0/18px 18px;mask-image:linear-gradient(125deg,#000,transparent 32%,#000);opacity:.65;pointer-events:none}
.rg-hero>*{min-width:0}
.rg-heading{padding:clamp(32px,4vw,75px) 0 clamp(26px,3vw,56px);padding-inline-start:var(--rg-pad)}
.rg-locations{font-size:clamp(12px,1.08vw,15px);font-weight:500;color:#d7e7ff}
.rg-locations span{font-size:.95em;display:flex;align-items:center;gap:10px;color:#b8d2ff}
.rg-locations span:before{content:"";width:3px;height:3px;background:#7792be;border-radius:100%}
.sn-region .rg-hero h1{font-size:clamp(34px,4vw,68px);font-weight:800;line-height:1.3;letter-spacing:-.036em;margin:17px 0 12px;text-wrap:balance;color:#fff;overflow-wrap:anywhere}
[dir=rtl] .rg-hero h1{letter-spacing:0;line-height:1.48}
.rg-heading p{font-size:clamp(15px,1.22vw,20px);line-height:1.9;color:#ccdcfa;margin:0;max-width:60ch;text-wrap:pretty}
.rg-actions{margin-top:24px}
.sn-region .rg-actions a{justify-content:center;padding:13px clamp(16px,1.5vw,26px);border-radius:14px;font-size:clamp(14px,1.1vw,17px);line-height:1.55;font-weight:700;background:#ffffff0d;border:1px solid #b7caff55;color:white}
.sn-region .rg-actions a.rg-primary{background:#83f2e2;color:#062e3c;border-color:transparent;box-shadow:0 6px 30px #53e0cd20}
.rg-actions a bdi{font:700 19px/1 system-ui}
.sn-region a.rg-switch{margin-block-start:14px;color:#b4d7ff;font-size:14px;min-height:34px;width:fit-content}
.rg-switch:hover{text-decoration:underline}
.rg-art{padding:4% 4% 4% 0;direction:ltr}
.rg-art svg{display:block;width:100%;max-height:470px;overflow:visible}
.rg-metrics{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr 1.15fr;gap:1px;margin:0 clamp(16px,2vw,32px) clamp(16px,2vw,32px);border:1px solid #b8d4ff36;border-radius:21px;overflow:hidden;background:#8cbbff29}
.sn-region .rg-metrics a{min-width:0;display:flex;flex-direction:column;justify-content:center;padding:clamp(18px,1.75vw,30px) clamp(16px,2.6vw,46px);background:#102044;gap:6px;color:white;text-align:start;overflow-wrap:anywhere}
.rg-metrics a>span{font-size:14px;color:#bdcff4}
.rg-metrics a>strong{font-size:clamp(19px,1.9vw,30px);line-height:1.5}
.rg-metrics a>small{font-size:13px;line-height:1.65;color:#b7caed}
.sn-region .rg-metrics a.rg-auction{background:linear-gradient(125deg,#302865,#252358)}
.rg-metrics .rg-auction>span{color:#eeeaff;font-size:17px;font-weight:750}
.rg-metrics .rg-auction>strong{font-size:14px;color:#85f7e7}
.rg-jump{gap:6px 10px;padding:14px 0 21px}
.sn-region .rg-jump a{display:inline-flex;align-items:center;gap:7px;font-size:14px;min-height:40px;padding:8px 13px;color:var(--rg-ink);font-weight:550;border-radius:12px}
.rg-jump a:hover,.rg-jump bdi{background:var(--rg-tint)}
.rg-jump bdi{padding:1px 6px;border-radius:6px}
.rg-choose{display:grid;grid-template-columns:1.12fr 1fr;align-items:center;gap:clamp(20px,4vw,54px);padding:clamp(20px,2vw,40px)!important;background:linear-gradient(115deg,var(--rg-tint),transparent),var(--surface);border:1px solid var(--rg-line);border-radius:24px}
.sn-region .rg-choose h2{margin:0 0 7px;font-size:clamp(21px,2vw,32px);line-height:1.45}
.sn-region .rg-choose p{color:var(--muted);margin:0;font-size:14px;line-height:1.8}
.rg-choose>*{min-width:0}
.rg-controls{display:grid;grid-template-columns:1.15fr 1fr 1fr;gap:12px;align-items:end;margin-top:15px}
.rg-controls label{min-width:0;display:grid;gap:6px;font-size:13px;line-height:1.5;color:var(--muted)}
.sn-region .rg-controls select{appearance:auto;box-sizing:border-box;min-width:0;max-width:100%;width:100%;font:inherit;font-weight:600;color:var(--text);font-size:15px;background-color:var(--surface);padding:10px;border:1px solid var(--rg-line);border-radius:11px;min-height:46px;cursor:pointer}
.sn-region .rg-controls option{color:#182449;background:white}
.rg-match{padding:18px 20px;border:1px solid var(--rg-line);border-radius:16px;background:var(--surface);min-height:145px;display:grid;align-items:center;overflow-wrap:anywhere}
.rg-quote-top{justify-content:space-between;gap:5px}
.rg-quote-top bdi:first-child{font-size:20px;font-weight:750}
.rg-quote-top bdi:last-child{color:var(--rg-ink);font-size:14px}
.rg-match [data-rg-spec]{display:block;font-size:14px;margin:7px 0;color:var(--muted);text-align:start;width:fit-content}
.rg-buys{margin-top:12px}
.sn-region .rg-buys a{display:flex;flex-wrap:wrap;gap:3px 10px;align-items:center;justify-content:space-between;flex:1 1 155px;background:#244cc2;color:white;padding:11px 13px;border-radius:11px;font-size:13px;font-weight:650;line-height:1.6;min-height:44px}
.sn-region .rg-buys [data-rg-hour]{background:var(--rg-tint);color:var(--rg-ink);border:1px solid var(--rg-line)}
.sn-region .rg-buys a:hover{box-shadow:0 0 0 2px #5f96fc}
.sn-region :is(.vpsc-plans,#country-selection,#vps-use-cases,#vps-country-faq){padding-block:clamp(25px,3.5vw,58px)}
.sn-region .vpsc-catalog .section-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin-block:0 19px}
.sn-region .vpsc-catalog .section-head h2{font-size:clamp(23px,2.25vw,36px);margin:0;line-height:1.55}
.sn-region .vpsc-catalog .section-head p{font-size:14px;max-width:none;margin:0}
.sn-region .vpsc-filters{border-radius:18px;background:var(--surface)}
.sn-region .vpsc-table-wrap{border-radius:18px}
.sn-region .vpsc-table .btn{border-radius:10px}
.sn-region .vpsc-table .btn-primary{background:#2452c7;color:white}
.sn-region .rg-after{margin-block:24px}
.sn-region #country-selection .container{display:grid;grid-template-columns:1fr 1fr;gap:14px clamp(30px,5vw,76px);align-items:start;border-block-start:1px solid var(--rg-line);padding-top:clamp(20px,3vw,45px)}
.sn-region #country-selection .container>*{margin:0;grid-column:1}
.sn-region #country-selection ul{grid-column:2!important;grid-row:1 / span 8;list-style:none;display:grid;gap:10px;padding:0;counter-reset:steps}
.sn-region #country-selection li{display:flex;align-items:baseline;gap:14px;background:var(--rg-tint);padding:14px 18px;border-radius:12px;margin:0;font-size:15px}
.sn-region #country-selection li:before{counter-increment:steps;content:counter(steps,decimal-leading-zero);color:var(--rg-ink);font:bold 14px/1.5 system-ui}
.sn-region #country-selection p,.sn-region .vps-workloads p{color:var(--muted);font-size:15px}
.sn-region :is(#country-selection,.vps-workloads) a{color:var(--rg-ink);text-decoration:underline;text-underline-offset:4px}
.sn-region .vps-workload-grid article{border-block-start:3px solid #4c80dd}
.sn-region .vps-workload-grid article:nth-child(2){border-block-start-color:#36af9e}
.sn-region .vps-workload-grid article:nth-child(3){border-block-start-color:#8076f9}
.sn-region #vps-country-faq .vpsc-info{border:0;background:none;padding:0}
.sn-region #vps-country-faq details{border:1px solid var(--rg-line);background:var(--surface);padding:0 21px;margin-bottom:10px;border-radius:14px}
.sn-region #vps-country-faq summary{cursor:pointer;padding:17px 0;font-weight:650}
.sn-region #vps-country-faq details p{margin:0 0 20px;max-width:100ch;color:var(--muted);line-height:1.9}
@media(max-width:960px){
 .rg-hero{grid-template-columns:1.22fr 1fr}
 .rg-choose{grid-template-columns:1fr;gap:16px}
 .rg-match{min-height:0}
 .rg-metrics{grid-template-columns:1fr 1fr}
 .sn-region .rg-metrics .rg-auction{grid-column:1/-1;display:flex;flex-direction:row;gap:7px 15px;align-items:center;flex-wrap:wrap;justify-content:space-between}
 .sn-region #country-selection .container{display:block}
 .sn-region #country-selection .container>*{margin-block:12px}
}
@media(max-width:720px){
 .sn-region :is(.container,.sn-cmetal>.container,.vpsc-plans>.container){width:calc(100% - 28px)}
 .rg-nav{margin-bottom:13px;font-size:12px;gap:7px}
 .rg-hero{display:flex;flex-direction:column;align-items:stretch}
 .rg-heading{padding:24px 21px 0}
 .rg-locations{gap:6px;font-size:12px}
 .rg-locations span{gap:6px}
 .sn-region .rg-hero h1{font-size:clamp(27px,6.7vw,36px);margin:12px 0 7px}
 .rg-heading p{font-size:14px;line-height:1.8}
 .rg-actions{gap:8px;margin-top:16px}
 .sn-region .rg-actions a{font-size:13px;padding:10px 8px;min-height:45px;flex:1 1 117px;gap:5px;text-align:center}
 .sn-region a.rg-switch{font-size:13px;margin-top:7px}
 .rg-art{padding:0;align-self:center;margin:-8px auto -4px;width:clamp(212px,66vw,310px)}
 .rg-metrics{margin:11px;border-radius:14px}
 .sn-region .rg-metrics a{padding:13px 11px}
 .rg-metrics a>span,.rg-metrics a>small{font-size:12px}
 .rg-metrics a>strong{font-size:clamp(15px,3.7vw,19px)}
 .sn-region .rg-metrics .rg-auction{padding:14px}
 .rg-metrics .rg-auction>span{font-size:14px}
 .rg-metrics .rg-auction small{display:none}
 .rg-jump{gap:3px 5px}
 .sn-region .rg-jump a{font-size:13px;padding:6px 8px}
 .rg-choose{padding:16px!important;border-radius:20px}
 .rg-controls{grid-template-columns:1fr 1fr;gap:10px}
 .rg-controls label:first-child{grid-column:1/-1}
 .rg-match{padding:14px}
 .rg-match [data-rg-spec]{font-size:13px}
 .sn-region .rg-controls select{font-size:16px}
}
@media(prefers-reduced-motion:no-preference){
 .rg-flow{animation:rg-wire 1.9s linear 2}
 .rg-hardware{animation:rg-elevate 2.3s ease-in-out 2}
 .rg-led{animation:rg-status 1.1s ease-in-out 4}
 .rg-actions a,.rg-metrics a{transition:transform .22s ease,filter .22s ease}
 .rg-actions a:hover{transform:translateY(-3px)}
 .rg-metrics a:hover{filter:brightness(1.25)}
 .rg-art:hover .rg-flow{animation:rg-wire 1.1s linear infinite}
 @keyframes rg-wire{to{stroke-dashoffset:-201}}
 @keyframes rg-elevate{50%{transform:translateY(-9px)}}
 @keyframes rg-status{50%{opacity:.28}}
}
</style>
@endpush
