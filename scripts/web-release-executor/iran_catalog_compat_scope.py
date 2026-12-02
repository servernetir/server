"""Independent exact public catalogue scope; no purchase gate modification."""
IRAN_CATALOG_RELEASE = 'iran-vps-catalog-compat-20261202'
IRAN_CATALOG_ROLLOUT = 'persian_public_price_shelf_preserve_strict_shahkar_and_sitemap/v1'
MANIFEST_COMMIT = '14f3a9042096c6a9176cca16bd1a82ce59a4984b'
SOURCE_COMMIT = '2ee3351a3209e4c0d48108a324c918e1309e703f'
MANIFEST_SHA256 = 'a791d6f4d1e13836e6877dc02dcf65fff07bfaa9627c2ff97c59f427e93a8fb2'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# Source, exact destination, live preimage, reviewed replacement, preimage Git commit.
PINS = (
    ("website/resources/views/partials/vps-plan-table.blade.php",
     "servernet_app/resources/views/partials/vps-plan-table.blade.php",
     "716514b4da53bc5fcdfbea43b6c3c61c5b0de59d2211ed9d813320c0b1304658", "603a0ec95b998533a86561a82f5be6be4cd5cae53dffde1d1b0aa52350f435fe",
     "ca4ef0829189d29c9f45e04dfa7f6fb8372df5ff"),
    ("website/resources/views/pages/vps-country.blade.php",
     "servernet_app/resources/views/pages/vps-country.blade.php",
     "8063c0602301cbaca5607c3e8a89525b139d61bab5f84a4460c4aff5edce4781", "2b63fa53ca5e2d20c43525af8ce10fd953500d3317ab98c585b955d46b45c35e",
     "ca4ef0829189d29c9f45e04dfa7f6fb8372df5ff"),
    ("website/app/Services/Cloud/PublicVpsCatalog.php",
     "servernet_app/app/Services/Cloud/PublicVpsCatalog.php",
     "0b6bf94e5a383602450d3a570c79c4ab290024a686c229ae490e1c74c2fa4c8d", "1e14e16cf26c0d0f827ee5923876a4aada85296eb03f0025c526a33cb0b5b27e",
     "800203637e344bb0376149bab9435dd914300690"),
    ("website/app/Http/Controllers/CountryVpsController.php",
     "servernet_app/app/Http/Controllers/CountryVpsController.php",
     "90cff66eaa75c7d2bd9148c8253b1eeace5f76a5a20722e1e9193e49bbff496a", "64504480861736766573f23287df7e122c1e41e6963f00d7b872cb4dac9d9c94",
     "ca4ef0829189d29c9f45e04dfa7f6fb8372df5ff"),
)
DEPENDENCIES = (
    ("servernet_app/app/Services/Customer/IranSalesGate.php",
     "bd28fdcac7f6f1c553d3b4fbeee1df3e70b0598f4761278bca3a9b6a37313926"),
    ("servernet_app/app/Http/Controllers/SiteController.php",
     "a996df57ea37797a749b8af904256058a447b202a741540dc2621e29c6a8dc57"),
    ("servernet_app/app/Services/Cloud/CountryVpsEligibility.php",
     "809b62cb86f15d45242c97a1a79531acd8ef4fbecd8a797e8c3f7b7f5849cfea"),
)


def expected_rows():
    return [{'source': p, 'destination': d, 'operation': 'replace', 'before': old, 'after': new}
            for p, d, old, new, _ in PINS]


def expected_profile():
    return {'release': IRAN_CATALOG_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAYS_SHA256,
            'git_blobs': [{'source': p, 'destination': d, 'sha256': new}
                          for p, d, _, new, _ in PINS]}
