<svg viewBox="0 0 620 410" fill="none" xmlns="http://www.w3.org/2000/svg" role="presentation" focusable="false">
  <defs>
    <linearGradient id="rg-lid" x1="0" x2=".96" y1=".3" y2=".5">
      <stop stop-color="#4165bc"/><stop offset=".47" stop-color="#243d83"/><stop offset="1" stop-color="#172459"/>
    </linearGradient>
    <linearGradient id="rg-bevel" x1="0" x2="1"><stop stop-color="#81b6ff"/><stop offset=".46" stop-color="#4568b4"/><stop offset=".5" stop-color="#61e9ff"/><stop offset="1" stop-color="#264196"/></linearGradient>
    <linearGradient id="rg-face" x1="0" x2="1"><stop stop-color="#253568"/><stop offset=".95" stop-color="#111f4e"/></linearGradient>
    <linearGradient id="rg-glass" x1="0" x2="1" y1="0" y2=".65"><stop stop-color="#4983f7"/><stop offset=".52" stop-color="#6a6dfa"/><stop offset="1" stop-color="#393a91"/></linearGradient>
    <radialGradient id="rg-shine"><stop stop-color="#5378ff" stop-opacity=".7"/><stop offset="1" stop-color="#234acf" stop-opacity="0"/></radialGradient>
    <pattern id="rg-grid" width="84" height="42" patternUnits="userSpaceOnUse"><path d="m0 0 84 42m0-42L0 42" stroke="#93b8ff" opacity=".16" stroke-width=".8"/><circle cx="42" cy="21" r="1.8" fill="#90ddff" opacity=".6"/></pattern>
    <pattern id="rg-vent" width="5" height="5" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.24" fill="#5f80c2"/></pattern>
    <g id="rg-node">
      <path d="m0 0 141-70.5L289 3l-141 71z" fill="url(#rg-lid)" stroke="#7dbdff"/>
      <path d="M0 0v39l148 74V74z" fill="url(#rg-face)" stroke="#668bd3"/>
      <path d="M289 3v39l-141 71V74z" fill="#0d173d" stroke="#4a6bb2"/>
      <path d="m0 3 148 74 141-71" stroke="url(#rg-bevel)" stroke-width="3"/>
      <path d="m5 38 143 71 136-69" stroke="#4965a7"/>
      <g transform="matrix(1 .5 0 1 7 11)">
        <rect width="132" height="22" rx="4" fill="#071132" stroke="#4164a9"/>
        <rect x="6" y="3" width="73" height="16" rx="2" fill="url(#rg-vent)"/>
        <path d="M85 7h23m-23 5h23m-23 5h23" stroke="#364e87" stroke-width="2.4"/>
        <circle cx="121" cy="11" r="5" fill="#09203a" stroke="#b0eeff"/><circle cx="121" cy="11" r="2.5" fill="#4ff5ce"/>
      </g>
      <g transform="matrix(1 -.5 0 1 157 79)">
        <rect width="122" height="21" rx="3.5" fill="#080f2c" stroke="#294480"/>
        <rect x="59" y="2" width="58" height="17" fill="url(#rg-vent)"/>
        <path d="M9 6h28M9 11h22M9 16h35" stroke="#3761b6" stroke-width="2.5"/>
        <path d="M9 6h16M9 11h6M9 16h23" class="rg-led" stroke="#5cf6ee" stroke-width="2.5"/>
      </g>
    </g>
    <g id="rg-point">
      <path d="m-20 0 20-10L20 0 0 10z" fill="#315bc5" stroke="#75eaff"/>
      <path d="M0 0v-46" stroke="#67cee6" stroke-dasharray="2 3"/>
      <circle cy="-47" r="12" stroke="#74e7ff" stroke-opacity=".5"/><circle cy="-47" r="5" fill="#88fff4"/>
    </g>
  </defs>
  <ellipse cx="303" cy="227" rx="302" ry="184" fill="url(#rg-shine)"/>
  <path d="M3 208 312 58l304 151v77L365 410H252L3 284Z" fill="url(#rg-grid)"/>
  <g stroke="#759cff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
    <path d="m24 254 79 39 88-44m-123 71 68 34 109-54m351-87-81 40-59-29m123 79-114 57-77-39M433 95l58 29-65 32M205 139l-91-45-74 36"/>
    <path class="rg-flow" stroke="#85faff" stroke-width="3.5" stroke-dasharray="29 172" d="m24 254 79 39 88-44m-123 71 68 34 109-54m351-87-81 40-59-29m123 79-114 57-77-39M433 95l58 29-65 32M205 139l-91-45-74 36"/>
  </g>
  <use href="#rg-point" x="104" y="293"/><use href="#rg-point" x="514" y="253"/><use href="#rg-point" x="465" y="359"/>
  <path d="m124 268 177-88 189 92-176 90Z" fill="#1e3680" stroke="#7285ff"/>
  <path d="m124 268 190 94 176-90v11l-176 90-190-94z" fill="#132661" stroke="#304d97"/>
  <path d="m153 294 161 79 152-77" stroke="#7a93ff" stroke-width="3"/>
  <g class="rg-hardware">
    <use href="#rg-node" x="164" y="228"/>
    <use href="#rg-node" x="164" y="179"/>
    <use href="#rg-node" x="164" y="130"/>
    <path d="m164 130 141-70.5L453 133l-141 71z" stroke="#9cdcff" fill="url(#rg-glass)"/>
    <path d="m177 130 128-64 134 67-127 64Z" stroke="#b3d7ff" opacity=".65"/>
    <g transform="matrix(1 .5 -1 .5 281 91)">
      <rect x="-4" y="-4" width="116" height="80" rx="10" fill="#182b6a" stroke="#99e6ff" stroke-width="2.5"/>
      @if($iso === 'DE')
        <path fill="#101421" d="M0 0h108v24H0z"/><path fill="#ef3546" d="M0 24h108v24H0z"/><path fill="#ffd453" d="M0 48h108v24H0z"/>
      @else
        <path fill="#f3faff" d="M0 0h108v72H0z"/><path fill="#1b56bb" d="M30 0h18v72H30zM0 27h108v18H0z"/>
      @endif
      <rect x="0" y="0" width="108" height="72" rx="2" stroke="#a6daff"/>
    </g>
  </g>
  <g transform="translate(450 48)"><rect width="116" height="35" rx="17.5" fill="#0e204a" stroke="#455eaa"/><circle cx="18" cy="17.5" r="4" fill="#6eeec8"/>
    <text x="68" y="22" fill="#f0f6ff" text-anchor="middle" font-size="13" font-weight="600" font-family="system-ui" direction="ltr">{{ $iso }} / VPS</text>
  </g>
</svg>
