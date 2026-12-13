"""Immutable pins for the reviewed fourteen-file public SEO release.

No generic content exception, signer change, or release authorization.
The pending Browser Push B middleware dependency is deliberately out of scope.
"""
from community_ux_scope import (RELEASE as COMMUNITY_UX_RELEASE, PINS as COMMUNITY_UX_PINS,
                                PROFILE as COMMUNITY_UX_PROFILE,
                                EXTRA_DESTINATIONS as COMMUNITY_UX_ASSET_DESTINATIONS)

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
COMMUNITY_SEO_RELEASE = 'community-seo-20261209'
COMMUNITY_PLAN_LINK_RELEASE = 'community-plan-link-20261212'
SEARCH_DISCOVERY_RELEASE = 'search-discovery-20261212'
GPU_QUERIES_RELEASE = 'gpu-page-queries-20261212'
HOURLY_GROWTH_RELEASE = 'hourly-growth-20261212'
GROWTH_CYCLE_RELEASE = 'growth-cycle-20261212'
SEO_COMMERCIAL_RELEASES = (
    SEO_COMMERCIAL_RELEASE, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE,
    COMMUNITY_UX_RELEASE, COMMUNITY_PLAN_LINK_RELEASE, SEARCH_DISCOVERY_RELEASE, GPU_QUERIES_RELEASE, HOURLY_GROWTH_RELEASE, GROWTH_CYCLE_RELEASE,
)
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
    ('website/app/Services/SiteMenu.php',
     'servernet_app/app/Services/SiteMenu.php', 'replace',
     'eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e',
     '71f1e9e574ac39f6e8f60c6f695c2f7acd0282384a16be505e3908d48a6566bc',
     '71f1e9e574ac39f6e8f60c6f695c2f7acd0282384a16be505e3908d48a6566bc'),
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
COMMUNITY_OVERLAYS = {'website/app/Http/Controllers/SiteController.php': 1, 'website/routes/web.php': 1}


# Two exact public view replacements for the approved Iranian Discord SEO follow-up.
# Existing commerce, locale, article data and infrastructure state remain untouched.
COMMUNITY_SEO_PINS = (
    ('website/resources/views/pages/community.blade.php',
     'servernet_app/resources/views/pages/community.blade.php', 'replace',
     'daf15c5688dccaecdbff2c5ed7ebb36b34ff1dd3c95eb9b3c8b4fa240ac1dfed',
     '100b7d5f34756467967a64106d43b242766b267baeb8bce1d3876bed98f181f8',
     '100b7d5f34756467967a64106d43b242766b267baeb8bce1d3876bed98f181f8'),
    ('website/resources/views/pages/blog-post.blade.php',
     'servernet_app/resources/views/pages/blog-post.blade.php', 'replace',
     '9ac6bd77b014743f8aadb301f61048035c37e4a04bb40ca9a6e47a4bacd70c26',
     '8131082a7b16bf45667cc5b5b23c6b3ef8088ea775d52685c1845d4fca2eb164',
     '8131082a7b16bf45667cc5b5b23c6b3ef8088ea775d52685c1845d4fca2eb164'),
)


COMMUNITY_PLAN_LINK_PINS = (
    ('website/resources/views/account/community-store.blade.php',
     'servernet_app/resources/views/account/community-store.blade.php',
     'replace',
     'd0b26caa09520d72c36c688026d96f18f44817505b9a802a68e8de8a073028bd',
     '5f9d8411bff3c1b238a9fe5bc71cf3e13dcd1153c5144ccc95f7779dab08e0de',
     '5f9d8411bff3c1b238a9fe5bc71cf3e13dcd1153c5144ccc95f7779dab08e0de'),
    ('website/resources/views/pages/community.blade.php',
     'servernet_app/resources/views/pages/community.blade.php',
     'replace',
     'c5393609450260f3a3d55ef081a55e7b29921274d2c2a5a38442f8f0d61b0189',
     '247755aa7da971187292afad3ce68b050469d056d9d950e92506649f4482b9f6',
     '247755aa7da971187292afad3ce68b050469d056d9d950e92506649f4482b9f6'),
)


SEARCH_DISCOVERY_PINS = (
    ('website/app/Http/Middleware/ConsoleHost.php',
     'servernet_app/app/Http/Middleware/ConsoleHost.php',
     'replace',
     '818693f426ecc7561c58644a437b55779b01afa859d0d39c0370409e3169a43a',
     '33e1499fcb59ec93cb8ad0b838d4c272c5f30ad156c29de091062892760d592a',
     '33e1499fcb59ec93cb8ad0b838d4c272c5f30ad156c29de091062892760d592a'),
    ('website/app/Http/Controllers/OrderSummaryController.php',
     'servernet_app/app/Http/Controllers/OrderSummaryController.php',
     'overlay',
     '558b6663528be45adcef673eeddc0005011deb3348a12d8276d046279b43f9b7',
     '49bcc47419abc66bbc40a089c84f03ec5724aec10a7e768962dbf4d3962a4f4b',
     'd4fd000a99974c12394829dacb6eb9dfa2b796630c0ef7fea1c421a00af2642d'),
    ('website/app/Http/Controllers/CloudCatalogController.php',
     'servernet_app/app/Http/Controllers/CloudCatalogController.php',
     'overlay',
     '7cca63aee68d3105d8febf9f118e7ff16cb49ac5ff2d67c9685158a3d8129cdf',
     'dac3df17a28d836c2960728dd3fa079e6ecfa2c5ad2da045d88d0b2b1be017db',
     'b2ba7caeba657d0f28bd1b271ddc2c05614a50c8d262692222db19c854d735d1'),
    ('website/resources/views/pages/lookup.blade.php',
     'servernet_app/resources/views/pages/lookup.blade.php',
     'overlay',
     'ef79b44c2f9fea69fcb1b469156579021a917cd0001d30131d7ee3dd45a28237',
     '17a386ce4664bb95381f48e52815ff8457b6beae53cf04b182c905ec0aa5ec62',
     '49c788ac2989c3d6b88b74f11a8ee2845cd700ed5744a5eb92758264b016d0e8'),
    ('website/resources/views/pages/vps-country.blade.php',
     'servernet_app/resources/views/pages/vps-country.blade.php',
     'replace',
     '2b63fa53ca5e2d20c43525af8ce10fd953500d3317ab98c585b955d46b45c35e',
     '8d1f97d4aff66b0c2ab8afce71c0d35200784f247bee2a11090dacc755d3cf7b',
     '8d1f97d4aff66b0c2ab8afce71c0d35200784f247bee2a11090dacc755d3cf7b'),
)


GPU_QUERIES_PINS = (
    ('website/app/Http/Controllers/Account/CloudStoreController.php',
     'servernet_app/app/Http/Controllers/Account/CloudStoreController.php',
     'overlay',
     'f5370849c6338c92379ab42bc76d0fb24fa1128b2d3b3ed9e0e87b53e474d22a',
     '97da3e7bbaf73669b60172bccfd3454f12b17df88533c45ef1c41ff9dbd0bebb',
     'bc482142c5d8069fb42f0db0614ae7263077e512436002d9ad9b9baba497f6da'),
    ('website/app/Http/Controllers/GpuController.php',
     'servernet_app/app/Http/Controllers/GpuController.php',
     'replace',
     '6902ba35845820172bf43a87c889e0c8ee3765b2196df14be73daaf5454a80ef',
     '654477886d8019c14d1d51cadcfab6003dde491914838d407344ac3fcca16aa0',
     '654477886d8019c14d1d51cadcfab6003dde491914838d407344ac3fcca16aa0'),
)


HOURLY_GROWTH_PINS = (
    ('website/app/Http/Controllers/HourlyVpsController.php',
     'servernet_app/app/Http/Controllers/HourlyVpsController.php',
     'overlay',
     '47a6f15548b7650a4f10b393093f761fc92c898226b1645cbb44dc28264f9541',
     'fc4c611ae353e814e903464d46ca15a4a38935b5993645ed13c06e7535493fd2',
     '447749d41f0ab961618e9d698946620334541067bc251d3237c7e0e0f8ede461'),
    ('website/public/assets/js/growth-cta.js',
     'public_html/assets/js/growth-cta.js',
     'replace',
     '0ead0ecf4c91e4e71cad6b4643f50df9239f76e98b8a3789de8e90def33e24d3',
     '92c48e3b818478802946a68561503e6fb35c34957af063a06ef320225f1c3b7b',
     '92c48e3b818478802946a68561503e6fb35c34957af063a06ef320225f1c3b7b'),
    ('website/resources/views/pages/vps-country.blade.php',
     'servernet_app/resources/views/pages/vps-country.blade.php',
     'replace',
     '8d1f97d4aff66b0c2ab8afce71c0d35200784f247bee2a11090dacc755d3cf7b',
     'f22d8033c01aae5854b04a55d7cffd95790ca44a270c94480e0419367fad5388',
     'f22d8033c01aae5854b04a55d7cffd95790ca44a270c94480e0419367fad5388'),
)


GROWTH_CYCLE_PINS = (
    ('website/resources/views/pages/lookup.blade.php',
     'servernet_app/resources/views/pages/lookup.blade.php',
     'replace',
     'b115489cd4b47d604d1eef1a90fcc781d4e4c72250d7516abe1b747866bc9382',
     '3e992e1e2ac80dbc9e24fd5e976257f1165af6a43075ae94d6e3bef343ca470f',
     '3e992e1e2ac80dbc9e24fd5e976257f1165af6a43075ae94d6e3bef343ca470f'),
    ('website/resources/views/pages/vps-hourly.blade.php',
     'servernet_app/resources/views/pages/vps-hourly.blade.php',
     'overlay',
     '9bce076efebcd3b6c01cc5b3c9a31cd572cbd2d56452152b428986277564d603',
     '4e2359df7adc9d1be00a086ec30cb2ef09d4678500e85a9a253e704e60d37e90',
     'e49007732a565672d59356d1a7d6b09f333044e9502f987269b4b66977887647'),
    ('website/resources/views/pages/gpu.blade.php',
     'servernet_app/resources/views/pages/gpu.blade.php',
     'overlay',
     'd43b40d9a62c8da983236ba3234838d955c48a36bffa6c1daf49d5fa7d2d9308',
     '2dbaaba1a52c0cfecb6541361a64695bf3aaedf4cd3486ea0e40dc0e852f9727',
     '8196e344109051337c97db2298365cec493fe9b082b315f1731c227c29e95c8d'),
    ('website/resources/views/pages/community.blade.php',
     'servernet_app/resources/views/pages/community.blade.php',
     'replace',
     '2c2b535a40ed996296697ad4ef0192b57e7be8641757641c00466758b3f216cd',
     '944df346007a990f72255a9106ddd677725d6970a667227815fd20f20710249d',
     '944df346007a990f72255a9106ddd677725d6970a667227815fd20f20710249d'),
    ('website/resources/views/partials/growth-cta.blade.php',
     'servernet_app/resources/views/partials/growth-cta.blade.php',
     'replace',
     '84e79d4ef589f8d784ead90dbcf5d380448ec93b1212b021a992695c49ba2069',
     'e969823fcc441634d2cfb31d7f26756263482116e6c8b2dac80053d053c61ade',
     'e969823fcc441634d2cfb31d7f26756263482116e6c8b2dac80053d053c61ade'),
    ('website/public/assets/js/growth-cta.js',
     'public_html/assets/js/growth-cta.js',
     'replace',
     '92c48e3b818478802946a68561503e6fb35c34957af063a06ef320225f1c3b7b',
     '14a707f799381f895689bb2770cfe2c785c1aff08fd77fbcacdaba3b0cf61535',
     '14a707f799381f895689bb2770cfe2c785c1aff08fd77fbcacdaba3b0cf61535'),
)


def overlay_counts(release):
    if release == GROWTH_CYCLE_RELEASE:
        return {'website/resources/views/pages/vps-hourly.blade.php': 3, 'website/resources/views/pages/gpu.blade.php': 1}
    if release == HOURLY_GROWTH_RELEASE:
        return {'website/app/Http/Controllers/HourlyVpsController.php': 1}
    if release == GPU_QUERIES_RELEASE:
        return {'website/app/Http/Controllers/Account/CloudStoreController.php': 1}
    if release == SEARCH_DISCOVERY_RELEASE:
        return {
            "website/app/Http/Controllers/OrderSummaryController.php": 2,
            "website/app/Http/Controllers/CloudCatalogController.php": 6,
            "website/resources/views/pages/lookup.blade.php": 1
        }
    if release == COMMUNITY_UX_RELEASE:
        return {'website/resources/views/account/cloud-server.blade.php': 1}
    return {SEO_COMMERCIAL_RELEASE: OVERLAY_COUNTS, COMMUNITY_PUBLIC_RELEASE: COMMUNITY_OVERLAYS,
            COMMUNITY_SEO_RELEASE: {}, COMMUNITY_PLAN_LINK_RELEASE: {}}[release]


def expected_rows(release=SEO_COMMERCIAL_RELEASE):
    if release == COMMUNITY_UX_RELEASE:
        return [{'source': source, 'destination': destination, 'operation': operation,
                 'before': before, 'after': after}
                for source, destination, operation, before, after, _ in COMMUNITY_UX_PINS]
    pins = {GROWTH_CYCLE_RELEASE: GROWTH_CYCLE_PINS,
            HOURLY_GROWTH_RELEASE: HOURLY_GROWTH_PINS,
            GPU_QUERIES_RELEASE: GPU_QUERIES_PINS,
            SEARCH_DISCOVERY_RELEASE: SEARCH_DISCOVERY_PINS,
            SEO_COMMERCIAL_RELEASE: PINS, COMMUNITY_PUBLIC_RELEASE: COMMUNITY_PINS,
            COMMUNITY_SEO_RELEASE: COMMUNITY_SEO_PINS,
            COMMUNITY_PLAN_LINK_RELEASE: COMMUNITY_PLAN_LINK_PINS}[release]
    return [{'source': source, 'destination': destination, 'operation': operation,
             'before': before, 'after': after}
            for source, destination, operation, before, after, _ in pins]


def expected_profile(release=SEO_COMMERCIAL_RELEASE):
    if release == COMMUNITY_UX_RELEASE:
        return COMMUNITY_UX_PROFILE
    specs = {
        GROWTH_CYCLE_RELEASE: ('cd7f017585a09e3da7a98d98a0a2ad5adffb2b42', '02f7efbba5186405ecdecc46b0d068125b254be3',
                               'bcc33125beae355e129b7967ed9e34d3f6ad76fd6c8a189a3981cfe0a2d1df3d', '2cf1423b677c1c22c85949ee2a58d2c3d3bdb0aaaad96d03078bd7a85208a08f',
                               GROWTH_CYCLE_PINS),
        HOURLY_GROWTH_RELEASE: ('cce107da3c1ce5d7b09a81ad7d68ffcfb0665e9b', '23f78b03fac99bbf93fb87ca9803804c63c9915e',
                                '1dfdb68119e883a1ebcaffb4887291dd13763fa063924e27b42adb227f1c5521', '6897b6133cdd728e30b2b18003400b95e417269abe60c801245c491d5ede16f1',
                                HOURLY_GROWTH_PINS),
        GPU_QUERIES_RELEASE: ('327fef3d58a66feb712950b6865cd2a2d54c5d24', 'ac982704e1dfaccaef83e678546982bfbeafbde3',
                              'd0dbfc7af53e1cc7d5e19f2ae4e075f012edd41bd0aa168326ee168110737897', '6b60088d307b2190875c1007e077b861d2c4a42c573f5d059e771631a870ce4a',
                              GPU_QUERIES_PINS),
        SEARCH_DISCOVERY_RELEASE: ('48e9db167910a2e910ab1d0ca4e105b69fc200fc', 'fe26c404a8cf17fb35b64a280b0eddab1ff4842c',
                                   '70a32e7deac3f048e9ad1ff8380b844994d6c9934a27b439b9192d88b7113552', '60fa3c7bb75a1998add77cb6d7ae30acc659b2550e3f0cc2382923c1b4e0f0af',
                                   SEARCH_DISCOVERY_PINS),
        SEO_COMMERCIAL_RELEASE: (MANIFEST_COMMIT, SOURCE_COMMIT, MANIFEST_SHA256, OVERLAYS_SHA256, PINS),
        COMMUNITY_PUBLIC_RELEASE: ('8ec13adab6340bfa125c5039a3ca3bafac8b67ef', '92f42ed2aea5d32e9955a10f6da3eb193be92efd',
                                   'e1ad1a216432c2dfe590d7103e554eb75e8cb49ea4dbe1bd41c382d9cdd5ff1a',
                                   'faff7bd9d0a83705ac78ca5e2b7e9d54111777936e075bf8c97c5d8f9361f8cd', COMMUNITY_PINS),
        COMMUNITY_SEO_RELEASE: ('5ce00d0d20be5b2c0c9b9c1ea31ac0d4c1201c9c', 'ea9364a24f70904eaabc7772d2ccb19082250f77',
                                'b7a954315d6a76861070a8f452a3ce7acf492b1243d81fe46781becb9dc140c6',
                                'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356', COMMUNITY_SEO_PINS),
        COMMUNITY_PLAN_LINK_RELEASE: ('ce7c25bb8df8eb1b073471757162d830965ff2e6', 'c43ef83a5814e3186eacd8f61f437692b1aa08d7',
                                     'd303c1407eefee2fbdc6464ad4af5a1d7242fd9b5b50b0d29b4838410267a873', 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
                                     COMMUNITY_PLAN_LINK_PINS),
    }
    manifest, source_commit, manifest_sha, overlay_sha, pins = specs[release]
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': manifest, 'git_source_commit': source_commit,
            'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha,
            'git_blobs': [{'source': source, 'destination': destination, 'sha256': blob}
                          for source, destination, _, _, _, blob in pins]}
