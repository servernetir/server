"""One pinned analytics event replacement; no settlement or Google publication."""
ANALYTICS_WALLET_RELEASE = 'analytics-wallet-separation-20261204'
ANALYTICS_WALLET_ROLLOUT = 'analytics_wallet_event_only_preserve_settlement_and_monetary_contract/v1'
MANIFEST_COMMIT = 'ab990268fb7beddd71f27102ecf2badd53dc29f4'
SOURCE_COMMIT = '7818b2209e6991a5da79f558601ff04a4dc7fde3'
PREIMAGE_COMMIT = 'efbef72a0d30b1fb52ac1a52378703fea3553a49'
MANIFEST_SHA256 = 'f365b6bfe2d5f30dbe7cc50b5b360c9389b1df819f0d007b4a7d327d4b5516de'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'
PINS = (
    ('website/app/Services/Analytics/DataLayerService.php',
     'servernet_app/app/Services/Analytics/DataLayerService.php',
     'a264f4727e3708d4fed1b5d05b1cad1990d6c2ad632ac7189250af57d30844b3',
     '5632c94dc954bb250c7a3a62c60a91acbd2de9f6f207d53785167538a78f98e6'),
)

def expected_rows():
    return [{'source': s, 'destination': d, 'operation': 'replace', 'before': b, 'after': a}
            for s, d, b, a in PINS]

def expected_profile():
    return {'release': ANALYTICS_WALLET_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
            'git_blobs': [{'source': s, 'destination': d, 'sha256': a} for s, d, _, a in PINS]}
