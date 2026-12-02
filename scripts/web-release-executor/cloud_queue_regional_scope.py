"""Immutable source-only scope for cloud queue and Arvan regional reliability."""

CLOUD_QUEUE_RELEASE = 'cloud-queue-regional-isolation-20261202'
CLOUD_QUEUE_ROLLOUT = 'cloud_queue_and_regional_catalog_source_only_no_live_operations/v1'
MANIFEST_COMMIT = '624be9c537b69739c7f9b795d92baf1c57cd10f4'
SOURCE_COMMIT = '8c06113634a9fa9aafdcb23fd98f6d4924753f80'
SOURCE_BASE = '36132d8a87e1148d13ce2c8ddd57474e8f0a9062'
MANIFEST_SHA256 = '362cacf56402cf26a4c75bf5d7cf6d82c985968b0565111e08d8a0b606cfe061'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# The live preimages were matched to the reviewed Git base. Only these
# three source replacements, in this order, are enrolled.
PINS = (
    ('website/app/Services/Cloud/ArvanClient.php',
     'servernet_app/app/Services/Cloud/ArvanClient.php',
     '6e5f49938f032c52099bbba96d74e748a61bf5e528ed1ca489324a66d47df2a3',
     '0db86d881f44f82e3667426d3ba3dcfb113e6508a9f25e1c7b34d8d56c95aea7'),
    ('website/app/Services/Cloud/CloudCatalogSync.php',
     'servernet_app/app/Services/Cloud/CloudCatalogSync.php',
     '8427f978002da2c642e0dd63f303726f0c4643f33e79b77ab795037a54373af7',
     'bc782b3248f2299eb9fa3261643ac977b823aeee046efd0a60d62837f9582721'),
    ('website/app/Console/Commands/RunProvisioning.php',
     'servernet_app/app/Console/Commands/RunProvisioning.php',
     'a6f9d755f6d8baaa82dd63cbb330c362a69fddf456bc3a0f3b6c2b3a9fd7f4ea',
     'a356ee1df491b2cc6d5d005b43495a95ecddf481719b151f2f78c858d1822a6c'),
)


def expected_rows():
    return [{'source': source, 'destination': destination, 'operation': 'replace',
             'before': before, 'after': after}
            for source, destination, before, after in PINS]


def expected_profile():
    return {
        'release': CLOUD_QUEUE_RELEASE, 'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
        'git_blobs': [{'source': source, 'destination': destination, 'sha256': after}
                      for source, destination, _, after in PINS],
    }
