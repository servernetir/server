"""Exact, sequential source scopes for shared home and native navigation.

The original nine immutable profiles retain their precise RU/AZ rollout.
The separate follow-up fixes visible text and then allows only the complete
FR/AR homepages, never additional service, account or checkout routes.
Dependency hashes are enforced under the shared locks.
"""
SOURCE_COMMIT = '82517c4149581f4d44efc1f8992b194702c72763'
MANIFEST_COMMIT = 'cdbb6cfde4490470aa425a2c76618ea52444295c'
DATA_FIRST = 'localization-shared-home-20261202-data-01'
ACTIVATE = 'localization-shared-home-20261202-activate'
RELEASES = (
    'localization-shared-home-20261202-data-01',
    'localization-shared-home-20261202-data-02',
    'localization-shared-home-20261202-data-03',
    'localization-shared-home-20261202-data-04',
    'localization-shared-home-20261202-data-05',
    'localization-shared-home-20261202-data-06',
    'localization-shared-home-20261202-support',
    'localization-shared-home-20261202-views',
    'localization-shared-home-20261202-activate',
)
COPY_QA = 'localization-home-copy-qa-20261202'
HOME_ONLY = 'localization-home-only-fr-ar-20261202'
FOLLOWUP_RELEASES = (COPY_QA, HOME_ONLY)
ENROLLED_RELEASES = RELEASES + FOLLOWUP_RELEASES
PROFILE_NAMES = {release: release + '-profile.json' for release in ENROLLED_RELEASES}
ROLLOUTS = {
    'localization-shared-home-20261202-data-01': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-data-02': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-data-03': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-data-04': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-data-05': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-data-06': 'shared_home_native_menu_data_only_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-support': 'shared_home_support_staged_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-views': 'shared_home_views_staged_keep_existing_locale_gates/v1',
    'localization-shared-home-20261202-activate': 'shared_home_ru_az_source_selection_only_preserve_public_and_account_locale_gates/v1',
}
METADATA = {
    'localization-shared-home-20261202-data-01': ('da6245521fbd6dc28c482a6e48d2a0641533f16b1ceafe6b057fe9c168b0f177', '14da137b8f55efc8f6499a7783f89d625cea54b5ef0fcf2a70f689bcb4cf3d30'),
    'localization-shared-home-20261202-data-02': ('530068566b63a384675280bb0fb18be596fff8acb3b968b7c36443124d6d487d', '426880f768dd90166d3ac86c1ec71119e57e68cd80b8daf4f6a77071c881ce1a'),
    'localization-shared-home-20261202-data-03': ('e0b8e873dc3923302edb97e0818f113c75948e35674179bd5e0ea9d087d25603', 'c40b7edfde1ed21070b46c8984e8030627448ac9625af4adff46e63318c719d3'),
    'localization-shared-home-20261202-data-04': ('224eeae34635a9e7143207ac5220c1662c21ee30553bb7c55a6e5ce86d5f9fd7', '24534cea3a7821c734631131f65d5c3a81ff13c2134edbd7818cc48be67e1514'),
    'localization-shared-home-20261202-data-05': ('0ca5709bde08fe591cc40ff7d3ed83659a8ecdd045a79f336674b19e170640b3', '0e8f9da9982db18daafd4e0dd9cc8272fa7fb8e43d6789206d6a12c8b720e565'),
    'localization-shared-home-20261202-data-06': ('1bc0cf55d18e5f8b5f02cb13d4989d90eb57615c80617fbfd2aa436bca2d3a07', '0b61a6f114af94971badeac4ec35dc19dd2367f13c7c078dbbcebf77621e00da'),
    'localization-shared-home-20261202-support': ('45490035f02545267b6093a1fe2e96cf9e130e8739089aa20f5b02a436921fa3', 'ffb0711ee1f859b45d0f1a67f67a653d27e943040f90f1b027275044fc14d716'),
    'localization-shared-home-20261202-views': ('c69d1a8034ad48ff5d36a8d0e3c3ffa052095180c4765e487e73b4a259875b92', '19381d9353f82d896ac7dfa4a03a48cc13e529976f3b229f4fad43d245c7773b'),
    'localization-shared-home-20261202-activate': ('3deec40017529a4084f62086ae4d8a05bedcc55cb935468adadc12bdbc2d12b1', '12f5c6c15e6fbdd7ec319894ef78bb2d9219be1f893e912c71d35473caacb249'),
}
PINS = {
    'localization-shared-home-20261202-data-01': (
        ("website/app/Models/CloudLocation.php", "servernet_app/app/Models/CloudLocation.php", "replace", "bd5f1918ce99e9f8a06be8c2f5b8ef92588af58a51abda93738bea5bf588652f", "f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4", "f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4"),
        ("website/app/Services/SiteMenu.php", "servernet_app/app/Services/SiteMenu.php", "replace", "a7c1336dc4b76f7d8301accae3e18d58add0c1fcd0bb2830ad3ae9954a25c59c", "eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e", "eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e"),
        ("website/public/assets/css/home-localization.css", "servernet_app/public/assets/css/home-localization.css", "add", None, "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("website/public/assets/css/home-localization.css", "public_html/assets/css/home-localization.css", "add", None, "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "187d020b64aa0b33c19ca339907ed646a08bd6757d0b5bbc5b279648e3f2281d", "f00aaf70dabfaf1c8bb1798c58287af25bf7a3f2de07042b4b40540d0073b6c7", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-data-02': (
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "f00aaf70dabfaf1c8bb1798c58287af25bf7a3f2de07042b4b40540d0073b6c7", "abba63fbb6a2152b1160375c9e221888eac02cf54de9bbeda4d3bf8e3dc19f94", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-data-03': (
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "abba63fbb6a2152b1160375c9e221888eac02cf54de9bbeda4d3bf8e3dc19f94", "869a7bbf514d91cdeaedde0da6f9c1ae76f447314f32e3a0e2d67f8a15104301", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-data-04': (
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "869a7bbf514d91cdeaedde0da6f9c1ae76f447314f32e3a0e2d67f8a15104301", "cd042dfc04610987b5660ec895ecf02bfd3b8ea85676cc76946b3db8f02ac1f0", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-data-05': (
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "cd042dfc04610987b5660ec895ecf02bfd3b8ea85676cc76946b3db8f02ac1f0", "a20cef213acbccb43e7c98beaf44c7d45283e1d8c38167c09e3e25eee752f8b1", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-data-06': (
        ("website/config/servernet.php", "servernet_app/config/servernet.php", "overlay", "a20cef213acbccb43e7c98beaf44c7d45283e1d8c38167c09e3e25eee752f8b1", "507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01", "5a82f22167e932602927b5533a60c0e55c8b4858072835bc5229e483b0cdf843"),
    ),
    'localization-shared-home-20261202-support': (
        ("website/app/Support/InternationalMarket.php", "servernet_app/app/Support/InternationalMarket.php", "overlay", "903abb70f9ab40886976b41635f1eac717334b38343d722b6b28014f32402b79", "5874f4b99cfdbe9efc1bd296119030dad8a12c537614148dfde7628f68e47fa3", "072b90a6ecb578c1b6bf8243b8ff7db0bd3f97fd44d0b2e3b24cac803a64a2bb"),
        ("website/app/helpers.php", "servernet_app/app/helpers.php", "replace", "b61cc16769f6f3d68e86e52788d56751a5724d204afe36ab076ca2a29c584899", "416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317", "416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317"),
        ("website/app/Support/HomeServiceDirectory.php", "servernet_app/app/Support/HomeServiceDirectory.php", "replace", "0d574283e88619f08c089d77c2cddecc614981b30094fd43ab22200b924dbbc0", "d60e4b8520a6edeed2fb70566a9d9c68cbfd1bfac909badc6a5ac46657c481e6", "d60e4b8520a6edeed2fb70566a9d9c68cbfd1bfac909badc6a5ac46657c481e6"),
        ("website/app/Providers/AppServiceProvider.php", "servernet_app/app/Providers/AppServiceProvider.php", "overlay", "2b11b7324c5415bd110f8840d8e24169f255cf2c0ed9ec71dcf023b6a97f8bd9", "6097b3cd4eae6b4dff20aba034db6980f05b49fce3616b72c65c86e2b5d1fb68", "df8836d09684cec05852b0bcea898b1053ab86935dfae89134d1d6e1645e2b53"),
        ("website/app/Services/MenuManager.php", "servernet_app/app/Services/MenuManager.php", "overlay", "df7c0400faea885eeb9e1b86e6d75e77a99f4c610a7d2aecd7f8eceb04edcfa7", "28428e774015d301b7182f641a25cfbc0719a47fe937d19a9f6dab9b126801fb", "122162253c0c4e8c902355ee4c19ddba5a9080e02b5697e86a6c74e438df938d"),
        ("website/app/Http/Controllers/SiteController.php", "servernet_app/app/Http/Controllers/SiteController.php", "overlay", "920ab08946e0e24a887bf0eedf35849edc42c08446f01352ae3da9fd35d147f0", "36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55", "c346fbae09a7dc435f0dce44a36d238ffb6b835bc4766e3cc15e887a93d43e65"),
    ),
    'localization-shared-home-20261202-views': (
        ("website/resources/views/layouts/site.blade.php", "servernet_app/resources/views/layouts/site.blade.php", "overlay", "e4b8d66f9d95cdeca826836df6a6dcf998faedd5ea78faa84382aa8140f57030", "072094d5619c6b0a779b5036152524b0283c1b334db04c5857d8210e16a3c015", "605672429bd07ef2d0fa8c1dcd3bcb47b43db587f2c945742c124e41d08c669e"),
        ("website/resources/views/partials/header.blade.php", "servernet_app/resources/views/partials/header.blade.php", "overlay", "bf01502c67a6dd326febdaeeb02bdaec15435e99d3f541bd1e50ae9e2d60b20f", "10e6afb4685ec890bb9eea3ec4af13ceda45f4e8fb3e3b9ba37d667fb8dd2512", "0b09e8b53ef4a33d565fb77c59a72a2b5d0b57c1e0f3693650c7e14148e92813"),
        ("website/resources/views/pages/home.blade.php", "servernet_app/resources/views/pages/home.blade.php", "overlay", "2cb098d87e022e81055ac882d1a0fb5e5822943f2d13690280db1c5148c04353", "777839be45f1060cb6b55d2942d19767fe1f3cac4348b3d3e3034e66f19694c2", "94ab8d468a6f76443fa4bec4214e4eaed7487e79eed0382ca7350428b6a7d77e"),
        ("website/resources/views/partials/atlas-home-globe.blade.php", "servernet_app/resources/views/partials/atlas-home-globe.blade.php", "replace", "20ee03ae735e78aa1529bb5b641b29a4aa0cfc5ae6d4bfe91685d9795dec522d", "7a3107667a9f09d591ddd53d870b9f529bf74ab09cbf80f6d4d080b1dd84815c", "7a3107667a9f09d591ddd53d870b9f529bf74ab09cbf80f6d4d080b1dd84815c"),
        ("website/resources/views/partials/atlas-network.blade.php", "servernet_app/resources/views/partials/atlas-network.blade.php", "replace", "bca92c73d75dd74d84c49787066fce02fbeb606b0be31f091f0826bdcfc87bf5", "2e6bfd3faf4e5cfd2d69869b54065513e25aff8171342b96ece151b1011aec64", "2e6bfd3faf4e5cfd2d69869b54065513e25aff8171342b96ece151b1011aec64"),
        ("website/resources/views/partials/language-switcher.blade.php", "servernet_app/resources/views/partials/language-switcher.blade.php", "replace", "360e7e269e9c6d38852edf89a0f013644cdd4a2ecced85bafcce371d58f5b5b5", "ef5c86e9c56b957b1558029dca5fa6e3bb6418dee4c106ed0e8d46fa69999125", "ef5c86e9c56b957b1558029dca5fa6e3bb6418dee4c106ed0e8d46fa69999125"),
        ("website/resources/views/partials/seo-hourly-choice.blade.php", "servernet_app/resources/views/partials/seo-hourly-choice.blade.php", "replace", "c10bedce90201ff4b271d36ee575c347de69ff39fe95da4ef6f2cf28de8531bd", "ba84a0811b4bbc25a8bd078b3c0ed5d815a8858ffb99011f06ed5cf53f627af1", "ba84a0811b4bbc25a8bd078b3c0ed5d815a8858ffb99011f06ed5cf53f627af1"),
        ("website/app/Http/Controllers/InternationalMarketController.php", "servernet_app/app/Http/Controllers/InternationalMarketController.php", "replace", "17f892009a32b94c45efd03dd6a78646043195b05ead551e5554418393dd3b3e", "9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9", "9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9"),
    ),
    'localization-shared-home-20261202-activate': (
        ("website/config/international-market.php", "servernet_app/config/international-market.php", "overlay", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972", "fc8940f30f84ba37c5d7aa1402f9c875725f2238613058d4df54056871f5a0ff", "f1193ae34327c50736c3ae8329c132edf3b24f9b33d06f101ffd33a2292b2c8e"),
    ),
}
OVERLAY_COUNTS = {
    'localization-shared-home-20261202-data-01': {
        "website/config/servernet.php": 13,
    },
    'localization-shared-home-20261202-data-02': {
        "website/config/servernet.php": 3,
    },
    'localization-shared-home-20261202-data-03': {
        "website/config/servernet.php": 32,
    },
    'localization-shared-home-20261202-data-04': {
        "website/config/servernet.php": 32,
    },
    'localization-shared-home-20261202-data-05': {
        "website/config/servernet.php": 32,
    },
    'localization-shared-home-20261202-data-06': {
        "website/config/servernet.php": 14,
    },
    'localization-shared-home-20261202-support': {
        "website/app/Support/InternationalMarket.php": 7,
        "website/app/Providers/AppServiceProvider.php": 5,
        "website/app/Services/MenuManager.php": 4,
        "website/app/Http/Controllers/SiteController.php": 4,
    },
    'localization-shared-home-20261202-views': {
        "website/resources/views/layouts/site.blade.php": 12,
        "website/resources/views/partials/header.blade.php": 6,
        "website/resources/views/pages/home.blade.php": 17,
    },
    'localization-shared-home-20261202-activate': {
        "website/config/international-market.php": 1,
    },
}
DEPENDENCIES = {
    'localization-shared-home-20261202-data-01': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-data-02': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-data-03': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-data-04': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-data-05': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-data-06': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
    ),
    'localization-shared-home-20261202-support': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
        ("servernet_app/app/Models/CloudLocation.php", "f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4"),
        ("servernet_app/app/Services/SiteMenu.php", "eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e"),
        ("servernet_app/public/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("public_html/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("servernet_app/config/servernet.php", "507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01"),
    ),
    'localization-shared-home-20261202-views': (
        ("servernet_app/config/international-market.php", "f135ad1479eaee5f3b873a199a61955fbcb045c11bfed032596697c672030972"),
        ("servernet_app/app/Models/CloudLocation.php", "f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4"),
        ("servernet_app/app/Services/SiteMenu.php", "eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e"),
        ("servernet_app/public/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("public_html/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("servernet_app/config/servernet.php", "507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01"),
        ("servernet_app/app/Support/InternationalMarket.php", "5874f4b99cfdbe9efc1bd296119030dad8a12c537614148dfde7628f68e47fa3"),
        ("servernet_app/app/helpers.php", "416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317"),
        ("servernet_app/app/Support/HomeServiceDirectory.php", "d60e4b8520a6edeed2fb70566a9d9c68cbfd1bfac909badc6a5ac46657c481e6"),
        ("servernet_app/app/Providers/AppServiceProvider.php", "6097b3cd4eae6b4dff20aba034db6980f05b49fce3616b72c65c86e2b5d1fb68"),
        ("servernet_app/app/Services/MenuManager.php", "28428e774015d301b7182f641a25cfbc0719a47fe937d19a9f6dab9b126801fb"),
        ("servernet_app/app/Http/Controllers/SiteController.php", "36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55"),
    ),
    'localization-shared-home-20261202-activate': (
        ("servernet_app/app/Models/CloudLocation.php", "f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4"),
        ("servernet_app/app/Services/SiteMenu.php", "eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e"),
        ("servernet_app/public/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("public_html/assets/css/home-localization.css", "f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc"),
        ("servernet_app/config/servernet.php", "507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01"),
        ("servernet_app/app/Support/InternationalMarket.php", "5874f4b99cfdbe9efc1bd296119030dad8a12c537614148dfde7628f68e47fa3"),
        ("servernet_app/app/helpers.php", "416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317"),
        ("servernet_app/app/Support/HomeServiceDirectory.php", "d60e4b8520a6edeed2fb70566a9d9c68cbfd1bfac909badc6a5ac46657c481e6"),
        ("servernet_app/app/Providers/AppServiceProvider.php", "6097b3cd4eae6b4dff20aba034db6980f05b49fce3616b72c65c86e2b5d1fb68"),
        ("servernet_app/app/Services/MenuManager.php", "28428e774015d301b7182f641a25cfbc0719a47fe937d19a9f6dab9b126801fb"),
        ("servernet_app/app/Http/Controllers/SiteController.php", "36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55"),
        ("servernet_app/resources/views/layouts/site.blade.php", "072094d5619c6b0a779b5036152524b0283c1b334db04c5857d8210e16a3c015"),
        ("servernet_app/resources/views/partials/header.blade.php", "10e6afb4685ec890bb9eea3ec4af13ceda45f4e8fb3e3b9ba37d667fb8dd2512"),
        ("servernet_app/resources/views/pages/home.blade.php", "777839be45f1060cb6b55d2942d19767fe1f3cac4348b3d3e3034e66f19694c2"),
        ("servernet_app/resources/views/partials/atlas-home-globe.blade.php", "7a3107667a9f09d591ddd53d870b9f529bf74ab09cbf80f6d4d080b1dd84815c"),
        ("servernet_app/resources/views/partials/atlas-network.blade.php", "2e6bfd3faf4e5cfd2d69869b54065513e25aff8171342b96ece151b1011aec64"),
        ("servernet_app/resources/views/partials/language-switcher.blade.php", "ef5c86e9c56b957b1558029dca5fa6e3bb6418dee4c106ed0e8d46fa69999125"),
        ("servernet_app/resources/views/partials/seo-hourly-choice.blade.php", "ba84a0811b4bbc25a8bd078b3c0ed5d815a8858ffb99011f06ed5cf53f627af1"),
        ("servernet_app/app/Http/Controllers/InternationalMarketController.php", "9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9"),
        ("servernet_app/routes/international-market.php", "976accc35d54bf992a6e3c9367de090e187e10b5668455babc7a51354e4ef761"),
        ("servernet_app/config/pagecache.php", "3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408"),
        ("servernet_app/resources/views/pages/international-market.blade.php", "69ffc7c63f2a2685a22c68a932da7a5add4831a2fd6f7c526300bea36ef0a680"),
        ("servernet_app/app/Services/Customer/IranSalesVisibility.php", "f81980f4b6d91757a07fa6dc17e88ded46720b15e501852b85ad300d9456043a"),
        ("servernet_app/app/Services/ServerMenu.php", "ab681586d4c56550a6f0fc49374fda7f4d4adfdfa21522b191424932043afaef"),
        ("servernet_app/lang/az/home_discovery.php", "ee114179bf47ab86ea48a7b1acaf63e0073caa042c0933b724974f4c46307e50"),
        ("servernet_app/lang/ru/home_discovery.php", "14b9bb9ceb77f6180de30a74e0088ee40ff40282f49f2e5468d168037c39448f"),
        ("servernet_app/lang/ru/home_slides.php", "83fea82028f42405ab832c6d86b6e80ee3b07a0cd031b83c0af4be2be975e33b"),
        ("servernet_app/lang/ru/activity.php", "ece22ebcd1d3f33fad5a777ed0ea8d7f0cfac143cc35d4c0c0c802bc166052d8"),
        ("servernet_app/lang/ru/atlas.php", "3aa589bdb1aee01eb769873023154ffb7358f1d888ed7d1911b4bf9d93e23a0a"),
        ("servernet_app/lang/ru/chat.php", "5df1920a27f4865f6055e4f5097f440021e2fccdfa12db09669cf30b4167b2fb"),
        ("servernet_app/lang/ru/crypto-hosting.php", "9d5748ffed1579e4581fefb5440ac3348c67efbe00d3697f87eedda8592f7a48"),
        ("servernet_app/lang/ru/domain-discovery.php", "51fbe133e10aa07054bfaa8e427b8ae4004c52be2a7967103ab8c7193404b022"),
        ("servernet_app/lang/ru/server-menu.php", "3bb874e31033e891c243ea63ccbab46f73d4ab677d212644fc804d998b4220db"),
        ("servernet_app/lang/ru/studio_carousel.php", "0d4bb7369cc0b4c9d06b005685343effae1644321ca717758f7ac7abd159723a"),
        ("servernet_app/lang/ru/transactional-email.php", "354aa81b6c97f77750009d79dc372be329751704ac9db63cd25ff7fc6cc17c00"),
        ("servernet_app/lang/ru/ui.php", "a1b366f6b989cc3c7ffb355bba17c2c120574a426498da3e9472f7fc5c3ef6a9"),
        ("servernet_app/lang/az/activity.php", "be1c0614345dd57c2fa514eb96ec66c6f9ee17d848e63f1d9d9b4252a899ad1e"),
        ("servernet_app/lang/az/atlas.php", "408763481d0f14a9a2f0ca81e3ae94ea53291d0f5f924e1b6552ff04f9d632b0"),
        ("servernet_app/lang/az/chat.php", "60abf9bbcdc1b0332a83ba6c068bb30e6df0f89f671b6029d8a313855c134d56"),
        ("servernet_app/lang/az/crypto-hosting.php", "64ac20c85e2f48f47392e0c6d33395cbb712254781e7df9bc6be75f24ce8747b"),
        ("servernet_app/lang/az/domain-discovery.php", "fcb3a55cb453a75deea2a92d7ad1dea5ca1c2595da99b1484cfbc0c896e49f4c"),
        ("servernet_app/lang/az/home_slides.php", "899ce44b2d1d1e36865fece9ef8ca33941536cd8163dc9a83abff80df91eaa33"),
        ("servernet_app/lang/az/server-menu.php", "246bbfb3a9d0acee20ab16ef76ab3943cdcf8266733b834d0aba9f49f6183bfd"),
        ("servernet_app/lang/az/studio_carousel.php", "733ccc690e110392a5eb98d38cffe6a2be85b76a20dc9563649c9a32ff6d2fae"),
        ("servernet_app/lang/az/transactional-email.php", "c47e970582560a0d4f8388783c22ce1d6554973479c316c901f66836aecb0272"),
        ("servernet_app/lang/az/ui.php", "2cff12c0788f5c77c6c72b535c16ccfe76cc75dba80a0f822164c35c6f781250"),
        ("servernet_app/lang/ru/international-market.php", "46da2dc921cce469a5fd13584f289fa47b0a062a0f3005427daddd1a9cb6d377"),
        ("servernet_app/lang/ru/studio_landing.php", "c0d37f98cc6068178902c28195483ec9c1b5f85fff0086870a60e42c20e24196"),
        ("servernet_app/lang/ru/gpu.php", "a11bab3cbdd1f9f1f36e0a83131b2b95f0d59cb496ae1c159af8b276254a867e"),
        ("servernet_app/lang/az/international-market.php", "72ebfa7b53c868198203b034239b6d84155f64664a2252e4e30fe4bc2938a741"),
        ("servernet_app/lang/az/studio_landing.php", "87f4baa5b3a7ebde3297ed280c46544b2caccad797b898bbfb44e16f10389dfe"),
        ("servernet_app/lang/az/gpu.php", "fe1fc716ff69fd9a568d602b980ef1d754fab19132c7064ea0e58039ff4eef60"),
        ("servernet_app/lang/fa/home_discovery.php", "7590541a902eab41a40adc78adff4599576bbc2d052710f043e66160756d8f77"),
        ("servernet_app/lang/fa/home_slides.php", "8ddca1884f5af8fe38fa9a0cf43d3208396d13d94c5b241fda2eb3c3416fda52"),
        ("servernet_app/lang/en/home_discovery.php", "2f77032707a24668708fb431957563c8b14181263d24ad266275cd5c6fffaa59"),
        ("servernet_app/lang/en/home_slides.php", "21603bf219e94326da4050c6d2285a419115a9f679b3a4a2cf2f907e4909ea45"),
        ("servernet_app/lang/tr/home_discovery.php", "85ab316bfb24298ecda2ee50d3fcec462dce60f865adcf07f53d8dd02b0f62a8"),
        ("servernet_app/lang/tr/home_slides.php", "befa2125e5d9f23f59adac9eebb8f091224328e2db3151610d52af8bbed80ca4"),
    ),
}


# Batch 98: separate immutable source/manifest pins; original 9 profiles unchanged.
FOLLOWUP_SOURCE_COMMIT = 'eda00cfeb12979742e9a7881507b03a263086a25'
FOLLOWUP_MANIFEST_COMMIT = '3ad3d3658bf36a6bf281758fcbb545b9f78df742'
ROLLOUTS.update({
    COPY_QA: 'shared_home_copy_qa_stage_preserve_existing_public_and_checkout_locale_gates/v1',
    HOME_ONLY: 'shared_home_fr_ar_home_only_preserve_service_pilot_and_account_locale_gates/v1',
})
METADATA.update({
    COPY_QA: ('960919b79bddfbf29cc91d3b3927e8522c420d69ef182b49e66504520aa20819', '7b86dadf57825715825c7a629affac2588d34e5ba52a3016565d2d764b04900c'),
    HOME_ONLY: ('f6e34944cdd3770f93fc2bf74a8143364fa6b3f60dcb24fe7cb8f9f07670d226', '90bb9ae1a5e248d2155b82eeecc69c5ee5c52c08483cb44dded4bd49367d7478'),
})
PINS.update({
    COPY_QA: (
        ('website/lang/fa/atlas.php', 'servernet_app/lang/fa/atlas.php', 'replace', '871f1ea18f936f079913304e98fafe35b73bd3e840e2da3ed2f3901e8b458c6d', 'c7a40b652d30d6f8796ccd550852782315defb078ac79a47fa084fc4caabd915', 'c7a40b652d30d6f8796ccd550852782315defb078ac79a47fa084fc4caabd915'),
        ('website/lang/en/atlas.php', 'servernet_app/lang/en/atlas.php', 'replace', 'cb0ad7f79469c193b7a88d0bb1b508ce23c6044eb3c9ce4cfb6aece89c9a45a5', '63f85eaec33a7eebd1e49e8fb61306a09eec3a71c721d8348165a840d132ccaf', '63f85eaec33a7eebd1e49e8fb61306a09eec3a71c721d8348165a840d132ccaf'),
        ('website/lang/tr/atlas.php', 'servernet_app/lang/tr/atlas.php', 'replace', '9b14dfe4c073285bd705994d7cef1e475b38806fd557556cbf833ea582099402', 'db07f17f43bfc4d9b4f845f44fa4520b2ba20a6f92b91ee8f94a43a1b83b140b', 'db07f17f43bfc4d9b4f845f44fa4520b2ba20a6f92b91ee8f94a43a1b83b140b'),
        ('website/lang/ru/atlas.php', 'servernet_app/lang/ru/atlas.php', 'replace', '3aa589bdb1aee01eb769873023154ffb7358f1d888ed7d1911b4bf9d93e23a0a', '56597d7a49d30b5cdef5d6e522f2d7b26e340eca70829c7ef8e199d73145c34c', '56597d7a49d30b5cdef5d6e522f2d7b26e340eca70829c7ef8e199d73145c34c'),
        ('website/lang/az/atlas.php', 'servernet_app/lang/az/atlas.php', 'replace', '408763481d0f14a9a2f0ca81e3ae94ea53291d0f5f924e1b6552ff04f9d632b0', '315f3243877cd9b2b5d3474552ea0ebe49a6c18d051bd58ff187f978cf8e5677', '315f3243877cd9b2b5d3474552ea0ebe49a6c18d051bd58ff187f978cf8e5677'),
        ('website/lang/fr/atlas.php', 'servernet_app/lang/fr/atlas.php', 'replace', '2f8ea34ac85c38ce13b7dd83a2eed01f327e8ce310e8e2ff049004912c990f50', '8183dfad91222c5f42406d15d52fffc949f367ce602cc6f34c3861c38a6b0612', '8183dfad91222c5f42406d15d52fffc949f367ce602cc6f34c3861c38a6b0612'),
        ('website/lang/ar/atlas.php', 'servernet_app/lang/ar/atlas.php', 'replace', '96903f7644db365396561b6c913800c21d266919631771f8f4528a43e2859791', 'f06f664096c97cd35ebc6b1147ba0474dde2c22e084e28bc02e9a9b464b90f09', 'f06f664096c97cd35ebc6b1147ba0474dde2c22e084e28bc02e9a9b464b90f09'),
        ('website/app/Models/CloudPlan.php', 'servernet_app/app/Models/CloudPlan.php', 'overlay', 'cffab67a1e069d876a6a9998450a688283580f8bff30b90d89efa3d1273b7f75', 'ea8c8300a32592bc6b9321cf80587527eab83b6720ab6e86875d86c6aa19b8eb', '898f2f1401bd44715ec7ed8b8ce7df1b52bb7dd1fcbc391e702f17d536a499fe'),
        ('website/resources/views/pages/home.blade.php', 'servernet_app/resources/views/pages/home.blade.php', 'overlay', '777839be45f1060cb6b55d2942d19767fe1f3cac4348b3d3e3034e66f19694c2', '3fc9c964eb2e92801edd20bbc6d8f9f4b28f779470775a79969fb30533c8043d', '5b54ca5f49186f001ecdcf37a8dc00169fec6b47471de6814df71d198161cad5'),
        ('website/resources/views/partials/header.blade.php', 'servernet_app/resources/views/partials/header.blade.php', 'overlay', '10e6afb4685ec890bb9eea3ec4af13ceda45f4e8fb3e3b9ba37d667fb8dd2512', 'faec22c9d95d901143490061debe7ff8667ae4e5e214e2539f19379c6bb448ea', 'c74e4a95cb9bf5ca4e66dd8c466812f18f075024f101db0adcb25468ac333108'),
        ('website/app/Support/InternationalMarket.php', 'servernet_app/app/Support/InternationalMarket.php', 'overlay', '5874f4b99cfdbe9efc1bd296119030dad8a12c537614148dfde7628f68e47fa3', 'fd6ca5ae7c9888249547f78d2a963910bc6c26d79ab56db704f73a9123225af3', '9ca559cb9cd4e9c315eeb0065875955a6702271e7b8d1bba21f9591abbafd717'),
    ),
    HOME_ONLY: (
        ('website/config/international-market.php', 'servernet_app/config/international-market.php', 'overlay', 'fc8940f30f84ba37c5d7aa1402f9c875725f2238613058d4df54056871f5a0ff', '719f7f0dd194a18d1885081772935c20067bd47a91d5e44fe9daac19637494d0', 'bfd53e0254ec7345eded600762db1199f070d9a9fd00cca125feafe5b9d9d9ca'),
    ),
})
OVERLAY_COUNTS.update({
    COPY_QA: {'website/app/Models/CloudPlan.php': 1, 'website/resources/views/pages/home.blade.php': 4, 'website/resources/views/partials/header.blade.php': 4, 'website/app/Support/InternationalMarket.php': 7},
    HOME_ONLY: {'website/config/international-market.php': 1},
})
DEPENDENCIES.update({
    COPY_QA: (
        ('servernet_app/config/international-market.php', 'fc8940f30f84ba37c5d7aa1402f9c875725f2238613058d4df54056871f5a0ff'),
        ('servernet_app/app/Support/InternationalMarket.php', '5874f4b99cfdbe9efc1bd296119030dad8a12c537614148dfde7628f68e47fa3'),
        ('servernet_app/app/Http/Controllers/SiteController.php', '36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55'),
        ('servernet_app/routes/international-market.php', '976accc35d54bf992a6e3c9367de090e187e10b5668455babc7a51354e4ef761'),
        ('servernet_app/app/Services/Customer/IranSalesVisibility.php', 'f81980f4b6d91757a07fa6dc17e88ded46720b15e501852b85ad300d9456043a'),
        ('servernet_app/app/Services/ServerMenu.php', 'ab681586d4c56550a6f0fc49374fda7f4d4adfdfa21522b191424932043afaef'),
    ),
    HOME_ONLY: (
        ('servernet_app/app/Models/CloudLocation.php', 'f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4'),
        ('servernet_app/app/Services/SiteMenu.php', 'eeadee1b4bdc61dfa9ecadfc3133e20111e301a5bd562c8ae6bc72803fb80c5e'),
        ('servernet_app/public/assets/css/home-localization.css', 'f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc'),
        ('public_html/assets/css/home-localization.css', 'f6dae9ccce49e347b97ebd4b9a14e27c1379e974a5f7162526de585d4ff729cc'),
        ('servernet_app/config/servernet.php', '507266267bd1327ee2c84ffa0ba16a9be6ba48c88bbe565a2a7b7edbb2a22f01'),
        ('servernet_app/app/Support/InternationalMarket.php', 'fd6ca5ae7c9888249547f78d2a963910bc6c26d79ab56db704f73a9123225af3'),
        ('servernet_app/app/helpers.php', '416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317'),
        ('servernet_app/app/Support/HomeServiceDirectory.php', 'd60e4b8520a6edeed2fb70566a9d9c68cbfd1bfac909badc6a5ac46657c481e6'),
        ('servernet_app/app/Providers/AppServiceProvider.php', '6097b3cd4eae6b4dff20aba034db6980f05b49fce3616b72c65c86e2b5d1fb68'),
        ('servernet_app/app/Services/MenuManager.php', '28428e774015d301b7182f641a25cfbc0719a47fe937d19a9f6dab9b126801fb'),
        ('servernet_app/app/Http/Controllers/SiteController.php', '36eebf4a93cc552c812f315bed50aff5f62c39196f587997a4a15d78ab532f55'),
        ('servernet_app/resources/views/layouts/site.blade.php', '072094d5619c6b0a779b5036152524b0283c1b334db04c5857d8210e16a3c015'),
        ('servernet_app/resources/views/partials/header.blade.php', 'faec22c9d95d901143490061debe7ff8667ae4e5e214e2539f19379c6bb448ea'),
        ('servernet_app/resources/views/pages/home.blade.php', '3fc9c964eb2e92801edd20bbc6d8f9f4b28f779470775a79969fb30533c8043d'),
        ('servernet_app/resources/views/partials/atlas-home-globe.blade.php', '7a3107667a9f09d591ddd53d870b9f529bf74ab09cbf80f6d4d080b1dd84815c'),
        ('servernet_app/resources/views/partials/atlas-network.blade.php', '2e6bfd3faf4e5cfd2d69869b54065513e25aff8171342b96ece151b1011aec64'),
        ('servernet_app/resources/views/partials/language-switcher.blade.php', 'ef5c86e9c56b957b1558029dca5fa6e3bb6418dee4c106ed0e8d46fa69999125'),
        ('servernet_app/resources/views/partials/seo-hourly-choice.blade.php', 'ba84a0811b4bbc25a8bd078b3c0ed5d815a8858ffb99011f06ed5cf53f627af1'),
        ('servernet_app/app/Http/Controllers/InternationalMarketController.php', '9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9'),
        ('servernet_app/routes/international-market.php', '976accc35d54bf992a6e3c9367de090e187e10b5668455babc7a51354e4ef761'),
        ('servernet_app/config/pagecache.php', '3624896ccd0cf1702c188633beed7308b293a747e66a9916950e1fa388f00408'),
        ('servernet_app/resources/views/pages/international-market.blade.php', '69ffc7c63f2a2685a22c68a932da7a5add4831a2fd6f7c526300bea36ef0a680'),
        ('servernet_app/app/Services/Customer/IranSalesVisibility.php', 'f81980f4b6d91757a07fa6dc17e88ded46720b15e501852b85ad300d9456043a'),
        ('servernet_app/app/Services/ServerMenu.php', 'ab681586d4c56550a6f0fc49374fda7f4d4adfdfa21522b191424932043afaef'),
        ('servernet_app/lang/az/home_discovery.php', 'ee114179bf47ab86ea48a7b1acaf63e0073caa042c0933b724974f4c46307e50'),
        ('servernet_app/lang/ru/home_discovery.php', '14b9bb9ceb77f6180de30a74e0088ee40ff40282f49f2e5468d168037c39448f'),
        ('servernet_app/lang/ru/home_slides.php', '83fea82028f42405ab832c6d86b6e80ee3b07a0cd031b83c0af4be2be975e33b'),
        ('servernet_app/lang/ru/activity.php', 'ece22ebcd1d3f33fad5a777ed0ea8d7f0cfac143cc35d4c0c0c802bc166052d8'),
        ('servernet_app/lang/ru/atlas.php', '56597d7a49d30b5cdef5d6e522f2d7b26e340eca70829c7ef8e199d73145c34c'),
        ('servernet_app/lang/ru/chat.php', '5df1920a27f4865f6055e4f5097f440021e2fccdfa12db09669cf30b4167b2fb'),
        ('servernet_app/lang/ru/crypto-hosting.php', '9d5748ffed1579e4581fefb5440ac3348c67efbe00d3697f87eedda8592f7a48'),
        ('servernet_app/lang/ru/domain-discovery.php', '51fbe133e10aa07054bfaa8e427b8ae4004c52be2a7967103ab8c7193404b022'),
        ('servernet_app/lang/ru/server-menu.php', '3bb874e31033e891c243ea63ccbab46f73d4ab677d212644fc804d998b4220db'),
        ('servernet_app/lang/ru/studio_carousel.php', '0d4bb7369cc0b4c9d06b005685343effae1644321ca717758f7ac7abd159723a'),
        ('servernet_app/lang/ru/transactional-email.php', '354aa81b6c97f77750009d79dc372be329751704ac9db63cd25ff7fc6cc17c00'),
        ('servernet_app/lang/ru/ui.php', 'a1b366f6b989cc3c7ffb355bba17c2c120574a426498da3e9472f7fc5c3ef6a9'),
        ('servernet_app/lang/az/activity.php', 'be1c0614345dd57c2fa514eb96ec66c6f9ee17d848e63f1d9d9b4252a899ad1e'),
        ('servernet_app/lang/az/atlas.php', '315f3243877cd9b2b5d3474552ea0ebe49a6c18d051bd58ff187f978cf8e5677'),
        ('servernet_app/lang/az/chat.php', '60abf9bbcdc1b0332a83ba6c068bb30e6df0f89f671b6029d8a313855c134d56'),
        ('servernet_app/lang/az/crypto-hosting.php', '64ac20c85e2f48f47392e0c6d33395cbb712254781e7df9bc6be75f24ce8747b'),
        ('servernet_app/lang/az/domain-discovery.php', 'fcb3a55cb453a75deea2a92d7ad1dea5ca1c2595da99b1484cfbc0c896e49f4c'),
        ('servernet_app/lang/az/home_slides.php', '899ce44b2d1d1e36865fece9ef8ca33941536cd8163dc9a83abff80df91eaa33'),
        ('servernet_app/lang/az/server-menu.php', '246bbfb3a9d0acee20ab16ef76ab3943cdcf8266733b834d0aba9f49f6183bfd'),
        ('servernet_app/lang/az/studio_carousel.php', '733ccc690e110392a5eb98d38cffe6a2be85b76a20dc9563649c9a32ff6d2fae'),
        ('servernet_app/lang/az/transactional-email.php', 'c47e970582560a0d4f8388783c22ce1d6554973479c316c901f66836aecb0272'),
        ('servernet_app/lang/az/ui.php', '2cff12c0788f5c77c6c72b535c16ccfe76cc75dba80a0f822164c35c6f781250'),
        ('servernet_app/lang/ru/international-market.php', '46da2dc921cce469a5fd13584f289fa47b0a062a0f3005427daddd1a9cb6d377'),
        ('servernet_app/lang/ru/studio_landing.php', 'c0d37f98cc6068178902c28195483ec9c1b5f85fff0086870a60e42c20e24196'),
        ('servernet_app/lang/ru/gpu.php', 'a11bab3cbdd1f9f1f36e0a83131b2b95f0d59cb496ae1c159af8b276254a867e'),
        ('servernet_app/lang/az/international-market.php', '72ebfa7b53c868198203b034239b6d84155f64664a2252e4e30fe4bc2938a741'),
        ('servernet_app/lang/az/studio_landing.php', '87f4baa5b3a7ebde3297ed280c46544b2caccad797b898bbfb44e16f10389dfe'),
        ('servernet_app/lang/az/gpu.php', 'fe1fc716ff69fd9a568d602b980ef1d754fab19132c7064ea0e58039ff4eef60'),
        ('servernet_app/lang/fa/home_discovery.php', '7590541a902eab41a40adc78adff4599576bbc2d052710f043e66160756d8f77'),
        ('servernet_app/lang/fa/home_slides.php', '8ddca1884f5af8fe38fa9a0cf43d3208396d13d94c5b241fda2eb3c3416fda52'),
        ('servernet_app/lang/en/home_discovery.php', '2f77032707a24668708fb431957563c8b14181263d24ad266275cd5c6fffaa59'),
        ('servernet_app/lang/en/home_slides.php', '21603bf219e94326da4050c6d2285a419115a9f679b3a4a2cf2f907e4909ea45'),
        ('servernet_app/lang/tr/home_discovery.php', '85ab316bfb24298ecda2ee50d3fcec462dce60f865adcf07f53d8dd02b0f62a8'),
        ('servernet_app/lang/tr/home_slides.php', 'befa2125e5d9f23f59adac9eebb8f091224328e2db3151610d52af8bbed80ca4'),
        ('servernet_app/lang/fr/activity.php', '18b01c65b5ab6aa324981cfd543e1e4453e611accc798c88cd7ceccf43eaf309'),
        ('servernet_app/lang/fr/atlas.php', '8183dfad91222c5f42406d15d52fffc949f367ce602cc6f34c3861c38a6b0612'),
        ('servernet_app/lang/fr/chat.php', '3984462fe209dd12f24001be7c89eb1c5fdb1015fbae64a3433a17720d95d0df'),
        ('servernet_app/lang/fr/crypto-hosting.php', '6d9abd489babbb4b18f4635da2c88c984149e9a33d34e67c49693791316d1df7'),
        ('servernet_app/lang/fr/domain-discovery.php', '74f464b8b04bdb321e180b17b841b2ee673f1a6a33ed126fb968cbb82c89a96e'),
        ('servernet_app/lang/fr/gpu.php', 'f537885026d7fb0682d43dc27d2b9195fc0ab4d497c66319de472e04905e53c9'),
        ('servernet_app/lang/fr/home_discovery.php', '9df07924eca3f04f5c5cd1fa1ce108b6af5069b506735347ca8d49e6317fd960'),
        ('servernet_app/lang/fr/home_slides.php', '56decc9f1e78ecf59bf6182e3407743efe77d5d77e78b9fc4fc17743d68ff5e8'),
        ('servernet_app/lang/fr/server-menu.php', 'cff4704453ccf7775da2af46dabcb2d71314a30eaaa10cd8bb46746e369d79d1'),
        ('servernet_app/lang/fr/studio_carousel.php', '527f017f5dcc6c0058e07a8522825e5a4151d7d861e5607ce977c8beeca6173c'),
        ('servernet_app/lang/fr/studio_landing.php', 'ab67dd5a0441535afb4bce1b4e594e60233d11ffb91513c7dca3d3611d165fb1'),
        ('servernet_app/lang/fr/transactional-email.php', 'df4e36992e07b2ae02a1a0389ee7e3d75f0db8c82a58147099024c8169f31ef6'),
        ('servernet_app/lang/fr/ui.php', '836815b1f135ed81745a3a084343e3fc1dd740007b08a40ec9b7178d15f13231'),
        ('servernet_app/lang/ar/activity.php', 'f37bdc04fcdbf1b5a81ec43f89b980ac4679da6e8e26b072277b8c09d8f46843'),
        ('servernet_app/lang/ar/atlas.php', 'f06f664096c97cd35ebc6b1147ba0474dde2c22e084e28bc02e9a9b464b90f09'),
        ('servernet_app/lang/ar/chat.php', 'b11170ba91764388d6d07136f119ad69159965929508d949f445ad751668d257'),
        ('servernet_app/lang/ar/crypto-hosting.php', '411de67d1e15db64ee4bd1ab2097101a2ae889639f315edb42e51c04d7c24d37'),
        ('servernet_app/lang/ar/domain-discovery.php', 'f86d9ce14d5aeea60254594ee2802cde00600b39a597355a0dc6f1228f37d430'),
        ('servernet_app/lang/ar/gpu.php', '281160ef6ddb0a501b696f04ad175e05d0619957d19959883af96bec0b144b6b'),
        ('servernet_app/lang/ar/home_discovery.php', '2246afa6e020a64b54da390636bcb13932c9e60ff7ca6357e68a284557d9896f'),
        ('servernet_app/lang/ar/home_slides.php', '685d8b6dcba8d0155f439b68dd2f1a5397f0ca064d0099f60c470aa8e6f5e9cf'),
        ('servernet_app/lang/ar/server-menu.php', '878d86d0ebeb73ae4e5130190f0c9f84a14f6cb808400176050e81341e226761'),
        ('servernet_app/lang/ar/studio_carousel.php', '50335278461c111771e762c4341d0a4606d284af4a60b30897e99b538b73595a'),
        ('servernet_app/lang/ar/studio_landing.php', '792c02109e151cee9558e798a8ca2129415d2ed19da5e194f10cfc048d4ba24b'),
        ('servernet_app/lang/ar/transactional-email.php', 'ffc7de76b9150c15db8910806947d1848c11519db31c3e6ad0cc9541d77a9224'),
        ('servernet_app/lang/ar/ui.php', 'b7cafe9312ffb0679be05ca8635fa4a9640057ad26a6c75afd9a37059fa727e1'),
        ('servernet_app/lang/fa/atlas.php', 'c7a40b652d30d6f8796ccd550852782315defb078ac79a47fa084fc4caabd915'),
        ('servernet_app/lang/en/atlas.php', '63f85eaec33a7eebd1e49e8fb61306a09eec3a71c721d8348165a840d132ccaf'),
        ('servernet_app/lang/tr/atlas.php', 'db07f17f43bfc4d9b4f845f44fa4520b2ba20a6f92b91ee8f94a43a1b83b140b'),
        ('servernet_app/app/Models/CloudPlan.php', 'ea8c8300a32592bc6b9321cf80587527eab83b6720ab6e86875d86c6aa19b8eb'),
        ('servernet_app/config/international-market.php', 'fc8940f30f84ba37c5d7aa1402f9c875725f2238613058d4df54056871f5a0ff'),
    ),
})


def expected_rows(release):
    return [
        {'source': s, 'destination': d, 'operation': o, 'before': b, 'after': a}
        for s, d, o, b, a, _ in PINS[release]
    ]


def expected_profile(release):
    manifest_sha256, overlay_sha256 = METADATA[release]
    source = FOLLOWUP_SOURCE_COMMIT if release in FOLLOWUP_RELEASES else SOURCE_COMMIT
    manifest = FOLLOWUP_MANIFEST_COMMIT if release in FOLLOWUP_RELEASES else MANIFEST_COMMIT
    return {
        'release': release, 'repository': 'servernetir/server',
        'manifest_commit': manifest, 'git_source_commit': source,
        'manifest_sha256': manifest_sha256, 'overlay_sha256': overlay_sha256,
        'git_blobs': [
            {'source': s, 'destination': d, 'sha256': h}
            for s, d, _, _, _, h in PINS[release]
        ],
    }


def rollout(release):
    return ROLLOUTS[release]
