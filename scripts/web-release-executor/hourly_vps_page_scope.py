"""Fixed 29-file presentation release: the hourly VPS store page (/vps/hourly)."""

HOURLY_VPS_RELEASE = 'hourly-vps-store-20261208'
HOURLY_VPS_ROLLOUT = 'hourly_vps_store_page_presentation_only/v1'
MANIFEST_COMMIT = '87e2f76db0b9dbcaf4c5fd2cf1b60e840e2efe02'
SOURCE_COMMIT = 'f112eb2dead132586107bfd39de68d6c55c4f842'
MANIFEST_SHA256 = '9fb5797bb1668d6e94a3fc2caf086b634acde1e28b839923cab1b596a4bd31f8'
OVERLAY_SHA256 = '44164aa015403c07707d674cc3791382d6be98797ddd6c841924fea0c3d1aced'

# Source, destination, operation, live preimage, candidate, Git blob digest.
# Controller and page Blade come from reconciled copies (live + PR edits);
# CloudPlan and three ui dictionaries are string overlays on live preimages.
PINS = (
    ('website/public/assets/js/hourly-explorer.js',
     'public_html/assets/js/hourly-explorer.js', 'replace',
     'c5ca8835fda27f2ad4cc3fb519105d80ed34575befafbc0514e39ce21539ba10',
     'f0b19737d35e38cc8de729edb9cc3c3a661f145a81cb8b5f5a8ee2760c848b49',
     'f0b19737d35e38cc8de729edb9cc3c3a661f145a81cb8b5f5a8ee2760c848b49'),
    ('website/public/assets/js/vps-catalog.js',
     'public_html/assets/js/vps-catalog.js', 'replace',
     '58407452ed57080d3f49e5ff6ee3d74d46e08056642e9ce219a94ca1a7e01e06',
     '6458f70af24aade212b96f393dfd6f3614ec94c6efe1cab99734cf0c6012fb6a',
     '6458f70af24aade212b96f393dfd6f3614ec94c6efe1cab99734cf0c6012fb6a'),
    ('website/lang/ar/hourly.php',
     'servernet_app/lang/ar/hourly.php', 'replace',
     'f11f3648f20890d1fc6966e4c4bcb1f446592e40300c80aed71c4d7bca06f9f9',
     'b0313e2841e26e5bdc8620b2bb00158aee7ab2679069aa4a597978e5a15f34a4',
     'b0313e2841e26e5bdc8620b2bb00158aee7ab2679069aa4a597978e5a15f34a4'),
    ('website/lang/ar/ui.php',
     'servernet_app/lang/ar/ui.php', 'replace',
     'b7cafe9312ffb0679be05ca8635fa4a9640057ad26a6c75afd9a37059fa727e1',
     '25505cdeb1649e173ca897fd53a77dd2193e504135d67cc5f496fd3868068266',
     '25505cdeb1649e173ca897fd53a77dd2193e504135d67cc5f496fd3868068266'),
    ('website/lang/ar/vps-catalog.php',
     'servernet_app/lang/ar/vps-catalog.php', 'replace',
     '603b3fe0a19bc6282673c11801b6aaf85ac4082124bbee89fda8f779428ad5f2',
     'c8795175ee1f53cbb42db5447daca39906ba0cbfc50cf9f7f7a862901cfbbcf5',
     'c8795175ee1f53cbb42db5447daca39906ba0cbfc50cf9f7f7a862901cfbbcf5'),
    ('website/lang/az/hourly.php',
     'servernet_app/lang/az/hourly.php', 'replace',
     'a5c8b27cc5a86b2430407de60ced6be1532d425757ef35d47455b6a748329d14',
     'e502c9032337b7474c87b59ebce82741fe6323cd497a8612143f57bcadb5f9ee',
     'e502c9032337b7474c87b59ebce82741fe6323cd497a8612143f57bcadb5f9ee'),
    ('website/lang/az/ui.php',
     'servernet_app/lang/az/ui.php', 'replace',
     '2cff12c0788f5c77c6c72b535c16ccfe76cc75dba80a0f822164c35c6f781250',
     '14949e9ca80b2e3853a3f0f00d7ea9bb08ff720a51dafab3f4f0ade26060b0ae',
     '14949e9ca80b2e3853a3f0f00d7ea9bb08ff720a51dafab3f4f0ade26060b0ae'),
    ('website/lang/az/vps-catalog.php',
     'servernet_app/lang/az/vps-catalog.php', 'replace',
     '53c7e577d90e242b82cf6c9f28abcdc4c4673f1620bf33a539acc3f199f3f027',
     '54388bb5507107a18ea2d13ab068b2a2ec6f0180bf3b9491f2a49141c9696454',
     '54388bb5507107a18ea2d13ab068b2a2ec6f0180bf3b9491f2a49141c9696454'),
    ('website/lang/en/hourly.php',
     'servernet_app/lang/en/hourly.php', 'replace',
     '6a1fd780528c00acd67a250e163e47bc6af83ab3331561be977a913eb90ed0be',
     '6f180af1710ad593081e55a1810d66cce0e9731db048e7a11b46327297234b62',
     '6f180af1710ad593081e55a1810d66cce0e9731db048e7a11b46327297234b62'),
    ('website/lang/en/ui.php',
     'servernet_app/lang/en/ui.php', 'overlay',
     '089aba8e7aadc92c245f74b6bc418d7d5a5ee3fcaa82fa5c51c11ce9b983e9e4',
     '4ad9d73fe41f33cc2b59651860b1d972e47e54a8025a55fb9f23edb8a7a9ca1b',
     'e11b712495066ff933cc587976392ee1b08da9800df55ae047f12c824227cf49'),
    ('website/lang/en/vps-catalog.php',
     'servernet_app/lang/en/vps-catalog.php', 'replace',
     '05b7473882dcfea5a7954626f08cb5fd12a5a56f106c75dbe4a910740ea412d8',
     '839f7740299ece4a56cbf539325526d2f37ca7c3508e62315ce302563fb91abc',
     '839f7740299ece4a56cbf539325526d2f37ca7c3508e62315ce302563fb91abc'),
    ('website/lang/fa/hourly.php',
     'servernet_app/lang/fa/hourly.php', 'replace',
     'f877b684ccce3f2e94931c356df4dd911363a9b4a7cd0f400bc97960de9bc563',
     'c42e70e3fcd30627ee84c5f76014097c8cc8354378bb483d1fcfa60cd20528c7',
     'c42e70e3fcd30627ee84c5f76014097c8cc8354378bb483d1fcfa60cd20528c7'),
    ('website/lang/fa/ui.php',
     'servernet_app/lang/fa/ui.php', 'overlay',
     'bc62d148e9c584b9b1366c6b0a5e820005f9900ac56fbbcf710be15cb04f601d',
     'bee944c77fcbb9a69c0271846940e1cc6615bb799503f967e1829c9b1485cbfd',
     'a41cabd45878b7d9ee7c10514e678352f2d838bb4724a454d112e2ebee68f225'),
    ('website/lang/fa/vps-catalog.php',
     'servernet_app/lang/fa/vps-catalog.php', 'replace',
     'c79b5145e240b45d3d0711ede05f34f5f488369b2ebe6ebe9527b30526e91680',
     '288389656ddf28e08358ffbca328014d2c59723be34e226b7d416456db2a01d3',
     '288389656ddf28e08358ffbca328014d2c59723be34e226b7d416456db2a01d3'),
    ('website/lang/fr/hourly.php',
     'servernet_app/lang/fr/hourly.php', 'replace',
     '5507834d14cd2fc8f2a351d7ae4541f0d7bb125d41339f3d72c56ce2dd8f8606',
     '7c4f3f7cf070ad699bd33c2bfb26312724ec8730bd72d5263c5d9c95dcd3029f',
     '7c4f3f7cf070ad699bd33c2bfb26312724ec8730bd72d5263c5d9c95dcd3029f'),
    ('website/lang/fr/ui.php',
     'servernet_app/lang/fr/ui.php', 'replace',
     '836815b1f135ed81745a3a084343e3fc1dd740007b08a40ec9b7178d15f13231',
     '255a53441b280689f559fde80426f795d778e2e850a1346b00010c9f68e94383',
     '255a53441b280689f559fde80426f795d778e2e850a1346b00010c9f68e94383'),
    ('website/lang/fr/vps-catalog.php',
     'servernet_app/lang/fr/vps-catalog.php', 'replace',
     'fcd0c09349c4825a23a8492e9d6002e68b5e6ad90f24771e3412aa0e7d636493',
     'c2e9ea19243cc54e245581078cca8a9c5f1f2017ef228d0854115813207bc24e',
     'c2e9ea19243cc54e245581078cca8a9c5f1f2017ef228d0854115813207bc24e'),
    ('website/lang/ru/hourly.php',
     'servernet_app/lang/ru/hourly.php', 'replace',
     '77761e3cf65a73b9c559c1c98165a26e6959a65e3ed63162cd6971b9331c7616',
     '46528e877877a409def73349e0cc8c4385273cd02adf80e2ede4612dabcd3e07',
     '46528e877877a409def73349e0cc8c4385273cd02adf80e2ede4612dabcd3e07'),
    ('website/lang/ru/ui.php',
     'servernet_app/lang/ru/ui.php', 'replace',
     'a1b366f6b989cc3c7ffb355bba17c2c120574a426498da3e9472f7fc5c3ef6a9',
     '30e62f91191808ef6e1bd4bc46f32c96f6343bc3d6074edb386201c5b0a7d531',
     '30e62f91191808ef6e1bd4bc46f32c96f6343bc3d6074edb386201c5b0a7d531'),
    ('website/lang/ru/vps-catalog.php',
     'servernet_app/lang/ru/vps-catalog.php', 'replace',
     '62bad83fe9e3fa4ab7bdd5b63f869bae34bdadeebdb3182c21ed21a6e9b37667',
     '34c81132a39648d26df61da55599349e09ce6a194f73af8a2c635cf786a72a4c',
     '34c81132a39648d26df61da55599349e09ce6a194f73af8a2c635cf786a72a4c'),
    ('website/lang/tr/hourly.php',
     'servernet_app/lang/tr/hourly.php', 'replace',
     '7ed7fa9c9ed566c042c82808aae8d8c0b004a3d9551b8cb931d732d27c2041c4',
     '0292b4db1209cc9aa6a822abe4867e28dd772d160eabdb7ba5abdf58766fbccf',
     '0292b4db1209cc9aa6a822abe4867e28dd772d160eabdb7ba5abdf58766fbccf'),
    ('website/lang/tr/ui.php',
     'servernet_app/lang/tr/ui.php', 'overlay',
     'c79410fb62ee70cbfd2b1c1892f92ad95f19009a305987bd550fd5ec48fedb86',
     'db2aeaff591b892c9adedae52d039e2c136f19946ed5d0451b93f1507d44d59e',
     '90f5bdd07eed79c43608a0bb68400c2caf7998fbe9cff85ab1e18b027d436f8a'),
    ('website/lang/tr/vps-catalog.php',
     'servernet_app/lang/tr/vps-catalog.php', 'replace',
     '04f942c7b92ae3ead18ef608c1bf7b25968ad2e4fad4c4ac35b80f4c3e116e53',
     'c28709c4c85bc093f962f62f591bbff3d8d904081f50b40548c9495e9ea6665f',
     'c28709c4c85bc093f962f62f591bbff3d8d904081f50b40548c9495e9ea6665f'),
    ('scripts/releases/hourly-vps-store-20261208/reconciled/HourlyVpsController.php',
     'servernet_app/app/Http/Controllers/HourlyVpsController.php', 'replace',
     '136f4caa787df60dc935fd35dd84a52715d481b1543e4dec619c41aed110d1bb',
     '43f142510e23166539809d14474a735ca6d95753af92b63ea52370aee27953b9',
     '43f142510e23166539809d14474a735ca6d95753af92b63ea52370aee27953b9'),
    ('website/app/Models/CloudPlan.php',
     'servernet_app/app/Models/CloudPlan.php', 'overlay',
     'ea8c8300a32592bc6b9321cf80587527eab83b6720ab6e86875d86c6aa19b8eb',
     '707d61bde2f8908cfa4be3cca2e818d6e7b2d705d8030c38c5cff8b1d08debd4',
     'da1486a5b9f134259d4cd41a9019908b0992478abde447b1a0b8389de636bb6a'),
    ('website/app/Services/Cloud/PublicVpsCatalog.php',
     'servernet_app/app/Services/Cloud/PublicVpsCatalog.php', 'replace',
     '1e14e16cf26c0d0f827ee5923876a4aada85296eb03f0025c526a33cb0b5b27e',
     'cb798b06ce0f766b4f94ef652cdb9ae6d34dd109a28d1e72e992091254d56bac',
     'cb798b06ce0f766b4f94ef652cdb9ae6d34dd109a28d1e72e992091254d56bac'),
    ('website/resources/views/partials/hourly-calculator.blade.php',
     'servernet_app/resources/views/partials/hourly-calculator.blade.php', 'replace',
     'deebf83cc895a072084bb2c97a5c3361ac07401e6f85a32b5e550ddfccac59f1',
     '0f70d21706fecf394e99c81b8b752f19e262bdfd1dac9c45f10832d3177c05d5',
     '0f70d21706fecf394e99c81b8b752f19e262bdfd1dac9c45f10832d3177c05d5'),
    ('website/resources/views/partials/vps-plan-table.blade.php',
     'servernet_app/resources/views/partials/vps-plan-table.blade.php', 'replace',
     '603a0ec95b998533a86561a82f5be6be4cd5cae53dffde1d1b0aa52350f435fe',
     'ba4d1193f9be9046258903f9ee571910808370ff88336f5272044c2af926d3a0',
     'ba4d1193f9be9046258903f9ee571910808370ff88336f5272044c2af926d3a0'),
    ('scripts/releases/hourly-vps-store-20261208/reconciled/vps-hourly.blade.php',
     'servernet_app/resources/views/pages/vps-hourly.blade.php', 'replace',
     '69dbba81d49760203a3454206577e3d60b225c9f5e5f8b1e4c7acba433442dbf',
     '2ab6f74dca5698b310ac177334cc29ad0b603a2d5d3927ed10560678029f7ef7',
     '2ab6f74dca5698b310ac177334cc29ad0b603a2d5d3927ed10560678029f7ef7'),
)
OVERLAY_COUNTS = {'website/lang/en/ui.php': 2, 'website/lang/fa/ui.php': 11,
                  'website/lang/tr/ui.php': 2, 'website/app/Models/CloudPlan.php': 3}

# Live files the page relies on but does not change. Prepare and apply refuse drift.
DEPENDENCIES = (
    ('servernet_app/resources/views/partials/atlas-home-globe.blade.php',
     '7a3107667a9f09d591ddd53d870b9f529bf74ab09cbf80f6d4d080b1dd84815c'),
    ('servernet_app/resources/views/partials/atlas-product-horizon.blade.php',
     '6cc61fcfebc4d76db325067c453c0a99a9a42afb47927472d38fb8a4fa448e53'),
    ('servernet_app/resources/views/partials/atlas-product-stage.blade.php',
     '2df31d82c9cda77cd85f25fec2c86b874f794d09bfdc36624c58a4009f2ca5ed'),
    ('servernet_app/resources/views/partials/flag.blade.php',
     '2a996e13271c8568d37dcf6c45676769b7c294a6698f821d19028e8cc4bdd3a6'),
    ('servernet_app/resources/views/partials/growth-cta.blade.php',
     '84e79d4ef589f8d784ead90dbcf5d380448ec93b1212b021a992695c49ba2069'),
    ('servernet_app/resources/views/partials/growth-guides.blade.php',
     'aa720161b26e4267867196ae78678502c3977c8152cbbfc320cb05ec8d5e6dcf'),
    ('servernet_app/resources/views/partials/hourly-comparison.blade.php',
     '5021cf57468e9672b9447b1aaf252f4dcd792b47ca62090ccd49700e58c486ce'),
    ('servernet_app/resources/views/partials/hourly-guide.blade.php',
     '4198da8d12d9b574b8efad88be0a3303da8bc45a2a201ac0695e0403eea25dd3'),
    ('servernet_app/resources/views/partials/hourly-linux-guide.blade.php',
     'c413d68a13c48ec5707c0e28937b2d0e63f84edfad15e7499b3ecf1168cc6c1b'),
    ('servernet_app/resources/views/partials/product-guides.blade.php',
     'f457c4d12b27d14f8502969ab9bd148809ebe526d9b1b7b16e87546f96810469'),
    ('servernet_app/resources/views/partials/seo-hourly-estimate.blade.php',
     '381bf73fb412a49f83b287c987d11a3f5c7a4695bed923b59d2fab6fa1cb39e0'),
    ('public_html/assets/css/hourly-explorer.css',
     'd968a01ea1b40d1236d7df7a2103a4a9b655657ba7ddc9859b2d7f00e90fdea8'),
    ('public_html/assets/css/vps-catalog.css',
     '15be3d75ec3453db55b48924ead391a0f5535565b64970a9d03af2d1b748ded2'),
    ('public_html/assets/js/atlas-home-globe.js',
     '0b2a31e13f7588ef2eff9eb23f3dfe4949b25d5a45fffcdc28878a3754ce269d'),
    ('servernet_app/app/Services/Cloud/CloudCountry.php',
     'fd32afc10e7d5398f8e81ec1ff13a1ed8b1fc5b9cc38a01672bd3438e1823328'),
    ('servernet_app/app/Models/CloudLocation.php',
     'f5edbed5c4b1a4729b523e165691b0706d8df6cebc120c8df69ba9fb8aedfef4'),
    ('servernet_app/app/Services/Customer/IranSalesVisibility.php',
     'f81980f4b6d91757a07fa6dc17e88ded46720b15e501852b85ad300d9456043a'),
)


def expected_rows():
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in PINS]


def expected_profile():
    return {'release': HOURLY_VPS_RELEASE, 'repository': 'servernetir/server',
            'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
            'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256,
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in PINS]}


def valid_overlays(overlays):
    if not isinstance(overlays, dict) or set(overlays) != set(OVERLAY_COUNTS):
        return False
    befores = {p: old for p, _, op, old, _, _ in PINS if op == 'overlay'}
    afters = {p: new for p, _, op, _, new, _ in PINS if op == 'overlay'}
    for path, count in OVERLAY_COUNTS.items():
        entry = overlays[path]
        if not isinstance(entry, dict) or set(entry) != {'source_sha256', 'proposed_sha256', 'edits'}:
            return False
        if entry['source_sha256'] != befores[path] or entry['proposed_sha256'] != afters[path]:
            return False
        edits = entry['edits']
        if not isinstance(edits, list) or len(edits) != count:
            return False
        for edit in edits:
            if not (isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                    and type(edit['count']) is int and edit['count'] == 1
                    and isinstance(edit['old'], str) and edit['old']
                    and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']):
                return False
    return True


# ── Owner-requested follow-ups of the same presentation-only page ────────────
# Each follow-up is an exact, pinned replace of files an earlier hourly release
# installed. No overlays. It reuses the same read-only dependencies and rollout
# contract. A later follow-up changes only this module and adds one profile;
# the operator hooks route every release here.
FOLLOWUPS = {}


def _register(release, manifest_commit, source_commit, manifest_sha, overlay_sha, pins, overlay_counts=None):
    FOLLOWUPS[release] = {'manifest_commit': manifest_commit, 'source_commit': source_commit,
                          'manifest_sha256': manifest_sha, 'overlay_sha256': overlay_sha, 'pins': tuple(pins),
                          'overlay_counts': dict(overlay_counts or {})}


EMPTY_OVERLAYS_SHA256 = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'

_register(
    'hourly-vps-cards-20261208',
    manifest_commit='fe2aff790fdc7a4eb407400cb6c3ffa81c182884',
    source_commit='c15be328d9ab2e3515b19e42f5ff745864434d78',
    manifest_sha='5b81d7038622b4dea06c934b6cd9992626a1b444af68f744d071565caa0e45f4',
    overlay_sha=EMPTY_OVERLAYS_SHA256,
    pins=(
        # Slider carries its own hour value; compact card header with plan
        # name and a small compare pill. Page Blade stays the reconciled copy.
        ('scripts/releases/hourly-vps-cards-20261208/reconciled/vps-hourly.blade.php',
         'servernet_app/resources/views/pages/vps-hourly.blade.php', 'replace',
         '2ab6f74dca5698b310ac177334cc29ad0b603a2d5d3927ed10560678029f7ef7',
         '5b4f85574883ca210cc8bbf105d8eb9338c15f0734b26d51ad870f49bc249ab6',
         '5b4f85574883ca210cc8bbf105d8eb9338c15f0734b26d51ad870f49bc249ab6'),
        ('website/lang/ar/hourly.php',
         'servernet_app/lang/ar/hourly.php', 'replace',
         'b0313e2841e26e5bdc8620b2bb00158aee7ab2679069aa4a597978e5a15f34a4',
         '0597ec0798c626bbf985924262bb9a8dbae73c585d4b30c3e4b243e47c058ea5',
         '0597ec0798c626bbf985924262bb9a8dbae73c585d4b30c3e4b243e47c058ea5'),
        ('website/lang/az/hourly.php',
         'servernet_app/lang/az/hourly.php', 'replace',
         'e502c9032337b7474c87b59ebce82741fe6323cd497a8612143f57bcadb5f9ee',
         'ce65fede70b819e97788c602d2ab35c28acb04ef09cda8f8fd1dc1da0e68b016',
         'ce65fede70b819e97788c602d2ab35c28acb04ef09cda8f8fd1dc1da0e68b016'),
        ('website/lang/en/hourly.php',
         'servernet_app/lang/en/hourly.php', 'replace',
         '6f180af1710ad593081e55a1810d66cce0e9731db048e7a11b46327297234b62',
         'a62e8ce02360803fd3a2329ee074bc87a4c8ee234df2a71a6cf37b9f2c248722',
         'a62e8ce02360803fd3a2329ee074bc87a4c8ee234df2a71a6cf37b9f2c248722'),
        ('website/lang/fa/hourly.php',
         'servernet_app/lang/fa/hourly.php', 'replace',
         'c42e70e3fcd30627ee84c5f76014097c8cc8354378bb483d1fcfa60cd20528c7',
         '841d0550fe1932ff00aed17399401b37b37dd2d77b04b32b95aae34af281f883',
         '841d0550fe1932ff00aed17399401b37b37dd2d77b04b32b95aae34af281f883'),
        ('website/lang/fr/hourly.php',
         'servernet_app/lang/fr/hourly.php', 'replace',
         '7c4f3f7cf070ad699bd33c2bfb26312724ec8730bd72d5263c5d9c95dcd3029f',
         '4ee15b085680ed47612fb563cad099d57d3597ebecc0d60f5aec56e30c4e2657',
         '4ee15b085680ed47612fb563cad099d57d3597ebecc0d60f5aec56e30c4e2657'),
        ('website/lang/ru/hourly.php',
         'servernet_app/lang/ru/hourly.php', 'replace',
         '46528e877877a409def73349e0cc8c4385273cd02adf80e2ede4612dabcd3e07',
         '5e6f257c39343cbe0ed2dd2893071dfb796a672e8eb4e9526519e66652ddf895',
         '5e6f257c39343cbe0ed2dd2893071dfb796a672e8eb4e9526519e66652ddf895'),
        ('website/lang/tr/hourly.php',
         'servernet_app/lang/tr/hourly.php', 'replace',
         '0292b4db1209cc9aa6a822abe4867e28dd772d160eabdb7ba5abdf58766fbccf',
         '98b09a5ff522f0dd2ea941895395417773c5dc1ae579f679d8b9a7950d859c7b',
         '98b09a5ff522f0dd2ea941895395417773c5dc1ae579f679d8b9a7950d859c7b'),
        ('website/public/assets/js/hourly-explorer.js',
         'public_html/assets/js/hourly-explorer.js', 'replace',
         'f0b19737d35e38cc8de729edb9cc3c3a661f145a81cb8b5f5a8ee2760c848b49',
         'e543aa7e6393029c30978bc85d157be3871e3c6fdbfce0337a25f1fe3df86af7',
         'e543aa7e6393029c30978bc85d157be3871e3c6fdbfce0337a25f1fe3df86af7'),
        ('website/resources/views/partials/hourly-calculator.blade.php',
         'servernet_app/resources/views/partials/hourly-calculator.blade.php', 'replace',
         '0f70d21706fecf394e99c81b8b752f19e262bdfd1dac9c45f10832d3177c05d5',
         '835478ab33ded91cd525656698069a5e6e2364449630f00b8fecbe09c0fe26d6',
         '835478ab33ded91cd525656698069a5e6e2364449630f00b8fecbe09c0fe26d6'),
    ),
)

_register(
    'hourly-vps-all-locales-20261208',
    manifest_commit='61d00f4503573c20aa28eaea8cf8e3e43770d610',
    source_commit='a74c755310058d082be4f9d3dfa37844ebb3c893',
    manifest_sha='dea18d6b8f6f8af9685d75c2ec78d559b8f8851dc9233af4c05acfa8ebc80974',
    overlay_sha=EMPTY_OVERLAYS_SHA256,
    pins=(
        # The full hourly page in ru, az, fr and ar (shared full page of the
        # international market), their hreflang/sitemap entries and the page's
        # inline copy. Live-drift files come from reconciled copies.
        ('website/app/Http/Controllers/InternationalMarketController.php',
         'servernet_app/app/Http/Controllers/InternationalMarketController.php', 'replace',
         '9fa37ed32ae8abded8917c6597766bb615ebce18e139605ba5dde21d5eca71b9',
         'bbdfffc4db6a8772e0a2c3f19e5a9170bf43e7f6958ace61de45f4e990d966af',
         'bbdfffc4db6a8772e0a2c3f19e5a9170bf43e7f6958ace61de45f4e990d966af'),
        ('scripts/releases/hourly-vps-all-locales-20261208/reconciled/app/Providers/AppServiceProvider.php',
         'servernet_app/app/Providers/AppServiceProvider.php', 'replace',
         '6097b3cd4eae6b4dff20aba034db6980f05b49fce3616b72c65c86e2b5d1fb68',
         '2f5d3a1f3e82147a63702b8bf8d202e29a70981aa25d2fc346c00514f9cbc2f7',
         '2f5d3a1f3e82147a63702b8bf8d202e29a70981aa25d2fc346c00514f9cbc2f7'),
        ('scripts/releases/hourly-vps-all-locales-20261208/reconciled/app/Support/InternationalMarket.php',
         'servernet_app/app/Support/InternationalMarket.php', 'replace',
         'fd6ca5ae7c9888249547f78d2a963910bc6c26d79ab56db704f73a9123225af3',
         '890e0dce476865297a4a551e9a13fca929bee498c868111a9551784fb87f5bfc',
         '890e0dce476865297a4a551e9a13fca929bee498c868111a9551784fb87f5bfc'),
        ('scripts/releases/hourly-vps-all-locales-20261208/reconciled/config/international-market.php',
         'servernet_app/config/international-market.php', 'replace',
         '719f7f0dd194a18d1885081772935c20067bd47a91d5e44fe9daac19637494d0',
         '2adee62c6ce1e3fe45787e81e7c0e02999d33df36e37ac623289757082eebb9f',
         '2adee62c6ce1e3fe45787e81e7c0e02999d33df36e37ac623289757082eebb9f'),
        ('website/config/growth.php',
         'servernet_app/config/growth.php', 'replace',
         '46891dd41acdbe7589f77e3f6b4d34e526f7ea90e11e59595e88dd47364eadb1',
         '13c2bb5fcfc8c604e251d83e3f5e19e884a152a3200b59df353bfefc877d3f52',
         '13c2bb5fcfc8c604e251d83e3f5e19e884a152a3200b59df353bfefc877d3f52'),
        ('scripts/releases/hourly-vps-all-locales-20261208/reconciled/resources/views/layouts/site.blade.php',
         'servernet_app/resources/views/layouts/site.blade.php', 'replace',
         '072094d5619c6b0a779b5036152524b0283c1b334db04c5857d8210e16a3c015',
         'd6ad775d7c520cf0ef592fe1329117056971e8b1959dba5e2a6931baace63f21',
         'd6ad775d7c520cf0ef592fe1329117056971e8b1959dba5e2a6931baace63f21'),
        ('scripts/releases/hourly-vps-all-locales-20261208/reconciled/resources/views/pages/vps-hourly.blade.php',
         'servernet_app/resources/views/pages/vps-hourly.blade.php', 'replace',
         '5b4f85574883ca210cc8bbf105d8eb9338c15f0734b26d51ad870f49bc249ab6',
         'dab36507502ee575e2079b4a90ed5fc379a223bc3388917a035248842d378d1d',
         'dab36507502ee575e2079b4a90ed5fc379a223bc3388917a035248842d378d1d'),
        ('website/resources/views/partials/growth-guides.blade.php',
         'servernet_app/resources/views/partials/growth-guides.blade.php', 'replace',
         'f413b7c5e21cca53e6bffb3a478d75acb202807dc04ff1814528d63c0eb17d64',
         'aa720161b26e4267867196ae78678502c3977c8152cbbfc320cb05ec8d5e6dcf',
         'aa720161b26e4267867196ae78678502c3977c8152cbbfc320cb05ec8d5e6dcf'),
        ('website/resources/views/partials/hourly-linux-guide.blade.php',
         'servernet_app/resources/views/partials/hourly-linux-guide.blade.php', 'replace',
         '1c077bb254740672791af33c90148e238a05250a7c3044e60019889140a4ba88',
         'c413d68a13c48ec5707c0e28937b2d0e63f84edfad15e7499b3ecf1168cc6c1b',
         'c413d68a13c48ec5707c0e28937b2d0e63f84edfad15e7499b3ecf1168cc6c1b'),
        ('website/resources/views/partials/seo-hourly-estimate.blade.php',
         'servernet_app/resources/views/partials/seo-hourly-estimate.blade.php', 'replace',
         '8d76038ebee0bbb500433dec0190e99334d8a6a922852b8198b826ab46a3e4b5',
         '381bf73fb412a49f83b287c987d11a3f5c7a4695bed923b59d2fab6fa1cb39e0',
         '381bf73fb412a49f83b287c987d11a3f5c7a4695bed923b59d2fab6fa1cb39e0'),
    ),
)

_register(
    'hourly-vps-home-link-20261209',
    manifest_commit='b4bfe84724df656e4b13be640f6c471cfee76911',
    source_commit='cfd3279b1ae4ae4b491d8b2278654da95e5a0b1f',
    manifest_sha='7592ccc349f155882f9a605a4b1b7d751a0b9738391231eaaf8eb09ecfd69628',
    overlay_sha=EMPTY_OVERLAYS_SHA256,
    pins=(
        # Homepage first hero: the hourly VPS button opens this page
        # (/vps/hourly in the visitor's language) instead of the console
        # store. One-line change on the reconciled live homepage Blade.
        ('scripts/releases/hourly-vps-home-link-20261209/reconciled/home.blade.php',
         'servernet_app/resources/views/pages/home.blade.php', 'replace',
         '3fc9c964eb2e92801edd20bbc6d8f9f4b28f779470775a79969fb30533c8043d',
         '6adf4fe9564bdde4ac1a3f424e20d974cdbc4caa5678049f478e5d80323176f4',
         '6adf4fe9564bdde4ac1a3f424e20d974cdbc4caa5678049f478e5d80323176f4'),
    ),
)

_register(
    'hourly-vps-one-hour-20261209',
    manifest_commit='6a70f3f3efb9d04b8001ebbb9c39024d8cccfd1e',
    source_commit='2482b59743f8789ffef752531d9158aa12210c41',
    manifest_sha='40f15b6b99bd635ffbfe5bcc753187c00291ae0e415ee3112c9356642177667a',
    overlay_sha='73d9e70978baa25eb3866676769476c4c621b0efd23064f2045fe2a2f384d1cc',
    pins=(
        # Owner decision (9 Dec 2026, PR 872): an hourly VPS starts with one
        # hour of credit (GPU keeps 24), the top-up page is redesigned with a
        # 200,000 toman minimum and hands the customer back to the pending
        # order. Live files drift from develop, so code/dictionary changes are
        # exact string overlays on the live preimages; the top-up Blade is a
        # full replace (it already carries the live Arvan traffic funding
        # block) and the seven topup dictionaries are new files.
        ('website/app/Http/Controllers/Account/CloudStoreController.php',
         'servernet_app/app/Http/Controllers/Account/CloudStoreController.php', 'overlay',
         '5c8a4489ce840cc066788e947b9dec0bbcb1559a23a3247373de6cb4c62e492d',
         'f5370849c6338c92379ab42bc76d0fb24fa1128b2d3b3ed9e0e87b53e474d22a',
         'bc482142c5d8069fb42f0db0614ae7263077e512436002d9ad9b9baba497f6da'),
        ('website/app/Http/Controllers/Account/PaymentController.php',
         'servernet_app/app/Http/Controllers/Account/PaymentController.php', 'overlay',
         '6d6ffe7149b493e38a42eca09d7421dc55f189ad8dc06a2083e0ee82ab1d7467',
         'a30f055f0d2bd8b495b780ee21fbb8d3e6d20a9e2ab18bbd254d001220b2d4cc',
         '39dbc0cdd168fea7628b65c5e95867ff54df1804541fbdb50275ee81082fde70'),
        ('website/app/Http/Controllers/HourlyVpsController.php',
         'servernet_app/app/Http/Controllers/HourlyVpsController.php', 'overlay',
         '43f142510e23166539809d14474a735ca6d95753af92b63ea52370aee27953b9',
         '47a6f15548b7650a4f10b393093f761fc92c898226b1645cbb44dc28264f9541',
         '892c2a649ea06e1af58e6add43151c823be44d64dad88496ebf1dd5df35b189b'),
        ('website/app/Models/CloudPlan.php',
         'servernet_app/app/Models/CloudPlan.php', 'overlay',
         '707d61bde2f8908cfa4be3cca2e818d6e7b2d705d8030c38c5cff8b1d08debd4',
         'cd41ccd1a668ce9e4181121a5f196c72ec583dbed7075125b12bf2c0ec426633',
         'cddf9c3b042df58ab410f7c6e985576f7a8c83d5009158a4641b13cf6ecbb950'),
        ('website/app/Services/Cloud/HourlyStartCredit.php',
         'servernet_app/app/Services/Cloud/HourlyStartCredit.php', 'overlay',
         '795fc79aa7e9ac6de4cb94d9303274bbf3fc1ee97c87bfa7feda3c0340ba3880',
         '2d5f4480326fa2f73e92b36aa38706834e608f6ed1ab33e7949e636105aafb7c',
         'b0b8b0f1f14d062c7acf0a1607bc2040d4885427190e546cbcf3ae4508aa775c'),
        ('website/lang/ar/ui.php',
         'servernet_app/lang/ar/ui.php', 'overlay',
         '25505cdeb1649e173ca897fd53a77dd2193e504135d67cc5f496fd3868068266',
         '98ce59534c34ed6eb1ba4d84240577c25ecac4f9b1bff307a580a180279d03b5',
         '98ce59534c34ed6eb1ba4d84240577c25ecac4f9b1bff307a580a180279d03b5'),
        ('website/lang/az/ui.php',
         'servernet_app/lang/az/ui.php', 'overlay',
         '14949e9ca80b2e3853a3f0f00d7ea9bb08ff720a51dafab3f4f0ade26060b0ae',
         'bf4ce05c8becf6ee327f41c3f6037222be2d14e988c4e8387ed60b407b83ddcf',
         'bf4ce05c8becf6ee327f41c3f6037222be2d14e988c4e8387ed60b407b83ddcf'),
        ('website/lang/en/ui.php',
         'servernet_app/lang/en/ui.php', 'overlay',
         '4ad9d73fe41f33cc2b59651860b1d972e47e54a8025a55fb9f23edb8a7a9ca1b',
         'a66b6eb35ac6f80110ebe948ab394d4195e7a57afcfecec94fae6d37135d8429',
         '899b5834b164279fc64b500409c6d980c7fbe9f8f139737448d43ad6ba97760b'),
        ('website/lang/fa/ui.php',
         'servernet_app/lang/fa/ui.php', 'overlay',
         'bee944c77fcbb9a69c0271846940e1cc6615bb799503f967e1829c9b1485cbfd',
         '09563bae6aa4645c758ec7319dcf094e7bdcd384cb675fff9c1c804516044258',
         'fabbd20305be3ddea5c4f0271ca7342053e648d513ce9132c8cdf9d0ee2f7ff5'),
        ('website/lang/fr/ui.php',
         'servernet_app/lang/fr/ui.php', 'overlay',
         '255a53441b280689f559fde80426f795d778e2e850a1346b00010c9f68e94383',
         'ed57bd63478cd37bca8e5cf6d9d1a198d1ef2e87a08975915eb102520e3714d9',
         'ed57bd63478cd37bca8e5cf6d9d1a198d1ef2e87a08975915eb102520e3714d9'),
        ('website/lang/ru/ui.php',
         'servernet_app/lang/ru/ui.php', 'overlay',
         '30e62f91191808ef6e1bd4bc46f32c96f6343bc3d6074edb386201c5b0a7d531',
         'abbfddd38a3ade48693c8e179efd01a445335fc4b8f77349e80eb9a38845ba53',
         'abbfddd38a3ade48693c8e179efd01a445335fc4b8f77349e80eb9a38845ba53'),
        ('website/lang/tr/ui.php',
         'servernet_app/lang/tr/ui.php', 'overlay',
         'db2aeaff591b892c9adedae52d039e2c136f19946ed5d0451b93f1507d44d59e',
         'a78f50ac615e050bf1c8ebaf38bb7e05be89e2739c569a8d93221bb9ffe05f23',
         '3b04b4aac2c973351b0e8dd855d17f81bdb58d8deb1d8c8481fe111a207d0d27'),
        ('website/resources/content/n8n-seo.php',
         'servernet_app/resources/content/n8n-seo.php', 'overlay',
         '69b4bb62f938ace1f487ea9d31a47311f9d1dad95851ad501a3a2125f9fdb5d1',
         '1522545e7332de510755d36235053343c97d19643441a644269f66d93c6c0e2b',
         '87ddc4a2524d40bdf1f600d1603b71ffb1456bf55656777e1608827b97618ef8'),
        ('website/resources/views/account/cloud-store.blade.php',
         'servernet_app/resources/views/account/cloud-store.blade.php', 'overlay',
         'ffa16dfb425121447e1bcce16c6257da9be18a9d7cf4d5934ae58d0b4f174fca',
         'fd2661ee0214708b51c0e619bd04ec184b1e73bae90abac4d9153a748cc59172',
         '1b40eeef014b9df64555841aaf8e21d9800f13f3aa0630a578eccea786acbf08'),
        ('website/resources/views/account/community-store.blade.php',
         'servernet_app/resources/views/account/community-store.blade.php', 'overlay',
         'bc2387350e16b05e1eeb4e1e83025dbcbe9eead40fe36d914f6c69d49710cde4',
         'a8ae623e784a4b43e51a06a91d8e43f90d5f8211da8c11d8c11b401c30091546',
         'a8ae623e784a4b43e51a06a91d8e43f90d5f8211da8c11d8c11b401c30091546'),
        ('website/resources/views/account/payment-result.blade.php',
         'servernet_app/resources/views/account/payment-result.blade.php', 'overlay',
         '860a48e87df3ebda6eba03f75d84a4442c226ea95aadd1ff37188f653ea2620f',
         '1414f42d74b25425a0a4f01f4c0fc952a6bfeef2684d7e514b0ab97586aa61fa',
         '1414f42d74b25425a0a4f01f4c0fc952a6bfeef2684d7e514b0ab97586aa61fa'),
        ('website/resources/views/pages/vps-hourly.blade.php',
         'servernet_app/resources/views/pages/vps-hourly.blade.php', 'overlay',
         'dab36507502ee575e2079b4a90ed5fc379a223bc3388917a035248842d378d1d',
         '9bce076efebcd3b6c01cc5b3c9a31cd572cbd2d56452152b428986277564d603',
         '412e5e180db5518c49ba032aba0c4263305fe2e0ef6881aa7e9394217d0c98b4'),
        ('website/resources/views/account/topup.blade.php',
         'servernet_app/resources/views/account/topup.blade.php', 'replace',
         '89d438725f37f207b02333b81fdda6233fac86dccbae6596e762680748b96ffc',
         '94ae449c515302d7134892cc7dedf1b14d86b0df3c9ce4e053498111d4dd97eb',
         '94ae449c515302d7134892cc7dedf1b14d86b0df3c9ce4e053498111d4dd97eb'),
        ('website/lang/fa/topup.php',
         'servernet_app/lang/fa/topup.php', 'add',
         None,
         '967b956139cf4ade3f1ee8faaf4b735d8234bb9571003baf7cedeb31bfefb691',
         '967b956139cf4ade3f1ee8faaf4b735d8234bb9571003baf7cedeb31bfefb691'),
        ('website/lang/en/topup.php',
         'servernet_app/lang/en/topup.php', 'add',
         None,
         'a555f0cdf0302f902b1ebd4b6ea96c66653993a64f0a947aa0e3dc1a06a62ac6',
         'a555f0cdf0302f902b1ebd4b6ea96c66653993a64f0a947aa0e3dc1a06a62ac6'),
        ('website/lang/tr/topup.php',
         'servernet_app/lang/tr/topup.php', 'add',
         None,
         '87cedd21d9e9a5ed00aeafc6b45a3e4d5096e25b9eebbee73a7c6286447baa6f',
         '87cedd21d9e9a5ed00aeafc6b45a3e4d5096e25b9eebbee73a7c6286447baa6f'),
        ('website/lang/ru/topup.php',
         'servernet_app/lang/ru/topup.php', 'add',
         None,
         'bc520e7a356d1ebe1e1e8cd665f883fd7c774cf8881c2efe474977fe1cea3b10',
         'bc520e7a356d1ebe1e1e8cd665f883fd7c774cf8881c2efe474977fe1cea3b10'),
        ('website/lang/az/topup.php',
         'servernet_app/lang/az/topup.php', 'add',
         None,
         '970d8e62df2841430ca20a43a99e70b2836465107403d8ec8a4cf9e910d925cf',
         '970d8e62df2841430ca20a43a99e70b2836465107403d8ec8a4cf9e910d925cf'),
        ('website/lang/fr/topup.php',
         'servernet_app/lang/fr/topup.php', 'add',
         None,
         'c4fa0e1b8c19ec1feb75f5f28e171af850746ba57663f5284c4ce813ee1e093f',
         'c4fa0e1b8c19ec1feb75f5f28e171af850746ba57663f5284c4ce813ee1e093f'),
        ('website/lang/ar/topup.php',
         'servernet_app/lang/ar/topup.php', 'add',
         None,
         '2ae6f079270b423101e2c7712534013a55844812905a18bbee1befb62acbce18',
         '2ae6f079270b423101e2c7712534013a55844812905a18bbee1befb62acbce18'),
    ),
    overlay_counts={'website/app/Http/Controllers/Account/CloudStoreController.php': 4,
                    'website/app/Http/Controllers/Account/PaymentController.php': 3,
                    'website/app/Http/Controllers/HourlyVpsController.php': 3,
                    'website/app/Models/CloudPlan.php': 1,
                    'website/app/Services/Cloud/HourlyStartCredit.php': 1,
                    'website/lang/ar/ui.php': 2,
                    'website/lang/az/ui.php': 2,
                    'website/lang/en/ui.php': 2,
                    'website/lang/fa/ui.php': 3,
                    'website/lang/fr/ui.php': 2,
                    'website/lang/ru/ui.php': 2,
                    'website/lang/tr/ui.php': 2,
                    'website/resources/content/n8n-seo.php': 3,
                    'website/resources/views/account/cloud-store.blade.php': 2,
                    'website/resources/views/account/community-store.blade.php': 1,
                    'website/resources/views/account/payment-result.blade.php': 1,
                    'website/resources/views/pages/vps-hourly.blade.php': 1},
)

_register(
    'hourly-vps-one-hour-b-20261209',
    manifest_commit='6a68d959bd253b33da8458aad92437f4753fb771',
    source_commit='2482b59743f8789ffef752531d9158aa12210c41',
    manifest_sha='8a2ffaf0774cb7a4702cbca708ffcd6dd2f858a5551c6d99051cf5ccbe7a9464',
    overlay_sha='88f80de207fb009a44bf05ed27c73e849f576a20c47561fcfc4c63e0297570c8',
    pins=(
        # Re-pinned copy of the release above without the n8n SEO content file,
        # which the transaction scope does not admit. Same live rows otherwise.
        # Owner decision (9 Dec 2026, PR 872): an hourly VPS starts with one
        # hour of credit (GPU keeps 24), the top-up page is redesigned with a
        # 200,000 toman minimum and hands the customer back to the pending
        # order. Live files drift from develop, so code/dictionary changes are
        # exact string overlays on the live preimages; the top-up Blade is a
        # full replace (it already carries the live Arvan traffic funding
        # block) and the seven topup dictionaries are new files.
        ('website/app/Http/Controllers/Account/CloudStoreController.php',
         'servernet_app/app/Http/Controllers/Account/CloudStoreController.php', 'overlay',
         '5c8a4489ce840cc066788e947b9dec0bbcb1559a23a3247373de6cb4c62e492d',
         'f5370849c6338c92379ab42bc76d0fb24fa1128b2d3b3ed9e0e87b53e474d22a',
         'bc482142c5d8069fb42f0db0614ae7263077e512436002d9ad9b9baba497f6da'),
        ('website/app/Http/Controllers/Account/PaymentController.php',
         'servernet_app/app/Http/Controllers/Account/PaymentController.php', 'overlay',
         '6d6ffe7149b493e38a42eca09d7421dc55f189ad8dc06a2083e0ee82ab1d7467',
         'a30f055f0d2bd8b495b780ee21fbb8d3e6d20a9e2ab18bbd254d001220b2d4cc',
         '39dbc0cdd168fea7628b65c5e95867ff54df1804541fbdb50275ee81082fde70'),
        ('website/app/Http/Controllers/HourlyVpsController.php',
         'servernet_app/app/Http/Controllers/HourlyVpsController.php', 'overlay',
         '43f142510e23166539809d14474a735ca6d95753af92b63ea52370aee27953b9',
         '47a6f15548b7650a4f10b393093f761fc92c898226b1645cbb44dc28264f9541',
         '892c2a649ea06e1af58e6add43151c823be44d64dad88496ebf1dd5df35b189b'),
        ('website/app/Models/CloudPlan.php',
         'servernet_app/app/Models/CloudPlan.php', 'overlay',
         '707d61bde2f8908cfa4be3cca2e818d6e7b2d705d8030c38c5cff8b1d08debd4',
         'cd41ccd1a668ce9e4181121a5f196c72ec583dbed7075125b12bf2c0ec426633',
         'cddf9c3b042df58ab410f7c6e985576f7a8c83d5009158a4641b13cf6ecbb950'),
        ('website/app/Services/Cloud/HourlyStartCredit.php',
         'servernet_app/app/Services/Cloud/HourlyStartCredit.php', 'overlay',
         '795fc79aa7e9ac6de4cb94d9303274bbf3fc1ee97c87bfa7feda3c0340ba3880',
         '2d5f4480326fa2f73e92b36aa38706834e608f6ed1ab33e7949e636105aafb7c',
         'b0b8b0f1f14d062c7acf0a1607bc2040d4885427190e546cbcf3ae4508aa775c'),
        ('website/lang/ar/ui.php',
         'servernet_app/lang/ar/ui.php', 'overlay',
         '25505cdeb1649e173ca897fd53a77dd2193e504135d67cc5f496fd3868068266',
         '98ce59534c34ed6eb1ba4d84240577c25ecac4f9b1bff307a580a180279d03b5',
         '98ce59534c34ed6eb1ba4d84240577c25ecac4f9b1bff307a580a180279d03b5'),
        ('website/lang/az/ui.php',
         'servernet_app/lang/az/ui.php', 'overlay',
         '14949e9ca80b2e3853a3f0f00d7ea9bb08ff720a51dafab3f4f0ade26060b0ae',
         'bf4ce05c8becf6ee327f41c3f6037222be2d14e988c4e8387ed60b407b83ddcf',
         'bf4ce05c8becf6ee327f41c3f6037222be2d14e988c4e8387ed60b407b83ddcf'),
        ('website/lang/en/ui.php',
         'servernet_app/lang/en/ui.php', 'overlay',
         '4ad9d73fe41f33cc2b59651860b1d972e47e54a8025a55fb9f23edb8a7a9ca1b',
         'a66b6eb35ac6f80110ebe948ab394d4195e7a57afcfecec94fae6d37135d8429',
         '899b5834b164279fc64b500409c6d980c7fbe9f8f139737448d43ad6ba97760b'),
        ('website/lang/fa/ui.php',
         'servernet_app/lang/fa/ui.php', 'overlay',
         'bee944c77fcbb9a69c0271846940e1cc6615bb799503f967e1829c9b1485cbfd',
         '09563bae6aa4645c758ec7319dcf094e7bdcd384cb675fff9c1c804516044258',
         'fabbd20305be3ddea5c4f0271ca7342053e648d513ce9132c8cdf9d0ee2f7ff5'),
        ('website/lang/fr/ui.php',
         'servernet_app/lang/fr/ui.php', 'overlay',
         '255a53441b280689f559fde80426f795d778e2e850a1346b00010c9f68e94383',
         'ed57bd63478cd37bca8e5cf6d9d1a198d1ef2e87a08975915eb102520e3714d9',
         'ed57bd63478cd37bca8e5cf6d9d1a198d1ef2e87a08975915eb102520e3714d9'),
        ('website/lang/ru/ui.php',
         'servernet_app/lang/ru/ui.php', 'overlay',
         '30e62f91191808ef6e1bd4bc46f32c96f6343bc3d6074edb386201c5b0a7d531',
         'abbfddd38a3ade48693c8e179efd01a445335fc4b8f77349e80eb9a38845ba53',
         'abbfddd38a3ade48693c8e179efd01a445335fc4b8f77349e80eb9a38845ba53'),
        ('website/lang/tr/ui.php',
         'servernet_app/lang/tr/ui.php', 'overlay',
         'db2aeaff591b892c9adedae52d039e2c136f19946ed5d0451b93f1507d44d59e',
         'a78f50ac615e050bf1c8ebaf38bb7e05be89e2739c569a8d93221bb9ffe05f23',
         '3b04b4aac2c973351b0e8dd855d17f81bdb58d8deb1d8c8481fe111a207d0d27'),
        ('website/resources/views/account/cloud-store.blade.php',
         'servernet_app/resources/views/account/cloud-store.blade.php', 'overlay',
         'ffa16dfb425121447e1bcce16c6257da9be18a9d7cf4d5934ae58d0b4f174fca',
         'fd2661ee0214708b51c0e619bd04ec184b1e73bae90abac4d9153a748cc59172',
         '1b40eeef014b9df64555841aaf8e21d9800f13f3aa0630a578eccea786acbf08'),
        ('website/resources/views/account/community-store.blade.php',
         'servernet_app/resources/views/account/community-store.blade.php', 'overlay',
         'bc2387350e16b05e1eeb4e1e83025dbcbe9eead40fe36d914f6c69d49710cde4',
         'a8ae623e784a4b43e51a06a91d8e43f90d5f8211da8c11d8c11b401c30091546',
         'a8ae623e784a4b43e51a06a91d8e43f90d5f8211da8c11d8c11b401c30091546'),
        ('website/resources/views/account/payment-result.blade.php',
         'servernet_app/resources/views/account/payment-result.blade.php', 'overlay',
         '860a48e87df3ebda6eba03f75d84a4442c226ea95aadd1ff37188f653ea2620f',
         '1414f42d74b25425a0a4f01f4c0fc952a6bfeef2684d7e514b0ab97586aa61fa',
         '1414f42d74b25425a0a4f01f4c0fc952a6bfeef2684d7e514b0ab97586aa61fa'),
        ('website/resources/views/pages/vps-hourly.blade.php',
         'servernet_app/resources/views/pages/vps-hourly.blade.php', 'overlay',
         'dab36507502ee575e2079b4a90ed5fc379a223bc3388917a035248842d378d1d',
         '9bce076efebcd3b6c01cc5b3c9a31cd572cbd2d56452152b428986277564d603',
         '412e5e180db5518c49ba032aba0c4263305fe2e0ef6881aa7e9394217d0c98b4'),
        ('website/resources/views/account/topup.blade.php',
         'servernet_app/resources/views/account/topup.blade.php', 'replace',
         '89d438725f37f207b02333b81fdda6233fac86dccbae6596e762680748b96ffc',
         '94ae449c515302d7134892cc7dedf1b14d86b0df3c9ce4e053498111d4dd97eb',
         '94ae449c515302d7134892cc7dedf1b14d86b0df3c9ce4e053498111d4dd97eb'),
        ('website/lang/fa/topup.php',
         'servernet_app/lang/fa/topup.php', 'add',
         None,
         '967b956139cf4ade3f1ee8faaf4b735d8234bb9571003baf7cedeb31bfefb691',
         '967b956139cf4ade3f1ee8faaf4b735d8234bb9571003baf7cedeb31bfefb691'),
        ('website/lang/en/topup.php',
         'servernet_app/lang/en/topup.php', 'add',
         None,
         'a555f0cdf0302f902b1ebd4b6ea96c66653993a64f0a947aa0e3dc1a06a62ac6',
         'a555f0cdf0302f902b1ebd4b6ea96c66653993a64f0a947aa0e3dc1a06a62ac6'),
        ('website/lang/tr/topup.php',
         'servernet_app/lang/tr/topup.php', 'add',
         None,
         '87cedd21d9e9a5ed00aeafc6b45a3e4d5096e25b9eebbee73a7c6286447baa6f',
         '87cedd21d9e9a5ed00aeafc6b45a3e4d5096e25b9eebbee73a7c6286447baa6f'),
        ('website/lang/ru/topup.php',
         'servernet_app/lang/ru/topup.php', 'add',
         None,
         'bc520e7a356d1ebe1e1e8cd665f883fd7c774cf8881c2efe474977fe1cea3b10',
         'bc520e7a356d1ebe1e1e8cd665f883fd7c774cf8881c2efe474977fe1cea3b10'),
        ('website/lang/az/topup.php',
         'servernet_app/lang/az/topup.php', 'add',
         None,
         '970d8e62df2841430ca20a43a99e70b2836465107403d8ec8a4cf9e910d925cf',
         '970d8e62df2841430ca20a43a99e70b2836465107403d8ec8a4cf9e910d925cf'),
        ('website/lang/fr/topup.php',
         'servernet_app/lang/fr/topup.php', 'add',
         None,
         'c4fa0e1b8c19ec1feb75f5f28e171af850746ba57663f5284c4ce813ee1e093f',
         'c4fa0e1b8c19ec1feb75f5f28e171af850746ba57663f5284c4ce813ee1e093f'),
        ('website/lang/ar/topup.php',
         'servernet_app/lang/ar/topup.php', 'add',
         None,
         '2ae6f079270b423101e2c7712534013a55844812905a18bbee1befb62acbce18',
         '2ae6f079270b423101e2c7712534013a55844812905a18bbee1befb62acbce18'),
    ),
    overlay_counts={'website/app/Http/Controllers/Account/CloudStoreController.php': 4,
                    'website/app/Http/Controllers/Account/PaymentController.php': 3,
                    'website/app/Http/Controllers/HourlyVpsController.php': 3,
                    'website/app/Models/CloudPlan.php': 1,
                    'website/app/Services/Cloud/HourlyStartCredit.php': 1,
                    'website/lang/ar/ui.php': 2,
                    'website/lang/az/ui.php': 2,
                    'website/lang/en/ui.php': 2,
                    'website/lang/fa/ui.php': 3,
                    'website/lang/fr/ui.php': 2,
                    'website/lang/ru/ui.php': 2,
                    'website/lang/tr/ui.php': 2,
                    'website/resources/views/account/cloud-store.blade.php': 2,
                    'website/resources/views/account/community-store.blade.php': 1,
                    'website/resources/views/account/payment-result.blade.php': 1,
                    'website/resources/views/pages/vps-hourly.blade.php': 1},
)

_register(
    'all-languages-20261209',
    manifest_commit='db13ab5bc9d1134b0d3d6c01e0841d093d24f207',
    source_commit='21cfbd5dc52f5b6a1678b514cbd6381946bdae0f',
    manifest_sha='1134b80f447413a778679263bd060f6aaa84b01fb163147472676df3fdbb9a0c',
    overlay_sha=EMPTY_OVERLAYS_SHA256,
    pins=(
        # Owner request (9 Dec 2026, PR 875): the top language switcher lists
        # all seven languages (it missed international.<loc>.* route names, so
        # /ar/vps/hourly showed only fa/en/tr); /gpu is a shared full page in
        # ru/az/fr/ar; the console cloud store opens in ru/az/fr/ar with its
        # two new dictionaries. Nine reconciled live replaces and eight adds.
        ('scripts/releases/all-languages-20261209/reconciled/app/Support/InternationalMarket.php',
         'servernet_app/app/Support/InternationalMarket.php', 'replace',
         '890e0dce476865297a4a551e9a13fca929bee498c868111a9551784fb87f5bfc',
         '2639c8b333a7247fde75a1abb86a12b97cc46346c8463b7ae487cbff4ce991d5',
         '2639c8b333a7247fde75a1abb86a12b97cc46346c8463b7ae487cbff4ce991d5'),
        ('scripts/releases/all-languages-20261209/reconciled/app/Http/Controllers/InternationalMarketController.php',
         'servernet_app/app/Http/Controllers/InternationalMarketController.php', 'replace',
         'bbdfffc4db6a8772e0a2c3f19e5a9170bf43e7f6958ace61de45f4e990d966af',
         'fe4cfa8a03985d2d8c3e433383077393e8a9d761742cf7f4b5daa37ac62a8b88',
         'fe4cfa8a03985d2d8c3e433383077393e8a9d761742cf7f4b5daa37ac62a8b88'),
        ('scripts/releases/all-languages-20261209/reconciled/app/Http/Middleware/ConsoleHost.php',
         'servernet_app/app/Http/Middleware/ConsoleHost.php', 'replace',
         '6b976d25d37c83e2aafd13776585ab8ea875a47395cfc4f003617af283760cb8',
         '818693f426ecc7561c58644a437b55779b01afa859d0d39c0370409e3169a43a',
         '818693f426ecc7561c58644a437b55779b01afa859d0d39c0370409e3169a43a'),
        ('scripts/releases/all-languages-20261209/reconciled/app/Providers/AppServiceProvider.php',
         'servernet_app/app/Providers/AppServiceProvider.php', 'replace',
         '2f5d3a1f3e82147a63702b8bf8d202e29a70981aa25d2fc346c00514f9cbc2f7',
         'cb719d36171e58c22502feb7f774e0e1522ef6dbcdd8cba24ad41748ec6feedb',
         'cb719d36171e58c22502feb7f774e0e1522ef6dbcdd8cba24ad41748ec6feedb'),
        ('scripts/releases/all-languages-20261209/reconciled/app/helpers.php',
         'servernet_app/app/helpers.php', 'replace',
         '416983595452c0ff8a523b6b3ffdba5b10ee41490dd5616f25d8cac63b353317',
         'dc5545654a30889335aa88c9367c30e86e15472438833b0acb0955c5d8892528',
         'dc5545654a30889335aa88c9367c30e86e15472438833b0acb0955c5d8892528'),
        ('scripts/releases/all-languages-20261209/reconciled/config/international-market.php',
         'servernet_app/config/international-market.php', 'replace',
         '2adee62c6ce1e3fe45787e81e7c0e02999d33df36e37ac623289757082eebb9f',
         '62e2e0c0359c72437ccb36ecc30fa6a318c58be8dbd1dccf1a7cfdb74e2c4ab8',
         '62e2e0c0359c72437ccb36ecc30fa6a318c58be8dbd1dccf1a7cfdb74e2c4ab8'),
        ('scripts/releases/all-languages-20261209/reconciled/routes/international-market.php',
         'servernet_app/routes/international-market.php', 'replace',
         '976accc35d54bf992a6e3c9367de090e187e10b5668455babc7a51354e4ef761',
         'ab079d11ed31206b66aa9d21525f70f69a51bf5e9c004ddebbd945c83167da1d',
         'ab079d11ed31206b66aa9d21525f70f69a51bf5e9c004ddebbd945c83167da1d'),
        ('scripts/releases/all-languages-20261209/reconciled/resources/views/layouts/site.blade.php',
         'servernet_app/resources/views/layouts/site.blade.php', 'replace',
         'd6ad775d7c520cf0ef592fe1329117056971e8b1959dba5e2a6931baace63f21',
         '6b65b506d1c194227b73e59ecb37d27399faefd728d2b3e542b7c4599f8bb6fd',
         '6b65b506d1c194227b73e59ecb37d27399faefd728d2b3e542b7c4599f8bb6fd'),
        ('scripts/releases/all-languages-20261209/reconciled/resources/views/pages/gpu.blade.php',
         'servernet_app/resources/views/pages/gpu.blade.php', 'replace',
         '8febc097d129edd23a675c3f3014259c67a6ef874ab2afcad33d8579d825434c',
         'd43b40d9a62c8da983236ba3234838d955c48a36bffa6c1daf49d5fa7d2d9308',
         'd43b40d9a62c8da983236ba3234838d955c48a36bffa6c1daf49d5fa7d2d9308'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/ru/cloud-store.php',
         'servernet_app/lang/ru/cloud-store.php', 'add',
         None,
         '7607d5f6beb10d382b23345a044fdc3c55bdbc3e896ef63a33aa0d3f8f65fcea',
         '7607d5f6beb10d382b23345a044fdc3c55bdbc3e896ef63a33aa0d3f8f65fcea'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/ru/gpu-alternatives.php',
         'servernet_app/lang/ru/gpu-alternatives.php', 'add',
         None,
         'fa5aefdb6e7d8a3a5a93d063fe349d6dcda91076858606d69c8b7a0c266b3f72',
         'fa5aefdb6e7d8a3a5a93d063fe349d6dcda91076858606d69c8b7a0c266b3f72'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/az/cloud-store.php',
         'servernet_app/lang/az/cloud-store.php', 'add',
         None,
         '21f9f4b4f8e167db890481cd9216e91430a8f0378dc1c4dd0708f2fc821f0215',
         '21f9f4b4f8e167db890481cd9216e91430a8f0378dc1c4dd0708f2fc821f0215'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/az/gpu-alternatives.php',
         'servernet_app/lang/az/gpu-alternatives.php', 'add',
         None,
         '2b137238fe0825e51ee798d871dec39f48aef45a0ae2295ca88102a1aaa05133',
         '2b137238fe0825e51ee798d871dec39f48aef45a0ae2295ca88102a1aaa05133'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/fr/cloud-store.php',
         'servernet_app/lang/fr/cloud-store.php', 'add',
         None,
         '41c8e5057ee11a049b959d1a5dd7a576355dbb436c5a31238fbede616824694c',
         '41c8e5057ee11a049b959d1a5dd7a576355dbb436c5a31238fbede616824694c'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/fr/gpu-alternatives.php',
         'servernet_app/lang/fr/gpu-alternatives.php', 'add',
         None,
         '92372daaa11438ec2eeb64b8dbe22f7a6f5b642e31e37a7f63d4f318456eeae5',
         '92372daaa11438ec2eeb64b8dbe22f7a6f5b642e31e37a7f63d4f318456eeae5'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/ar/cloud-store.php',
         'servernet_app/lang/ar/cloud-store.php', 'add',
         None,
         '89838a1388e059be53281adceba24a0c3e0425b274f2f4df707b5f62b5b827e8',
         '89838a1388e059be53281adceba24a0c3e0425b274f2f4df707b5f62b5b827e8'),
        ('scripts/releases/all-languages-20261209/reconciled/lang/ar/gpu-alternatives.php',
         'servernet_app/lang/ar/gpu-alternatives.php', 'add',
         None,
         'a3f5e51fcad45a1409d067c722358eb47003790f64ff765fe0aae0bebd213632',
         'a3f5e51fcad45a1409d067c722358eb47003790f64ff765fe0aae0bebd213632'),
    ),
)

HOURLY_VPS_RELEASES = (HOURLY_VPS_RELEASE, *FOLLOWUPS)


def rows_for(release):
    if release == HOURLY_VPS_RELEASE:
        return expected_rows()
    return [{'source': p, 'destination': d, 'operation': op, 'before': old, 'after': new}
            for p, d, op, old, new, _ in FOLLOWUPS[release]['pins']]


def profile_for(release):
    if release == HOURLY_VPS_RELEASE:
        return expected_profile()
    spec = FOLLOWUPS[release]
    return {'release': release, 'repository': 'servernetir/server',
            'manifest_commit': spec['manifest_commit'], 'git_source_commit': spec['source_commit'],
            'manifest_sha256': spec['manifest_sha256'], 'overlay_sha256': spec['overlay_sha256'],
            'git_blobs': [{'source': p, 'destination': d, 'sha256': blob}
                          for p, d, _, _, _, blob in spec['pins']]}


def _followup_overlays_ok(spec, overlays):
    counts = spec['overlay_counts']
    if not isinstance(overlays, dict) or set(overlays) != set(counts):
        return False
    rows = {p: (op, old, new) for p, _, op, old, new, _ in spec['pins']}
    for path, count in counts.items():
        entry = overlays[path]
        op, old, new = rows.get(path, (None, None, None))
        if op != 'overlay' or not isinstance(entry, dict) or set(entry) != {'source_sha256', 'proposed_sha256', 'edits'}:
            return False
        if entry['source_sha256'] != old or entry['proposed_sha256'] != new:
            return False
        edits = entry['edits']
        if not isinstance(edits, list) or len(edits) != count:
            return False
        for edit in edits:
            if not (isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                    and type(edit['count']) is int and edit['count'] == 1
                    and isinstance(edit['old'], str) and edit['old']
                    and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']):
                return False
    return True


def overlays_ok(release, overlays):
    if release == HOURLY_VPS_RELEASE:
        return valid_overlays(overlays)
    spec = FOLLOWUPS[release]
    if not spec['overlay_counts']:
        return overlays == {}
    return _followup_overlays_ok(spec, overlays)


def profile_name(release):
    return release + '-profile.json'
