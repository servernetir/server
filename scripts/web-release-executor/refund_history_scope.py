"""Fixed six-file source release for delivery-aware refund accounting."""

REFUND_HISTORY_RELEASE = 'refund-delivery-history-20261203'
REFUND_HISTORY_ROLLOUT = 'historical_delivery_refund_eligibility_source_only/v1'
MANIFEST_COMMIT = 'a46b4b0b878736d592724bb6b0721962534db890'
SOURCE_COMMIT = '8a68c352ff3151a201a2b5df1c8be8498a6d38ef'
MANIFEST_SHA256 = '384970462a59c2fae1745d5bd51877960aff8d5a621a0ade83d3593aed96285a'
OVERLAY_SHA256 = '25e5dd147e911ba4d15de5d0999082c06587ed166f4292902bf30b501303c350'

# Source, destination, operation, live preimage, candidate, Git blob digest.
PINS = (
    ('website/app/Models/Service.php',
     'servernet_app/app/Models/Service.php', 'overlay',
     '770e9d328924555b690ed282e8d6a627fcf9fd61c9724d86362874d5537a7503', '109e532bc748295ab8fdc86cd4519de0d595276ad7138a00fe11a92fba0f187f',
     '67ba5fda73efe30ea135f9693d7627d3810bf1df10d981f8a312f21e325e8314'),
    ('website/app/Http/Controllers/Account/ServiceController.php',
     'servernet_app/app/Http/Controllers/Account/ServiceController.php', 'replace',
     'e8c0f6bfdc3e1cd9b30380f2145ace542bf6632200c1fa2e6c221881c196d3af', '6d853d53bf1d0913909164e923fb9e94648612dab230f371311399f1a4bc6dff',
     '6d853d53bf1d0913909164e923fb9e94648612dab230f371311399f1a4bc6dff'),
    ('website/resources/views/account/partials/svc-actions.blade.php',
     'servernet_app/resources/views/account/partials/svc-actions.blade.php', 'replace',
     '07b39db1e05819d91d04224d566f17481318172c9e7670ff70e9b1b99ecfde59', 'a172231351a327b095500db2d8c0675a1c3ecac59bff06c4cec841e06f5fcc74',
     'a172231351a327b095500db2d8c0675a1c3ecac59bff06c4cec841e06f5fcc74'),
    ('website/app/Services/Cloud/GpuDeliveryRecovery.php',
     'servernet_app/app/Services/Cloud/GpuDeliveryRecovery.php', 'replace',
     '2e39b7eedddd8d6c11c9a4197c8b3d4f2c2ed4068094a6f5014224ff362fc595', '5895428de930bff49ed8504510af1bd3b322e2020773cb7d931fedb058ab4ae0',
     '5895428de930bff49ed8504510af1bd3b322e2020773cb7d931fedb058ab4ae0'),
    ('website/app/Services/Cloud/CloudProvisioner.php',
     'servernet_app/app/Services/Cloud/CloudProvisioner.php', 'overlay',
     'af815b38d63249c8db914f5dc7194107df5b441022e8f773952bcbe438047cd4', '810824ac2c087840cf382512c5d5b70ad190b5a836e2837aee1a3ff5f91950d5',
     '8353436629bc43bcbbd3e6fecd1028e4b3367911413f53803910b65d0ffebd12'),
    ('website/app/Services/Billing/UndeliveredRefund.php',
     'servernet_app/app/Services/Billing/UndeliveredRefund.php', 'overlay',
     'b7bf923652fec7b979dd2be03c90c9edd52eda979b89bf9d37ed0748064cdca2', 'a19379c6eafb5144ab789528d0022670b918db5cf5132a7ab200fdd38f9ad329',
     '8b54be469693dd7804bec59e614e219d51975f6c9f6d04bf9dc8a9de5f3a801e'),
)
OVERLAY_COUNTS = {'website/app/Models/Service.php': 1,
 'website/app/Services/Cloud/CloudProvisioner.php': 1,
 'website/app/Services/Billing/UndeliveredRefund.php': 1}

def expected_rows():
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in PINS]


def expected_profile():
    return {'release': REFUND_HISTORY_RELEASE, 'repository': 'servernetir/server',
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
