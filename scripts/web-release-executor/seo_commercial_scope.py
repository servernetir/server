"""Immutable pins for the reviewed fourteen-file public SEO release.

No generic content exception, signer change, or release authorization.
The pending Browser Push B middleware dependency is deliberately out of scope.
"""
SEO_COMMERCIAL_RELEASE = 'seo-commercial-discovery-20261202'
SEO_COMMERCIAL_ROLLOUT = 'public_commercial_discovery_preserve_iran_purchase_locale_and_push_gates/v1'
MANIFEST_COMMIT = '55ec5a37396f361f0d4734b8da56227e71493720'
SOURCE_COMMIT = '63d137f729ae91597448bd819fa469db0a81d6d6'
BASE_COMMIT = '1b6c41a4d3288b055288fe8bccb0666440071458'
MANIFEST_SHA256 = 'f72e616e868fd08e65fddf4dcb65f55ba8bc6b29006b92d9051980abf67dbe6a'
OVERLAYS_SHA256 = '52de60cffa986520a3f9839193035f5e2c3423ff364f649d2821cc70ca637be0'

# Place the two new files before either consumer. Exact live overlays preserve
# concurrent localizations, independent public pages and other runtime work.
# source, destination, operation, live before, candidate after, reviewed Git blob
PINS = (
    ("website/resources/content/vps-international.php",
     "servernet_app/resources/content/vps-international.php", "add",
     None,
     "b96d6bfe6a6e72918495387fd40d0922a4428fa713bdec58f6461f59a70216bb",
     "b96d6bfe6a6e72918495387fd40d0922a4428fa713bdec58f6461f59a70216bb"),
    ("website/resources/views/partials/international-vps-directory.blade.php",
     "servernet_app/resources/views/partials/international-vps-directory.blade.php", "add",
     None,
     "b390055923df779404cf27e79bf12b5517c407ec44784e075616b7f198cc07e5",
     "b390055923df779404cf27e79bf12b5517c407ec44784e075616b7f198cc07e5"),
    ("website/resources/views/pages/hosting.blade.php",
     "servernet_app/resources/views/pages/hosting.blade.php", "overlay",
     "0ac4e2c75174f0f32f46ca96395474486d1120bccf2848222b9afad65edf2bf1",
     "8d09a0dce323383a626b0f76d139805d16da165a6a9171f13c66fa0220f7ef08",
     "1264cad598f44ae8e2806826129e8c12aa0c21f090560ecbd702f125b1838b66"),
    ("website/config/catalog/vps.php",
     "servernet_app/config/catalog/vps.php", "overlay",
     "12f91d5432d96277ee8f1f884f4eca461738ff78a84f353592b090678409e7a0",
     "efc6a6c99d5a49c9d4c552f75e4544f760793c7a0584aa320ecd206e2b71a569",
     "939298b7e541299c7f92987816592a7768e3e5766cbe677491f5465c1701b135"),
    ("website/config/hosting.php",
     "servernet_app/config/hosting.php", "overlay",
     "35417bdbc61aa1ac0e33c1b4a5b5d471a1ac4401029fa76c50c6d7f7a5f45944",
     "308c698d693bba272e07915e66ff50a38a514129742f806eb07a635de3ea0c78",
     "fafccb15e3b187f51824f12e0b5248f910fff8511db8c8397ccc992159eaae5b"),
    ("website/resources/content/n8n-seo.php",
     "servernet_app/resources/content/n8n-seo.php", "replace",
     "87cd3ed8b8b1b407c129b404417a93fb617819198fe4b72f7ece91eb482da6b9",
     "69b4bb62f938ace1f487ea9d31a47311f9d1dad95851ad501a3a2125f9fdb5d1",
     "69b4bb62f938ace1f487ea9d31a47311f9d1dad95851ad501a3a2125f9fdb5d1"),
    ("website/lang/fa/n8n.php",
     "servernet_app/lang/fa/n8n.php", "replace",
     "642d508217a011770aef43f0db49e8e1b71a0b1b516656c9427978215c0e56a5",
     "d5b9c7cc88180405550ffbea3cb44a7edc89a0d6f74de59e5a29690b20f7988f",
     "d5b9c7cc88180405550ffbea3cb44a7edc89a0d6f74de59e5a29690b20f7988f"),
    ("website/lang/en/n8n.php",
     "servernet_app/lang/en/n8n.php", "replace",
     "e444aa7512eaea04b0e2455dce8992db067a3cc2709209539f0eac92bb4066ce",
     "b0109a0f993e7d10a5e771408e8e30f41cb2562ba7797e001e9b86f2ee3caae1",
     "b0109a0f993e7d10a5e771408e8e30f41cb2562ba7797e001e9b86f2ee3caae1"),
    ("website/lang/tr/n8n.php",
     "servernet_app/lang/tr/n8n.php", "replace",
     "5677652cb61159794e73fd69e36d1a7a8eca22e713bfba237415c0fca148e569",
     "f918cd86817e4d673039241326eea4181f6548b7c53f8ea3fa768f4432f82a38",
     "f918cd86817e4d673039241326eea4181f6548b7c53f8ea3fa768f4432f82a38"),
    ("website/lang/az/n8n.php",
     "servernet_app/lang/az/n8n.php", "replace",
     "10bb1b795dbecfcd0e077bc0540192a03829f30b59924e96e7c78e491f111575",
     "8cbb01184a1497906107d1b8ab322eb96e737aca6b329bc5dbeb91528a461227",
     "8cbb01184a1497906107d1b8ab322eb96e737aca6b329bc5dbeb91528a461227"),
    ("website/lang/ru/n8n.php",
     "servernet_app/lang/ru/n8n.php", "replace",
     "8df938b72b9b57443fb97a818c14456f80d7da1671b18e5ea4e15597049c6845",
     "b7f66244692fc7a99228d2920fefdc97eb513554ef446e8ea645e55940da1200",
     "b7f66244692fc7a99228d2920fefdc97eb513554ef446e8ea645e55940da1200"),
    ("website/lang/fr/n8n.php",
     "servernet_app/lang/fr/n8n.php", "replace",
     "2bdc1240a7a3cab6e7d4ded1d49d73ab6ae60b31110246b4bc0836b251bf8ad6",
     "20a02a544d8997a77e2a6905bd80f2fb4f049289b1f8a8356cc6b515a25ad21c",
     "20a02a544d8997a77e2a6905bd80f2fb4f049289b1f8a8356cc6b515a25ad21c"),
    ("website/lang/ar/n8n.php",
     "servernet_app/lang/ar/n8n.php", "replace",
     "8f232971154b548fc5bac3cd6cf7b091d1611eb61c3ab343f9d2b7c4f867b4e3",
     "f642105a7eb67743fedfe28d13827948f71c9b2575d8187dcf0aa996e4013077",
     "f642105a7eb67743fedfe28d13827948f71c9b2575d8187dcf0aa996e4013077"),
    ("website/app/Http/Controllers/SiteController.php",
     "servernet_app/app/Http/Controllers/SiteController.php", "overlay",
     "5ddac3093963afcae16ae217a883dce255d9a27176feb8960ce434841d916bdb",
     "a996df57ea37797a749b8af904256058a447b202a741540dc2621e29c6a8dc57",
     "c346fbae09a7dc435f0dce44a36d238ffb6b835bc4766e3cc15e887a93d43e65"),
)
OVERLAY_COUNTS = {
    'website/resources/views/pages/hosting.blade.php': 1,
    'website/config/catalog/vps.php': 1,
    'website/config/hosting.php': 6,
    'website/app/Http/Controllers/SiteController.php': 1,
}


# Independently pinned Persian community storefront. The live overlay introduces
# only the public GET and its discovery links. Checkout remains separately deployed.
COMMUNITY_PUBLIC_RELEASE = 'community-public-20261209'
SEO_COMMERCIAL_RELEASES = (SEO_COMMERCIAL_RELEASE, COMMUNITY_PUBLIC_RELEASE)
COMMUNITY_PINS = (
    ('website/resources/views/pages/community.blade.php',
     'servernet_app/resources/views/pages/community.blade.php', 'add',
     None,
     'daf15c5688dccaecdbff2c5ed7ebb36b34ff1dd3c95eb9b3c8b4fa240ac1dfed',
     'daf15c5688dccaecdbff2c5ed7ebb36b34ff1dd3c95eb9b3c8b4fa240ac1dfed'),
    ('website/routes/web.php',
     'servernet_app/routes/web.php', 'overlay',
     '67158745727caee76f597e21f33d3daad07e95937e63438162cec500de7b5114',
     '7f61eafd2f1bde48da555782fcecd834b6d7decf3697ed00b6bb341367c8b469',
     'f96be1dde203b380fc1bbca5d28c11031293d1759d0a7353fe9e9de7d5ec0309'),
    ('website/app/Providers/AppServiceProvider.php',
     'servernet_app/app/Providers/AppServiceProvider.php', 'overlay',
     '2f5d3a1f3e82147a63702b8bf8d202e29a70981aa25d2fc346c00514f9cbc2f7',
     '8308cce483f5fb2a29ab0c748551178e17ab151d06b6294384fc3dc9e7f1251e',
     '77cae2e65a64a88ad33ec960213d8fd91675b1f2f4192e05135820f1139a0226'),
    ('website/config/servernet.php',
     'servernet_app/config/servernet.php', 'overlay',
     '507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01',
     'e3a6fbba62084c7f72088d55989581f0df3ef1c5e4333cbbdb160b0a1aa6a95a',
     '4c9db6372548fd876cd926ad35caca71f514ef32ce5f72f3b16036c3b1bd6c63'),
    ('website/resources/views/pages/blog-post.blade.php',
     'servernet_app/resources/views/pages/blog-post.blade.php', 'replace',
     '2ee6775799c39b582f3f9fcef9c3c700e4749f608c0e3bada0bd94c62fcbeb3f',
     '9ac6bd77b014743f8aadb301f61048035c37e4a04bb40ca9a6e47a4bacd70c26',
     '9ac6bd77b014743f8aadb301f61048035c37e4a04bb40ca9a6e47a4bacd70c26'),
    ('website/app/Http/Controllers/SiteController.php',
     'servernet_app/app/Http/Controllers/SiteController.php', 'overlay',
     'a996df57ea37797a749b8af904256058a447b202a741540dc2621e29c6a8dc57',
     '56e8810c8ff67d16809bc7593af92a2ff2a606db1885c210a0d53060d98c539a',
     '53ac7c59665a626fe52f92c3138d219cffe3fbcdab1ef7964c32992a82a361e7'),
)
COMMUNITY_OVERLAYS = {'website/app/Http/Controllers/SiteController.php': 1,
 'website/app/Providers/AppServiceProvider.php': 1,
 'website/config/servernet.php': 1,
 'website/routes/web.php': 1}


def overlay_counts(release):
    return {SEO_COMMERCIAL_RELEASE: OVERLAY_COUNTS, COMMUNITY_PUBLIC_RELEASE: COMMUNITY_OVERLAYS}[release]


def expected_rows(release=SEO_COMMERCIAL_RELEASE):
    pins = {SEO_COMMERCIAL_RELEASE: PINS, COMMUNITY_PUBLIC_RELEASE: COMMUNITY_PINS}[release]
    return [{'source': source, 'destination': destination, 'operation': operation,
             'before': before, 'after': after}
            for source, destination, operation, before, after, _ in pins]


def expected_profile(release=SEO_COMMERCIAL_RELEASE):
    specs = {
        SEO_COMMERCIAL_RELEASE: (MANIFEST_COMMIT, SOURCE_COMMIT, MANIFEST_SHA256, OVERLAYS_SHA256, PINS),
        COMMUNITY_PUBLIC_RELEASE: ('ff1acd404b162a1afed9b9b9ba1da44b8f006163', '030e8de25128f70564dd76957dbc7519ce151364',
                                   '14bccffe33214dcbe680786d1cb90643ee3c9c23d69ff8e69cb2203a558ec4a0',
                                   '8e1443c1fa212b38aa75934adc02f44ca1f5eea9d48bf6c5b96ae5b677236ead', COMMUNITY_PINS),
    }
    manifest, source_commit, manifest_sha, overlay_sha, pins = specs[release]
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': manifest, 'git_source_commit': source_commit,
            'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha,
            'git_blobs': [{'source': source, 'destination': destination, 'sha256': blob}
                          for source, destination, _, _, _, blob in pins]}
