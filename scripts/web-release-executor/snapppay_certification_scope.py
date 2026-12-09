"""Fixed three-file SnappPay certification release: payload flags, Persian category, staging switch."""

SNAPPPAY_RELEASE = 'snapppay-certification-20261208'
SNAPPPAY_ROLLOUT = 'snapppay_certification_payload_only/v1'
MANIFEST_COMMIT = '5245e49a2629780e98ca99ffbc23e635bf798757'
SOURCE_COMMIT = 'a28d5be0adba3fc96dc1ba21d607bc91ca108f0b'
MANIFEST_SHA256 = '8e88630e4892331d4940c04acc68fe1a383809f1ad48f9c12a3fa82b802533c9'
OVERLAY_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# Source, destination, operation, live preimage, candidate, Git blob digest.
PINS = (
    ('website/config/snapppay.php',
     'servernet_app/config/snapppay.php', 'replace',
     '8bcd6be48bd83c1eb609b8ef067e02d987279f02bc558b44311c38bc5986b32e',
     '2cd0953662d2d6a14c928b24c98379ccd90a5baa87929c8ea845e34fbe163203',
     '2cd0953662d2d6a14c928b24c98379ccd90a5baa87929c8ea845e34fbe163203'),
    ('website/app/Services/Payment/SnappPay/SnappPayClient.php',
     'servernet_app/app/Services/Payment/SnappPay/SnappPayClient.php', 'replace',
     '7862c4ec1dd3f3cbefcb7254a20ff0d761fc88f9cf97acfa0230ed6365284372',
     'bd45b12e52f57baabf9ed29614b8c9b64739ee5f5a4698fb0596d7547cb602c8',
     'bd45b12e52f57baabf9ed29614b8c9b64739ee5f5a4698fb0596d7547cb602c8'),
    ('website/app/Services/Payment/SnappPay/SnappPayCart.php',
     'servernet_app/app/Services/Payment/SnappPay/SnappPayCart.php', 'replace',
     '44de8a0f26d807e8a5f2f5bc271be026da4b5f1317fea055d2559e402170423b',
     'f54072e7435477225bfd5c614a55554236a3f4163b363f82c959cc62ec279261',
     'f54072e7435477225bfd5c614a55554236a3f4163b363f82c959cc62ec279261'),
)

# Live files the release relies on but does not change. Prepare and apply refuse drift.
DEPENDENCIES = (
    ('servernet_app/app/Services/Payment/SnappPay/SnappPayGateway.php', 'ed80f2f3e403a97e976b1068272ff35a773efd3407a4d08b45a225143b97ad18'),
    ('servernet_app/app/Services/Payment/SnappPay/SnappPayAdmin.php', 'e892fa654848c9e11cff4bb87fbe61414e93a4b651dce0ebd63f1566fe9b7eba'),
    ('servernet_app/app/Http/Controllers/Admin/SnappPayController.php', '36e96b551e1ad7ef7121021531b269ddbbc0ab956215e1ee04ed4527a661a106'),
    ('servernet_app/resources/views/admin/snapppay-order.blade.php', 'dd5780dd26e6edffbb20a69f3ad01b4ce0be530c8311b823e8afff65d1a00b83'),
)

# ── Owner-requested follow-ups (exact replaces of files an earlier release installed) ──
# A later follow-up changes only this module and adds one profile.
FOLLOWUPS = {}


def _register(release, manifest_commit, source_commit, manifest_sha, overlay_sha, pins, overlays=None):
    FOLLOWUPS[release] = {'manifest_commit': manifest_commit, 'source_commit': source_commit,
                          'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha, 'pins': tuple(pins),
                          'overlays': overlays or {}}


_register(
    'snapppay-iran-proxy-20261208',
    manifest_commit='6b9dd0f55fc975501b292efc7e96163280caa3dc',
    source_commit='5cf5fdc41cfa0d504dc3efee24a472a589ad5833',
    manifest_sha='255573f0395249a08af72994cc8eba52e8508ff81ac252cf47992034469bf981',
    overlay_sha=OVERLAY_SHA256,
    pins=(
        # SNAPPPAY_PROXY: Iranian egress for the geo-restricted staging host.
        ('website/config/snapppay.php',
         'servernet_app/config/snapppay.php', 'replace',
         '2cd0953662d2d6a14c928b24c98379ccd90a5baa87929c8ea845e34fbe163203',
         '10059d8b2d94e28050ac32a618620c29e8d6b7c264ce1f11528a6f04125e93bd',
         '10059d8b2d94e28050ac32a618620c29e8d6b7c264ce1f11528a6f04125e93bd'),
        ('website/app/Services/Payment/SnappPay/SnappPayClient.php',
         'servernet_app/app/Services/Payment/SnappPay/SnappPayClient.php', 'replace',
         'bd45b12e52f57baabf9ed29614b8c9b64739ee5f5a4698fb0596d7547cb602c8',
         '78c8a96d0b5a81addd54e33e05f174de61f5ab8ccf3de6fd116fcd4852a7ab24',
         '78c8a96d0b5a81addd54e33e05f174de61f5ab8ccf3de6fd116fcd4852a7ab24'),
    ),
)

_INVOICE = 'website/resources/views/account/invoice.blade.php'
_INVOICE_LIVE = '9a2a504c50a4adebeddc330ce8a999eaceb28c9ad585e0d1343a2f6895ca1540'
_INVOICE_PROPOSED = 'bae26f23e00cea3d43b2d8aa8c51901eb10977d5ed75e3bab10ecc4e117b94f6'

_register(
    'snapppay-logo-20261209',
    manifest_commit='e6d49443792ea8b49d36e8d81e7f84d90cad1957',
    source_commit='5a22a2545f23d43687d30a1dba6fff1a4c4d1e7d',
    manifest_sha='cfa017e72d417b62cced0a9d366dc49a90040db8b6de0b80f636580381be2d9b',
    overlay_sha='6577148e669ea0225f39d5db08c915851cd0c9049e5bb4fbb6b6e211ef851ac3',
    pins=(
        # Owner-supplied official square mark on a white padded badge.
        ('website/public/assets/img/snapppay-mark.svg',
         'public_html/assets/img/snapppay-mark.svg', 'add',
         None,
         '4b3b0153a332a7807ac97ba22ab3e76b01fbae5a5c9234e69c8691f2cf4cd20f',
         '4b3b0153a332a7807ac97ba22ab3e76b01fbae5a5c9234e69c8691f2cf4cd20f'),
        # One exact edit of the live invoice template's SnappPay <img> src.
        (_INVOICE,
         'servernet_app/resources/views/account/invoice.blade.php', 'overlay',
         _INVOICE_LIVE, _INVOICE_PROPOSED,
         '15b78066cb72950bb42f4633dee35a948707b49c935c9ee991f6b8f3de69e503'),
    ),
    overlays={_INVOICE: {'source_sha256': _INVOICE_LIVE, 'proposed_sha256': _INVOICE_PROPOSED, 'edits': [
        {'old': "asset('assets/img/snapppay.svg').'?v=1cff8dbe9b68'",
         'new': "asset('assets/img/snapppay-mark.svg').'?v=4b3b0153a332'", 'count': 1}]}},
)

SNAPPPAY_RELEASES = (SNAPPPAY_RELEASE, *FOLLOWUPS)


def _spec(release):
    assert release in SNAPPPAY_RELEASES
    if release == SNAPPPAY_RELEASE:
        return {'manifest_commit': MANIFEST_COMMIT, 'source_commit': SOURCE_COMMIT,
                'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256, 'pins': PINS}
    return FOLLOWUPS[release]


def rows_for(release):
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in _spec(release)['pins']]


def profile_for(release):
    spec = _spec(release)
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': spec['manifest_commit'], 'git_source_commit': spec['source_commit'],
            'manifest_sha256': spec['manifest_sha256'], 'overlay_sha256': spec['overlay_sha256'],
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in spec['pins']]}


def overlays_ok(release, overlays):
    if release == SNAPPPAY_RELEASE:
        return overlays == {}
    return release in FOLLOWUPS and overlays == FOLLOWUPS[release]['overlays']


def profile_name(release):
    return release + '-profile.json'
