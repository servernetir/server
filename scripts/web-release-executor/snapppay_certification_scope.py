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

SNAPPPAY_RELEASES = (SNAPPPAY_RELEASE,)


def rows_for(release):
    assert release in SNAPPPAY_RELEASES
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in PINS]


def profile_for(release):
    assert release in SNAPPPAY_RELEASES
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256,
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in PINS]}


def overlays_ok(release, overlays):
    return release in SNAPPPAY_RELEASES and overlays == {}


def profile_name(release):
    return release + '-profile.json'
