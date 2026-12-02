"""Fixed Studio Ads pilot enrollment. No generic Python or Studio destination."""

import hashlib
import json

STUDIO_ADS_RELEASE = 'studio-ads-pilot-20261202'
STUDIO_ADS_ROLLOUT = 'studio_ads_private_pilot_disabled_no_billing/v1'
SOURCE_COMMIT = 'ccd4bad1a4c0fb9b59e7f2adc0595d82a76d5d53'
RUNTIME = 'studio-stage.sOsXeb/servernet/'
FILES = (
    ('hosted/ads.py', None, '0840a10793d48d1d8cd494c075363007146993e683818c9145c13d7329f5d811'),
    ('hosted/app.py', 'f4c95f431eb3cf0dd3da500840af0612a761f9b4ffc5ad5f7df292fc98d1d2dc',
     'e0c9520a4b5a191f394114012852329b5d74fa68b174735cd4a32682b9e7a3e9'),
    ('hosted/config.py', 'aac1ba8fcd13e52b4e2be049b6ce93a29fc3b53f88bf23568aeffd783a0c863b',
     'bc82ef13194daeeafbc372e1a2a05dcab99357f1a7ed5296bef0193c9f43e55a'),
    ('web/dist/assets/index-D07ZmnxA.js', None, 'f41e98c1e9aee7e8f40c9e5744b3f77647f10b609094da6e54c522c6675d275a'),
    ('web/dist/assets/index-D0UMXrWy.css', None, 'a5a1a16b81197db8b76d0202c32a3ab64c52807028d7df4bf32ae1b7e84005ec'),
    # Publish the entrypoint only after both versioned assets exist.
    ('web/dist/index.html', 'a9a2ffd0b3662625a137ea88438f3f364f834f0320a6e88de3e1be920e5c19b3',
     '938797995eb25fea26d5fdc1cae365372487b7002b641d14166923218077169b'),
)


def expected_rows():
    return [{'source': 'servernet/' + name, 'destination': RUNTIME + name,
             'operation': 'replace' if before else 'add', 'before': before, 'after': after}
            for name, before, after in FILES]


def manifest():
    data = {'schema': 'servernet-web-release/v1', 'release': STUDIO_ADS_RELEASE,
            'git_source_commit': SOURCE_COMMIT, 'deployment_authorized': False,
            'files': expected_rows()}
    return (json.dumps(data, ensure_ascii=False, separators=(',', ':'), allow_nan=False) + '\n').encode()


def expected_profile():
    return {'release': STUDIO_ADS_RELEASE, 'repository': 'servernetir/servernet-studio',
            # The manifest is derived by this trusted scope from immutable pins.
            'manifest_commit': SOURCE_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': hashlib.sha256(manifest()).hexdigest(),
            'overlay_sha256': hashlib.sha256(b'{}\n').hexdigest(),
            'git_blobs': [{'source': row['source'], 'destination': row['destination'], 'sha256': row['after']}
                          for row in expected_rows()]}
