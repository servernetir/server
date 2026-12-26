<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-coverage.php';

function expectSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message.'; expected '.var_export($expected, true).', got '.var_export($actual, true));
    }
}

$source = flattenDictionary(['nested' => ['name' => 'Hello :name, :count items'], 'page' => 'Page :page', 'brand' => 'ServerNet', 'limit' => 42]);
$good = flattenDictionary(['nested' => ['name' => ':count éléments pour :name'], 'page' => 'Page :page', 'brand' => 'ServerNet', 'limit' => 42]);
expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($source, $good), 'Reordered placeholders and proper brand names are valid');
$bad = ['nested.name' => 'Bonjour', 'brand' => '', 'limit' => '42', 'unknown' => 'x'];
expectSame(['missing' => ['page'], 'extra' => ['unknown'], 'invalid' => ['nested.name' => 'placeholders', 'brand' => 'empty', 'limit' => 'type']], compareDictionaries($source, $bad), 'Incomplete dictionaries must not pass');
expectSame([':page'], placeholders('https://example.test/path ai:native :page :page'), 'Only Laravel placeholders, deduplicated');
expectSame(['ui.label', 'ui.months'], literalTranslationKeys("{{ __('ui.label') }} @lang('ui.label') {{ trans_choice('ui.months', 2) }} {{ __('ui.prefix'.\$name) }}"), 'Detect exact literal UI keys without misreading dynamic prefixes');
expectSame(['missing' => [], 'extra' => [], 'invalid' => ['bold' => 'markup', 'plural' => 'plural selectors']],
    compareDictionaries(['bold' => '<b>Safe</b>', 'plural' => '{1} month|[2,*] months'],
        ['bold' => '<b onclick="changed">Sûr</b>', 'plural' => '{1} mois|[3,*] mois']),
    'Do not change markup or billing plural branches');

$root = dirname(__DIR__).'/lang';
$referenceUi = loadDictionary($root.'/en/ui.php');
$cloudUi = array_filter($referenceUi, static fn (string $key): bool => str_starts_with($key, 'cvb_') || str_starts_with($key, 'cs_'), ARRAY_FILTER_USE_KEY);
expectSame(true, count($cloudUi) > 0, 'Cloud order and server management reference subset must not be empty');
$productUi = array_filter($referenceUi, static fn (string $key): bool => str_starts_with($key, 'hv_') || str_starts_with($key, 'gpu_') || str_starts_with($key, 'os_'), ARRAY_FILTER_USE_KEY);
expectSame(true, count($productUi) > 0, 'Hourly VPS, GPU and order summary reference subset must not be empty');
$paymentUi = array_filter($referenceUi, static fn (string $key): bool => preg_match('/^(chk|inv|invl|invp|pres|cy)_/', $key) === 1, ARRAY_FILTER_USE_KEY);
expectSame(true, count($paymentUi) > 0, 'Checkout and payment reference subset must not be empty');
$clientUi = array_filter($referenceUi, static fn (string $key): bool => preg_match('/^(tk|svc|pnl|prof|sec)_/', $key) === 1, ARRAY_FILTER_USE_KEY);
expectSame(true, count($clientUi) > 0, 'Support, services, client dashboard, profile and security reference subset must not be empty');

// Tool controls, literal dependencies in the actual templates, and the data
// rendered by lc() are three distinct checks. None enables a route or claims
// native coverage of the separate, long-form SEO guides.
$website = dirname(__DIR__);
// Check the document-direction contract without changing route publication.
// The regular site, customer panel and sign-in shell use the same site layout.
require_once $website.'/app/Support/InternationalMarket.php';
require_once $website.'/app/helpers.php';
foreach (['fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr', 'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl'] as $locale => $direction) {
    expectSame($direction, locale_direction($locale), "$locale document direction");
}
$siteLayout = file_get_contents($website.'/resources/views/layouts/site.blade.php');
expectSame(true, str_contains($siteLayout, 'dir="{{ $documentDirection }}"'), 'Shared layout supplies the document direction');
foreach (['panel/layout', 'auth/shell'] as $view) {
    expectSame(true, str_contains(file_get_contents($website.'/resources/views/'.$view.'.blade.php'), "@extends('layouts.site')"),
        "$view inherits shared site direction and layout");
}
$toolUi = array_filter($referenceUi, static fn (string $key): bool => preg_match('/^(wt|imc)_/', $key) === 1 || $key === 'bl_home', ARRAY_FILTER_USE_KEY);
expectSame(true, count($toolUi) > 0, 'Web tool reference subset must not be empty');
$networkUi = array_filter($referenceUi, static fn (string $key): bool => preg_match('/^(lk|tl)_/', $key) === 1, ARRAY_FILTER_USE_KEY);
expectSame(true, count($networkUi) > 0, 'Network diagnostics and tool hub dictionary reference must not be empty');
$categories = (require $website.'/config/webtools.php')['categories'];
$toolViews = ['pages/webtools', 'pages/webtool', 'partials/webtool-sidebar', 'partials/tool-next-step'];
$toolSlugs = [];
$toolCards = [];
foreach ($categories as $category => $card) {
    $toolCards['category.'.$category] = $card;
    foreach ($card['tools'] as $slug => $tool) {
        expectSame(false, isset($toolSlugs[$slug]), 'Web tool slugs must be unique');
        $toolSlugs[$slug] = true;
        $toolCards['tool.'.$slug] = $tool;
        $toolViews[] = 'webtools/'.$slug;
    }
}
expectSame(true, count($toolSlugs) > 0, 'Web tool catalog must not be empty');
// calendar is a single shared renderer used by four dated tools on the public site.
// It has no independent /webtools/calendar product card or route.
expectSame(false, isset($toolSlugs['calendar']), 'Do not register the shared renderer as a separate tool');
$toolViews[] = 'webtools/calendar';
$registeredSlugs = array_keys($toolSlugs);
$expectedBladeNames = array_merge($registeredSlugs, ['calendar']);
sort($expectedBladeNames, SORT_STRING);
$toolBladeSlugs = array_map(static fn (string $file): string => basename($file, '.blade.php'), glob($website.'/resources/views/webtools/*.blade.php') ?: []);
sort($registeredSlugs, SORT_STRING);
sort($toolBladeSlugs, SORT_STRING);
expectSame($expectedBladeNames, $toolBladeSlugs, 'Each configured tool must lead to its own real view');
$toolReferenceKeys = [];
foreach ($toolViews as $view) {
    $path = $website.'/resources/views/'.$view.'.blade.php';
    expectSame(true, is_file($path), "Missing web tool surface $view");
    foreach (literalTranslationKeys((string) file_get_contents($path)) as $literal) {
        [$group, $key] = explode('.', $literal, 2);
        $toolReferenceKeys[$group][$key] = true;
    }
}
foreach ($toolReferenceKeys as $group => $keys) {
    $english = loadDictionary($root.'/en/'.$group.'.php');
    expectSame([], array_keys(array_diff_key($keys, $english)), "Unknown web tool literals in $group");
    foreach (array_merge(['fa', 'en', 'tr'], TARGET_LOCALES) as $locale) {
        $reference = array_intersect_key($english, $keys);
        $target = loadDictionary($root.'/'.$locale.'/'.$group.'.php');
        expectSame([], array_keys(array_diff_key($reference, $target)), "$locale/$group missing literal web tool labels");
    }
}
foreach ($toolCards as $name => $card) {
    expectSame(['t', 'd'], array_keys($card['en']), "$name reference must have a title and description");
    foreach (array_merge(['fa', 'en', 'tr'], TARGET_LOCALES) as $locale) {
        $copy = $card[$locale] ?? [];
        expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($card['en'], $copy), "$locale/$name card must render without fallback");
        if (in_array($locale, TARGET_LOCALES, true)) {
            foreach (['t', 'd'] as $field) {
                expectSame(false, $card['en'][$field] === $copy[$field], "$locale/$name.$field must not be copied English");
            }
        }
    }
}

// These content entries follow the same literal structure read by the actual
// controller. Do not let PHP parse or shape mismatches fall back silently.
$toolGuides = require $website.'/resources/content/webtools-seo.php';
$guideSlugs = array_keys($toolGuides);
sort($guideSlugs, SORT_STRING);
expectSame($registeredSlugs, $guideSlugs, 'Every registered tool has exactly one guide');
foreach ($registeredSlugs as $slug) {
    $guide = $toolGuides[$slug] ?? [];
    expectSame(true, isset($guide['en']['intro'], $guide['en']['steps'], $guide['en']['faq']), "$slug reference guide must have the complete structure");
    $english = flattenDictionary($guide['en']);
    $englishKeys = array_keys($english);
    sort($englishKeys, SORT_STRING);
    foreach (['fa', 'tr'] as $locale) {
        $base = flattenDictionary($guide[$locale] ?? []);
        $baseKeys = array_keys($base);
        sort($baseKeys, SORT_STRING);
        expectSame($englishKeys, $baseKeys, "$locale/$slug base guide structure");
        expectSame([], array_filter($base, static fn ($value): bool => ! is_string($value) || trim($value) === ''), "$locale/$slug base guide text");
    }
    foreach (TARGET_LOCALES as $locale) {
        expectSame(['missing' => [], 'extra' => [], 'invalid' => []],
            compareDictionaries($english, flattenDictionary($guide[$locale] ?? [])),
            "$locale/$slug must have a native intro, steps and FAQ");
    }
}

$report = localizationCoverage($root, TARGET_LOCALES, STAGED_GROUPS);
foreach ($report as $locale => $groups) {
    foreach ($groups as $group => $result) {
        expectSame(true, $result['complete'], "$locale/$group must have real entries for all reference keys");
    }
    $hosting = loadDictionary($root.'/'.$locale.'/hosting-seo.php');
    $countryReference = loadDictionary($root.'/en/country-seo.php');
    $countryCopy = loadDictionary($root.'/'.$locale.'/country-seo.php');
    foreach ($countryReference as $key => $englishValue) {
        expectSame(true, $countryCopy[$key] !== $englishValue, "$locale/country-seo.$key must not use English copy");
    }
    foreach (['Mbps', 'GB/TB'] as $unit) {
        expectSame(true, str_contains($countryCopy['checks.2'], $unit), "$locale/country-seo must preserve $unit");
    }
    expectSame('linux', $hosting['windows.other_slug'], "$locale/hosting-seo routing slug must not be translated");
    expectSame('windows', $hosting['linux.other_slug'], "$locale/hosting-seo routing slug must not be translated");
    expectSame('€', loadDictionary($root.'/'.$locale.'/domain-discovery.php')['currency_unit'], "$locale/domain-discovery currency must not change");
    $hourly = loadDictionary($root.'/'.$locale.'/hourly.php');
    foreach (['test', 'app', 'worker'] as $index => $id) {
        expectSame($id, $hourly["scenarios.$index.id"], "$locale hourly calculator scenario identifier must not be translated");
    }
    $transactional = loadDictionary($root.'/'.$locale.'/transactional-email.php');
    foreach (['shield', 'send', 'check'] as $index => $id) {
        expectSame($id, $transactional["delivery_cards.$index.0"], "$locale transactional-email icon identifier must not be translated");
    }
    foreach (['transactional-email-setup', 'spf-dkim-dmarc-setup', 'email-client-configuration'] as $index => $slug) {
        expectSame($slug, $transactional["guides.$index.0"], "$locale transactional-email guide route must not be translated");
    }
    expectSame('EUR', $transactional['currency_eur'], "$locale transactional-email EUR code must not change");
    expectSame('USD', $transactional['currency_usd'], "$locale transactional-email USD code must not change");
    expectSame(true, str_contains($transactional['price_note'], '50 KB'), "$locale transactional-email estimate message size must not change");
    $ai = loadDictionary($root.'/'.$locale.'/ai.php');
    foreach ([
        'native_docs_desc' => ['ai:native', '8 MB', '60', 'H.264', '6 MB', '10', '1080p'],
        'native_docs_poll' => ['HTTP 202', 'result_url', 'Idempotency-Key', 'X-ServerNet-Charge-Irt'],
        'input_operations_desc' => ['ai:embedding', 'ai:rerank', '128'],
        'step2' => ['ai:chat', 'ai:models:read'],
        'model_list' => ['GET /v1/models'],
        'streaming' => ['stream=true', 'servernet_charge_irt', '[DONE]'],
        'retries' => ['Idempotency-Key', '24', 'x-should-retry:false'],
        'errors_text' => ['401', '402', '403', '429', '503', 'X-Request-Id'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($ai[$key], $token), "$locale/ai.$key must preserve $token");
        }
    }
    $identity = loadDictionary($root.'/'.$locale.'/identity.php');
    foreach ([
        'quote_help' => ['GET /quotes/{service}', 'total_irt', 'price_version'],
        'states_help' => ['HTTP 202', 'HTTP 402', '403', '409', '429'],
        'terms_unknown' => ['15'],
        'terms_privacy' => ['24'],
        'report_help' => ['customer_id', 'token_id', 'financial_status', 'UTC'],
        'control_help' => ['true', 'false', 'KYC'],
        'price_sync_help' => ['48', '30'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($identity[$key], $token), "$locale/identity.$key must preserve $token");
        }
    }
    foreach (['workspace_input_IBAN', 'workspace_input_iban'] as $key) {
        expectSame('IBAN', $identity[$key], "$locale/identity.$key must preserve the field acronym");
    }
    $madar = loadDictionary($root.'/'.$locale.'/madar.php');
    foreach ([
        'terms_text' => ['Google Maps', 'Trustpilot'],
        'sponsorship' => ['sponsored', 'nofollow'],
        'campaigns.gpu-video.requirements' => ['30–90'],
        'campaigns.referral.requirements' => ['1,000,000 IRT', '14'],
        'campaigns.gpu-guide.requirements' => ['600'],
        'campaigns.migration-story.requirements' => ['400', '90'],
        'errors.fixed_program' => ['37'],
        'limits' => ['30'],
        'review_eta' => ['7'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($madar[$key], $token), "$locale/madar.$key must preserve $token");
        }
    }
    $dns = loadDictionary($root.'/'.$locale.'/dns.php');
    foreach ([
        'check.dnssec_block_body' => ['DS', 'DNSSEC'],
        'zone.ns_wait' => ['48'],
        'err.name_invalid' => ['63'],
        'err.a_invalid' => ['IPv4', '185.10.20.30'],
        'err.srv_name' => ['_service._tcp', '_service._udp'],
        'err.caa_flags' => ['0', '128'],
        'err.caa_tag' => ['issue', 'issuewild', 'iodef'],
        'err.srv_port' => ['0', '65535'],
        'import.origin_outside_zone' => ['$ORIGIN'],
        'import.file_hint' => ['Export zone', 'BIND file'],
        'ux.drop_hint' => ['.zone', '.txt', '.db'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($dns[$key], $token), "$locale/dns.$key must preserve $token");
        }
    }
    $ui = loadDictionary($root.'/'.$locale.'/ui.php');
    // Include keys constructed dynamically and the existing shared labels, not
    // just the literal references found by the public-copy exporter.
    expectSame([], array_keys(array_diff_key($cloudUi, $ui)), "$locale cloud order/server management dictionary subset must be complete");
    expectSame([], array_keys(array_diff_key($productUi, $ui)), "$locale hourly VPS, GPU and order summary dictionary subset must be complete");
    expectSame([], array_keys(array_diff_key($paymentUi, $ui)), "$locale checkout, invoice and payment reference subset must be complete");
    expectSame([], array_keys(array_diff_key($clientUi, $ui)), "$locale ticket, services, dashboard, profile and security reference subset must be complete");
    expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($toolUi, array_intersect_key($ui, $toolUi)), "$locale web tool reference subset must be complete");
    expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($networkUi, array_intersect_key($ui, $networkUi)), "$locale network diagnostics and tool hub reference subset must be complete");
    foreach (['imc_43' => '4:3', 'imc_169' => '16:9', 'wt_bc_ean' => 'EAN-13', 'wt_imc_px' => 'px'] as $key => $literal) {
        expectSame($literal, $ui[$key], "$locale/ui.$key technical value must remain exact");
    }
    foreach (['lk_ttl' => 'TTL', 'lk_ping_ms' => 'ms', 'lk_sp_ms' => 'ms', 'lk_cwv_s' => 's', 'tl_vitals' => 'Core Web Vitals'] as $key => $literal) {
        expectSame($literal, $ui[$key], "$locale/ui.$key network measurement label must remain exact");
    }
    expectSame(2, substr_count($ui['tk_attach'], '5'), "$locale ticket attachment count and size limits must both remain 5");
    expectSame(2, substr_count($ui['tk_attach_opt'], '5'), "$locale optional ticket attachment count and size limits must both remain 5");
    expectSame('UTC', $ui['gpu_request_deadline_timezone'], "$locale funding deadline time basis is fixed");
    expectSame(2, substr_count($ui['gpu_hourly_lifecycle'], '24'), "$locale initial credit and powered-off retention hours must remain distinct");
    foreach (['inv_bank_sheba' => 'IBAN', 'invp_gw_zarinpal' => 'ZarinPal', 'invp_gw_bale' => 'Bale'] as $key => $literal) {
        expectSame($literal, $ui[$key], "$locale/ui.$key payment label must remain exact");
    }
    foreach ([
        'hu_quote_help' => ['15', '24'],
        'bill_save' => [':percent%'],
        'hp_inc5' => ['14'],
        'hp_infra_sub' => ['Tier III+', '24/7'],
        'ct_hours_d' => ['24/7', '9:00', '18:00'],
        'tl_seo_lead' => ['40+'],
        'cvb_e_rate' => [':sec'],
        'cvb_hourly_end_suspend' => ['24'],
        'cvb_e_hourly_credit' => [':hours', ':min', ':bal'],
        'cvb_e_hourly_credit_combined' => [':hours', ':min', ':bal'],
        'cvb_retention_suf' => ['24'],
        'cvb_ip_pre' => ['IPv4'],
        'cvb_ssh_note1' => ['<span dir="ltr">.pub</span>', '<b>', '</b>'],
        'cvb_tax_incl' => [':pct%'],
        'cs_windows_console_setup_password' => ['Ctrl+Alt+Del', 'Administrator'],
        'cs_windows_console_setup_rdp' => ['Remote Desktop', 'Server Manager', 'Local Server', 'Administrator'],
        'cs_gpu_docs' => ['/docs'],
        'cs_gpu_gate_token' => ['X-SN-Token', '?sn_token=YOUR_TOKEN'],
        'cs_gpu_comfy_d' => ['404', 'base64'],
        'cs_gpu_first_slow' => ['2'],
        'hv_rates_d' => ['720'],
        'hv_step1_d' => [':hours', ':min'],
        'hv_faq2_a' => [':hours', ':min'],
        'hv_faq3_a' => [':hours'],
        'gpu_app_llm_d' => ['OpenAI', 'API'],
        'gpu_request_wallet_billing' => ['24'],
        'gpu_fund_request' => ['24'],
        'gpu_request_deadline_remaining' => [':hours', ':minutes'],
        'gpu_building_unpaid' => ['<b>', '</b>'],
        'os_tax_note' => [':p%'],
        'os_saved' => [':amount', ':months'],
        'os_cta_dynamic' => [':cycle', ':total'],
        'os_step1' => ['1'],
        'os_step2' => ['2'],
        'os_step3' => ['3'],
        'os_step4' => ['4'],
        'pres_note_fail' => ['72'],
        'pres_ref_snapppay' => ['Snapp! Pay'],
        'chk_lbl_ip' => ['IPv4'],
        'chk_server_ip_note' => ['192.168.x.x', '127.0.0.1', 'root'],
        'chk_dom_sub_d' => ['servernet.cloud'],
        'chk_reserved_names' => ['www', 'mail'],
        'chk_renew_note' => [':cycle'],
        'inv_bank_pending' => [':ref'],
        'inv_bank_deposit_instr' => [':amount'],
        'inv_wire_amount_ph' => [':cur'],
        'inv_cy_txid_ph' => ['TXID'],
        'cy_intro' => [':min'],
        'cy_network_only' => [':net'],
        'cy_for_invoice' => [':amount'],
        'inv_bale_hint' => ['<b>Start</b>', 'ServerNet', 'Bale'],
        'inv_download_receipt' => ['PDF'],
        'inv_download_proforma' => ['PDF'],
        'tk_attach' => ['PDF'],
        'tk_attach_opt' => ['PDF'],
        'svc_terminate_question' => [':name'],
        'svc_gpu_card_note' => ['SSH', 'root'],
        'svc_s3_endpoint' => ['S3'],
        'pnl_card_16' => ['16'],
        'pnl_invoice_due' => [':number'],
        'pnl_bank_only_yours' => [':name'],
        'pnl_bank_no_pan' => ['IBAN', '<b>', '</b>'],
        'prof_selfie_hint' => ['JPG/PNG', '5'],
        'prof_doc_address_hint' => ['3', 'PDF', '5'],
        'prof_foreign_note' => ['KYC', 'Wise', 'Binance', '3'],
        'sec_min8' => ['8'],
        'sec_pw_sent' => [':dest'],
        'sec_ip_enf_warn' => ['IP', ':ip'],
        'sec_api_cidrs_h' => ['IP', 'WHMCS'],
        'sec_ai_reset_day_h' => ['1', '28'],
        'wt_bc_err_ascii' => ['128', 'ASCII', '0-127'],
        'wt_cs_legend' => ['WCAG 2.1', '4.5:1', '7:1', '24px', '19px', '3:1'],
        'wt_qr_note' => ['PNG', 'UTF-8', '4', '1', '10'],
        'wt_ctg_how_1' => ['width:0', 'height:0'],
        'wt_gm_note' => ['backdrop-filter', '-webkit-', '76+', '103+'],
        'wt_pc_limit' => ['40'],
        'wt_ws_safe' => ['ZWNJ', 'ZWJ', 'U+200C', 'U+200D'],
        'tl_ip_hint3' => ['IPv4', 'IPv6'],
        'tl_app_s4_d' => ['APK', 'IPA', 'Google Play', 'App Store'],
        'lk_ports_hint' => ['32'],
        'lk_bad_ports' => ['1', '65535', '8000-8010'],
        'lk_ports_skipped_note' => [':n'],
        'lk_dnssec_auth' => ['AD'],
        'lk_ch_ok_of' => [':ok', ':n'],
        'lk_cwv_wait' => ['Google', '20–30'],
        'aib_publish' => ['48'],
        'aib_deploy_d' => ['ServerNet', 'NVMe', 'SSL'],
        'dsr_title' => ['ServerNet', '.ir', '100+'],
        'dpg_transfer_wait' => ['5'],
        'dpg_transfer_fail' => ['24'],
        'dpg_lock_note' => ['ServerNet', 'EPP'],
        'parts_lead' => ['HPE ProLiant', 'Gen8', 'Gen12', 'RAID'],
        'parts_search_ph' => ['2680', 'P440ar'],
        'cx_type_delete' => ['DELETE'],
        'cxp_tun_h' => ['WireGuard', 'TCP'],
        'cxp_step1' => ['1', 'WinBox', 'New Terminal'],
        'rsl_dl_wp' => ['WordPress', 'WooCommerce', 'v:v'],
        'rsl_step_test' => ['WHMCS', 'Test Connection'],
        'vnc_notes_2' => ['Ctrl+W', 'Ctrl+Alt+Del'],
        'tfa_apps' => ['Google Authenticator', 'Microsoft Authenticator', 'Authy'],
        'bl_cta_d' => ['NVMe', 'SSL', '24/7'],
        'status_no_history' => ['90'],
        'sla_s6_d' => ['30'],
        'ab_sla' => ['2', '4'],
        'scf_cidr_bad' => ['CIDR', '1.2.3.4', '1.2.3.0/24'],
        'scf_rule_cap' => ['50'],
        'svd_specs' => ['vCPU', 'RAM', ':core', ':ram', ':disk', ':traffic'],
        'iv_cp_irt_only' => ['IRT'],
        'rp_mail_preview' => [':score/100', ':issues'],
        'srv_deliver' => ['1–7'],
        'receipt_evidence_hint' => ['JPG', 'PNG', 'PDF', '5'],
        'top_min_note' => ['EUR', '5'],
        'iran_gate_blocked' => ['Shahkar'],
        'eu_data_body' => ['28', '27', 'DPA'],
        'sec_ai_budget_chip' => [':budget'],
        'sec_ai_reset_chip' => [':day'],
        'sec_ai_keys_chip' => [':n'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($ui[$key], $token), "$locale/ui.$key must preserve $token");
        }
    }
}
foreach (stagedUiCoverage(dirname(__DIR__), TARGET_LOCALES) as $locale => $result) {
    expectSame(true, $result['subset_complete'], "$locale/shared, home, auth and error literal UI subset must be translated");
    expectSame(true, $result['required_keys'] > 0, "$locale/staged UI surface must not be empty");
}
$allGroups = array_map(static fn (string $file): string => basename($file, '.php'), glob($root.'/en/*.php') ?: []);
expectSame([], providedLocalizationErrors($root, TARGET_LOCALES, $allGroups), 'Check every supplied candidate entry, even in incomplete groups');
// Every shared dictionary now has all seven language versions. Keep the
// complete set and structural contract; regional eligibility remains separate.
foreach ($allGroups as $group) {
    $reference = loadDictionary($root.'/en/'.$group.'.php');
    foreach (['fa', 'tr', ...TARGET_LOCALES] as $locale) {
        $target = loadDictionary($root.'/'.$locale.'/'.$group.'.php');
        expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($reference, $target),
            "$locale/$group must satisfy full shared dictionary parity without fallback");
    }
}

foreach (TARGET_LOCALES as $locale) {
    $model = loadDictionary($root.'/'.$locale.'/ai_model.php');
    foreach ([
        'native_video_size_safe' => ['750'],
        'native_connect_ready' => ['ai:native', '/v1/inference', '202'],
        'native_workflow_ready' => [':id', 'X-Request-Id', 'X-ServerNet-Charge-Irt', 'Idempotency-Key'],
        'native_workflow_async' => ['HTTP 202', 'result_url'],
        'native_formulas.seedance_video_tokens' => ['480p', '16:9', '4', '10'],
        'native_formulas.input_video_duration' => ['H.264', 'MP4', ':seconds', ':size_limit'],
        'connect_answer' => ['https://servernet.cloud/v1', ':id'],
        'types.embedding.limit' => ['128'],
        'types.rerank.limit' => ['128'],
    ] as $key => $contractTokens) {
        foreach ($contractTokens as $token) {
            expectSame(true, str_contains($model[$key], $token), "$locale/ai_model.$key must preserve $token");
        }
    }
    foreach (['image', 'audio', 'video', 'music', 'classification'] as $type) {
        expectSame('', $model['types.'.$type.'.billing'], "$locale/ai_model.$type must preserve the deliberate empty billing field");
    }
}
foreach (['ru', 'az'] as $locale) {
    $ui = loadDictionary($root.'/'.$locale.'/ui.php');
    expectSame('ServerNet - :title', $ui['ntf_announce_s'], "$locale/announcement keeps the brand and title placeholder");
    expectSame(':body', $ui['ntf_announce_b'], "$locale/announcement remains a pure body placeholder");
}
$faUi = loadDictionary($root.'/fa/ui.php');
expectSame('', $faUi['cvb_per_before'], 'Persian monthly price uses a suffix rather than repeating the period');
foreach (['cvb_per_after', 'cvb_ip_suf', 'cvb_ip_opt_suf'] as $key) {
    expectSame(true, str_contains($faUi[$key], 'در ماه'), "Persian $key includes the monthly period");
}


echo "Structural translation checks passed for all shared dictionaries in seven languages.\n";
