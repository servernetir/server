"""Fixed five-file presentation release: switch cloud-store country/city without a reload."""

CLOUD_STORE_LIVE_RELEASE = 'cloud-store-live-city-20261206'
CLOUD_STORE_LIVE_ROLLOUT = 'cloud_store_live_city_presentation_only/v1'
MANIFEST_COMMIT = '4513eb5be0049a1452d9a050562469fc58d567ed'
SOURCE_COMMIT = '9db7a493a8a721586c832db1725e28f0811254db'
MANIFEST_SHA256 = '503fecd9fd4d5338642c71b5f9ce414e6872f72b04911acbc5fa2964050dc846'
OVERLAY_SHA256 = 'b85ae768f07c16591ffe59e59a29c4878e057e9b5a0e057730164ee3a2bab42f'

# Source, destination, operation, live preimage, candidate, Git blob digest.
PINS = (
    ('website/public/assets/js/cloud-store-live.js',
     'public_html/assets/js/cloud-store-live.js', 'add',
     None, 'dd8cbde48ed0f689483ff8cca73bc51ea5f46e1c63cc1ceb9210e42dc3c54984',
     'dd8cbde48ed0f689483ff8cca73bc51ea5f46e1c63cc1ceb9210e42dc3c54984'),
    ('website/public/assets/js/cloud-store-experience.js',
     'public_html/assets/js/cloud-store-experience.js', 'replace',
     '60324709853e5e07169aba12481d3d93a3ed4739d88424aca1bd6b83df615c1b', '094b902e000b0f093afbec65263dc542d0f2110def9e72b581a423e207cbb19c',
     '094b902e000b0f093afbec65263dc542d0f2110def9e72b581a423e207cbb19c'),
    ('website/public/assets/js/choice-hints.js',
     'public_html/assets/js/choice-hints.js', 'replace',
     '2813deab4f80b650c0732a9452cea6b733cff8d2870ed139856f977924540618', '00f84e2d5acc3c439b1cb07b3fcdd0c813b09c2cbc9e11e4ce9d0f631311e35d',
     '00f84e2d5acc3c439b1cb07b3fcdd0c813b09c2cbc9e11e4ce9d0f631311e35d'),
    ('website/public/assets/css/panel.css',
     'public_html/assets/css/panel.css', 'overlay',
     '29a3dab6cdcd31e5481563f5264e1ee2758c28e40821ec2b123171a46a7aa05e', '6af7484bf16924748683157a2d5e534c49e1d50ddfa67946533bc4674ad47ab9',
     'e49b2672170fe38c23552edff90af08b0734944debae24583a8c1ce5c663f759'),
    ('website/resources/views/account/cloud-store.blade.php',
     'servernet_app/resources/views/account/cloud-store.blade.php', 'overlay',
     '708ef0044ee383bfb58fbe1d4e09da64795d85a17d106a39ecb1d99a937d8974', 'ffa16dfb425121447e1bcce16c6257da9be18a9d7cf4d5934ae58d0b4f174fca',
     'cc95cd14d25b4be012cd6ba85c749b1ce03bde7aefe8fe715ceecfd7eb16efb7'),
)
OVERLAY_COUNTS = {'website/public/assets/css/panel.css': 1,
                  'website/resources/views/account/cloud-store.blade.php': 2}

# Live files the swap relies on but does not change. Prepare and apply refuse drift.
DEPENDENCIES = (
    ('servernet_app/app/Http/Controllers/Account/CloudStoreController.php', 'da58a9b8e21c0fba4918c4bfc919c6533eb984a164416667f05e36c0013d486c'),
    ('public_html/assets/js/cloud-store-globe.js', '631e97231d45e50c5b911be7030ba3f7080ba6683853c199261735cc7d9e38a0'),
    ('servernet_app/resources/views/account/partials/cloud-store-location.blade.php', '2e0c359b0d48923c118b576a5b8decb1b5f21affc0b3ce7b494fc99cf3ad6a42'),
    ('servernet_app/resources/views/layouts/cloud-store.blade.php', '9400e1730c5aa14c644b8e8fa0368e0e61e4b3c9d278009e57d54ff029ff7bba'),
    ('servernet_app/resources/views/panel/layout.blade.php', 'bca3b3dbc736350a9958695a669deb842f0dc100c0f34f6855eab700d4c68d8e'),
    ('public_html/assets/js/cloud-image-cards.js', '663a21f994585a9984c595ed958f61aa4bdb5eadeb4a5efbc8344b0ba6e02cc2'),
)


def expected_rows():
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in PINS]


def expected_profile():
    return {'release': CLOUD_STORE_LIVE_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256,
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in PINS]}


def valid_overlays(overlays):
    if not isinstance(overlays, dict) or set(overlays) != set(OVERLAY_COUNTS):
        return False
    for path, count in OVERLAY_COUNTS.items():
        entry = overlays[path]
        if not isinstance(entry, dict) or set(entry) != {'source_sha256', 'proposed_sha256', 'edits'}:
            return False
        edits = entry['edits']
        if not isinstance(edits, list) or len(edits) != count:
            return False
        for edit in edits:
            if not (isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                    and type(edit['count']) is int and edit['count'] == 1
                    and isinstance(edit['old'], str) and edit['old']
                    and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']):
                return False
    return True


# ── Owner-requested follow-ups of the same presentation-only page ────────────
# Each follow-up is an exact, pinned replace of files an earlier cloud-store
# live release installed. No overlays. It reuses the same read-only
# dependencies and rollout contract. A later follow-up changes only this module
# and adds one profile; the operator hooks route every release here.
FOLLOWUPS = {}


def _register(release, manifest_commit, source_commit, manifest_sha, overlay_sha, pins):
    FOLLOWUPS[release] = {'manifest_commit': manifest_commit, 'source_commit': source_commit,
                          'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha, 'pins': tuple(pins)}


EMPTY_OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

_register(
    'cloud-store-instant-city-20261208',
    manifest_commit='4383bac5b0f32d706c64c3f93245e961ad316967',
    source_commit='f438fedcfeb26c8fb6044d11d261295469d06aca',
    manifest_sha='cc41adfa127069ed0311a4c070a68fc8f1cbb96213d914dc40ca268018fcca54',
    overlay_sha=EMPTY_OVERLAYS_SHA256,
    pins=(
        # Keep step and scroll, optimistic pick, country picks its first city.
        ('website/public/assets/js/cloud-store-live.js',
         'public_html/assets/js/cloud-store-live.js', 'replace',
         'dd8cbde48ed0f689483ff8cca73bc51ea5f46e1c63cc1ceb9210e42dc3c54984',
         'ec90a89509bbfaef931dbc23cf0c2ba4c3ff4d49299586c7dfcd09cfb1f2665f',
         'ec90a89509bbfaef931dbc23cf0c2ba4c3ff4d49299586c7dfcd09cfb1f2665f'),
    ),
)

CLOUD_STORE_LIVE_RELEASES = (CLOUD_STORE_LIVE_RELEASE, *FOLLOWUPS)


def rows_for(release):
    if release == CLOUD_STORE_LIVE_RELEASE:
        return expected_rows()
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in FOLLOWUPS[release]['pins']]


def profile_for(release):
    if release == CLOUD_STORE_LIVE_RELEASE:
        return expected_profile()
    spec = FOLLOWUPS[release]
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': spec['manifest_commit'], 'git_source_commit': spec['source_commit'],
            'manifest_sha256': spec['manifest_sha256'], 'overlay_sha256': spec['overlay_sha256'],
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in spec['pins']]}


def overlays_ok(release, overlays):
    if release == CLOUD_STORE_LIVE_RELEASE:
        return valid_overlays(overlays)
    return overlays == {}


def profile_name(release):
    return release + '-profile.json'
