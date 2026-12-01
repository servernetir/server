"""Fixed, independently reviewed GPU follow-up scopes; no generic write or activation."""

GPU_FAQ_MORE_RELEASE = 'gpu-storage-faq-more-locales-20261202'
GPU_IDLE_RETENTION_RELEASE = 'gpu-idle-retention-source-20261202'
GPU_DISCLOSURE_FINAL_RELEASE = 'gpu-disclosure-final-source-20261202'
GPU_FOLLOWUP_RELEASES = (GPU_FAQ_MORE_RELEASE, GPU_IDLE_RETENTION_RELEASE, GPU_DISCLOSURE_FINAL_RELEASE)
GPU_FAQ_MORE_ROLLOUT = 'gpu_storage_four_more_dictionaries_without_locale_activation/v1'
GPU_IDLE_RETENTION_ROLLOUT = 'gpu_idle_sources_with_both_flags_disabled_preview_before_enforcement/v1'
GPU_DISCLOSURE_FINAL_ROLLOUT = 'gpu_final_wording_and_public_pilot_only_no_flag_changes/v1'
MANIFEST_COMMIT = '4dc0dba776d10f0271c1ed5b91e63e5ff0834362'
FINAL_MANIFEST_COMMIT = '6a8f179a82cc562484ca3799666bbffb9c1be18d'
PINS = {
    GPU_FAQ_MORE_RELEASE: (
        ('website/lang/az/gpu.php', 'servernet_app/lang/az/gpu.php', 'replace',
         '8e82a7b5b8cb25191c64bd314c0dcda23b650ae49172966b01d816a7e6c4c05a',
         'fe1fc716ff69fd9a568d602b980ef1d754fab19132c7064ea0e58039ff4eef60',
         'fe1fc716ff69fd9a568d602b980ef1d754fab19132c7064ea0e58039ff4eef60'),
        ('website/lang/ru/gpu.php', 'servernet_app/lang/ru/gpu.php', 'replace',
         '8108129492f9620c0d44bbff2961332eb0f9a1e37ac921bb1d653839582bbd3c',
         'a11bab3cbdd1f9f1f36e0a83131b2b95f0d59cb496ae1c159af8b276254a867e',
         'a11bab3cbdd1f9f1f36e0a83131b2b95f0d59cb496ae1c159af8b276254a867e'),
        ('website/lang/ar/gpu.php', 'servernet_app/lang/ar/gpu.php', 'replace',
         '64109ff3149a33fe66ae2198a2f3881f9b3f4519531843087b82a0b2aae1c98a',
         '281160ef6ddb0a501b696f04ad175e05d0619957d19959883af96bec0b144b6b',
         '281160ef6ddb0a501b696f04ad175e05d0619957d19959883af96bec0b144b6b'),
        ('website/lang/fr/gpu.php', 'servernet_app/lang/fr/gpu.php', 'replace',
         '8d85f0a52f4e1e29a0a585196092f80010cfb8400c0ddff980b26424b7e5d57f',
         'f537885026d7fb0682d43dc27d2b9195fc0ab4d497c66319de472e04905e53c9',
         'f537885026d7fb0682d43dc27d2b9195fc0ab4d497c66319de472e04905e53c9'),
    ),
    GPU_IDLE_RETENTION_RELEASE: (
        ('website/config/gpu_idle.php', 'servernet_app/config/gpu_idle.php', 'add',
         None,
         '626b380223a88373eba37a99f9cea62fee24747a278f6075e99d0192ef027bbd',
         '626b380223a88373eba37a99f9cea62fee24747a278f6075e99d0192ef027bbd'),
        ('website/app/Services/Cloud/SaladIdleProof.php', 'servernet_app/app/Services/Cloud/SaladIdleProof.php', 'add',
         None,
         'd07e226d2af1722557cdd5e78e2d37d03791767331603ebe446837db8466934c',
         'd07e226d2af1722557cdd5e78e2d37d03791767331603ebe446837db8466934c'),
        ('website/app/Services/Cloud/GpuIdleRetention.php', 'servernet_app/app/Services/Cloud/GpuIdleRetention.php', 'add',
         None,
         'ea5e43dea832d5318a92ddc6a5489c1f17a6dc51b12ee5a0acb535b4961e4eec',
         'ea5e43dea832d5318a92ddc6a5489c1f17a6dc51b12ee5a0acb535b4961e4eec'),
        ('website/lang/fa/gpu-idle.php', 'servernet_app/lang/fa/gpu-idle.php', 'add',
         None,
         '600b0ae9610cc348d1f72a0c3014ccadd7dc77ca7d67417e2421ddf0fb52389d',
         '600b0ae9610cc348d1f72a0c3014ccadd7dc77ca7d67417e2421ddf0fb52389d'),
        ('website/lang/en/gpu-idle.php', 'servernet_app/lang/en/gpu-idle.php', 'add',
         None,
         '1f69706311ba0e318bdf74828538a65d18ea28b46d774b645e4dc88cdec15689',
         '1f69706311ba0e318bdf74828538a65d18ea28b46d774b645e4dc88cdec15689'),
        ('website/lang/tr/gpu-idle.php', 'servernet_app/lang/tr/gpu-idle.php', 'add',
         None,
         'd3172555830942d39a8c4bca38cdc63a7da90e6ed72941c14025984d43c8615f',
         'd3172555830942d39a8c4bca38cdc63a7da90e6ed72941c14025984d43c8615f'),
        ('website/lang/az/gpu-idle.php', 'servernet_app/lang/az/gpu-idle.php', 'add',
         None,
         '24983a578690d7894e21fc209338db5a7420b5b4be86cfcba3338cde9523fe37',
         '24983a578690d7894e21fc209338db5a7420b5b4be86cfcba3338cde9523fe37'),
        ('website/lang/ru/gpu-idle.php', 'servernet_app/lang/ru/gpu-idle.php', 'add',
         None,
         '35381ddd11c59b7d256015de4aa74d5887c852a0b2cd94b7826f4d7a7a054b46',
         '35381ddd11c59b7d256015de4aa74d5887c852a0b2cd94b7826f4d7a7a054b46'),
        ('website/lang/ar/gpu-idle.php', 'servernet_app/lang/ar/gpu-idle.php', 'add',
         None,
         'a842d355a42cdb92cc8c63be2846f1b1937c4de7cb91726561bf8fa83776e3ed',
         'a842d355a42cdb92cc8c63be2846f1b1937c4de7cb91726561bf8fa83776e3ed'),
        ('website/lang/fr/gpu-idle.php', 'servernet_app/lang/fr/gpu-idle.php', 'add',
         None,
         '3a603568098b2af0fa1cf70bcfae40ddbcb5d5e1fbd030625155c270f2a801d6',
         '3a603568098b2af0fa1cf70bcfae40ddbcb5d5e1fbd030625155c270f2a801d6'),
        ('website/app/Services/Cloud/SaladOperations.php', 'servernet_app/app/Services/Cloud/SaladOperations.php', 'replace',
         '90518200fd7b7ad1cf3cd532a22b62314790b11a4d69b3715f7b0a0d380fa15c',
         'bfaf5b78d9cbb67019d35ad0e780e777b4a67877f7740d445b9f51f8687397a0',
         'bfaf5b78d9cbb67019d35ad0e780e777b4a67877f7740d445b9f51f8687397a0'),
        ('website/app/Services/Cloud/HourlyHold.php', 'servernet_app/app/Services/Cloud/HourlyHold.php', 'replace',
         '143baf14526a85ab0ecdbb8dc703b9948a260aed02c97245681415033bb8fff2',
         '09ab72c145410b389a97bb44d8247b355dc852ccf71d3133fc80a1e2041132d0',
         '09ab72c145410b389a97bb44d8247b355dc852ccf71d3133fc80a1e2041132d0'),
        ('website/app/Services/Cloud/InterruptibleBillingClock.php', 'servernet_app/app/Services/Cloud/InterruptibleBillingClock.php', 'replace',
         '597da4c43d41d1cea17418c5014f7d4e26753a5f02df9c6721f1882d36f57583',
         '216cd06fc59006820c3b0ea0887210ad81baad0fa9a58eb74a84b7bae1756db1',
         '216cd06fc59006820c3b0ea0887210ad81baad0fa9a58eb74a84b7bae1756db1'),
        ('website/app/Services/Cloud/CloudProvisioner.php', 'servernet_app/app/Services/Cloud/CloudProvisioner.php', 'overlay',
         '35179f6c9082b56d35c622b2816897c388e47bbec8bec7b3fa03d783444d94e9',
         'af815b38d63249c8db914f5dc7194107df5b441022e8f773952bcbe438047cd4',
         '416cd760afecfbf6c618687906bcd996a60f94dde2f9995dbc644e1c0223bb10'),
        ('website/app/Console/Commands/CloudMeterHourly.php', 'servernet_app/app/Console/Commands/CloudMeterHourly.php', 'overlay',
         '9f81ebde0d18b312188ae60c0dd0493081a05e7b677d94a5bddc554b9fa3ac5e',
         'd9d5e8d08999a2545f76f926ba35ac67cc013729f6e1d1bb587ef294c4669906',
         'ede7199545b6190b5f51fb6afff5efb4d84f3edcabe990235cc4f9a3afcdd327'),
        ('website/app/Http/Controllers/Account/CloudServerController.php', 'servernet_app/app/Http/Controllers/Account/CloudServerController.php', 'overlay',
         '3cdce1901b677da62b21ead8b2e635caa1fa41166850e7bda3646501b731eb14',
         '91617828053f82ec4b223629ee9e8b49e13f74f0102056eaf22e854c10375053',
         '33cef532841e0ffee6aa2081b2238aa4f1dedfdb130165874977ac40d72a31e0'),
        ('website/resources/views/account/cloud-server.blade.php', 'servernet_app/resources/views/account/cloud-server.blade.php', 'overlay',
         'a4d9d2c8823885c02c4ebf2b978d35a3c2a4d86f909abc7a201c2add45ef3ed7',
         '2a7629a3b1b35da160e2d8d50557fb2e44bab8cdfda024de2c01c5771a1f6abb',
         'e653eae791de1415a0d4478b4194e87b664929cf4f2e7aed5b48d248cb35b156'),
        ('website/resources/views/account/cloud-store.blade.php', 'servernet_app/resources/views/account/cloud-store.blade.php', 'overlay',
         '5d75032d9623ba7b496a8e16072b86eb83cf5c099af4d2da95bf1a68dca7b6ff',
         '708ef0044ee383bfb58fbe1d4e09da64795d85a17d106a39ecb1d99a937d8974',
         'e2ce66ee5ebf18a3c848ebbb0a094c4b221577100d5de7dd2b0c50f126c7c1af'),
        ('website/resources/views/pages/gpu.blade.php', 'servernet_app/resources/views/pages/gpu.blade.php', 'overlay',
         '51f861daee7cba3440ed64b771345df0adb5a87fd93cc16378656d07e0dedb5d',
         '8febc097d129edd23a675c3f3014259c67a6ef874ab2afcad33d8579d825434c',
         '37ad5c3d2f50da29113b607dbd4ab4e2e0f962f3e35a7b53daf8acbb05455068'),
    ),
    GPU_DISCLOSURE_FINAL_RELEASE: (
        ('website/lang/fa/gpu-idle.php', 'servernet_app/lang/fa/gpu-idle.php', 'replace',
         '600b0ae9610cc348d1f72a0c3014ccadd7dc77ca7d67417e2421ddf0fb52389d',
         '6ea7b9f5df7fa4d96acd10e77d7e1aaa1f0eae1cff86aa4a58b3eef2ccd125ed',
         '6ea7b9f5df7fa4d96acd10e77d7e1aaa1f0eae1cff86aa4a58b3eef2ccd125ed'),
        ('website/lang/en/gpu-idle.php', 'servernet_app/lang/en/gpu-idle.php', 'replace',
         '1f69706311ba0e318bdf74828538a65d18ea28b46d774b645e4dc88cdec15689',
         '9d85245b6f46516e142c9ca5b223d92c6f56132e80d6846eee6150720386733f',
         '9d85245b6f46516e142c9ca5b223d92c6f56132e80d6846eee6150720386733f'),
        ('website/lang/tr/gpu-idle.php', 'servernet_app/lang/tr/gpu-idle.php', 'replace',
         'd3172555830942d39a8c4bca38cdc63a7da90e6ed72941c14025984d43c8615f',
         '571f30b614e6b7a9714896907d4e4b02a636bd35b414f0185d2edbd47e74b15e',
         '571f30b614e6b7a9714896907d4e4b02a636bd35b414f0185d2edbd47e74b15e'),
        ('website/lang/az/gpu-idle.php', 'servernet_app/lang/az/gpu-idle.php', 'replace',
         '24983a578690d7894e21fc209338db5a7420b5b4be86cfcba3338cde9523fe37',
         '9f170733d0030c8dfc260882ffada7e8a1173b17bdbb9a649142169b28b48f96',
         '9f170733d0030c8dfc260882ffada7e8a1173b17bdbb9a649142169b28b48f96'),
        ('website/lang/ru/gpu-idle.php', 'servernet_app/lang/ru/gpu-idle.php', 'replace',
         '35381ddd11c59b7d256015de4aa74d5887c852a0b2cd94b7826f4d7a7a054b46',
         '35a497da4956e2323d2f04da955fe3e3ef88d6225eed1788bdc7df0f9a9c5df6',
         '35a497da4956e2323d2f04da955fe3e3ef88d6225eed1788bdc7df0f9a9c5df6'),
        ('website/lang/ar/gpu-idle.php', 'servernet_app/lang/ar/gpu-idle.php', 'replace',
         'a842d355a42cdb92cc8c63be2846f1b1937c4de7cb91726561bf8fa83776e3ed',
         '7d11a71a5ba6ed585cd1381f431dd4accf36d1aa68b25fd88eac1c9af69d5b84',
         '7d11a71a5ba6ed585cd1381f431dd4accf36d1aa68b25fd88eac1c9af69d5b84'),
        ('website/lang/fr/gpu-idle.php', 'servernet_app/lang/fr/gpu-idle.php', 'replace',
         '3a603568098b2af0fa1cf70bcfae40ddbcb5d5e1fbd030625155c270f2a801d6',
         'caf0f2ff120bcef8eb229f573ab1432323bdc7e296421fc197ba81956fdbab70',
         'caf0f2ff120bcef8eb229f573ab1432323bdc7e296421fc197ba81956fdbab70'),
        ('website/resources/views/pages/international-market.blade.php', 'servernet_app/resources/views/pages/international-market.blade.php', 'overlay',
         '5139148bac71c6b596c0c62fc3f19db24bcec344f3c32131e5756b80ee9dee77',
         '4e34f20491eed6bda9b3f89be5a798709d4f27057945007c482c7bbc4c7a4f8a',
         'e439d21ae3f7fb170d63ff2f7867d1b264f2258e2bcb5074e8b37034e5a74a4a'),
    ),
}
METADATA = {
    GPU_FAQ_MORE_RELEASE: ('8d09982d5d4f18f41f2a97aba7e14821cf6672bf',
        '772a7b92551f98cc603e09c4160d4bb285d2292addf2f764fd07f99767c98600',
        'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'),
    GPU_IDLE_RETENTION_RELEASE: ('29e2b59ba3ee3a3101d5abe448a55e07260d7271',
        'cb8148921377ef404267f3012c9bde7eab0220ec9f73434f3eec49160c38bac0',
        '5a4452c0b812c1f284800e9833e5b28e4f81bbcc4b27d52fd6fdef725474b3a6'),
    GPU_DISCLOSURE_FINAL_RELEASE: ('99aa257370ce5d89dac4e85d1538c0bdee44d3ed',
        'b590742b0ebb013703959155320673872513fa5f9907958b881650116d07bd9a',
        '261ba60a5101333cbc19d2e6369420c9337c14b6df6100b2b776e634bb73ae6e'),
}
OVERLAY_COUNTS = {
    'website/app/Console/Commands/CloudMeterHourly.php': 6,
    'website/app/Http/Controllers/Account/CloudServerController.php': 4,
    'website/app/Services/Cloud/CloudProvisioner.php': 2,
    'website/resources/views/account/cloud-server.blade.php': 8,
    'website/resources/views/account/cloud-store.blade.php': 1,
    'website/resources/views/pages/gpu.blade.php': 1,
}
FINAL_OVERLAY_COUNTS = {'website/resources/views/pages/international-market.blade.php': 2}


def expected_rows(release):
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for source, destination, operation, before, after, _ in PINS[release]
    ]


def expected_profile(release):
    source_commit, manifest_sha, overlay_sha = METADATA[release]
    return {
        'release': release, 'repository': 'servernetir/server',
        'manifest_commit': FINAL_MANIFEST_COMMIT if release == GPU_DISCLOSURE_FINAL_RELEASE else MANIFEST_COMMIT,
        'git_source_commit': source_commit,
        'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob}
            for source, destination, _, _, _, blob in PINS[release]
        ],
    }


def rollout(release):
    return {GPU_FAQ_MORE_RELEASE: GPU_FAQ_MORE_ROLLOUT,
            GPU_IDLE_RETENTION_RELEASE: GPU_IDLE_RETENTION_ROLLOUT,
            GPU_DISCLOSURE_FINAL_RELEASE: GPU_DISCLOSURE_FINAL_ROLLOUT}[release]
