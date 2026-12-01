"""Immutable presentation-only GPU comparison rollout; paid contract remains closed."""

GPU_COMPACT_RELEASE = 'dedicated-gpu-compact-ui-20261202'
GPU_COMPACT_ROLLOUT = 'dedicated_gpu_compact_comparison_only_paid_contract_closed/v1'
MANIFEST_COMMIT = '35e98c41297aee4ec670e7e3752a667937afa7d5'
SOURCE_COMMIT = '52f53919bae68304e91a562baa1f110eedc0fa70'
SOURCE_BASE = '6fd5c124ad16c512fc6b3974e77655653e51e06d'
MANIFEST_SHA256 = '313928efa64309d2a7c16e7eb7d92ca828cdd5b715a87ae2797db613f6b361e4'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# Exactly one shared Blade partial and seven reviewed public dictionaries.
PINS = (
    ('website/resources/views/partials/dedicated-gpu.blade.php',
     'servernet_app/resources/views/partials/dedicated-gpu.blade.php',
     '025f7714fc83763b28ca6d6b64d2f523515cb31ba82f64b1edcd5bd762821c39',
     '454cba08820d0d2eefc303166f2dc0610729c1ce301a961858af6e82ac4433d3'),
    ('website/lang/fa/dedicated_gpu.php',
     'servernet_app/lang/fa/dedicated_gpu.php',
     'c3b8594db6459d10f5ad432d7e1fdaec4acf65741f19d2efdf7f78eef1b37231',
     'f8fe1ff8b210560cdbb630359da9126a6e861df144fcc44cb7a9b3fe9590b11a'),
    ('website/lang/en/dedicated_gpu.php',
     'servernet_app/lang/en/dedicated_gpu.php',
     'a90e7f76f56d238618000021e40889a2ab9b56f2ea511521db3e9ed48b05e193',
     'de08bd76f621ef8510450a406b9f3fbbd38fcd76cc96a5f7b59868c1cef481d3'),
    ('website/lang/tr/dedicated_gpu.php',
     'servernet_app/lang/tr/dedicated_gpu.php',
     'e9f79f401a8d0a2ec9796c600d5bdcea566242eafce507b44cbfc87913580a67',
     'a9e92395018fb48634b948a1ced605dc7de287404a0f43f9ba1fe3f61f562e0e'),
    ('website/lang/az/dedicated_gpu.php',
     'servernet_app/lang/az/dedicated_gpu.php',
     '4f67ef84f681ebe2665bb7c015a62952fc90d4ecd6d43533580d6075f5db28ad',
     '03195e28f5223cc79fd01eb14acf9caccd4444dd457324ae00bb870ebee81125'),
    ('website/lang/ru/dedicated_gpu.php',
     'servernet_app/lang/ru/dedicated_gpu.php',
     '0cc0a10c34a72999413f58774458b4ac214bbf59d0e279a6eb8926ccc47c46b2',
     'e75635690417ed92b9a71c2d0417818387561a5ccb54745b5c06ed26858ee865'),
    ('website/lang/fr/dedicated_gpu.php',
     'servernet_app/lang/fr/dedicated_gpu.php',
     'c314f8a40da12ebe204efb25959720f0c68f98dfcb0ef49c44942107f5c181d4',
     'e5bfdf1b941f9a2cd5288f911d45b11d2778261c1efa4a928ea012aaa0c74dd6'),
    ('website/lang/ar/dedicated_gpu.php',
     'servernet_app/lang/ar/dedicated_gpu.php',
     '2eb5f2d2f795e2dc9b8fb2d94343d54dd6a7b8d4db08e82fbd9cb6378c234643',
     '89023f36f461876020e34c04c2b8dbc8096775fafc05c0e44c1800eb1e8a1b9c'),
)
# These are read-only preconditions; never installed by this release.
DEPENDENCIES = (
    ('servernet_app/config/robot_gpu_launch.php', '12379dc8da2fb749c555b4e09c3237b30ba9ecb462c08dac1f89cacb4cd967e3'),
    ('servernet_app/app/Services/Cloud/RobotGpuPresentation.php', '488fe2fa6a99e5844987b773d8a5cbf8756b3f26f144cf07e380fc64497f01af'),
    ('servernet_app/app/Services/Cloud/RobotGpuSales.php', '513355ed3a4cd4ca6e13f322d89cda45128c0691f4966c15793b824741970f37'),
    ('servernet_app/config/pagecache.php', '3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408'),
)


def expected_rows():
    return [{'source': source, 'destination': destination, 'operation': 'replace',
             'before': before, 'after': after}
            for source, destination, before, after in PINS]


def expected_profile():
    return {
        'release': GPU_COMPACT_RELEASE, 'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
        'git_blobs': [{'source': source, 'destination': destination, 'sha256': after}
                      for source, destination, _, after in PINS],
    }
