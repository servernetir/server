"""Fixed, independently reviewed admission for the dedicated GPU price packet.

This profile adds no generic path, approval, signing or execution authority.
The separate owner operator is still required for this prices-only rollout.
"""

GPU_PUBLIC_PRICES_RELEASE = 'dedicated-gpu-public-prices-20261130'
GPU_PUBLIC_PRICES_BASE_COMMIT = '7fe76269416678e6aa5c64209cf7b8ac4179e51f'
GPU_PUBLIC_PRICES_SOURCE_COMMIT = '84b3a43361a36dc80f1e9fe76cb1d614619be3c3'
GPU_PUBLIC_PRICES_MANIFEST_COMMIT = '525e15412c0b26abdbecc89a42170fa6d333e4f7'
GPU_PUBLIC_PRICES_MANIFEST_SHA256 = '36fb28e6e56b54b435619e69628c53de1ec1a82fff96755eff0287e682c867e5'
GPU_PUBLIC_PRICES_OVERLAYS_SHA256 = '70d9cfca1204a78cbedba73a0f0c60deb58bb4af43777d37ac570d116ee3f277'
GPU_PUBLIC_PRICES_PRIOR_MODEL_COMMIT = '39d4c83b362c02995e89c863f6968240932cb264'
GPU_PUBLIC_PRICES_PRIOR_MODEL_PATCH_SHA256 = 'a87983134c36e77de94d076647d93e39c8cb2e6150b1470a0a7a907398156426'

# Fixed order: dependencies and source gate, shared model/driver, public page,
# then the scoped scheduler wiring. These are ordinary PHP/Blade destinations.
GPU_PUBLIC_PRICES_PATHS = (
    ("website/config/robot_gpu_launch.php",
     "servernet_app/config/robot_gpu_launch.php", "add"),
    ("website/app/Services/Cloud/RobotGpuCatalog.php",
     "servernet_app/app/Services/Cloud/RobotGpuCatalog.php", "add"),
    ("website/app/Services/Cloud/RobotGpuSales.php",
     "servernet_app/app/Services/Cloud/RobotGpuSales.php", "add"),
    ("website/app/Services/Cloud/RobotGpuPresentation.php",
     "servernet_app/app/Services/Cloud/RobotGpuPresentation.php", "add"),
    ("website/lang/fa/dedicated_gpu.php",
     "servernet_app/lang/fa/dedicated_gpu.php", "add"),
    ("website/lang/en/dedicated_gpu.php",
     "servernet_app/lang/en/dedicated_gpu.php", "add"),
    ("website/lang/tr/dedicated_gpu.php",
     "servernet_app/lang/tr/dedicated_gpu.php", "add"),
    ("website/lang/az/dedicated_gpu.php",
     "servernet_app/lang/az/dedicated_gpu.php", "add"),
    ("website/lang/ru/dedicated_gpu.php",
     "servernet_app/lang/ru/dedicated_gpu.php", "add"),
    ("website/lang/fr/dedicated_gpu.php",
     "servernet_app/lang/fr/dedicated_gpu.php", "add"),
    ("website/lang/ar/dedicated_gpu.php",
     "servernet_app/lang/ar/dedicated_gpu.php", "add"),
    ("website/resources/views/partials/dedicated-gpu.blade.php",
     "servernet_app/resources/views/partials/dedicated-gpu.blade.php", "add"),
    ("website/app/Models/CloudPlan.php",
     "servernet_app/app/Models/CloudPlan.php", "overlay"),
    ("website/app/Services/Cloud/HetznerRobotClient.php",
     "servernet_app/app/Services/Cloud/HetznerRobotClient.php", "replace"),
    ("website/app/Services/Cloud/CloudPricingSnapshot.php",
     "servernet_app/app/Services/Cloud/CloudPricingSnapshot.php", "replace"),
    ("website/app/Services/Cloud/CloudCatalogSync.php",
     "servernet_app/app/Services/Cloud/CloudCatalogSync.php", "replace"),
    ("website/app/Console/Commands/SyncRobotGpuCatalog.php",
     "servernet_app/app/Console/Commands/SyncRobotGpuCatalog.php", "add"),
    ("website/app/Http/Controllers/GpuController.php",
     "servernet_app/app/Http/Controllers/GpuController.php", "overlay"),
    ("website/config/pagecache.php",
     "servernet_app/config/pagecache.php", "replace"),
    ("website/resources/views/pages/gpu.blade.php",
     "servernet_app/resources/views/pages/gpu.blade.php", "overlay"),
    ("website/routes/console.php",
     "servernet_app/routes/console.php", "overlay"),
)
GPU_PUBLIC_PRICES_OVERLAY_COUNTS = {
    "website/app/Models/CloudPlan.php": 8,
    "website/app/Http/Controllers/GpuController.php": 1,
    "website/resources/views/pages/gpu.blade.php": 2,
    "website/routes/console.php": 1,
}
# Each entry: (exact live before, final candidate, independently pinned Git blob)
GPU_PUBLIC_PRICES_PINS = (
    (None,
     "12379dc8da2fb749c555b4e09c3237b30ba9ecb462c08dac1f89cacb4cd967e3",
     "12379dc8da2fb749c555b4e09c3237b30ba9ecb462c08dac1f89cacb4cd967e3"),
    (None,
     "3b2814b0b97ed52ce361b15f196d5eae76a4cf9e47b7127e6f229407b11bb07e",
     "3b2814b0b97ed52ce361b15f196d5eae76a4cf9e47b7127e6f229407b11bb07e"),
    (None,
     "3925b538b0b37dab82f6fed2bb669d4de29b9d7f5a147953b03637a8baf44d1f",
     "3925b538b0b37dab82f6fed2bb669d4de29b9d7f5a147953b03637a8baf44d1f"),
    (None,
     "5dbe3027ae08dcfd9d6c7f1f150423e834aa77874014f0cdf53518c76a88ea9d",
     "5dbe3027ae08dcfd9d6c7f1f150423e834aa77874014f0cdf53518c76a88ea9d"),
    (None,
     "c3b8594db6459d10f5ad432d7e1fdaec4acf65741f19d2efdf7f78eef1b37231",
     "c3b8594db6459d10f5ad432d7e1fdaec4acf65741f19d2efdf7f78eef1b37231"),
    (None,
     "a90e7f76f56d238618000021e40889a2ab9b56f2ea511521db3e9ed48b05e193",
     "a90e7f76f56d238618000021e40889a2ab9b56f2ea511521db3e9ed48b05e193"),
    (None,
     "e9f79f401a8d0a2ec9796c600d5bdcea566242eafce507b44cbfc87913580a67",
     "e9f79f401a8d0a2ec9796c600d5bdcea566242eafce507b44cbfc87913580a67"),
    (None,
     "4f67ef84f681ebe2665bb7c015a62952fc90d4ecd6d43533580d6075f5db28ad",
     "4f67ef84f681ebe2665bb7c015a62952fc90d4ecd6d43533580d6075f5db28ad"),
    (None,
     "0cc0a10c34a72999413f58774458b4ac214bbf59d0e279a6eb8926ccc47c46b2",
     "0cc0a10c34a72999413f58774458b4ac214bbf59d0e279a6eb8926ccc47c46b2"),
    (None,
     "c314f8a40da12ebe204efb25959720f0c68f98dfcb0ef49c44942107f5c181d4",
     "c314f8a40da12ebe204efb25959720f0c68f98dfcb0ef49c44942107f5c181d4"),
    (None,
     "2eb5f2d2f795e2dc9b8fb2d94343d54dd6a7b8d4db08e82fbd9cb6378c234643",
     "2eb5f2d2f795e2dc9b8fb2d94343d54dd6a7b8d4db08e82fbd9cb6378c234643"),
    (None,
     "edd1172c7e1763581bc8f0abc26ff7a45c38f947a94e29bcec98fd6f69529bfc",
     "edd1172c7e1763581bc8f0abc26ff7a45c38f947a94e29bcec98fd6f69529bfc"),
    ("a97ce5f23a7c38330260c2bf7d506b03cbef9431b0632c4520adaea4ecc6019b",
     "cffab67a1e069d876a6a9998450a688283580f8bff30b90d89efa3d1273b7f75",
     "0d3f54f83e6d1917008d9551fcad64b41fb02cb3c3726af7a88f377ec1545c79"),
    ("8b24e8a70de62561eb9280330606e15bd54efd00b8f1d6e5e5c041571a14c5b2",
     "5abaffa495e8ebe48cd8c562e7c8af41cd9f93b92b4599f1202dcd17b76417d9",
     "5abaffa495e8ebe48cd8c562e7c8af41cd9f93b92b4599f1202dcd17b76417d9"),
    ("30317bb2a3ee72c43862d586b14c4a16438d921835e2f3369cb61cb1a7a7ebe9",
     "4f792cce2dc3923ece84c7cbaa5a6b9094c6d9ee918e193049e27172f60cc14e",
     "4f792cce2dc3923ece84c7cbaa5a6b9094c6d9ee918e193049e27172f60cc14e"),
    ("0be5d21ce0a2e9a769e911c297cae69661b24dce9b87767cfd38d9298e3f1bd3",
     "8427f978002da2c642e0dd63f303726f0c4643f33e79b77ab795037a54373af7",
     "8427f978002da2c642e0dd63f303726f0c4643f33e79b77ab795037a54373af7"),
    (None,
     "05408f6771ad259720e1e28031beb6ff05dcde1b036470d6884559418d1592c4",
     "05408f6771ad259720e1e28031beb6ff05dcde1b036470d6884559418d1592c4"),
    ("0a0fea7830d7b9467bd7ccc0387ab9452574d01684d995f1087dab420322dc13",
     "6902ba35845820172bf43a87c889e0c8ee3765b2196df14be73daaf5454a80ef",
     "654477886d8019c14d1d51cadcfab6003dde491914838d407344ac3fcca16aa0"),
    ("1bc329dd7ddc5c40dd44c32b75e4f9d934e3694f9acf3c0701f6f3b9491ba411",
     "3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408",
     "3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408"),
    ("04d12251fe814cee7f372e6a27f55bc9fb00d0ed31030cf7feddf6fc79c3c50c",
     "51f861daee7cba3440ed64b771345df0adb5a87fd93cc16378656d07e0dedb5d",
     "da00600ebe4ae0c318f7e66e7de9d1c17abe834e796037ae4303bf16dbfb0857"),
    ("ba1decdb56126e50c36018e6ad12ac34fd92c8484da360011ce0f5e67d1be5c8",
     "e2c742f6d5d8439f1b9ddfc61b518e3e71c90c03640c102df0d83744a7d18bae",
     "390679845b38a994fb701d2ac44385ce29296c1d3c7eb1801ca7334bf5f4cf27"),
)


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for (source, destination, operation), (before, after, _) in
        zip(GPU_PUBLIC_PRICES_PATHS, GPU_PUBLIC_PRICES_PINS, strict=True)
    ]


def expected_profile():
    return {
        'release': GPU_PUBLIC_PRICES_RELEASE,
        'repository': 'servernetir/server',
        'manifest_commit': GPU_PUBLIC_PRICES_MANIFEST_COMMIT,
        'git_source_commit': GPU_PUBLIC_PRICES_SOURCE_COMMIT,
        'manifest_sha256': GPU_PUBLIC_PRICES_MANIFEST_SHA256,
        'overlay_sha256': GPU_PUBLIC_PRICES_OVERLAYS_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob_hash}
            for (source, destination, _), (_, _, blob_hash) in
            zip(GPU_PUBLIC_PRICES_PATHS, GPU_PUBLIC_PRICES_PINS, strict=True)
        ],
    }
