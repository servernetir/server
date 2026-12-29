<style>
.snedge{--ed-fg:var(--text,#152942);--ed-sub:var(--muted,#526681);--ed-stroke:var(--line,#dbe4ed);--ed-ac:#155acd;--ed-soft:color-mix(in srgb,#4790e5 8%,transparent);direction:rtl;line-height:1.88;color:var(--ed-fg);text-align:right;font-size:15px;min-width:0;isolation:isolate}
.snedge *{box-sizing:border-box;min-width:0}
.snedge-public{width:min(1360px,94%);margin:auto;padding:clamp(112px,10vw,150px) 0 74px}
.snedge :is(h1,h2,h3,p,dl,ol,ul,form){margin:0}
.snedge :is(h1,h2,h3){line-height:1.55;font-weight:850;color:inherit}
.snedge h1{font-size:clamp(24px,3vw,40px)}
.snedge h2{font-size:clamp(18px,1.5vw,25px)}
.snedge p,.snedge small{color:var(--ed-sub);word-break:normal;overflow-wrap:anywhere}
.snedge a{text-decoration:none}
.snedge .ed-row,.snedge .ed-actions{display:flex;align-items:center;gap:10px 16px;flex-wrap:wrap}
.snedge .ed-row{justify-content:space-between}
.snedge.ed-stack,.snedge .ed-stack{display:grid;grid-template-columns:minmax(0,1fr);gap:18px}
.snedge .ed-mast{background:radial-gradient(ellipse at 8% 10%,#134f6c 0,transparent 58%),linear-gradient(124deg,#142c53,#0b203f 60%,#0b1934);color:#fff;border-radius:26px;overflow:hidden;padding:clamp(22px,4.4vw,70px);display:grid;grid-template-columns:1.08fr .92fr;gap:clamp(14px,3vw,36px);align-items:center;position:relative}
.snedge .ed-mast h1{font-size:clamp(30px,3.8vw,58px);letter-spacing:-.03em}
.snedge .ed-mast p{color:#dbe9fe;font-size:clamp(15px,1.2vw,18px);max-width:49ch}
.snedge .ed-mast small{color:#bdd6f3}
.snedge .ed-brow{color:#7df0e3;font-weight:bold;display:flex;gap:10px;align-items:center}
.snedge .ed-brow:before{content:'';display:inline-block;width:9px;height:9px;border-radius:50%;background:#74e9d2;box-shadow:0 0 0 6px #74e9d224}
.snedge .ed-hero-price{font-size:clamp(22px,2.4vw,34px);font-weight:850;font-variant-numeric:tabular-nums}
.snedge .ed-visual{display:block;width:100%;height:auto;max-height:380px;overflow:visible}
.snedge .ed-float{animation:ed-float 6s ease-in-out infinite alternate}
.snedge .ed-travel{stroke-dasharray:6 22;animation:ed-travel 4s linear infinite}
@keyframes ed-float{to{transform:translateY(-8px)}}@keyframes ed-travel{to{stroke-dashoffset:-112}}
@media(prefers-reduced-motion:reduce){.snedge .ed-float,.snedge .ed-travel{animation:none}}
.snedge .ed-btn{font:inherit;font-weight:730;font-size:14px;cursor:pointer;line-height:1.7;border:1px solid transparent;color:#fff;background:var(--ed-ac);border-radius:13px;padding:11px 20px;display:inline-flex;align-items:center;justify-content:center;min-height:46px;gap:8px;max-width:100%;text-align:center;transition:filter .15s}
.snedge .ed-btn:hover{filter:brightness(1.11)}.snedge .ed-btn[disabled]{opacity:.56;cursor:not-allowed}
.snedge .ed-btn.ed-mint{background:#7aebd8;color:#072d43}.snedge .ed-btn.ed-lite{color:inherit;background:var(--ed-soft);border-color:var(--ed-stroke)}
.snedge .ed-mast .ed-btn.ed-lite{border-color:#ffffff45;color:white}
.snedge .ed-trio,.snedge .ed-split,.snedge .ed-service-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;align-items:stretch}
.snedge .ed-split{grid-template-columns:repeat(2,minmax(0,1fr))}.snedge .ed-service-list{grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr))}
.snedge .ed-box{border:1px solid var(--ed-stroke);border-radius:20px;padding:clamp(16px,2vw,30px);overflow-wrap:anywhere}
.snedge .ed-box.ed-blue,.snedge .ed-bill{background:var(--ed-soft)}
.snedge .ed-box p{font-size:14px;margin-top:8px}
.snedge .ed-num{display:inline-grid;place-items:center;min-width:42px;height:42px;background:#dff5f4;color:#106769;border-radius:14px;font-weight:820;margin-bottom:16px}
.snedge .ed-tag{display:inline-block;font-size:12px;background:#dff5f4;color:#105956;border-radius:99px;padding:4px 12px;font-weight:730}
.snedge .ed-warn{background:#fff3dc;color:#774207}.snedge .ed-danger{color:#b73241;background:#ffeff1}
.snedge .ed-note{padding:14px 18px;font-size:14px;border-radius:12px;line-height:1.95}
.snedge .ed-tabs{display:grid;grid-template-columns:1fr 1fr;border:1px solid var(--ed-stroke);border-radius:15px;padding:5px;gap:4px}
.snedge .ed-tabs a{text-align:center;color:inherit;padding:10px 8px;border-radius:11px;font-size:14px;font-weight:bold}
.snedge .ed-tabs a[aria-current]{background:#143966;color:white}
.snedge label{font-size:14px;line-height:1.9;font-weight:610}
.snedge input:not([type=hidden],[type=checkbox]){background:transparent;color:inherit;font:inherit;width:100%;padding:12px 14px;min-height:46px;border:1px solid var(--ed-stroke);border-radius:11px;margin-top:6px;max-width:100%}
.snedge .ed-check{display:flex;align-items:flex-start;gap:8px}.snedge input[type=checkbox]{width:19px;height:19px;flex:none;margin-top:4px;accent-color:#1a68cb}
.snedge :is(a,input,button,summary):focus-visible{outline:3px solid #24adc8;outline-offset:3px}
.snedge .ed-bill{display:grid;gap:10px;padding:18px;border-radius:16px;font-variant-numeric:tabular-nums}
.snedge .ed-bill .ed-sum{border-top:1px solid var(--ed-stroke);padding-top:12px;font-size:17px}
.snedge code{display:block;direction:ltr;unicode-bidi:isolate;color:inherit;text-align:left;background:var(--ed-soft);overflow-wrap:anywhere;white-space:normal;padding:11px;border-radius:10px;font-size:13px;user-select:all;line-height:1.8}
.snedge .ed-file{border-top:1px solid var(--ed-stroke);padding:14px 0;overflow-wrap:anywhere}
.snedge .ed-file bdi{max-width:100%;overflow-wrap:anywhere}
.snedge summary{cursor:pointer;font-weight:690}
.snedge .ed-file details[open]{flex-basis:100%}
.snedge progress{display:block;width:100%;height:13px;accent-color:#208eb3;margin-top:12px}.snedge progress[hidden]{display:none}
.snedge [id]{scroll-margin-top:120px}.snedge .ed-accent{color:#13939c;font-size:14px;font-weight:bold}
@media(max-width:850px){.snedge .ed-mast,.snedge .ed-trio,.snedge .ed-split{grid-template-columns:minmax(0,1fr)}.snedge .ed-visual{max-height:230px}.snedge-public{padding-top:99px}.snedge .ed-mast{border-radius:18px}}
@media(max-width:520px){.snedge .ed-actions>.ed-btn{flex:1 1 100%}.snedge .ed-visual{max-height:175px}.snedge .ed-hero-price{font-size:23px}.snedge .ed-box{border-radius:15px}.snedge .ed-tabs a{font-size:13px}.snedge.ed-stack,.snedge .ed-stack{gap:14px}.snedge-public{width:93%}}
</style>
