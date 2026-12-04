"""Pinned CLI reconciliation of closed Salad groups using supplier reads."""
RELEASE = 'closed-gpu-audit-20261204'
ROLLOUT = 'closed_resource_inventory_evidence/v1'
MANIFEST_COMMIT = '72ad58db7fa9a4077c567cac0297227309317654'
SOURCE_COMMIT = '4eb3f18a7439b0cac71173298d9811b5eee6b1f5'
PINS = (
    ('website/app/Services/Cloud/SaladOperations.php',
     'servernet_app/app/Services/Cloud/SaladOperations.php',
     'bfaf5b78d9cbb67019d35ad0e780e777b4a67877f7740d445b9f51f8687397a0',
     '0b8d93043488ffccf6592895d52362672e389492e741ff2ba2d96865dcd82864'),
    ('website/app/Services/Cloud/ClosedInfrastructureAudit.php',
     'servernet_app/app/Services/Cloud/ClosedInfrastructureAudit.php',
     '4785f689b064afd9f982d1a09c899b63a9edd017770385ddd048c9bd688ea3fc',
     'c1ddb16bc8144b60af94dd333f150a876d055c66e480980d4aeea0d59b707ba9'),
)


def expected_rows():
    return [{'source': source, 'destination': target, 'operation': 'replace',
             'before': before, 'after': after} for source, target, before, after in PINS]


def expected_profile():
    return {'release': RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': 'e3c1b45da0fdecddebd50b066dc42091ee9a3b8000ef85c54f8034969e25b3f4',
            'overlay_sha256': 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
            'git_blobs': [{'source': source, 'destination': target, 'sha256': after}
                          for source, target, _, after in PINS]}
