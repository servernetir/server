"""One fixed public-host routing reconciliation; no general enrollment authority."""

SEO_MAIL_RELEASE = 'seo-mail-canonical-20261202'
SEO_MAIL_ROLLOUT = 'public_mail_redirects_preserve_console_mail_and_write_routes/v1'
MANIFEST_COMMIT = '7adc1483a2744ef93211b327cca33363c429c7fa'
SOURCE_COMMIT = 'be7fbdb892cc3cd0211e7db91010ee8f60fc1f2c'
BEFORE = '5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091'
AFTER = '6b976d25d37c83e2aafd13776585ab8ea875a47395cfc4f003617af283760cb8'


def expected_rows():
    return [{'source': 'website/app/Http/Middleware/ConsoleHost.php',
             'destination': 'servernet_app/app/Http/Middleware/ConsoleHost.php',
             'operation': 'replace', 'before': BEFORE, 'after': AFTER}]


def expected_profile():
    return {'release': SEO_MAIL_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': '29209a5bd49cd66fe9d9fe515e0ae156e529e6e0d84dc113e0b2db813d249bc7',
            'overlay_sha256': 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
            'git_blobs': [{'source': row['source'], 'destination': row['destination'],
                           'sha256': AFTER} for row in expected_rows()]}
