/* Public product context only. No visitor IDs, referrers or arbitrary URLs. */
(function (w, d) {
  'use strict';
  if (w.ServerNetGrowthContext) return;
  var key = 'snet.product.context.v1', ttl = 30 * 60 * 1000;
  var allowed = /^\/(?:en\/|tr\/|az\/|ar\/|fr\/|ru\/)?(?:ai|gpu|vps\/hourly)$/;
  var privacy = w.navigator.globalPrivacyControl || w.navigator.doNotTrack === '1' || /(?:^|;\s*)snet_analytics_consent=denied(?:;|$)/.test(d.cookie);
  function blocked() {
    if (privacy) return true;
    if (w.location.hostname === 'servernet.cloud' && /^\/(ru|az|fr|ar)(?=\/|$)/.test(w.location.pathname)) {
      if (w.location.search) return true;
      try { return w.sessionStorage.getItem('snet.catalog.analytics.v1') !== 'yes'; } catch (_) { return true; }
    }
    return false;
  }
  function clear() {
    try { w.sessionStorage.removeItem(key); } catch (_) {}
  }
  function clean(value) {
    if (!value || !allowed.test(value.source_page || '') ||
        !/^(order|configure|request_gpu|browse_models|compare_models|read_docs|open_console)$/.test(value.cta_action || '') ||
        !/^(page|hero|plans|rates|store|calculator|plan_card|comparison|configurator|nav|endcap)$/.test(value.cta_placement || '')) return null;
    var path = value.source_page.replace(/^\/(en|tr|az|ar|fr|ru)(?=\/)/, '');
    return {source_page:value.source_page, content_language:(value.source_page.match(/^\/(en|tr|az|ar|fr|ru)\//) || [null,'fa'])[1],
      product_line:path === '/ai' ? 'ai_api' : path === '/gpu' ? 'hourly_gpu' : 'hourly_vps',
      cta_action:value.cta_action, cta_placement:value.cta_placement};
  }
  function read() {
    if (blocked()) return {};
    try {
      var saved = JSON.parse(w.sessionStorage.getItem(key));
      if (!saved || typeof saved.at !== 'number' || saved.at > Date.now() || Date.now() - saved.at > ttl) return {};
      return clean(saved.value) || {};
    } catch (_) { return {}; }
  }
  function set(value) {
    var safe = clean(value);
    if (blocked() || !safe) return;
    try { w.sessionStorage.setItem(key, JSON.stringify({at:Date.now(), value:safe})); } catch (_) {}
  }
  function decorate(link) {
    var url;
    try { url = new URL(link.href, w.location.href); } catch (_) { return; }
    if (url.protocol !== 'https:' || !/^(servernet\.cloud|console\.servernet\.cloud)$/.test(url.hostname) || url.port ||
        !/^\/(?:en\/|tr\/|az\/|ar\/|fr\/|ru\/)?account\//.test(url.pathname)) return;
    if (blocked()) {
      ['snet_from','snet_cta','snet_at'].forEach(function (name) { url.searchParams.delete(name); });
      link.href = url.href;
      return;
    }
    var value = read();
    if (!value.source_page) return;
    url.searchParams.set('snet_from', value.source_page);
    url.searchParams.set('snet_cta', value.cta_action);
    url.searchParams.set('snet_at', value.cta_placement);
    link.href = url.href;
  }
  if (!privacy && w.location.hostname === 'console.servernet.cloud') {
    var query = new URL(w.location.href).searchParams;
    set({source_page:query.get('snet_from'), cta_action:query.get('snet_cta'), cta_placement:query.get('snet_at')});
  }
  w.ServerNetGrowthContext = {read:read, set:set, decorate:decorate, clear:clear};
  // This form is shown after the public GPU intent has survived sign-in.
  // Record checkout only when the customer explicitly confirms that intent.
  var gpuForm = d.querySelector && d.querySelector('form[data-gpu-checkout-source]');
  if (gpuForm) {
    set({source_page:gpuForm.getAttribute('data-gpu-checkout-source'), cta_action:'request_gpu', cta_placement:'configurator'});
    var checkoutSent = false;
    gpuForm.addEventListener('submit', function (event) {
      if (privacy || checkoutSent || event.defaultPrevented || (gpuForm.checkValidity && !gpuForm.checkValidity()) ||
          !w.ServerNetAnalytics || typeof w.ServerNetAnalytics.track !== 'function') return;
      checkoutSent = true;
      w.ServerNetAnalytics.track('begin_checkout', {billing_cycle:'hourly',
        ecommerce:{items:[{item_id:'hourly_gpu', item_name:'Hourly GPU', item_category:'hourly_gpu', quantity:1}]}});
    });
  }
  d.addEventListener('click', function (event) {
    if (event.defaultPrevented) return;
    var link = event.target.closest && event.target.closest('a[href]');
    if (link) decorate(link);
  });
})(window, document);
