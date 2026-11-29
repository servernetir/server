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
$report = localizationCoverage($root, TARGET_LOCALES, STAGED_GROUPS);
foreach ($report as $locale => $groups) {
    foreach ($groups as $group => $result) {
        expectSame(true, $result['complete'], "$locale/$group must have real entries for all reference keys");
    }
    $hosting = loadDictionary($root.'/'.$locale.'/hosting-seo.php');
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
        'cvb_hourly_existing_suf' => ['24'],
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
// The three established locales must continue to expose the full set of
// reference keys. Region-specific wording and eligibility remain independent.
foreach ($allGroups as $group) {
    $reference = loadDictionary($root.'/en/'.$group.'.php');
    foreach (['fa', 'tr'] as $locale) {
        $target = loadDictionary($root.'/'.$locale.'/'.$group.'.php');
        expectSame([], array_keys(array_diff_key($reference, $target)), "$locale/$group missing reference keys");
        expectSame([], array_keys(array_diff_key($target, $reference)), "$locale/$group unexpected keys");
    }
}

echo "Structural translation checks passed for all staged dictionaries.\n";
