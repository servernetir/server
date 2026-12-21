<style>
/* The existing admin theme supplies all surfaces. */
:root{--sn-ink:#60ddeb;--sn-tint:rgba(34,211,238,.09);--sn-ok:#57ddb4;--sn-warn:#ffad81}
html[data-theme=light]{--sn-ink:#036e82;--sn-ok:#086b52;--sn-warn:#a33d0f}
.ad-shell{grid-template-columns:264px minmax(0,1fr)}
.ad-side{padding:14px 13px;gap:12px;scrollbar-width:thin}
.sn-side-head,.sn-find,.sn-branch summary,.sn-today,.sn-today-links,.sn-work-nav,.sn-bot,.sn-shortcuts,.sn-desk-head,.sn-call-time,.sn-conversation summary,.sn-work-tile strong{display:flex;align-items:center;gap:10px}
.sn-side-head{justify-content:space-between}
.sn-side-head .ad-logo{padding:5px 8px}
.sn-close,.sn-mobile-tools{display:none}
.sn-find{border:1px solid var(--line2);border-radius:12px;padding:0 10px;background:var(--surface);color:var(--muted);flex:none}
.sn-find input{width:100%;min-width:0;height:41px;border:0;background:transparent;color:var(--text);outline:0;font:inherit;font-size:13px}
.sn-find kbd{font:12px system-ui;white-space:nowrap;direction:ltr}
.sn-find:focus-within,.ad-side :is(a,summary,button):focus-visible,.sn-work a:focus-visible{outline:2px solid var(--sn-ink);outline-offset:1px}
.ad-nav [hidden],.sn-conversation [hidden]{display:none!important}
.ad-nav{gap:4px}
.ad-nav a,.sn-branch summary{min-height:44px;font-size:13.5px;padding:9px 12px;border-radius:11px;cursor:pointer;font-weight:600;line-height:1.75;color:var(--text)}
.sn-branch summary,.sn-conversation summary{list-style:none}
.sn-branch summary::-webkit-details-marker,.sn-conversation summary::-webkit-details-marker{display:none}
.sn-branch summary:after,.sn-conversation summary:after{content:"";height:7px;width:7px;border:solid var(--muted);border-width:0 1.6px 1.6px 0;transform:rotate(45deg);margin-inline-start:auto;transition:transform .18s}
.sn-branch[open] summary:after,.sn-conversation[open] summary:after{transform:rotate(225deg)}
.sn-branch[open],.sn-branch summary:hover{background:var(--surface);border-radius:14px}
.sn-branch[open] {padding-bottom:5px}
.sn-branch.sn-here summary,.ad-nav .icon,.ad-nav a .icon,.sn-desk-link,.sn-scope a,.sn-today b,.sn-bot .icon,.sn-work-tile .icon,.sn-call-time .icon,.sn-conversation summary,.sn-work-nav .icon{color:var(--sn-ink)}
.sn-branch .icon,.sn-find .icon,.sn-work .icon,.sn-today .icon,.sn-work-nav .icon,.sn-call-time .icon,.sn-conversation .icon{width:19px;height:19px;flex:none}
.ad-nav .sn-branch a{font-size:13px;position:relative;padding-inline:12px 10px;min-height:39px;margin:2px 6px;margin-inline-start:25px;color:var(--muted);font-weight:500}
.ad-nav .sn-branch a:before{content:"";position:absolute;inset-inline-start:-5px;height:calc(100% + 3px);width:1px;background:var(--line2)}
.ad-nav .sn-branch a.on:before{background:var(--sn-ink);width:3px;height:55%;border-radius:8px}
.ad-nav .sn-branch a .icon{width:16px;height:16px;color:inherit}
.ad-nav .sn-branch a:hover,.ad-nav .sn-branch a.on{background:var(--sn-tint);color:var(--sn-ink)}
.ad-nav .ad-pill{font-size:11px}
.ad-top{gap:10px;margin-bottom:18px}
.ad-top h1,.sn-call-line,.sn-conversation,.cust-head,.sn-work{overflow-wrap:anywhere;min-width:0}
.ad-main{padding:22px clamp(16px,2.2vw,40px)}
.ad-content,.ad-content>.ad-panel,.ad-content .ad-grid2>*,.ad-content .ad-latest>*,.ad-panel-h>*,.sn-work>*,.sn-today>*{min-width:0}
.ad-panel-h,.ad-tabs,.ad-toolbar,.sn-shortcuts,.sn-work-nav,.sn-today,.sn-today-links,.sn-bot,.sn-desk-head,.sn-conversation summary{flex-wrap:wrap}
.sn-today,.sn-desk-head,.sn-priority{
    background:radial-gradient(ellipse at 93% -35%,rgba(16,190,195,.21),transparent 72%),linear-gradient(112deg,rgba(117,97,240,.12),transparent 52%),var(--surface);
    border:1px solid var(--line2);border-radius:20px;padding:20px 22px;justify-content:space-between;margin-bottom:18px
}
.sn-today h2,.sn-desk-head h2,.sn-work h2{font-size:18px;margin:4px 0;font-weight:800}
.sn-today small,.sn-desk-head p,.sn-work small,.sn-priority p,.sn-empty,.sn-scope,.sn-timeline small{font-size:12px;color:var(--muted);line-height:1.95}
.sn-today-links a,.sn-shortcuts a,.sn-work-nav a,.sn-work-nav select,.sn-mobile-tools{
    padding:9px 13px;background:var(--surface);border:1px solid var(--line2);border-radius:12px;color:var(--text);font:inherit;font-size:13px;min-height:44px;max-width:100%
}
.sn-today-links a,.sn-work-nav a,.sn-shortcuts a{display:inline-flex;align-items:center;gap:7px}
.sn-today-links a:hover,.sn-shortcuts a:hover,.sn-work-nav a:hover,.sn-work-tile:hover{border-color:var(--sn-ink);background-color:var(--sn-tint)}
.sn-work-nav{margin-bottom:18px}
.sn-work-nav select{min-width:0;max-width:340px;flex:1}
.sn-work-nav a:last-child{margin-inline-start:auto}
.sn-work{display:grid;grid-template-columns:minmax(0,1fr) minmax(270px,32%);gap:22px;align-items:start}
.sn-work>aside{grid-column:2;grid-row:1}
.sn-work-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:12px 0 22px}
.sn-work-tile{background:var(--surface);border-radius:16px;border:1px solid var(--line);padding:16px;transition:background-color .2s,border-color .2s}
.sn-work-tile strong{margin-bottom:16px;color:var(--text);font-size:15px}
.sn-work-tile strong .icon,.sn-call-time>.icon,.sn-bot>.icon{background:var(--sn-tint);width:36px;height:36px;padding:8px;border-radius:12px}
.sn-work-tile span{display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--muted);font-size:12px;line-height:2}
.sn-work-tile b{font-size:15px;color:var(--text)}
.sn-bot{margin-bottom:22px}
.sn-bot .sn-state{margin-inline-start:auto}
.sn-task-list{margin:12px 0;max-height:420px;overflow:auto}
.sn-task-list a{display:flex;align-items:center;gap:10px;min-height:56px;padding:10px 0;border-bottom:1px solid var(--line2);font-size:13px;color:var(--text)}
.sn-task-list a:hover{color:var(--sn-ink)}
.sn-task-list b{background:var(--surface2);color:var(--sn-warn);min-width:32px;text-align:center;padding:5px;border-radius:9px}
.sn-task-list small,.sn-timeline small{display:block}
.sn-task-list svg{margin-inline-start:auto}
.sn-priority .btn{width:100%;justify-content:center;margin-top:12px}
.sn-empty,.sn-scope{padding:12px}
.sn-call-tools .ad-tabs{gap:5px;flex-wrap:wrap}
.sn-call-tools .ad-tabs a{padding:9px 11px;min-height:40px}
.sn-call-tools form,.sn-call-tools>div{max-width:100%;min-width:0}
.sn-call-tools input{min-width:0!important;width:100%}
.sn-call-tools button{flex:none}
.sn-timeline{padding:0;margin:0;list-style:none}
.sn-timeline li{position:relative;padding:16px 0;border-bottom:1px solid var(--line)}
.sn-timeline li:last-child{border:0}
.sn-call-line{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr) auto;align-items:center;gap:10px;font-size:13px;line-height:1.8}
.sn-call-time strong{font-size:13px}
.sn-state,.sn-conversation summary span{display:inline-flex;align-items:center;justify-content:center;gap:5px;background:var(--surface2);border:1px solid var(--line);border-radius:20px;padding:4px 10px;color:var(--muted);font-size:11.5px}
.sn-state:before{content:"";width:6px;height:6px;border-radius:100%;background:currentColor}
.sn-state.miss{color:var(--sn-warn)}
.sn-state.answered{color:var(--sn-ok)}
.sn-conversation{margin:8px 46px 0 0;background:var(--surface2);border-radius:12px}
.sn-conversation summary{cursor:pointer;min-height:44px;padding:9px 13px;font-size:12.5px;font-weight:600}
.sn-conversation summary span{background:var(--sn-tint);border:none;color:var(--text)}
.sn-conversation-body{padding:10px 16px 16px;font-size:13px;line-height:2}
.sn-conversation-body p{white-space:pre-wrap;margin:8px 0 14px}
.sn-conversation audio{width:min(100%,490px);display:block;height:44px}
@media(min-width:821px) and (max-width:1160px){
  .ad-shell{grid-template-columns:234px minmax(0,1fr)}
  .ad-content .ad-latest,.ad-content .ad-grid2{grid-template-columns:minmax(0,1fr)}
  .ad-content .ad-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:1100px){
  .sn-work{grid-template-columns:minmax(0,1fr);gap:16px}
  .sn-work>aside{grid-column:1;grid-row:auto}
  .sn-task-list{max-height:none;overflow:visible}
  .sn-work>aside{grid-row:2}
  .sn-work-grid{gap:9px}
  .sn-work-tile{padding:13px}
  .sn-work-tile strong{margin-bottom:8px}
  .ad-content .ad-panel{overflow-x:auto}
}
@media(max-width:820px){
  .ad-shell{grid-template-columns:minmax(0,1fr)}
  .ad-main{padding:72px 14px 25px}
  .ad-mob{padding-inline:14px}
  .ad-side{width:min(350px,91vw);padding-bottom:calc(20px + env(safe-area-inset-bottom))}
  .sn-close{display:grid;place-items:center;background:var(--surface);border:1px solid var(--line);color:var(--text);width:44px;height:44px;border-radius:12px}
  .sn-branch summary,.ad-nav .sn-branch a{min-height:44px}
  .ad-user,.sn-find kbd,.gc .gc-tabs.sn-replaced{display:none}
  .sn-mobile-tools{display:block;width:100%;margin-bottom:12px}
  .ad-top h1{font-size:18px}
  .ad-top{margin-bottom:12px}
  .ad-content .ad-panel{padding:14px;max-width:100%}
  .ad-content .ad-toolbar,.ad-content .ad-toolbar>*{min-width:0;max-width:100%}
  .ad-content .ad-latest,.ad-content .ad-grid2{grid-template-columns:minmax(0,1fr)}
  .ad-content .ad-kpis,.ad-content .cust-kpis,.ad-content .ad-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
  .ad-content .ad-kpi,.ad-content .ad-stat,.ad-content .cust-kpis>*{min-width:0;overflow-wrap:anywhere;padding:12px}
  .ad-content .ad-kpi b,.ad-content .cust-kpis b{font-size:clamp(15px,4vw,20px)}
  .ad-content .ct-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px}
  .ad-content .ct-tab{justify-content:center;min-height:44px;padding:7px 3px;gap:4px;font-size:12px;flex-wrap:wrap}
  .ad-content .cust-head{align-items:flex-start;flex-direction:column;gap:12px}
  .sn-today,.sn-priority,.sn-desk-head{padding:16px}
  .sn-today-links,.sn-call-tools form,.sn-call-tools>div{width:100%}
  .sn-today-links a{flex:auto;justify-content:center;font-size:12px;padding:8px}
  .sn-call-line{grid-template-columns:1fr auto}
  .sn-call-time{grid-column:1/-1}
  .sn-conversation{margin-inline:0}
  .sn-work-nav{gap:6px}
  .sn-work-nav a,.sn-work-nav select{padding:8px;font-size:12px}
  .sn-work-nav a .icon{display:none}
}
@media(max-width:530px){
  .sn-work-grid{grid-template-columns:1fr}
  .sn-work-nav select{order:3;flex:1 0 100%;max-width:none}
  .sn-work-nav a{flex:1;justify-content:center}
  .sn-work-nav:has(>a:only-of-type)>a{display:none}
  .sn-work-nav:has(>a:only-of-type) select{max-width:none;flex-basis:100%}
  .sn-work-tile strong{font-size:14px}
  .sn-work-tile span{line-height:1.75}
  .sn-today-links{gap:6px}
  .ad-content .ad-panel-h{gap:10px}
  .ad-content .ad-lat-row{padding-inline:0;flex-wrap:wrap}
  .ad-content .ad-lat-t{min-width:100px}
  .ad-content .ad-lat-t b,.ad-content .ad-lat-n{white-space:normal;overflow-wrap:anywhere;line-height:1.7}
  .sn-call-tools .ad-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
  .sn-call-tools .ad-tabs a{white-space:normal;text-align:center;justify-content:center;font-size:12px}
}
/* Keep the table, links and sort controls. Reflow only the two known row schemas. */
.mk .mk-funnel{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(114px,100%),1fr));gap:7px;overflow:visible}
.mk .mk-funnel a{border-radius:11px}
.mk .mk-funnel .k{white-space:normal;overflow-wrap:anywhere}
.mk .mk-rows,.mk .mk-row,.mk .mk-row>*,.em-dashboard,.em-dashboard :is(form,label,input,select,textarea){min-width:0;max-width:100%;overflow-wrap:anywhere}
@media(max-width:900px){
  .mk .mk-row{grid-template-columns:minmax(0,1fr)}
  .mk .mk-tabs{flex-wrap:wrap}
  .mk .mk-tabs a{white-space:normal;padding:10px 8px}
  .em-dashboard .btn{white-space:normal;line-height:1.75;min-height:44px}
  .em-dashboard-nav{flex-wrap:wrap}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-content .ad-table,
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-content .ad-table :is(thead,tbody){display:block;width:100%;min-width:0}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-content .ad-table tr:not([hidden]){display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center;border-bottom:1px solid var(--line);padding-block:12px}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-table :is(td,th){border:0;white-space:normal;min-width:0;max-width:100%;padding:3px 0;font-size:12px;overflow-wrap:anywhere}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-table td:first-child{width:100%;font-size:14px}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-table td .t{display:block;max-width:100%;white-space:normal;line-height:1.9;overflow-wrap:anywhere}
  :is([data-admin-screen=home],[data-admin-screen=posts]) .ad-table td:last-child{margin-inline-start:auto}
  [data-admin-screen=posts] .ad-table .ad-row-act{width:100%;display:flex;align-items:center;justify-content:space-between}
  [data-admin-screen=posts] .ad-row-act :is(a,button){display:inline-flex;align-items:center;min-height:44px}
  [data-admin-screen=posts] .adt-bar{flex-wrap:wrap;min-width:0}
  [data-admin-screen=posts] .adt-search{min-width:0;max-width:100%}
  [data-admin-screen=posts] .adt-search input{min-width:0;max-width:100%}
}
/* A nested grid track must shrink even when the evidence table contains long ids. */
.ad-content .em-dashboard,.em-dashboard .er,.em-dashboard #campaigns,.em-dashboard #campaigns form{grid-template-columns:minmax(0,1fr)}
.em-dashboard .er{width:100%}
.em-dashboard :is(section,nav,article,details,form,dl,div,label,pre,.btn,.er-card,.er-table-scroll,.adt-bar,.adt-search){min-width:0;max-width:100%;overflow-wrap:anywhere}
.em-dashboard .er-table-scroll,.em-dashboard pre{overflow-x:auto}
.em-dashboard .er-hero,.em-dashboard .em-dashboard-head,.em-dashboard .em-dashboard-nav{flex-wrap:wrap}
.em-dashboard .er :is(input,textarea,select,.btn),.em-dashboard #campaigns :is(input,textarea,select,.btn){max-width:100%;min-width:0;white-space:normal}
.em-dashboard .er :is(input,textarea,select):not([type=checkbox],[type=radio]),.em-dashboard #campaigns .ad-input{width:100%}
@media(max-width:980px){
  .ad-main .ad-content table.sn-mobile-rows,.ad-main .ad-content .sn-mobile-rows :is(thead,tbody){display:block;width:100%;min-width:0;max-width:100%;table-layout:auto}
  .ad-content .sn-mobile-rows thead tr{display:flex;flex-wrap:wrap;gap:6px;padding-block:10px}
  .ad-content .sn-mobile-rows thead th{padding:5px;font-size:11.5px;max-width:100%;white-space:normal;border:1px solid var(--line);border-radius:8px;line-height:1.75}
  .ad-content .sn-mobile-rows tbody tr:not([hidden]){display:grid;grid-template-columns:minmax(0,1fr);margin:10px 0;padding:10px;background:var(--surface2);border-radius:14px;border:1px solid var(--line)}
  .ad-main .ad-content .sn-mobile-rows tbody td{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;min-width:0;max-width:100%;width:100%;padding:7px 3px;border:0;white-space:normal;overflow-wrap:anywhere;font-size:12px;line-height:1.9}
  .ad-content .sn-mobile-rows td[dir=ltr]{direction:rtl;unicode-bidi:plaintext}
  .ad-content .sn-mobile-rows td[data-sn-label]:before{content:attr(data-sn-label);color:var(--muted);font-size:11.5px;font-weight:500;direction:rtl}
  .ad-content .sn-mobile-rows td>*{max-width:100%;white-space:normal;overflow-wrap:anywhere}
  .ad-content .sn-mobile-rows td .btn{min-height:44px}
  .ad-content .em-dashboard :is(.adt-bar,.adt-search,.em-dashboard-nav){flex-wrap:wrap;gap:7px}
  .em-dashboard :is(#campaigns,.er-card,.er-hero,.er-stat){padding:14px!important}
  .em-dashboard .btn{white-space:normal;justify-content:center;text-align:center}
  .em-dashboard .er .er-form,.em-dashboard .er .er-grid{grid-template-columns:minmax(0,1fr)}
  .em-dashboard :is(.er-card,.er-document,.er-head,.er-section-copy){overflow-wrap:anywhere;min-width:0;max-width:100%}
  .em-dashboard #campaigns dl{grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))!important}
}
@media(prefers-reduced-motion:reduce){
  .ad-nav a,.sn-branch summary:after,.ad-side,.sn-conversation summary:after,.sn-work-tile{transition:none}
}
</style>
