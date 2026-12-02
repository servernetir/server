"""Immutable admission pins for one four-path KB source reconciliation.

No generic destination exemption, new signer, or execution authority.
"""
SEO_KB_RELEASE = 'seo-kb-content-discovery-20261202'
SEO_KB_ROLLOUT = 'kb_real_translations_only_preserve_live_market_sitemap/v1'
MANIFEST_COMMIT = '8901ddafecf2bfd08a60e2e7542f617f7e91d846'
SOURCE_COMMIT = '96e19062332e77b3e3e7af7a46f435ee22dd60e0'
MANIFEST_SHA256 = '3f40fe70dfe60946348481f756e92bf8e497d59e8ef66c3ec5dc9522d7939a4f'
OVERLAYS_SHA256 = '2956f68baf14725aeb554ba90a0b298feb9e514cfedccbaa0803fcc2a355dad8'

# Dependency order: repository, controller, view, isolated sitemap hunk.
# Each tuple is source, destination, operation, live before, candidate after, Git source.
PINS = (
    ("website/app/Services/DocsRepository.php", "servernet_app/app/Services/DocsRepository.php", "replace",
     "34e0bce229bc3a555c0b002d45be35e71d7300c5dd9933a484c15b3cd3963591", "f648abfddbe98af84c87ebc00bbab8e734d7ce231399005a3197d7fe63778a58",
     "f648abfddbe98af84c87ebc00bbab8e734d7ce231399005a3197d7fe63778a58"),
    ("website/app/Http/Controllers/DocsController.php", "servernet_app/app/Http/Controllers/DocsController.php", "replace",
     "f805ce9e71f074382c81ba977763a0180794648756596254e21ab219ee4aea93", "4c5453dab7e7beef0d1f632daba8684f0407e2b8cb2abc164a06e9852309aca1",
     "4c5453dab7e7beef0d1f632daba8684f0407e2b8cb2abc164a06e9852309aca1"),
    ("website/resources/views/pages/docs-article.blade.php", "servernet_app/resources/views/pages/docs-article.blade.php", "replace",
     "943b60e9825d639a6a1e300d512146e6787114f7d9a6ad181575e14ed0c29f6e", "71d744788f720f2fcb6ec6d125265116d2c10ce938d7b1be02a17b00aa256f66",
     "71d744788f720f2fcb6ec6d125265116d2c10ce938d7b1be02a17b00aa256f66"),
    ("website/app/Http/Controllers/SiteController.php", "servernet_app/app/Http/Controllers/SiteController.php", "overlay",
     "36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55", "5ddac3093963afcae16ae217a883dce255d9a27176feb8960ce434841d916bdb",
     "c346fbae09a7dc435f0dce44a36d238ffb6b835bc4766e3cc15e887a93d43e65"),
)
SITE_SOURCE = PINS[3][0]


def expected_rows():
    return [{'source': source, 'destination': destination, 'operation': operation,
             'before': before, 'after': after}
            for source, destination, operation, before, after, _ in PINS]


def expected_profile():
    return {'release': SEO_KB_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
            'git_blobs': [{'source': source, 'destination': destination, 'sha256': digest}
                          for source, destination, _, _, _, digest in PINS]}
