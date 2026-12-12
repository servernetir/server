/* Scoped acquisition CTA events. Existing checkout and purchase events remain authoritative. */
(function (w, d) {
  'use strict';
  if (w.__servernetGrowthCtaReady) return;
  w.__servernetGrowthCtaReady = true;
  var pathname = w.location.pathname;
  var localePrefix = /^\/(en|tr|az|ar|fr|ru)(?=\/|$)/;
  var path = pathname.replace(localePrefix, '') || '/';
  var language = (pathname.match(localePrefix) || [null, 'fa'])[1];
  var products = {'/vps/hourly':'hourly_vps','/gpu':'hourly_gpu','/cloud/n8n':'n8n','/hosting/python':'python_hosting','/vps/gpu':'gpu_vps'};
  var product = products[path];
  if (!product && /^\/vps\/[a-z][a-z-]{1,39}$/.test(path) && d.getElementById('vps-country-faq')) product = 'country_vps';
  if (!product) return;
  function send(action, placement) {
    if (!w.ServerNetAnalytics || typeof w.ServerNetAnalytics.track !== 'function') return;
    w.ServerNetAnalytics.track('product_cta_click', {
      product_line: product,
      cta_action: action,
      cta_placement: placement,
      source_page: pathname,
      content_language: language
    });
  }
  d.addEventListener('click', function (event) {
    if (event.defaultPrevented) return;
    var link = event.target.closest && event.target.closest('a[href]');
    if (!link) return;
    var destination;
    try { destination = new URL(link.href, w.location.href); } catch (_) { return; }
    // Only explicit product contact CTAs count. Never include their phone,
    // email, destination URL or user-provided query in the event payload.
    if (link.getAttribute('data-growth-cta') === 'consultation') {
      var contactProtocol = destination.protocol;
      if (contactProtocol !== 'tel:' && contactProtocol !== 'mailto:' && contactProtocol !== 'http:' && contactProtocol !== 'https:') return;
      var contactPlacement = link.getAttribute('data-growth-placement');
      send('consultation', /^(hero|plans|contact)$/.test(contactPlacement) ? contactPlacement : 'page');
      return;
    }
    if (destination.protocol !== 'http:' && destination.protocol !== 'https:') return;
    if (destination.host !== w.location.host && destination.hostname !== 'console.servernet.cloud') return;
    var destPath = destination.pathname.replace(localePrefix, '');
    var placement = link.closest('#rates') ? 'rates' : link.closest('#pricing, #plans') ? 'plans' : link.closest('.hv-card') ? 'plan_card' :
      link.closest('#store') ? 'store' : link.closest('#hourly-calculator') ? 'calculator' : 'page';
    if (/^\/(?:account\/(?:cloud-store|store)(?:\/|$)|order\/)/.test(destPath)) send('order', placement);
    else if (destination.host === w.location.host && destination.pathname === pathname && destination.hash === '#gpu-configure') send('configure', 'hero');
  });
  d.addEventListener('submit', function (event) {
    if (event.defaultPrevented || path !== '/gpu' || event.target.id !== 'gpu-configure') return;
    if (typeof event.target.checkValidity === 'function' && !event.target.checkValidity()) return;
    send('request_gpu', 'configurator');
  });
})(window, document);
