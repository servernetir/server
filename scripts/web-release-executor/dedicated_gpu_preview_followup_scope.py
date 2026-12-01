"""Immutable six-file public GPU preview follow-up.

This release admits no paid path, setting, provider operation or language gate.
The existing operator authorization, lock, signature/delegation and ordinary
transaction rules remain unchanged.
"""

GPU_PREVIEW_FOLLOWUP_RELEASE = 'dedicated-gpu-preview-followup-20261202'
GPU_PREVIEW_FOLLOWUP_ROLLOUT = 'dedicated_gpu_public_pilot_prices_and_closed_guard/v1'
MANIFEST_COMMIT = 'a72f5114b3ee96fa1ed14885f9cf8fda3f80f9e4'
SOURCE_COMMIT = '08cb3b3e9ac1c9e8adf7ab8fd5e0b906493b5408'
MANIFEST_SHA256 = 'd66f24b897b957da55e1088b609ecfb2cd4011da3935bc1f1f2411b48dc9673b'
OVERLAYS_SHA256 = '518dba56f64e348e24a99948b148be9317cf0fa191265d068c44144374067bc4'

# Source, destination, operation, live before, live candidate, reviewed Git blob.
PINS = (
    ("website/app/Services/Cloud/RobotGpuSales.php",
     "servernet_app/app/Services/Cloud/RobotGpuSales.php", "replace",
     "3925b538b0b37dab82f6fed2bb669d4de29b9d7f5a147953b03637a8baf44d1f",
     "513355ed3a4cd4ca6e13f322d89cda45128c0691f4966c15793b824741970f37",
     "513355ed3a4cd4ca6e13f322d89cda45128c0691f4966c15793b824741970f37"),
    ("website/app/Services/Cloud/HetznerRobotClient.php",
     "servernet_app/app/Services/Cloud/HetznerRobotClient.php", "replace",
     "5abaffa495e8ebe48cd8c562e7c8af41cd9f93b92b4599f1202dcd17b76417d9",
     "6bd40e0993859490c0a03437a5b7aaa0127a17ba81c8b987181219f7d876a105",
     "6bd40e0993859490c0a03437a5b7aaa0127a17ba81c8b987181219f7d876a105"),
    ("website/app/Services/Cloud/RobotGpuPresentation.php",
     "servernet_app/app/Services/Cloud/RobotGpuPresentation.php", "replace",
     "5dbe3027ae08dcfd9d6c7f1f150423e834aa77874014f0cdf53518c76a88ea9d",
     "488fe2fa6a99e5844987b773d8a5cbf8756b3f26f144cf07e380fc64497f01af",
     "488fe2fa6a99e5844987b773d8a5cbf8756b3f26f144cf07e380fc64497f01af"),
    ("website/resources/views/partials/dedicated-gpu.blade.php",
     "servernet_app/resources/views/partials/dedicated-gpu.blade.php", "replace",
     "edd1172c7e1763581bc8f0abc26ff7a45c38f947a94e29bcec98fd6f69529bfc",
     "025f7714fc83763b28ca6d6b64d2f523515cb31ba82f64b1edcd5bd762821c39",
     "025f7714fc83763b28ca6d6b64d2f523515cb31ba82f64b1edcd5bd762821c39"),
    ("website/app/Http/Controllers/InternationalMarketController.php",
     "servernet_app/app/Http/Controllers/InternationalMarketController.php", "overlay",
     "b4e1f157b214b1f5ed35940288feed8076efd47d4a13484e0a2bce45c07a4f37",
     "17f892009a32b94c45efd03dd6a78646043195b05ead551e5554418393dd3b3e",
     "9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9"),
    ("website/resources/views/pages/international-market.blade.php",
     "servernet_app/resources/views/pages/international-market.blade.php", "overlay",
     "5139148bac71c6b596c0c62fc3f19db24bcec344f3c32131e5756b80ee9dee77",
     "e4431774bf7955d83e12ce32aa1a8de79b2b913d427667bfa38005696002da72",
     "bebce38260bbd5ece384dae409ac84b05b04be283d245c254f590746a2bf6c96"),
)
OVERLAY_COUNTS = {
    "website/app/Http/Controllers/InternationalMarketController.php": 2,
    "website/resources/views/pages/international-market.blade.php": 1,
}
# These are only read, not installed. The release remains explicitly closed.
DEPENDENCIES = (
    ("servernet_app/config/robot_gpu_launch.php", "12379dc8da2fb749c555b4e09c3237b30ba9ecb462c08dac1f89cacb4cd967e3"),
    ("servernet_app/app/Models/CloudPlan.php", "cffab67a1e069d876a6a9998450a688283580f8bff30b90d89efa3d1273b7f75"),
    ("servernet_app/app/Services/Cloud/RobotGpuCatalog.php", "3b2814b0b97ed52ce361b15f196d5eae76a4cf9e47b7127e6f229407b11bb07e"),
    ("servernet_app/config/pagecache.php", "3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408"),
)
PRIOR_CONTROLLER_COMMIT = '245fa541b69823577c9c2f80f00d6d99b840027f'
PRIOR_VIEW_COMMIT = 'e6773c7bf4c130053180b54d23c32a0b2c3d6bdb'
SOURCE_BASE_COMMIT = 'a09b121abe95372e5e609ffed17d29bb3cbf7afa'


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for source, destination, operation, before, after, _ in PINS
    ]


def expected_profile():
    return {
        'release': GPU_PREVIEW_FOLLOWUP_RELEASE,
        'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT,
        'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256,
        'overlay_sha256': OVERLAYS_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob_hash}
            for source, destination, _, _, _, blob_hash in PINS
        ],
    }
