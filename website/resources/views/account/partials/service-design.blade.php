@push('panel-head')
<style>
.sn-console .sn-assets{padding:clamp(20px,2.1vw,32px);border-radius:22px}
.sn-assets .cw-orbit{flex-basis:112px}
.sn-assets .cw-orbit>.icon{padding:14px;width:34px;height:34px}
.sn-assets .cw-eyebrow,.sn-assets h1{margin-bottom:5px}
.sn-console .svc-lens{gap:6px;padding:6px;border-radius:17px}
.sn-console .svc-lens-i{flex:1 1 124px;justify-content:center;min-height:44px;padding:9px;gap:8px;border-radius:12px;white-space:normal;overflow-wrap:anywhere}
.sn-console .svc-lens-i .icon{width:18px;height:18px;flex:none}
.sn-console .svc-lens-i em{padding:2px 7px;border-radius:8px;background:var(--surface);font-size:12px}
.sn-console .svc-lens-i.on{background:linear-gradient(110deg,#16bfc323,#358df516);color:var(--info);box-shadow:inset 0 0 0 1px #16bfc337}
.sn-console .svc-lens~.pnl-sec{container-type:inline-size}
.sn-console .svc-lens~.pnl-sec :is(.svc-grid,.n8n-service-grid,.svc-list){display:grid;grid-template-columns:minmax(0,1fr);gap:22px}
.sn-console .svc-lens~.pnl-sec :is(.svc-card,.svc-row,.n8n-service-card){width:100%;min-width:0;max-width:none;box-sizing:border-box;border-radius:18px;padding:clamp(14px,1.6vw,24px);background:linear-gradient(135deg,#15c7cf08,transparent 45%),var(--surface-2);gap:18px;overflow-wrap:anywhere}
.sn-console .svc-card-h{border-bottom:1px solid var(--line);padding-bottom:16px;flex-wrap:wrap}
.sn-console .svc-card-t{flex:1 1 150px}
.sn-console .svc-card-t :is(b,small){white-space:normal;overflow-wrap:anywhere}
.sn-console .svc-card-t b{font-size:1.04rem}
.sn-console .svc-card-t small{font-size:.84rem;width:fit-content;max-width:100%;margin-top:5px}
.sn-console .svc-card .pnl-svc-ic{width:46px;height:46px;border-radius:14px}
.sn-console .svc-card :is(.svc-facts,.svc-usage-grid,.svc-quick,.svc-cred){display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,165px),1fr));gap:12px}
.sn-console .svc-card :is(.svc-stat,.svc-fact){min-width:0;border-radius:14px;padding:14px 16px}
.sn-console .svc-stat .lbl,.sn-console .svc-fact small,.sn-console .svc-cred>div>span{font-size:.79rem}
.sn-console .svc-stat .val,.sn-console .svc-fact b{font-size:.95rem;overflow-wrap:anywhere;white-space:normal}
.sn-console .svc-card .svc-cred{border-block:1px solid var(--line);padding-block:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr))}
.sn-console .svc-card .svc-qbtn{flex-direction:row;justify-content:center;min-width:0;min-height:46px;gap:9px;font-size:.84rem;white-space:normal}
.sn-console .svc-card .svc-qbtn .icon{flex:none}
.sn-console .svc-card .svc-pw,.sn-console .svc-net-r{flex-wrap:wrap}
.sn-console .svc-card .svc-net-r>*{min-width:0;max-width:100%}
.sn-mail{min-width:0;border:1px solid var(--line);border-radius:16px;padding:clamp(12px,1.4vw,22px);background:var(--surface);font-size:.85rem;line-height:1.85;overflow-wrap:anywhere}
.sn-mhead{display:flex;align-items:center;justify-content:space-between;gap:8px 18px;flex-wrap:wrap}
.sn-mhead:first-child strong{font-size:1rem}
.sn-mail p{margin:12px 0;color:var(--muted)}
.sn-mhead span,.sn-rr small{font-size:.77rem;color:var(--muted)}
.sn-mail progress{width:100%;accent-color:var(--info);height:8px;margin:12px 0}
.sn-rr{display:grid;grid-template-columns:100px minmax(0,1fr) minmax(0,1fr);align-items:center;gap:14px;border-top:1px solid var(--line);padding:14px 0}
.sn-rr:last-child{padding-bottom:0}
.sn-rr b{color:var(--info);font:700 .83rem monospace}
.sn-rr small{display:block}
.sn-rr .matched{color:var(--ok)}
.sn-field{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:4px 10px}
.sn-field code{font: .8rem/1.65 monospace;user-select:all;grid-column:1;overflow-wrap:anywhere;text-align:left;white-space:normal}
.sn-copy{grid-column:2;grid-row:1/3;background:var(--surface-2);border:1px solid var(--line);color:var(--info);border-radius:10px;padding:6px 10px;min-height:44px;font:inherit;cursor:pointer}
.sn-copy:hover,.sn-copy:focus-visible{border-color:var(--info)}
#sec-domains .dmn-table{display:block;width:100%;min-width:0;padding:16px}
#sec-domains .dmn-table thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
#sec-domains .dmn-table tbody{display:grid;gap:14px}
#sec-domains .dmn-table tr{display:grid;grid-template-columns:2fr repeat(4,minmax(0,1fr)) auto;gap:14px;align-items:center;border:1px solid var(--line);border-radius:16px;background:var(--surface-2);padding:18px}
#sec-domains .dmn-table td{display:block;padding:0;border:0;min-width:0;white-space:normal;overflow-wrap:anywhere;text-align:start}
#sec-domains td[data-label]::before{content:attr(data-label);display:block;color:var(--muted);font-size:.78rem;margin-bottom:6px}
#sec-domains td.dmn-acts{display:flex;flex-wrap:wrap;gap:8px}
@container(max-width:1100px){
 #sec-domains .dmn-table tr{grid-template-columns:repeat(3,minmax(0,1fr))}
 .sn-rr{grid-template-columns:repeat(2,minmax(0,1fr))}
 .sn-rr>div:first-child{grid-column:1/-1;display:flex;align-items:center;gap:12px}
}
@container(max-width:740px){
 .sn-rr{grid-template-columns:minmax(0,1fr)}
 .sn-console .svc-lens~.pnl-sec .pnl-sec-b{padding:12px}
 .sn-console .svc-card :is(.svc-facts,.svc-usage-grid,.svc-quick){grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
 .sn-console .svc-card :is(.svc-stat,.svc-fact,.svc-qbtn){padding:10px}
 #sec-domains .dmn-table tr{grid-template-columns:repeat(2,minmax(0,1fr))}
 #sec-domains .dmn-table td:first-child,#sec-domains .dmn-acts{grid-column:1/-1}
}
@container(max-width:365px){
 .sn-console .svc-card :is(.svc-facts,.svc-usage-grid,.svc-quick){grid-template-columns:minmax(0,1fr)}
}
</style>
@endpush
