"""Private website sources only. Enabling sales and operating customer instances are outside this release."""

RELEASE = 'community-backend-20261209'
ROLLOUT = 'managed_community_iran_website_sales_disabled/v1'
# Loaded by the private CLI operator. Counting services protects rollback from stranding an existing customer.
CLOSED_CHECK = r"""
$root=$argv[1]; require $root.'/vendor/autoload.php'; $app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$enabled=config('community.sales_enabled', false) || filter_var(env('COMMUNITY_SALES_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
$exists=App\Models\Service::whereNotIn('status', App\Models\Service::DEAD_STATUSES)
    ->where(function ($q) { $q->where('cloud_image_key','community')->orWhere('provision_meta->application','community'); })->exists();
exit($enabled || $exists ? 1 : 0);
"""

SFTP_RELEASE = 'community-sftp-20261209'
ROUTE_FIX_RELEASE = 'community-route-fix-20261209'
RELEASES = (RELEASE, SFTP_RELEASE, ROUTE_FIX_RELEASE)
SFTP_PROFILE = {'release': 'community-sftp-20261209',
 'repository': 'servernetir/server',
 'manifest_commit': '78fdb600cc4c7fe3c9c2efd4af8f59c62a06a8ea',
 'git_source_commit': '05c178ef48231a600aeb4ea358c28307f23fa089',
 'manifest_sha256': '5bdcda4cf12430275f0f69f9f861aef9d3e8aaf5aaf7e5d0cf81819550391826',
 'overlay_sha256': 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356',
 'git_blobs': [{'source': 'website/app/Services/Cloud/ManagedCommunityDelivery.php',
                'destination': 'servernet_app/app/Services/Cloud/ManagedCommunityDelivery.php',
                'sha256': '015c79182e132c1ca56f9d82d0b3ff0c3b48ba798a81f017565ca64083769513'}]}
SFTP_ROW = {'source': 'website/app/Services/Cloud/ManagedCommunityDelivery.php',
 'destination': 'servernet_app/app/Services/Cloud/ManagedCommunityDelivery.php',
 'operation': 'replace',
 'before': 'a34bb01dd0a48afeac176f9bc7d9223feda0763d85f1ddd539fb809a2ce88593',
 'after': '015c79182e132c1ca56f9d82d0b3ff0c3b48ba798a81f017565ca64083769513'}
# The backend release copied the develop order route, whose birthday middleware
# was never installed in production (HTTP 500). Drop only that reference.
ROUTE_FIX_PROFILE = {'release': ROUTE_FIX_RELEASE,
 'repository': 'servernetir/server',
 'manifest_commit': '22d8d40a97fd0bf48be1fc6e844d2ac9a5c7a0cf',
 'git_source_commit': '5b76ca54ae6f99404abde6688a138ff38623ec39',
 'manifest_sha256': '6a0eea10c0ea81ea5e884374adc45b239ae779b4c99992f37436ae5cfdb9f976',
 'overlay_sha256': 'cca07c2ce1c4e11074d3823dcb8001cc908d70ebd42eb78eed9ad0d802d488af',
 'git_blobs': [{'source': 'website/routes/web.php',
                'destination': 'servernet_app/routes/web.php',
                'sha256': 'a521253b3e32312e558c1d6f296a5c4c6b7f596a3b0d6f72c040680353615898'}]}
ROUTE_FIX_ROW = {'source': 'website/routes/web.php',
 'destination': 'servernet_app/routes/web.php',
 'operation': 'overlay',
 'before': '97404108028d6283e09366ee14b354b85f5638816d398d503535f54c0309ee8c',
 'after': '0182b4c049b0e967355f7a8443c182fb75d98e11a4b75dcfc8e1c9a4fe496d60'}
PINS = (('website/config/community.php',
  'servernet_app/config/community.php',
  'add',
  None,
  '40d6e22c7819cc8d50dcce9d98d977356728dadd11da1f8a92e1d519fc3c3182',
  '40d6e22c7819cc8d50dcce9d98d977356728dadd11da1f8a92e1d519fc3c3182'),
 ('website/app/Services/Cloud/ManagedCommunityCatalog.php',
  'servernet_app/app/Services/Cloud/ManagedCommunityCatalog.php',
  'add',
  None,
  'b95f6b65c763e3725bb1a98f1e96cbc14f4ade965355cae48d76147606832e42',
  'b95f6b65c763e3725bb1a98f1e96cbc14f4ade965355cae48d76147606832e42'),
 ('website/app/Services/Cloud/ManagedCommunityDelivery.php',
  'servernet_app/app/Services/Cloud/ManagedCommunityDelivery.php',
  'add',
  None,
  'a34bb01dd0a48afeac176f9bc7d9223feda0763d85f1ddd539fb809a2ce88593',
  'a34bb01dd0a48afeac176f9bc7d9223feda0763d85f1ddd539fb809a2ce88593'),
 ('website/resources/views/account/community-access.blade.php',
  'servernet_app/resources/views/account/community-access.blade.php',
  'add',
  None,
  '4332e8f6eb07e97b4e5d72d594dacaf36fbf4226b19ac20342243a160a52ae41',
  '4332e8f6eb07e97b4e5d72d594dacaf36fbf4226b19ac20342243a160a52ae41'),
 ('website/resources/views/account/community-store.blade.php',
  'servernet_app/resources/views/account/community-store.blade.php',
  'add',
  None,
  'bc2387350e16b05e1eeb4e1e83025dbcbe9eead40fe36d914f6c69d49710cde4',
  'bc2387350e16b05e1eeb4e1e83025dbcbe9eead40fe36d914f6c69d49710cde4'),
 ('website/app/Http/Controllers/Account/CommunityStoreController.php',
  'servernet_app/app/Http/Controllers/Account/CommunityStoreController.php',
  'add',
  None,
  '48cbd4f694a8b84e2e0304ffb699de0864957a9b6efa34a05d452b1c65248481',
  '48cbd4f694a8b84e2e0304ffb699de0864957a9b6efa34a05d452b1c65248481'),
 ('website/app/Services/Cloud/ProxmoxClient.php',
  'servernet_app/app/Services/Cloud/ProxmoxClient.php',
  'replace',
  'e6326b03c3120ce97069d457c64412787afb0e46d7005dc2f416307c0933084e',
  '12495a6de6435ceed1579d042e6c8f79cb3238e34753cd8c9ba73fa460f54bff',
  '12495a6de6435ceed1579d042e6c8f79cb3238e34753cd8c9ba73fa460f54bff'),
 ('website/app/Services/Dns/CloudflareDns.php',
  'servernet_app/app/Services/Dns/CloudflareDns.php',
  'replace',
  '27eb359f713ab7de8eeb03e2ce9c6e8f16f1e0bf072a9e032e3633dfcad4674e',
  '65a1da832448a4e02fa58ebc7baa6db9816facbd7f66a2a66caab288ec41fcc5',
  '65a1da832448a4e02fa58ebc7baa6db9816facbd7f66a2a66caab288ec41fcc5'),
 ('website/app/Services/Cloud/PublicPortAllocator.php',
  'servernet_app/app/Services/Cloud/PublicPortAllocator.php',
  'replace',
  '88971519f48aef3ee938325cab9d704f577dc9f4ee62d14a8d21bafb05ac5608',
  'b85c698fc99ee4f9c6a4a932eda266de14b172547a024e4f8906d17ae1b50cbc',
  'b85c698fc99ee4f9c6a4a932eda266de14b172547a024e4f8906d17ae1b50cbc'),
 ('website/app/Models/CloudInstance.php',
  'servernet_app/app/Models/CloudInstance.php',
  'overlay',
  '726adce4ea4119a9b04ebe72988b2bf1708e78436b175e589c9676fccdd85262',
  '9b8e9474608649407ee669a4d06cfb9e409e7fb6c07f7a78375ed3864e9e9b6d',
  '8d1b71519d1dc9d716e8164b59b495b5875d85c3e3c42bdfc8091a6c2ac3b68e'),
 ('website/app/Services/Cloud/CloudProvisioner.php',
  'servernet_app/app/Services/Cloud/CloudProvisioner.php',
  'overlay',
  '810824ac2c087840cf382512c5d5b70ad190b5a836e2837aee1a3ff5f91950d5',
  '9f843c5190dcfbdfade972f895a6b745a3d4bfdd7acbf0c3de4d3bbfb15b1ce0',
  'cfc2132479a9678b3ec7254679bfef2b87c0bbacd058a0bce5ef2729a0bb93ba'),
 ('website/app/Services/Cloud/CloudOperations.php',
  'servernet_app/app/Services/Cloud/CloudOperations.php',
  'overlay',
  '4061fea2f5cbeb2702dbf66cb50e4d253e3472625b39b7d50d5617dbc04dfb69',
  '49846595a128c549264b94c24c57b8cfe98cfbc0fb602752743a918f0361e563',
  'a2746455063ef78d70155af99152dd3265af68f112ebb1ac3fc4a9a26112e440'),
 ('website/app/Services/Billing/ServiceRenewals.php',
  'servernet_app/app/Services/Billing/ServiceRenewals.php',
  'replace',
  '85098ac54693dfdde4deadeaa855f879015a6627b9f59e8d0c97a26c3ff2366d',
  'c60f7cde968e1aa9bd2c705c1082ff9c963fb83226663cd4f3372ae98a10dd6e',
  'c60f7cde968e1aa9bd2c705c1082ff9c963fb83226663cd4f3372ae98a10dd6e'),
 ('website/app/Services/Cloud/HourlyCycleConverter.php',
  'servernet_app/app/Services/Cloud/HourlyCycleConverter.php',
  'replace',
  'bf0e2dcedd7222545d533595372fc3cdb9d2154fd0aee86af87e9c50d555a621',
  '90a380b322960dd9cea44c31655fc54855e5185c4c86395f3dea248323a120b4',
  '90a380b322960dd9cea44c31655fc54855e5185c4c86395f3dea248323a120b4'),
 ('website/app/Http/Controllers/Account/CloudStoreController.php',
  'servernet_app/app/Http/Controllers/Account/CloudStoreController.php',
  'overlay',
  'da58a9b8e21c0fba4918c4bfc919c6533eb984a164416667f05e36c0013d486c',
  '5c8a4489ce840cc066788e947b9dec0bbcb1559a23a3247373de6cb4c62e492d',
  'e24307c188a811cefc528885b3a5aceb560dba94f8635fc6723a8c8d0229ab34'),
 ('website/app/Http/Controllers/Account/CloudServerController.php',
  'servernet_app/app/Http/Controllers/Account/CloudServerController.php',
  'overlay',
  '91617828053f82ec4b223629ee9e8b49e13f74f0102056eaf22e854c10375053',
  '4ab6ac4914a8c5432060f0a77d0b39a25146d1f55d63f32110ff0a4ea45dc76e',
  '1365d2427f1db417e115bc37520e07d90e6e5531f500240d0a8d3651e9c859ee'),
 ('website/resources/views/account/cloud-server.blade.php',
  'servernet_app/resources/views/account/cloud-server.blade.php',
  'overlay',
  '2a7629a3b1b35da160e2d8d50557fb2e44bab8cdfda024de2c01c5771a1f6abb',
  '5391b1ff61ad47b72c6da815def8afe77fcff51f46c462ced5e4a2633b631b3e',
  '9611ac6c7e693ced44501f9cf1cc1868a78cc32ed3f31a63d3a118df569021b5'),
 ('website/routes/web.php',
  'servernet_app/routes/web.php',
  'overlay',
  '7f61eafd2f1bde48da555782fcecd834b6d7decf3697ed00b6bb341367c8b469',
  '97404108028d6283e09366ee14b354b85f5638816d398d503535f54c0309ee8c',
  'a521253b3e32312e558c1d6f296a5c4c6b7f596a3b0d6f72c040680353615898'))


def expected_rows(release=RELEASE):
    if release == SFTP_RELEASE:
        return [SFTP_ROW]
    if release == ROUTE_FIX_RELEASE:
        return [ROUTE_FIX_ROW]
    return [dict(source=src, destination=dst, operation=op, before=before, after=after)
            for src, dst, op, before, after, _ in PINS]


def expected_profile(release=RELEASE):
    if release == SFTP_RELEASE:
        return SFTP_PROFILE
    if release == ROUTE_FIX_RELEASE:
        return ROUTE_FIX_PROFILE
    return dict(release=RELEASE, repository='servernetir/server',
                manifest_commit='3d6e62312fdc68eb44dffb0217c2cb82f5b23ceb',
                git_source_commit='791a0ca23b1ec9fd8f78ea9cb2ab37a6d8a649dc',
                manifest_sha256='ee90bd3a397f923f7135384010d6e41550ea57a68ed9195f278b93f57a032ba6',
                overlay_sha256='0330294e631d62ae328ab81321081bcea8f7aebc951c5e248548530d36371ab5',
                git_blobs=[dict(source=src, destination=dst, sha256=digest) for src, dst, _, _, _, digest in PINS])
