"""Exact three-dictionary release; no general translation or execution authority."""

GPU_STORAGE_FAQ_RELEASE = 'gpu-storage-faq-source-20261130'
GPU_STORAGE_FAQ_BASE_COMMIT = 'f67e8e5535f95349bb559892892b2549e5ee96f3'
GPU_STORAGE_FAQ_SOURCE_COMMIT = '8d09982d5d4f18f41f2a97aba7e14821cf6672bf'
GPU_STORAGE_FAQ_MANIFEST_COMMIT = 'b8d484b41d1e68babb318443fef7e7b31f96ddcd'
GPU_STORAGE_FAQ_MANIFEST_SHA256 = '632e00ddc31f5f7d095ae6444037ab3ece4bb4f6c9234807320e9459ac8f2ecf'
GPU_STORAGE_FAQ_OVERLAY_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# The tuple pins every path, operation, preimage and candidate. No additions,
# overlays, template, locale activation, route or runtime setting may be selected.
PINS = (
    ('website/lang/fa/gpu.php', 'servernet_app/lang/fa/gpu.php',
     '196c9a621d09b13fe449db1e3b4334f114da3554b3beda163240bae28e5c4662',
     '5f69375d0b7f4fb5e3831d3300383ba5c44bc9bf7936bffe1f82f9e939448726'),
    ('website/lang/en/gpu.php', 'servernet_app/lang/en/gpu.php',
     'a2d8de6c7185325ff0cf6f8526d543ae154c3cc1c4d8aeb7a757e78906dd6da6',
     '31661b3b218798e3215b8e8afd9715494d7bd6d33d8dfe82fcf1792531efc489'),
    ('website/lang/tr/gpu.php', 'servernet_app/lang/tr/gpu.php',
     'b96eb382c6f038bfaff4fc8646f16fce1986bec5e565fbfb4aeaae1199909ba8',
     '6fc550808a75ed49258f363c12aaaf21be53bd5bd2e4186bf48b5df123f5ea78'),
)


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': 'replace',
         'before': before, 'after': after}
        for source, destination, before, after in PINS
    ]


def expected_profile():
    return {
        'release': GPU_STORAGE_FAQ_RELEASE,
        'repository': 'servernetir/server',
        'manifest_commit': GPU_STORAGE_FAQ_MANIFEST_COMMIT,
        'git_source_commit': GPU_STORAGE_FAQ_SOURCE_COMMIT,
        'manifest_sha256': GPU_STORAGE_FAQ_MANIFEST_SHA256,
        'overlay_sha256': GPU_STORAGE_FAQ_OVERLAY_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': after}
            for source, destination, _, after in PINS
        ],
    }
