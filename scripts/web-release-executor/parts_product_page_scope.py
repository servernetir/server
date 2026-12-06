"""Owner-approved parts product page redesign: views, dictionaries and two public assets.

Twelve exact rows. Ten files are new; the shared quote partial and the product
page replace observed live preimages equal to the develop baseline. No route,
controller, model, config, migration, price, order or cache change.
"""

PARTS_PAGE_RELEASE = 'parts-product-page-20261206'
PARTS_PAGE_ROLLOUT = 'parts_product_page_presentation_only_no_data_or_route_change/v1'
MANIFEST_COMMIT = 'd68f1ca71fcffa58a0648515200f03a5b0afc010'
SOURCE_COMMIT = 'b450cf85360b6a2c045f1d40dc90550b3d7ab486'
SOURCE_BASE = 'dbdba1b474e645e159ce698dbe30e1a7baae4b39'
MANIFEST_SHA256 = 'f7972761f1c070fbf2d54450de640c5ae88988bd78e52a02fd2dd8094e8ea923'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# Install order follows dependencies: dictionaries and assets, the new emblem
# partial, the backward-compatible quote partial, then the page that uses them.
PINS = (
    ('website/lang/fa/part_page.php',
     'servernet_app/lang/fa/part_page.php',
     None,
     'f2c04ceaa9271657585c498e28f5736f34fe62f75d6c88a87121b2b20adb6efa'),
    ('website/lang/en/part_page.php',
     'servernet_app/lang/en/part_page.php',
     None,
     '7af0c634d8e67cd626b49310d8997f0fcae146f709e031d363d49d9547c53c95'),
    ('website/lang/tr/part_page.php',
     'servernet_app/lang/tr/part_page.php',
     None,
     '2e2e198ecb9559cebf2bb702a9db48f831041dffaa27607a811b8046ee57683b'),
    ('website/lang/az/part_page.php',
     'servernet_app/lang/az/part_page.php',
     None,
     'e9f3bf74a1bb94cca6866b2faafa11fc35cf4f72663667caf3cfb0891cf23e90'),
    ('website/lang/ru/part_page.php',
     'servernet_app/lang/ru/part_page.php',
     None,
     '83355b5d09d5cae55fa6a7ca9faa9c4a1a6230affc2a9d56776fb38c9cd73462'),
    ('website/lang/fr/part_page.php',
     'servernet_app/lang/fr/part_page.php',
     None,
     '8eb8951b4bf01b6f2459cadecd9bf1d2dfdde4b6d082c065f0636cfd66ccabbd'),
    ('website/lang/ar/part_page.php',
     'servernet_app/lang/ar/part_page.php',
     None,
     '46277dd355d7b66d54c438c28f28ae5b4a7a3e4b5051a4214bcc9b6ea63207a4'),
    ('website/public/assets/css/part-v2.css',
     'public_html/assets/css/part-v2.css',
     None,
     '858532d70b99a68b605080b62607ce9698f6f4b85db900ef16b80b34affd1f46'),
    ('website/public/assets/js/part-v2.js',
     'public_html/assets/js/part-v2.js',
     None,
     'a66299a01113b4bae9e2e1c5f525962f5cf8a867c9414a8767779c4e27d8d85a'),
    ('website/resources/views/partials/part-emblem.blade.php',
     'servernet_app/resources/views/partials/part-emblem.blade.php',
     None,
     '6f66e939fdc5fd129cca48fcdec72496cfcc73ae325ac907f848da5a732fd51f'),
    ('website/resources/views/partials/hardware-stock-quote.blade.php',
     'servernet_app/resources/views/partials/hardware-stock-quote.blade.php',
     '1214ce184eb2fec9e0746e91d746801853be8d11dec5d2921c6f45917922fd98',
     '9fb8021de6cb92866da31b220320dd93916b91a2ebb4cdba620cec7af9411bfb'),
    ('website/resources/views/pages/part-detail.blade.php',
     'servernet_app/resources/views/pages/part-detail.blade.php',
     '3d01f72c6b0bcdc1f88d8f9f96638e70650b1395f60a8a86a892dea1546c99cb',
     'ae89dd864bbbd6e69f10379b3d9e30ea8abcec0efa8b4133f2c479d6d24405c4'),
)
# Read-only preconditions the page relies on; never installed by this release.
DEPENDENCIES = (
    ('servernet_app/app/Http/Controllers/PartsShopController.php', '0f85e78588baf86cbb339535c93e0dab8039b597ed9258566f1b5cefc41ccb71'),
    ('servernet_app/app/Models/ServerPart.php', '2dd340a90c6f5add426e742ac55946d2bffdb1d948ce343750537db151db4590'),
    ('servernet_app/app/Services/Shop/HardwarePresentation.php', '84dec9c1ba804b49dff5b61fd35fd0607a76373fab7832247e7fdd8cd7be4b4a'),
    ('servernet_app/resources/views/partials/parts-compare-bar.blade.php', 'dc83f93a66f14b1ee630a9a4f3661dc42ad18185fbf0b1fc800947768f26f3c7'),
)


def expected_rows():
    return [{'source': source, 'destination': destination,
             'operation': 'add' if before is None else 'replace', 'before': before, 'after': after}
            for source, destination, before, after in PINS]


def expected_profile():
    return {
        'release': PARTS_PAGE_RELEASE, 'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
        'git_blobs': [{'source': source, 'destination': destination, 'sha256': after}
                      for source, destination, _, after in PINS],
    }


# ── Owner-requested follow-ups of the same presentation-only page ────────────
# Each follow-up is an exact, pinned replace of files that an earlier parts
# page release installed. It reuses the same read-only dependencies and
# rollout contract. Adding a follow-up changes only this module and adds one
# profile; the generic operator hooks below already route every release here.
FOLLOWUPS = {}


def _register(release, manifest_commit, source_commit, source_base, manifest_sha, overlays_sha, pins):
    FOLLOWUPS[release] = {
        'manifest_commit': manifest_commit, 'source_commit': source_commit, 'source_base': source_base,
        'manifest_sha256': manifest_sha, 'overlays_sha256': overlays_sha, 'pins': tuple(pins),
    }


_register(
    'parts-product-page-stroke-20261206',
    manifest_commit='ea70fac74bdcd6b3bf834f64add786fd6de2de8f',
    source_commit='788bd255b6982a7788b8290fd2520ca65fe9aad7',
    source_base='5293b98f07cb6328c8988b6d3e4ccf233ba7e084',
    manifest_sha='19c05eae4b9a2ff49dcdc0024fe4888f177e3f73d3d5108bf1884a63b0edf525',
    overlays_sha='ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
    pins=(
        # Uniform card stroke (owner feedback): CSS first, then the page that bumps its cache key.
        ('website/public/assets/css/part-v2.css',
         'public_html/assets/css/part-v2.css',
         '858532d70b99a68b605080b62607ce9698f6f4b85db900ef16b80b34affd1f46',
         'a280db54a401a2331efb8da4f187812560eb087c79aeff1edf1c2c4630b4c8f4'),
        ('website/resources/views/pages/part-detail.blade.php',
         'servernet_app/resources/views/pages/part-detail.blade.php',
         'ae89dd864bbbd6e69f10379b3d9e30ea8abcec0efa8b4133f2c479d6d24405c4',
         '284818b42499e64f3d3429135ea7f7cbfaf84c29c618690354f68c60534b328b'),
    ),
)

PARTS_PAGE_RELEASES = (PARTS_PAGE_RELEASE, *FOLLOWUPS)


def _spec(release):
    if release == PARTS_PAGE_RELEASE:
        return {'manifest_commit': MANIFEST_COMMIT, 'source_commit': SOURCE_COMMIT, 'source_base': SOURCE_BASE,
                'manifest_sha256': MANIFEST_SHA256, 'overlays_sha256': OVERLAYS_SHA256, 'pins': PINS}
    return FOLLOWUPS[release]


def rows_for(release):
    return [{'source': source, 'destination': destination,
             'operation': 'add' if before is None else 'replace', 'before': before, 'after': after}
            for source, destination, before, after in _spec(release)['pins']]


def profile_for(release):
    spec = _spec(release)
    return {
        'release': release, 'repository': 'servernetir/server',
        'manifest_commit': spec['manifest_commit'], 'git_source_commit': spec['source_commit'],
        'manifest_sha256': spec['manifest_sha256'], 'overlay_sha256': spec['overlays_sha256'],
        'git_blobs': [{'source': source, 'destination': destination, 'sha256': after}
                      for source, destination, _, after in spec['pins']],
    }


def profile_name(release):
    return release + '-profile.json'
