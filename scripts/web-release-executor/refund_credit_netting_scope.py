"""Fixed three-file source release for delivery-aware refund accounting."""

REFUND_CREDIT_NETTING_RELEASE = 'refund-delivery-credit-netting-20261203'
REFUND_CREDIT_NETTING_ROLLOUT = 'net_invoice_refunds_and_unfulfilled_gpu_source_only/v1'
MANIFEST_COMMIT = '05497823ac2a42d48ddac931f4d5d0d305bbf558'
SOURCE_COMMIT = '9d60b76483633bba8b652957b62ba617bc4d4c7f'
MANIFEST_SHA256 = '52309be51064e94916b5d83c32aab4bdc096e83ba69bcee1e1f773a2cfefe1e0'
OVERLAY_SHA256 = 'ffb370ecb3feef9939bbf9ab62f10772ad73b6a3c11ab9ce7cecff6cfef60e8c'

# Source, destination, operation, live preimage, candidate, Git blob digest.
PINS = (
    ('website/app/Models/Service.php',
     'servernet_app/app/Models/Service.php', 'overlay',
     '109e532bc748295ab8fdc86cd4519de0d595276ad7138a00fe11a92fba0f187f', 'b59f3a1e107842e58c129989ba1d831d2f2dbcbe9a32c79a530a88f0e02c75ad',
     '0bd6c1ee88d8c2eea9d06bec393fbd7476f6cbce0d8d1b153b65094b13aabd8b'),
    ('website/app/Services/Billing/UndeliveredRefund.php',
     'servernet_app/app/Services/Billing/UndeliveredRefund.php', 'overlay',
     'a19379c6eafb5144ab789528d0022670b918db5cf5132a7ab200fdd38f9ad329', '37fe8b7b0318ca596d37b231148f6d4c317e7153a2f2e1e11b0db64f45755f63',
     '93ba692e0ca926b36d6a48fd660f25f0dcd89d8cff7a171a7448b16618534272'),
    ('website/app/Http/Controllers/Account/ServiceController.php',
     'servernet_app/app/Http/Controllers/Account/ServiceController.php', 'replace',
     '6d853d53bf1d0913909164e923fb9e94648612dab230f371311399f1a4bc6dff', '0bfa4d677dbf4d52b03fc961505cfb6bc97b445425f994dc99e55bd396698304',
     '0bfa4d677dbf4d52b03fc961505cfb6bc97b445425f994dc99e55bd396698304'),
)
OVERLAY_COUNTS = {'website/app/Models/Service.php': 2,
 'website/app/Services/Billing/UndeliveredRefund.php': 2}

def expected_rows():
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in PINS]


def expected_profile():
    return {'release': REFUND_CREDIT_NETTING_RELEASE, 'repository': 'servernetir/server',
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
