<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-page-audit.php';

function pageAuditExpect(bool $result, string $message): void
{
    if (! $result) {
        throw new RuntimeException($message);
    }
}

$fixture = scanLocalizationSurface(<<<'BLADE'
@extends('layouts.site')
@include('partials.header')
{{ __('ui.label') }} {{ __('storage') }} {{ __('ui.'.$dynamic) }}
{{ trans_choice('renewal.month_unit', 2) }} {{ lc($record) }}
{{ $isFa ? 'fa' : 'en' }}
{{-- {{ __('ui.comment_only') }} --}}
BLADE);
pageAuditExpect($fixture['references'] === ['ui.label', 'storage', 'renewal.month_unit'], 'Detect literals and whole groups; exclude comments and dynamic keys');
pageAuditExpect($fixture['dynamic_translation_calls'] === 1 && $fixture['localized_data_calls'] === 1 && $fixture['locale_branches'] === 1, 'Mark unresolved data/locale conditions');
$surface = combinedLocalizationSurface('page', ['page' => $fixture,
    'layouts.site' => scanLocalizationSurface("@include('partials.header') {{ __('ui.title') }}"),
    'partials.header' => scanLocalizationSurface("{{ __('ui.label') }}"),
]);
pageAuditExpect($surface['views_scanned'] === 3, 'Follow shared dependencies and deduplicate');
[$keys, $unknown] = expandLocalizationReferences($surface['references'], ['ui' => ['label' => 'Label', 'title' => 'Title'], 'storage' => ['title' => 'Storage', 'list.0' => 'One'], 'renewal' => ['month_unit' => 'months']]);
pageAuditExpect(count($keys) === 5 && $unknown === [], 'Whole-group references expand to all literal keys');
$report = localizationPageAudit(dirname(__DIR__), TARGET_LOCALES);
$realSurfaces = localizationSurfaces(dirname(__DIR__));
pageAuditExpect(isset($realSurfaces['panel.layout'], $realSurfaces['webtools.css-formatter'], $realSurfaces['pagination.servernet']), 'Customer panel dependencies, web tools and pagination must be inventoried');
pageAuditExpect(! isset($realSurfaces['admin.layout']) && ! isset($realSurfaces['mcp-admin.authorize']), 'Privileged surfaces are outside the customer translation inventory');
foreach ($report as $locale => $views) {
    pageAuditExpect(isset($views['pages.home']) && count($views) > 100, "$locale real frontend views must be scanned");
    pageAuditExpect($views['pages.home']['views_scanned'] > 1, "$locale shared layout dependencies must be included");
    pageAuditExpect($views['account.home']['views_scanned'] > 1 && ! in_array('panel.layout', $views['account.home']['unresolved_includes'], true), "$locale real customer layout dependencies must be included");
    foreach ($views as $view) {
        pageAuditExpect($view['publication_ready'] === false && $view['render_verified'] === false, 'A static check cannot activate or certify a page');
    }
}

// AiModelPage reads the entire group and selects model type and family at
// runtime. Literal view-key scans cannot exercise these arrays or their shape.
$path = dirname(__DIR__).'/lang/';
$modelReference = require $path.'en/ai_model.php';
$modelKeys = flattenDictionary($modelReference);
foreach (['fa', 'tr'] as $locale) {
    $base = loadDictionary($path.$locale.'/ai_model.php');
    pageAuditExpect(array_diff_key($modelKeys, $base) === [] && array_diff_key($base, $modelKeys) === [],
        "$locale/ai_model must agree on the reference key set");
}
foreach (TARGET_LOCALES as $locale) {
    $model = require $path.$locale.'/ai_model.php';
    $flat = flattenDictionary($model);
    pageAuditExpect(compareDictionaries($modelKeys, $flat) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/ai_model must match the complete reference dictionary");
    foreach ($modelReference['types'] as $type => $copy) {
        $localizedType = $model['types'][$type];
        pageAuditExpect(array_keys($localizedType) === array_keys($copy) && array_is_list($localizedType['uses']),
            "$locale/ai_model.types.$type must preserve the type schema and uses list");
    }
    foreach ($modelKeys as $key => $source) {
        $local = $flat[$key];
        pageAuditExpect($source === '' ? $local === '' : $local !== $source,
            "$locale/ai_model.$key must retain intentional blanks and avoid English copy");
        preg_match_all('/[0-9]+/', $source, $start);
        preg_match_all('/[0-9]+/', $local, $end);
        pageAuditExpect($start[0] === $end[0], "$locale/ai_model.$key must preserve literal numbers");
    }
    foreach ([
        'native_connect_ready' => ['ai:native', '/v1/inference', '202', 'URL'],
        'native_billing_ready' => ['PCM WAV', 'H.264 MP4'],
        'native_legacy_intro_ready' => ['prompt'],
        'native_workflow_ready' => ['ai:native', '/v1/inference', 'model', ':id', 'X-Request-Id', 'X-ServerNet-Charge-Irt', 'Idempotency-Key'],
        'native_workflow_async' => ['HTTP 202', 'id', 'result_url'],
        'native_token_billing_ready' => ['X-ServerNet-Charge-Irt'],
        'native_legacy_uses.1' => ['max_tokens'],
        'native_formulas.seedance_video_tokens' => ['480p', '16:9', '4', '10'],
        'native_formulas.input_video_duration' => [':seconds', ':size_limit', 'H.264 MP4'],
        'native_formulas.avatar_audio_duration' => ['PCM WAV', '10'],
        'native_formulas.reference_media' => ['H.264 MP4', 'media', '10'],
        'native_limit_ready' => ['GET /v1/models'],
        'gateway_date' => ['/v1/inference', 'UTF-8'],
        'maxBytes' => ['UTF-8'],
        'example_note' => [':scope', 'ai:models:read', 'SERVERNET_API_KEY'],
        'native_file_download_ready' => ['24'],
        'types.embedding.workflow' => ['/v1/embeddings'],
        'types.rerank.workflow' => ['/v1/rerank'],
        'types.chat.workflow' => ['max_tokens', 'X-Request-Id'],
        'connect_answer' => ['https://servernet.cloud/v1'],
        'vat' => [':percent%'],
    ] as $key => $terms) {
        foreach ($terms as $term) {
            pageAuditExpect(str_contains($flat[$key], $term), "$locale/ai_model.$key must retain $term");
        }
    }
}

// Cover entire shared UI families, including the serialized audit progress
// copy and the domain state keys chosen at runtime rather than in Blade.
$surfacePrefixes = '/^(?:au|tb|dmn|dpg|dm|dsr|dch)_/';
$surfaceKeys = static fn (array $values): array => array_filter(
    $values, static fn (string $key): bool => preg_match($surfacePrefixes, $key) === 1, ARRAY_FILTER_USE_KEY
);
$sourceUi = $surfaceKeys(loadDictionary($path.'en/ui.php'));
$baseFa = $surfaceKeys(loadDictionary($path.'fa/ui.php'));
$baseTr = $surfaceKeys(loadDictionary($path.'tr/ui.php'));
$sharedUi = array_intersect_key($sourceUi, $baseFa, $baseTr);
$domainResolver = file_get_contents(dirname(__DIR__).'/app/Support/PanelSections.php');
preg_match_all("/'(?<key>dmn_state_[a-z_]+)'/", $domainResolver, $statusKeys);
$resolvedStates = array_unique($statusKeys['key']);
pageAuditExpect(count($resolvedStates) >= 10, 'Inventory the domain resolver states');
foreach (['fr', 'ar'] as $locale) {
    $target = $surfaceKeys(loadDictionary($path.$locale.'/ui.php'));
    $localShared = array_intersect_key($target, $sharedUi);
    pageAuditExpect(compareDictionaries($sharedUi, $localShared) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/ui must cover the shared audit, tool and domain key families without fallback");
    foreach ($resolvedStates as $key) {
        pageAuditExpect(isset($target[$key]) && $target[$key] !== '' && $target[$key] !== $sourceUi[$key],
            "$locale/ui.$key must be a native label for the resolver");
    }
    foreach ([
        'tb_speed' => ['TTFB'], 'tb_headers_d' => ['A', 'F'],
        'tb_redirects_d' => ['301', '302'], 'au_s4' => ['DNS'],
        'dsr_hint' => ['15'], 'dpg_restore_offer' => [':fee'], 'dch_renew_note' => [':p'],
    ] as $key => $terms) {
        foreach ($terms as $term) {
            pageAuditExpect(str_contains($target[$key], $term), "$locale/ui.$key must retain $term");
        }
    }
    for ($stage = 1; $stage <= 5; $stage++) {
        $key = 'au_s'.$stage;
        pageAuditExpect($target[$key] !== $sourceUi[$key] && str_ends_with($target[$key], '…'),
            "$locale/ui.$key must be native progress text");
    }
}

// Check native copies of the auth and server copy sent to users, including
// email keys selected at runtime and messages returned by the power service.
$authPrefixes = '/^(?:auth|email|cx)_/';
$authSurface = static fn (array $values): array => array_filter(
    $values, static fn (string $key): bool => preg_match($authPrefixes, $key) === 1, ARRAY_FILTER_USE_KEY
);
$authEnglish = $authSurface(loadDictionary($path.'en/ui.php'));
$authShared = array_intersect_key(
    $authEnglish, $authSurface(loadDictionary($path.'fa/ui.php')), $authSurface(loadDictionary($path.'tr/ui.php'))
);
$powerSource = file_get_contents(dirname(__DIR__).'/app/Services/Cloud/CloudPower.php');
$otpView = file_get_contents(dirname(__DIR__).'/resources/views/emails/otp.blade.php');
preg_match_all("/'ui\.(?<key>cx_power_[a-z_]+)'/", $powerSource, $powerKeys);
preg_match_all("/'ui\.(?<key>email_otp_[a-z_]+)'/", $otpView, $otpKeys);
$runtimeKeys = array_unique(array_merge($powerKeys['key'], $otpKeys['key']));
pageAuditExpect(count($runtimeKeys) >= 8, 'Inventory the server power and OTP view language keys');
foreach (['fr', 'ar'] as $locale) {
    $local = $authSurface(loadDictionary($path.$locale.'/ui.php'));
    pageAuditExpect(compareDictionaries($authShared, array_intersect_key($local, $authShared)) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/ui must cover the shared auth, email and server-operation families without fallback");
    foreach ($runtimeKeys as $key) {
        pageAuditExpect(isset($local[$key]) && $local[$key] !== '' && $local[$key] !== ($authEnglish[$key] ?? null),
            "$locale/ui.$key must be native runtime text");
    }
    foreach ([
        'cx_action_fail' => [':msg'], 'cx_e_hourly_credit' => [':min', ':bal'],
        'auth_test_mode' => ['<b>', '</b>'], 'auth_lockout' => ['<b>', '</b>'],
        'email_otp_subject' => ['ServerNet'], 'email_otp_del_subject' => ['ServerNet'],
        'email_otp_intro' => ['ServerNet'], 'email_announce_subject' => ['ServerNet'],
    ] as $key => $tokens) {
        foreach ($tokens as $token) {
            pageAuditExpect(str_contains($local[$key], $token), "$locale/ui.$key must retain $token");
        }
    }
}

// Notification subjects/bodies are built from event names; the literal-key
// scanner alone cannot prove coverage of this runtime dictionary.
$noticeFamily = static fn (array $dict): array => array_filter(
    $dict, static fn (string $key): bool => preg_match('/^(?:ntf|act)_/', $key) === 1, ARRAY_FILTER_USE_KEY
);
$noticeEn = $noticeFamily(loadDictionary($path.'en/ui.php'));
$noticeShared = array_intersect_key(
    $noticeEn, $noticeFamily(loadDictionary($path.'fa/ui.php')), $noticeFamily(loadDictionary($path.'tr/ui.php'))
);
foreach (['fr', 'ar'] as $locale) {
    $dict = $noticeFamily(loadDictionary($path.$locale.'/ui.php'));
    pageAuditExpect(compareDictionaries($noticeShared, array_intersect_key($dict, $noticeShared)) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/ui must cover the shared activity and event-notification families without fallback");
    foreach (['bank_receipt', 'hourly_credit_out', 'service_ready', 'data_deletion_due', 'domain_transfer', 'ticket_reply', 'kyc_no'] as $event) {
        foreach (['_s', '_b'] as $suffix) {
            $key = 'ntf_'.$event.$suffix;
            pageAuditExpect($dict[$key] !== '' && $dict[$key] !== $noticeEn[$key],
                "$locale/ui.$key must be native text for the dynamically selected event");
        }
    }
    foreach ([
        'act_hourly_charge' => [':hours', ':amount', ':left'],
        'act_kyc_no' => [':reason'],
        'ntf_hourly_credit_out_b' => [':service', ':grace', ':url'],
        'ntf_reseller_level_changed_b' => [':level', ':discount%', ':url'],
        'ntf_domain_transfer_b' => [':domain', ':status', ':url'],
        'ntf_ticket_new_b' => [':number', ':subject', ':url'],
        'ntf_invoice_b' => [':number', ':amount', ':link'],
        'ntf_birthday_b' => [':credit', ':code', ':hours'],
    ] as $key => $tokens) {
        foreach ($tokens as $token) {
            pageAuditExpect(str_contains($dict[$key], $token), "$locale/ui.$key must retain $token");
        }
    }
    pageAuditExpect($dict['ntf_announce_s'] === 'ServerNet - :title' && $dict['ntf_announce_b'] === ':body',
        "$locale announcements are existing branding and injected-copy templates, not translated content");
}

// Require the complete native UI dictionary, not only statically referenced keys.
$uiEn = loadDictionary($path.'en/ui.php');
$uiReference = array_intersect_key($uiEn, loadDictionary($path.'fa/ui.php'), loadDictionary($path.'tr/ui.php'));
foreach (['fr', 'ar'] as $locale) {
    $dict = loadDictionary($path.$locale.'/ui.php');
    pageAuditExpect(compareDictionaries($uiReference, $dict) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/ui must match the entire shared source dictionary without fallback");
    foreach ([
        'hero_badge' => ['2009', 'SLA', '24/7'],
        'hero_domain_ph' => ['mycompany.com'],
        'hp_plans_sub' => ['20'], 'hp_inc1' => ['SSL'], 'hp_inc6' => ['24/7'],
        'ct_email_d' => ['1'], 'sla_ex1' => ['48'], 'sla_ex3' => ['DDoS'], 'sla_fm5' => ['14'],
        'pt_g_ded' => ['vCPU'],
        'srv_sub' => ['HP', 'Dell', 'Lenovo', 'Supermicro'],
        'pay_desc_invoice' => [':n'], 'sx_over_limit' => [':max'], 'parts_more' => [':count'],
    ] as $key => $tokens) {
        pageAuditExpect($dict[$key] !== $uiEn[$key], "$locale/ui.$key must be native text");
        foreach ($tokens as $token) {
            pageAuditExpect(str_contains($dict[$key], $token), "$locale/ui.$key must retain $token");
        }
    }
}

// Public article overlays are reviewed against a pinned native source. The
// current three-locale publisher must not be used to apply these overlays.
$growthRoot = dirname(__DIR__).'/resources/content/';
$articleShape = static function (string $html): array {
    preg_match_all('~</?[a-z][a-z0-9]*(?:\\s[^<>]*)?>~i', $html, $tags);
    preg_match_all('~<pre\\b[^>]*>.*?</pre>~is', $html, $examples);
    preg_match_all('~href="([^"]+)"~', $html, $links);
    preg_match_all('/[0-9]+/', strip_tags($html), $numbers);
    return [$tags[0], $examples[0], $links[1], $numbers[0]];
};

$examinedGrowthArticles = [
    'comfyui-hourly-gpu-guide' => 1,
    'cpanel-vs-directadmin' => 0,
    'git-basics-for-deployment' => 1,
    'jupyter-hourly-gpu-guide' => 1,
    'n8n-backup-migration-guide' => 2,
    'object-storage-vs-block-storage' => 1,
    'php-version-upgrade-guide' => 2,
    'python-hosting-django-flask-deployment' => 5,
];
$articleSlugs = static fn (string $folder): array => array_map(
    static fn (string $path): string => basename($path, '.json'),
    glob($growthRoot.$folder.'/*.json')
);
foreach (['growth', 'growth-locales'] as $folder) {
    pageAuditExpect($articleSlugs($folder) === array_keys($examinedGrowthArticles),
        "$folder must cover exactly the reviewed source articles");
}
// Three original English sources use an unadorned <pre>. Add only the code
// direction attribute in those overlays, not in the installed base content.
$plainCodeSource = ['git-basics-for-deployment', 'object-storage-vs-block-storage', 'php-version-upgrade-guide'];
foreach ($examinedGrowthArticles as $guide => $exampleCount) {
    $basePath = $growthRoot.'growth/'.$guide.'.json';
    $baseArticle = json_decode(file_get_contents($basePath), true, flags: JSON_THROW_ON_ERROR);
    $overlay = json_decode(file_get_contents($growthRoot.'growth-locales/'.$guide.'.json'), true, flags: JSON_THROW_ON_ERROR);
    pageAuditExpect(array_keys($baseArticle['translations']) === ['fa', 'en', 'tr'], 'Leave existing publication source schema intact');
    pageAuditExpect($overlay['schema'] === 1 && $overlay['slug'] === $baseArticle['slug']
        && $overlay['source_sha256'] === hash_file('sha256', $basePath), 'Review article overlay again after source drift');
    pageAuditExpect(array_keys($overlay['translations']) === TARGET_LOCALES, 'Provide all four new native article locales');
    $baseCopy = $baseArticle['translations']['en'];
    [$sourceTags, $sourceExamples, $sourceLinks, $sourceNumbers] = $articleShape($baseCopy['content']);
    pageAuditExpect(count($sourceExamples) === $exampleCount, "$guide retains its reviewed example count");
    $usesPlainCode = in_array($guide, $plainCodeSource, true);
    foreach ($sourceExamples as $example) {
        pageAuditExpect(str_starts_with($example, $usesPlainCode ? '<pre><code>' : '<pre dir="ltr"><code>'),
            "$guide source must keep its reviewed code block structure");
    }
    if ($usesPlainCode) {
        $sourceTags = array_map(static fn (string $tag): string => $tag === '<pre>' ? '<pre dir="ltr">' : $tag, $sourceTags);
        $sourceExamples = array_map(static fn (string $block): string => '<pre dir="ltr">'.substr($block, 5), $sourceExamples);
        preg_match_all('~<code>([^<>]*)</code>~s', $baseCopy['content'], $sourceCode);
    }
    foreach ($overlay['translations'] as $locale => $copy) {
        pageAuditExpect(array_keys($copy) === array_keys($baseCopy) && $copy['tags'] === $baseCopy['tags'], "$locale article has matching fields and technology tags");
        foreach (['title', 'excerpt', 'content'] as $field) {
            pageAuditExpect(is_string($copy[$field]) && trim($copy[$field]) !== ''
                && ! in_array($copy[$field], array_column($baseArticle['translations'], $field), true),
                "$locale $guide.$field cannot be a copy of a base language");
            $script = match ($locale) { 'ru' => '~\p{Cyrillic}~u', 'ar' => '~\p{Arabic}~u', default => null };
            pageAuditExpect($script === null || preg_match($script, strip_tags($copy[$field])) === 1,
                "$locale $guide.$field must contain native-script text");
        }
        [$tags, $examples, $links, $numbers] = $articleShape($copy['content']);
        $localize = static fn (string $text): string => str_replace('"/en/', '"/'.$locale.'/', $text);
        pageAuditExpect($tags === array_map($localize, $sourceTags)
            && $links === array_map(static fn (string $url): string => preg_replace('~^/en/~', '/'.$locale.'/', $url), $sourceLinks),
            "$locale article must retain equivalent markup and local destinations");
        pageAuditExpect($examples === $sourceExamples && $numbers === $sourceNumbers, "$locale article preserves exact code and numeric literals");
        pageAuditExpect(preg_match('/[\\x{202A}-\\x{202E}\\x{2066}-\\x{2069}]/u', $copy['content']) === 0, "$locale article must not inject direction overrides");
        if ($usesPlainCode) {
            preg_match_all('~<code>([^<>]*)</code>~s', $copy['content'], $localCode);
            pageAuditExpect($localCode[1] === $sourceCode[1], "$locale $guide must preserve inline commands/file names as well as copyable examples");
        }
        if ($guide === 'cpanel-vs-directadmin') {
            foreach (['<table>', 'Cloud', 'Metal', 'Personal PLUS', 'Lite', 'Standard', 'Transfer Tool', 'DNS', 'SSL'] as $literal) {
                pageAuditExpect(str_contains($copy['content'], $literal), "$locale panel comparison retains $literal");
            }
        }
        if ($guide === 'python-hosting-django-flask-deployment') {
            pageAuditExpect(str_contains($copy['title'], '500'), "$locale Python guide retains the error code in its title");
            foreach (['app.py', 'wsgi.py', 'DEBUG=False', 'ALLOWED_HOSTS', 'SECRET_KEY', 'ModuleNotFoundError', '/healthz', 'HTTP 200'] as $literal) {
                pageAuditExpect(str_contains($copy['content'], $literal), "$locale Python guide retains $literal");
            }
        }
        $requiredLiterals = match ($guide) {
            'git-basics-for-deployment' => ['.gitignore', '.env', 'FETCH_HEAD', '.cpanel.yml', 'HMAC-SHA256', 'X-Hub-Signature-256', 'X-GitHub-Delivery', '200 OK'],
            'object-storage-vs-block-storage' => ['<table>', 'ext4', 'XFS', 'IOPS', 'AccessControlListNotSupported', 'storage-test', 'S3_ENDPOINT', 'S3_REGION', 'TEST_BUCKET', 'HTTP 403'],
            'php-version-upgrade-guide' => ['<table>', 'phpinfo()', 'composer.lock', 'check-platform-reqs', 'config.platform', 'MultiPHP Manager', 'PHP-FPM', 'HTTP 200'],
            default => [],
        };
        foreach ($requiredLiterals as $literal) {
            pageAuditExpect(str_contains($copy['content'], $literal), "$locale $guide retains $literal");
        }
    }
}

echo "Static frontend localization inventory checks passed; no rendering or publishing performed.\n";
