@include('partials.tools._insight-hero')

<section class="ti-report" id="whois-result" tabindex="-1" aria-labelledby="ti-domain" hidden></section>

<script>
window.TOOL_I18N = {
  fa: {{ $isFa ? 'true' : 'false' }},
  invalid: @json(__('ui.tl_whois_invalid')), nodata: @json(__('ui.tl_whois_nodata')), generic: @json(__('ui.chat_error')),
  audit: @json(__('ui.tl_seo_btn')),
  status: @json(__('ui.tl_wk_status')), taken: @json(__('ui.domain_taken')),
  registrar: @json(__('ui.tl_wk_registrar')), created: @json(__('ui.tl_wk_created')), updated: @json(__('ui.tl_wk_updated')),
  expires: @json(__('ui.tl_wk_expires')), country: @json(__('ui.tl_ip_country')),
  ns: @json(__('ui.tl_wk_ns')), copy: @json(__('ui.au_copy')), copied: @json(__('ui.au_copied')),
  registerUrl: @json(lroute('domain.search').'?q='), similar: @json(__('ui.tl_wk_similar')),
};
</script>
