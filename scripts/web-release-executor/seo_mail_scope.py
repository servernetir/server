"""One fixed public-host routing reconciliation; no general enrollment authority."""

SEO_MAIL_RELEASE = 'seo-mail-canonical-20261202'
SEO_MAIL_ROLLOUT = 'public_mail_redirects_preserve_console_mail_and_write_routes/v1'
MANIFEST_COMMIT = '1947710c947ff2402e3cacbb3c6fe3a6a6308b9d'
SOURCE_COMMIT = 'a09b121abe95372e5e609ffed17d29bb3cbf7afa'
BEFORE = '5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091'
AFTER = 'eb5addc58db0f92a2a73565e1a121a557993e477bc7436ccf365a6362a6c934e'


def expected_rows():
    return [{'source': 'website/app/Http/Middleware/ConsoleHost.php',
             'destination': 'servernet_app/app/Http/Middleware/ConsoleHost.php',
             'operation': 'replace', 'before': BEFORE, 'after': AFTER}]


def expected_profile():
    return {'release': SEO_MAIL_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': '867226dc95d4c2d6c52ef32d2faa6464611b6dfe37de930d5833786437b8f745',
            'overlay_sha256': 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
            'git_blobs': [{'source': row['source'], 'destination': row['destination'],
                           'sha256': AFTER} for row in expected_rows()]}
