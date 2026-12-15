/* Scoped acquisition CTA events. Existing checkout and purchase events remain authoritative. */
(function (w, d) {
  'use strict';
  if (w.__servernetGrowthCtaReady) return;
  w.__servernetGrowthCtaReady = true;
  var pathname = w.location.pathname;
  var localePrefix = /^\/(en|tr|az|ar|fr|ru)(?=\/|$)/;
  var path = pathname.replace(localePrefix, '') || '/';
  var language = (pathname.match(localePrefix) || [null, 'fa'])[1];
  var products = {'/ai':'ai_api','/vps/hourly':'hourly_vps','/gpu':'hourly_gpu','/cloud/n8n':'n8n','/hosting/python':'python_hosting','/vps/gpu':'gpu_vps','/cloud/community':'community'};
  var product = products[path];
  if (!product && /^\/vps\/[a-z][a-z-]{1,39}$/.test(path) && d.getElementById('vps-country-faq')) product = 'country_vps';
  if (!product) return;

  // New storefronts start without a tag. A preference is scoped to one tab.
  function setupPreferences() {
    var box = d.querySelector && d.querySelector('[data-catalog-consent]');
    if (!box || w.location.protocol !== 'https:' || w.location.hostname !== 'servernet.cloud' ||
        w.navigator.globalPrivacyControl || w.navigator.doNotTrack === '1' ||
        w.location.search || /(?:^|;\s*)snet_analytics_consent=denied(?:;|$)/.test(d.cookie) || d.getElementById('snet-gtm')) return;
    var id = box.getAttribute('data-catalog-consent');
    if (!/^GTM-[A-Z0-9]+$/.test(id)) return;
    var key = 'snet.catalog.analytics.v1', started = false, choice = '';
    try { choice = w.sessionStorage.getItem(key); } catch (_) {}
    function consent(value) {
      function gtag() { w.dataLayer.push(arguments); }
      gtag('consent', started ? 'update' : 'default', {
        analytics_storage:value, ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied'
      });
    }
    function startAnalytics() {
      if (started) return;
      w.dataLayer = w.dataLayer || [];
      consent('granted');
      started = true;
      w.ServerNetAnalytics = {track: function (eventName, params) {
        if (choice !== 'yes' || !/^(product_cta_click|hourly_vps_interaction)$/.test(eventName)) return;
        w.dataLayer.push(Object.assign({}, params, {event:eventName, content_language:language}));
      }};
      w.dataLayer.push({'gtm.start':Date.now(), event:'gtm.js'});
      var tag = d.createElement('script');
      tag.id = 'snet-gtm';
      tag.async = true;
      tag.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(id);
      d.head.appendChild(tag);
    }
    box.hidden = false;
    box.open = choice !== 'yes' && choice !== 'no';
    if (choice === 'yes') startAnalytics();
    box.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-choice]');
      if (!btn) return;
      choice = btn.getAttribute('data-choice') === 'yes' ? 'yes' : 'no';
      try { w.sessionStorage.setItem(key, choice); } catch (_) {}
      box.open = false;
      if (choice === 'yes') startAnalytics();
      else {
        if (w.ServerNetGrowthContext && typeof w.ServerNetGrowthContext.clear === 'function') w.ServerNetGrowthContext.clear();
        if (started) {
          consent('denied');
          w.location.reload();
        }
      }
    });
  }
  if (/^(az|fr|ar|ru)$/.test(language) && !w.ServerNetAnalytics) setupPreferences();
  function send(action, placement) {
    if (!w.ServerNetAnalytics || typeof w.ServerNetAnalytics.track !== 'function') return;
    if (w.ServerNetGrowthContext) w.ServerNetGrowthContext.set({source_page:pathname, cta_action:action, cta_placement:placement});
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
    if (product === 'ai_api') {
      var aiAction = {'/ai/models':'browse_models','/ai/compare':'compare_models','/ai/docs':'read_docs','/account/ai':'open_console'}[destPath];
      if (aiAction) {
        send(aiAction, link.closest('.ai-hero') ? 'hero' : link.closest('.ai-endcap') ? 'endcap' : link.closest('.ai-nav') ? 'nav' : 'page');
        if (w.ServerNetGrowthContext) w.ServerNetGrowthContext.decorate(link);
      }
      return;
    }
    if (product === 'community' && destPath === '/account/community/order' && link.closest('#community-plans')) {
      send('order', 'plans');
      return;
    }
    var placement = link.closest('#rates') ? 'rates' : link.closest('#pricing, #plans') ? 'plans' : link.closest('.hv-card') ? 'plan_card' :
      link.closest('#store') ? 'store' : link.closest('#hourly-calculator') ? 'calculator' : 'page';
    if (/^\/(?:account\/(?:cloud-store|store)(?:\/|$)|order\/)/.test(destPath)) {
      send('order', placement);
      if (w.ServerNetGrowthContext) w.ServerNetGrowthContext.decorate(link);
    }
    else if (destination.host === w.location.host && destination.pathname === pathname && destination.hash === '#gpu-configure') send('configure', link.closest('[data-gpu-cost-examples]') ? 'comparison' : 'hero');
  });
  d.addEventListener('submit', function (event) {
    if (event.defaultPrevented || path !== '/gpu' || event.target.id !== 'gpu-configure') return;
    if (typeof event.target.checkValidity === 'function' && !event.target.checkValidity()) return;
    send('request_gpu', 'configurator');
  });
})(window, document);
