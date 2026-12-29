@push('head')
<style>
.hs-shop,.hs-summary{--hs-pad:clamp(16px,3.6vw,92px);--hs-accent:#3ae7d7;--hs-bg:#0d1a2b;--hs-soft:#a9bed3;--hs-line:#26394d;--hs-text:#f2f8ff;color:var(--hs-text);min-inline-size:0}
html[data-theme=light] :is(.hs-shop,.hs-summary){--hs-bg:#f6faff;--hs-accent:#006c76;--hs-soft:#405872;--hs-line:#cbdeeb;--hs-text:#10263b}
.hs-shop :is(.section,.cta-wrap)>.container,.hs-shop #pricing>.container,.hs-summary .section>.container,.hs-summary .hero>.container{width:100%!important;max-width:none!important;padding-inline:var(--hs-pad)!important;box-sizing:border-box}
.hs-hero{position:relative;isolation:isolate;display:grid;grid-template-columns:minmax(0,1.12fr) minmax(0,.88fr);align-items:center;gap:clamp(30px,5vw,108px);padding:clamp(38px,4.2vw,85px) var(--hs-pad);background:radial-gradient(ellipse at 72% 65%,#0e84af1c,transparent 58%),linear-gradient(130deg,#206cf315,transparent 60%);border-bottom:1px solid var(--hs-line)}
.hs-hero:before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background-image:radial-gradient(#588fbb4a .85px,transparent 1px);background-size:19px 19px;mask-image:linear-gradient(100deg,transparent 30%,black)}
[dir=rtl] .hs-hero:before{transform:scaleX(-1)}
.hs-copy,.hs-config,.hs-output,.hs-shop .plan,.hs-summary .os-opt{min-width:0;overflow-wrap:anywhere}
.hs-kicker,.hs-actions,.hs-config-title,.hs-config-title>span,.hs-plans-nav{display:flex;align-items:center;gap:12px}
.hs-kicker{font-size:14px;color:var(--hs-accent);font-weight:650}
.hs-kicker span{width:9px;height:9px;border-radius:50%;background:currentColor;box-shadow:0 0 0 5px #00cdb421}
.hs-shop .hs-hero h1{margin:15px 0 18px;font-weight:760;font-size:clamp(34px,3.75vw,78px);line-height:1.15;text-align:start;letter-spacing:-.038em;max-width:23ch;text-wrap:balance}
[dir=rtl] .hs-shop .hs-hero h1{letter-spacing:normal;line-height:1.44}
.hs-copy .hs-intro{max-width:72ch;color:var(--hs-soft);font-size:clamp(16px,1.04vw,21px);line-height:1.78;margin:0 0 15px}
.hs-copy [data-monthly-base]{display:block;margin-block:18px;color:var(--hs-text);font-size:clamp(18px,1.35vw,28px)}
.hs-actions{flex-wrap:wrap;margin-block:22px 18px;font-size:14px}.hs-actions a:not(.btn){color:var(--hs-accent);text-decoration:underline;text-underline-offset:5px}
.hs-copy .chip-row{display:flex!important;justify-content:start!important;flex-wrap:wrap;gap:9px 17px;margin-top:20px}
.hs-copy .tech-chip{font-size:13px;color:var(--hs-soft)}
.hs-config{position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(135deg,#112941,#091629 78%);border-radius:25px;color:#eefaff;border:1px solid #29537a;padding:clamp(18px,1.85vw,40px);box-shadow:inset 0 1px 0 #a0e4ff30,0 22px 72px #00163029}
.hs-config:after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at 24% 42%,#1b88fc2c,transparent 52%);z-index:-1}
.hs-config-title{justify-content:space-between;color:#bdd7ee;font-weight:620;font-size:15px}
.hs-config-title>span{gap:6px}.hs-config-title i{width:7px;height:7px;background:#4f7395;border-radius:50%}.hs-config-title i:first-child{background:#4ad9d7}
.hs-display{display:grid;grid-template-columns:44% minmax(0,1fr);gap:5%;align-items:center;margin-block:clamp(16px,1.3vw,28px);min-height:194px}
.hs-stack{width:100%;max-height:255px;filter:drop-shadow(0 15px 15px #0005)}
.hs-output b,.hs-output strong{display:block;font-weight:720;line-height:1.32}
.hs-output b{color:#53e7ef;font-size:clamp(19px,1.65vw,30px)}
.hs-output strong{font-size:clamp(23px,1.97vw,40px);margin-block:5px}
.hs-output small{font-size:13px;color:#b9cedf;font-weight:500}
.hs-output ul{list-style:none;display:grid;gap:5px;padding:0;margin:12px 0 0;font-size:clamp(13px,.93vw,18px);color:#c7d9eb;line-height:1.55}
.hs-output li{text-align:match-parent}
.hs-selector:not([hidden]){display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px}
.hs-selector button,.hs-plans-nav button{cursor:pointer;color:inherit;font:inherit;min-height:44px;border:1px solid #36526e;border-radius:11px;background:#a1caff08;padding:8px}
.hs-selector button{flex:1 1 auto;font-size:clamp(12px,.85vw,16px);font-weight:650}
.hs-selector button[aria-pressed=true],.hs-selector button:hover{color:#82fff1;background:#2ce4de14;border-color:#45dfda}
.hs-shop .hs-config .hs-buy{display:flex;width:100%;min-height:49px;justify-content:center;background:linear-gradient(110deg,#64b5ff,#57e5d9);color:#04182f}
.hs-shop :is(button,a):focus-visible,.hs-summary a:focus-visible{outline:3px solid var(--hs-accent);outline-offset:4px}
.hs-shop #pricing{scroll-margin-top:120px;padding-block:clamp(36px,3vw,68px)!important}
.hs-shop #pricing .section-head{max-width:82ch;margin:0 auto 18px;text-align:center}
.hs-shop #pricing .section-head p{font-size:16px;color:var(--hs-soft);line-height:1.7;max-width:none}
.hs-plan-bar{display:flex;gap:12px;align-items:center;justify-content:center;flex-wrap:wrap}
.hs-plan-bar .bill-toggle{margin:0!important}
.hs-shop #pricing .plans#plans{display:grid!important;grid-template-columns:repeat(var(--hs-count),minmax(0,1fr))!important;align-items:stretch;gap:clamp(10px,1.08vw,26px)!important;width:100%!important;max-width:none!important;margin:0!important;padding-block:32px 18px;box-sizing:border-box}
.hs-shop #pricing #plans>.plan{display:flex!important;flex-direction:column;grid-column:auto!important;max-width:none!important;width:auto!important;margin:0!important;box-sizing:border-box;padding:clamp(16px,1.42vw,34px)!important;border:1px solid var(--hs-line);border-radius:19px;background:var(--hs-bg);position:relative;transform:none;isolation:isolate}
.hs-shop #pricing #plans>.plan.popular{border-color:#2cbcc7;background:linear-gradient(160deg,#0ed4cf17,transparent 45%),var(--hs-bg);box-shadow:inset 0 0 0 1px #2bccbc20}
.hs-shop #pricing #plans .pop-badge{width:max-content;max-width:95%;font-size:12px;white-space:normal;text-align:center;line-height:1.3}
.hs-shop #pricing #plans h3{font-size:clamp(17px,1.24vw,25px);margin:6px 0 15px}
.hs-shop #pricing #plans .p-price{min-width:0;min-height:68px;margin:0 0 16px;border-bottom:1px solid var(--hs-line);padding-bottom:16px;line-height:1.3}
.hs-shop #pricing #plans .p-price .pr{white-space:normal;flex-wrap:wrap;gap:5px}
.hs-shop #pricing #plans .p-price .pr b{font-size:clamp(22px,1.77vw,39px);letter-spacing:normal}
.hs-shop #pricing #plans .p-price .pr span{font-size:13px;line-height:1.45}
.hs-shop #pricing #plans ul{margin:0 0 24px;padding:0;display:grid;gap:13px}
.hs-shop #pricing #plans li{font-size:clamp(13px,.92vw,18px);line-height:1.55;margin:0;padding-block:0;display:flex;align-items:baseline;gap:8px}
.hs-shop #pricing #plans li svg{width:15px;height:15px;flex:none;align-self:flex-start;margin-top:.28em}
.hs-shop #pricing #plans>.plan>.btn{margin-top:auto;width:100%;padding-inline:9px;min-height:48px;font-size:clamp(13px,.95vw,17px);height:auto;white-space:normal;line-height:1.45;justify-content:center}
.hs-plans-nav{display:none}.hs-plans-nav button{width:45px;font-size:21px;line-height:1}.hs-plans-nav button:disabled{opacity:.34;cursor:default}
[dir=rtl] .hs-plans-nav button{transform:scaleX(-1)}
.hs-advice,.hs-runbook{background:linear-gradient(110deg,#277cda0f,#17b4b213);border:1px solid var(--hs-line);border-radius:20px;padding:clamp(20px,2vw,38px)}
.hs-runbook{margin:0 var(--hs-pad) clamp(35px,4vw,76px);display:grid;grid-template-columns:1fr 1.5fr;gap:4vw}
.hs-runbook h2,.hs-advice h2{font-size:clamp(19px,1.44vw,30px);line-height:1.4;margin:0 0 14px}
.hs-runbook p,.hs-runbook li,.hs-advice p{color:var(--hs-soft);line-height:1.8;font-size:clamp(15px,1vw,19px)}
.hs-runbook ol{list-style:none;display:grid;padding:0;gap:13px;margin:0;counter-reset:hs}
.hs-runbook li{display:flex;align-items:baseline;gap:14px}
.hs-runbook li:before{counter-increment:hs;content:counter(hs,decimal-leading-zero);color:var(--hs-accent);font-weight:700}
.hs-shop .sn-order-checks,.hs-shop .cta-wrap>.cta{max-width:none!important;margin-inline:var(--hs-pad)!important;width:auto!important}
.hs-summary .hero.hero-sub{padding-block:clamp(30px,3vw,64px) 18px}
.hs-summary .hero .hero-sub-inner{max-width:none!important}
.hs-summary #os-form{max-width:none;width:100%;padding:clamp(16px,2vw,38px);box-sizing:border-box}
.hs-summary .os-cycles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.hs-summary .os-cycles label.os-opt{display:flex;flex-direction:column;align-items:stretch;justify-content:flex-start;gap:10px;padding:20px;min-width:0;margin:0}
.hs-summary .os-cycles legend{grid-column:1/-1}
.hs-summary .os-cycles .os-opt-total{margin-top:auto;white-space:normal;font-size:22px}
.hs-summary .os-opt-main b{display:flex;flex-wrap:wrap;gap:5px;align-items:center;font-size:17px}
.hs-summary .os-opt:focus-within{outline:2px solid var(--hs-accent)}
.hs-summary .os-total{position:static}
.hs-summary .os-total .btn{white-space:normal;justify-content:center;max-width:100%}
@media(max-width:1180px){
 .hs-shop #pricing #plans.hs-scroll{overflow-x:auto;overscroll-behavior-inline:contain;scroll-snap-type:x mandatory;grid-template-columns:none!important;grid-auto-flow:column;grid-auto-columns:minmax(245px,30%);scrollbar-color:#3484a9 var(--hs-bg);scrollbar-width:thin}
 .hs-shop #pricing #plans.hs-scroll>.plan{scroll-snap-align:start}
 .hs-shop .hs-plans-nav:not([hidden]){display:flex}
 .hs-summary .os-cycles{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:920px){
 .hs-hero,.hs-runbook{grid-template-columns:1fr;gap:26px}
 .hs-copy .hs-intro{max-width:none}.hs-display{margin:12px 0;min-height:0}.hs-stack{max-height:180px}
 .hs-shop #pricing #plans.hs-scroll{grid-auto-columns:minmax(232px,45%)}
}
@media(max-width:570px){
 .hs-hero{padding-block:26px;gap:22px}
 .hs-shop .hs-hero h1{font-size:clamp(29px,8.7vw,42px)}
 .hs-copy .hs-intro{font-size:15px;line-height:1.68}
 .hs-actions .btn{min-height:46px;flex:1 1 auto;padding-inline:12px}
 .hs-copy .chip-row{gap:9px}.hs-config{padding:16px;border-radius:18px}
 .hs-display{grid-template-columns:32% minmax(0,1fr);gap:5%}
 .hs-output strong{font-size:22px}
 .hs-shop #pricing #plans.hs-scroll{grid-auto-columns:86%}
 .hs-shop #pricing #plans>.plan{padding:23px!important}
 .hs-shop #pricing .bill-toggle{max-width:100%;flex-wrap:wrap;justify-content:center}
 .hs-shop #pricing .bill-toggle button{white-space:normal}
 .hs-summary .os-cycles{grid-template-columns:1fr;gap:8px}
 .hs-summary .os-cycles label.os-opt{display:grid;grid-template-columns:20px minmax(0,1fr);gap:6px;padding:14px}
 .hs-summary .os-cycles .os-opt-total{grid-column:2;font-size:18px}
 .hs-summary .os-total .btn{width:100%}
}
@media(prefers-reduced-motion:no-preference){
 .hs-float{animation:hs-rise 3.6s ease-in-out infinite}
 .hs-shop .hs-config{animation:hs-in .58s ease-out both}
 .hs-shop #pricing #plans .plan{transition:border-color .22s,box-shadow .22s}
 .hs-shop #pricing #plans .plan:hover{border-color:var(--hs-accent);box-shadow:0 12px 36px #04142b29}
 .hs-selector button{transition:background .18s,border-color .18s}
 @keyframes hs-rise{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
 @keyframes hs-in{from{opacity:.3;transform:translateY(12px)}to{opacity:1;transform:none}}
}
@media(prefers-reduced-motion:reduce){.hs-shop *,.hs-summary *{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
</style>
@endpush
