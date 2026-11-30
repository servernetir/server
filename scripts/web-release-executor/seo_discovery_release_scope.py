"""Immutable admission pins for the separately signed SEO source packet.

No new generic path rule, signer or execution authority is defined here.
The trusted operator must still verify its normal same-attempt signature.
"""

from seo_discovery_scope import SEO_DISCOVERY_PATHS, SEO_DISCOVERY_RELEASE, SEO_DISCOVERY_SOURCE_COMMIT

SEO_DISCOVERY_MANIFEST_COMMIT = '2fedc8f5575b34926b90f2f765487e6a4be8f899'
SEO_DISCOVERY_MANIFEST_SHA256 = 'c2212dab7e7de187ba39e4b6babd420fcf37719c63ad17221dd1de2243feb6cc'
SEO_DISCOVERY_OVERLAYS_SHA256 = '3fdc2d2a32712b896e98b36664d10f0c846da49f596fa7afbeea856f3d32ee3a'

# In the exact reviewed destination order: (live before, candidate after,
# pinned Git source). Overlay after hashes differ from their full Git blobs.
SEO_DISCOVERY_PINS = (
    ('f94a0c81b655a6b1ef5fd37dfb22a1e126abc99c5ec865a733e00d817a0c2a10',
     'cbe14902a7a8d26b9cae06b80e84c36122cfcfd85d1a63b69b89804e45707528',
     'cbe14902a7a8d26b9cae06b80e84c36122cfcfd85d1a63b69b89804e45707528'),
    ('cb2fadb694a229af4eb299882cc06b280a72913ff3b4fb6c2c4d7ead351ce16b',
     'a8c44c67add0743e0c7c9572b8e2690766fcd939f7b9a9adf5fe1f204c84a907',
     'a8c44c67add0743e0c7c9572b8e2690766fcd939f7b9a9adf5fe1f204c84a907'),
    ('27e4ee287adc0e6c2a74aeb9830fa98a6080f40c1745d69deb2fae8ee154c938',
     '24a59b9996125f6bfb021badb96734b12c8a2511e94a3089d3084c38cef73afb',
     '24a59b9996125f6bfb021badb96734b12c8a2511e94a3089d3084c38cef73afb'),
    ('62895875ced33acac4545912594431bfb79976cd8e76361a766606dd3a69afff',
     '22414674f7e483586212ff285da49935b3593025112ca3b4891d02d04d6159fd',
     '22414674f7e483586212ff285da49935b3593025112ca3b4891d02d04d6159fd'),
    ('94cb836283c5aaf1c430d4e8eecbad039d264b660c8b249ff51b5bca8e4f5b2f',
     '920ab08946e0e24a887bf0eedf35849edc42c08446f01352ae3da9fd35d147f0',
     '553d24786a41dc0f41acd7d1153a3fd0a484b3e156412fb70e7482fc5223cebd'),
    ('26680053f477f8de23f61be6e780b4a15911deeb28424583b6129a516dc7aa23',
     '9a2abab38b66001fee32ecc833d52df77d747efb99dae595a432558b8714bc49',
     'ae57725025dde9bbec9d7c32e5c9e29e2b1bad0a2629e4fb288cfaa57f91fb57'),
    ('2069ec029ac48dca7f66ff0ef0ffeeb5590d6fe2be42088dcec3663d03e603b8',
     'ce6310d388b694c0dc7876228965cca825e8356396716ae81a86ca793c425e2b',
     'ce6310d388b694c0dc7876228965cca825e8356396716ae81a86ca793c425e2b'),
    ('2069ec029ac48dca7f66ff0ef0ffeeb5590d6fe2be42088dcec3663d03e603b8',
     'ce6310d388b694c0dc7876228965cca825e8356396716ae81a86ca793c425e2b',
     'ce6310d388b694c0dc7876228965cca825e8356396716ae81a86ca793c425e2b'),
)


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for (source, destination, operation), (before, after, _) in
        zip(SEO_DISCOVERY_PATHS, SEO_DISCOVERY_PINS, strict=True)
    ]


def expected_profile():
    return {
        'release': SEO_DISCOVERY_RELEASE,
        'repository': 'servernetir/server',
        'manifest_commit': SEO_DISCOVERY_MANIFEST_COMMIT,
        'git_source_commit': SEO_DISCOVERY_SOURCE_COMMIT,
        'manifest_sha256': SEO_DISCOVERY_MANIFEST_SHA256,
        'overlay_sha256': SEO_DISCOVERY_OVERLAYS_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob_hash}
            for (source, destination, _), (_, _, blob_hash) in
            zip(SEO_DISCOVERY_PATHS, SEO_DISCOVERY_PINS, strict=True)
        ],
    }
