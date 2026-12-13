"""Immutable web release scope for the configured domain registrant fix."""

RELEASE = 'domain-registrant-20261211'
MANIFEST_COMMIT = '36ced59b47a133cf3429795109d79f84e8675776'
SOURCE_COMMIT = '4a4b9d319493e2dd7fba72524ccc475724f34850'
MANIFEST_SHA256 = '161b9745b0ac3b7b0144932e15a1446f862843a5096f1cf6ed04af46bbeb985f'
OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

# Exact production Composer manifest and package inventory used in the checkout rehearsal.
DEPENDENCIES = (
    ('servernet_app/composer.lock',
     'c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b'),
    ('servernet_app/vendor/composer/installed.json',
     '96780714440d9da30ca83d4c4f36ff95130a4bbd3931ff20cc5712f6b5f2ca95'),
)

WALLET_FLOOR_RELEASE = 'domain-wallet-floor-20261211'
RELEASES = (RELEASE, WALLET_FLOOR_RELEASE)
_WALLET_FLOOR_ROWS = [{'source': 'website/app/Services/Domain/LiveDomainPricing.php',
  'destination': 'servernet_app/app/Services/Domain/LiveDomainPricing.php',
  'operation': 'overlay',
  'before': 'a54a326dec1ecc01b92c81f5ab3b3355ad5d32b12d0052869c47dca1e81550a6',
  'after': '9db6c75196e320fa23f7484dddb916b4a6332b223b489589597f1e44f5196d8a'}]
_WALLET_FLOOR_PROFILE = {'release': 'domain-wallet-floor-20261211',
 'repository': 'servernetir/server',
 'manifest_commit': '29a7464f604bae709b8fa6e21d16c88472459551',
 'git_source_commit': '7e343a08a187923b45b79b40057534253fd44a18',
 'manifest_sha256': '65336f12b1a6d5b19c0a5db95ed94b81b13c15b0d5d9be0ff4180307ef7dea20',
 'overlay_sha256': 'e2cc81198a3f917b0017a12e6bbbaa58d688336541038c3ae5661f76f336bb04',
 'git_blobs': [{'source': 'website/app/Services/Domain/LiveDomainPricing.php',
                'destination': 'servernet_app/app/Services/Domain/LiveDomainPricing.php',
                'sha256': 'b0201175b95b1e67740987ac0c9930e83b04aec284fd4bcf53c01d75b63ffcf2'}]}


PINS = (('website/app/Http/Controllers/Account/DomainController.php',
  'servernet_app/app/Http/Controllers/Account/DomainController.php',
  '008f0efd78a1fa0a66fb5d3f838e295f8c889ab2a76f3132aa3fdfd44c322771',
  '00121910128da1ed0e69003d1f724cc9ef415a190a7941ef066bb312f4913d7d'),
 ('website/app/Services/Domain/DomainRegistrar.php',
  'servernet_app/app/Services/Domain/DomainRegistrar.php',
  '5dd5478d66c503ef4d9140963e7eca018aef4ff5bbf1caf6aab70e07e41773d6',
  '1395502eed15787b958bcd37ffece17868beff06ae2e31369f0734c00591c1d6'),
 ('website/app/Services/Domain/DomainRegistrationReadiness.php',
  'servernet_app/app/Services/Domain/DomainRegistrationReadiness.php',
  '6cd3ebe85b986b9813409e279c2d482aca17996837622752c9a22d514f531800',
  '28909f27951cdc2810931ee9e9600c57be758c2763076c97d994b3ae445deeb6'),
 ('website/app/Services/Domain/DomainSupplierContactProvisioner.php',
  'servernet_app/app/Services/Domain/DomainSupplierContactProvisioner.php',
  '9e20b17c6df68d1b3ec51346c6ab63e1681ab7d9b649d9def4a0cf75f17835ee',
  '76995d4193df47ce4e5d49f69edd8241d3dae0650766b0ca67b334100d672d4d'),
 ('website/app/Services/Domain/DomainSupplierLifecycle.php',
  'servernet_app/app/Services/Domain/DomainSupplierLifecycle.php',
  'a50b95d9d86f0f49cdc996b09b099a3431225fb25b3d8391eb561da4d2a17beb',
  'c7fbc5e56cb93b411ba52ca862420ff362a953e75ec03235d1add127f77d5c52'),
 ('website/app/Services/Domain/HostingDomainPurchase.php',
  'servernet_app/app/Services/Domain/HostingDomainPurchase.php',
  '2cf1f269dd3350bfc37d354973ae2f57b0b4d5fb0f920370c2d1a34dad48b3a7',
  'ac14fc545ab07d16dc66969260b1643b7b5496743606021b9ea323ec05af6445'),
 ('website/app/Services/Domain/Reseller/ResellerOrderService.php',
  'servernet_app/app/Services/Domain/Reseller/ResellerOrderService.php',
  'e0418a08ce129a48e5b12b54f327960d4ebc11c9e7fb023aca02502b57979c1d',
  '1d8fcdadf03369f684e08e8d53d304af78655b90543565c434c9d2689d998deb'),
 ('website/lang/ar/hosting-domains.php',
  'servernet_app/lang/ar/hosting-domains.php',
  '6466039ab383f52079f986e8c6a19b8938260cff520cadc9abc0045614e41975',
  '9a0f153ada66522864a53a1722cb232487e3c9da88fed93f5b32ed58159c80b6'),
 ('website/lang/az/hosting-domains.php',
  'servernet_app/lang/az/hosting-domains.php',
  '193de6e10f420925d1ec7d9aa2281b00f87a488eaebc041ee79b31dbdd6b75f8',
  'de687bbcc1b207a52fb305f770b3c9ca3fcd9dd51401e524bbfdea3fb7628a6e'),
 ('website/lang/en/hosting-domains.php',
  'servernet_app/lang/en/hosting-domains.php',
  '0500e48f36ec91380cf85771c668b01f3695ca10e25968b9cd0b767175873159',
  '0c8acc7ce24ee1fc225f1389ec6e8ce583c5133de19498dcb3121bd883f43681'),
 ('website/lang/fa/hosting-domains.php',
  'servernet_app/lang/fa/hosting-domains.php',
  '1d5f54eb2358c1c8bf688fa77d854f0c8f1bff7d0493d0d046aa706d3ab3844b',
  'ee89d0e0b8b2d3be99c60afaa0ca47b303ba61dd68f1d93963e9dadb8b5147f0'),
 ('website/lang/fr/hosting-domains.php',
  'servernet_app/lang/fr/hosting-domains.php',
  '36d05a0c6089d8cc9dc84a810ed9aea0e62d3feb068a89ea0780059fc8370e84',
  '77c357de81e2b1939546515996ddde318422a8042c99bdad65b15328a0bb6a26'),
 ('website/lang/ru/hosting-domains.php',
  'servernet_app/lang/ru/hosting-domains.php',
  '56246a565a34b5305bb09e2ae83d54bf92644e1622599f7340f62cb6587c9c30',
  '87d4131c2a65b7456a424e32f3d533696f9db0daa2d3fdb38ef290431fbe5e2a'),
 ('website/lang/tr/hosting-domains.php',
  'servernet_app/lang/tr/hosting-domains.php',
  '35f04be79e4564fe28dcb17a33740ce28cdb92098b401d240e109d45b65ffb4e',
  'd7681d86f741c32bede23b1360415621c55f069c6ed5149ee5db99680d89850a'),
 ('website/resources/views/account/checkout.blade.php',
  'servernet_app/resources/views/account/checkout.blade.php',
  'ca4af84ee17d6d7bf4e03892e3e7427c58c99473c37999e948edec30b84d5c8f',
  '58c0d1d431181815aa8a6b5e70e64fbf72ed23fe4e9465b829708c262893f192'),
 ('website/resources/views/account/domain-checkout.blade.php',
  'servernet_app/resources/views/account/domain-checkout.blade.php',
  'c5d6fee31b250408375f3088298c8dcf7ec40a1e0721808dd69e7fa1aa3cd65b',
  'a8e800bd12c85e58168cccd90eaa77db1a995b2614cba79596159e2ab80c52a5'),
 ('website/resources/views/account/partials/hosting-domain-purchase.blade.php',
  'servernet_app/resources/views/account/partials/hosting-domain-purchase.blade.php',
  '725496e6dedc3289c797c8f680272d8fb836d1160136b10ec61d978487d5ffb6',
  'ce945f5a4e10b8cff24b538743f300825372d9612fd601a76e6e1d11a034f4ee'))


def expected_rows(release=RELEASE):
    if release == WALLET_FLOOR_RELEASE:
        return [row.copy() for row in _WALLET_FLOOR_ROWS]
    return [
        {'source': source, 'destination': target, 'operation': 'replace', 'before': before, 'after': after}
        for source, target, before, after in PINS
    ]


def expected_profile(release=RELEASE):
    if release == WALLET_FLOOR_RELEASE:
        return _WALLET_FLOOR_PROFILE | {'git_blobs': [pin.copy() for pin in _WALLET_FLOOR_PROFILE['git_blobs']]}
    return {
        'release': RELEASE,
        'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT,
        'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256,
        'overlay_sha256': OVERLAYS_SHA256,
        'git_blobs': [
            {'source': source, 'destination': target, 'sha256': after}
            for source, target, _, after in PINS
        ],
    }
