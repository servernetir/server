"""Fixed Studio Ads pilot enrollment. No generic Python or Studio destination."""

import hashlib
import json

STUDIO_ADS_RELEASE = 'studio-ads-pilot-20261202'
STUDIO_ADS_ROLLOUT = 'studio_ads_private_pilot_disabled_no_billing/v1'
SOURCE_COMMIT = '30eebe998bf14660c07537201a59f8f4c5a2e5ae'
RUNTIME = 'studio-stage.sOsXeb/servernet/'
FILES = (
    ('hosted/ads.py', None, 'ddfb7230ee12e6a817dba09b8afee3715863f4459a865a7aeb145b8186c6c9b4'),
    ('hosted/app.py', 'f4c95f431eb3cf0dd3da500840af0612a761f9b4ffc5ad5f7df292fc98d1d2dc',
     'e0c9520a4b5a191f394114012852329b5d74fa68b174735cd4a32682b9e7a3e9'),
    ('hosted/config.py', 'aac1ba8fcd13e52b4e2be049b6ce93a29fc3b53f88bf23568aeffd783a0c863b',
     'bc82ef13194daeeafbc372e1a2a05dcab99357f1a7ed5296bef0193c9f43e55a'),
    ('web/dist/assets/index-BvFn74lD.js', None, '104c8aa68dc099d021494332fb51ef9687bcbf5cae3258549c47d1ac8418b743'),
    ('web/dist/assets/index-D0UMXrWy.css', None, 'a5a1a16b81197db8b76d0202c32a3ab64c52807028d7df4bf32ae1b7e84005ec'),
    # Publish the entrypoint only after both versioned assets exist.
    ('web/dist/index.html', 'a9a2ffd0b3662625a137ea88438f3f364f834f0320a6e88de3e1be920e5c19b3',
     '6708f5dd43c42409c9830f8266bb75a228bc2aa53d2d57f531425952e44436fb'),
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
