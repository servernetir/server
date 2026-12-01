"""Exact, independently reviewed public converter scope. No generic content writes."""

JALALI_CONVERTER_RELEASE = 'jalali-converter-quality-20261202'
JALALI_CONVERTER_ROLLOUT = 'public_two_calendar_converter_preserve_locale_gates/v1'
MANIFEST_COMMIT = '3d28690c69adb833b9de42b0de1f6b84c7361df9'
SOURCE_COMMIT = 'c00e14bd310a7c88f1615f73f0e365a89b66fe82'
PREIMAGE_COMMIT = 'c3371f40f7b8f0519151a157e150a3b578cf1736'
MANIFEST_SHA256 = '97a347447ef411c69fe3c51ba992329b74f6a71e0a9138ced945e737f15245a6'
OVERLAY_SHA256 = 'd2c5dda19e394dd02962ea44a6b841cafada63c88174bf317cba3d5f22d26d2f'
PINS = (
    ('website/resources/views/webtools/jalali-converter.blade.php',
     'servernet_app/resources/views/webtools/jalali-converter.blade.php', 'replace',
     'fa426af19df5252aea36a873bed7b4e79eabbfd0e794d926cfea4fb263f027f5',
     'b1f6d483d8928e74c23294273ee3d7591ad0a484d6dec51718c9785841bfd5d1',
     'b1f6d483d8928e74c23294273ee3d7591ad0a484d6dec51718c9785841bfd5d1'),
    ('website/resources/content/webtools-seo.php',
     'servernet_app/resources/content/webtools-seo.php', 'overlay',
     'c4312452b70b4184fea098b8ae0a4afea2b13afc25598863ff315cf33f3cb5cf',
     'cdc3f861e4f6e6381943d1fbe7ad8c3c7f7ce7ff399460e7537c5e19a7e5a5ad',
     '6d757a12cf0a090cb0b9f14d20313d9acc85aaa987742dd6d369858a48bcbdcf'),
    ('website/config/webtools.php',
     'servernet_app/config/webtools.php', 'overlay',
     '41b1a2d1ec8ddca3e12b59d8835f2283fea57456fc9a33e453cc3cbb7924b472',
     '30ec9c5f91c6b0173e772adaa3de8e9169f32e219e67b3d3832b45e09c24d0bd',
     'a21630190c2dd3be32e730b325ad9fb8105343713396422fd9b99726edc22856'),
)
OVERLAY_COUNTS = {
    'website/resources/content/webtools-seo.php': 1,
    'website/config/webtools.php': 1,
}


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for source, destination, operation, before, after, _ in PINS
    ]


def expected_profile():
    return {
        'release': JALALI_CONVERTER_RELEASE, 'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob}
            for source, destination, _, _, _, blob in PINS
        ],
    }
