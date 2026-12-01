"""Exact customer/public translation follow-up; no routes, flags, or admin."""

PUBLIC_FOLLOWUP_RELEASE = 'localization-customer-public-followup-20261202'
PUBLIC_FOLLOWUP_ROLLOUT = 'public_customer_copy_and_six_webtools_preserve_locale_gates/v1'
MANIFEST_COMMIT = '971cc68cbf4a2f37058ff5e245b7ee416eb42280'
SOURCE_COMMIT = '69768914fe8c631dabbb106717a989d43d6e5689'
MANIFEST_SHA256 = '88f9923d8323d125c86b84e7adca4319b93592d11cb3f6596531d5acc0ebfa4e'
OVERLAY_SHA256 = 'cdc98c2ae7a3c8724eeeee8db288a76c8d668584ee4c4ac0d8db63efb167117d'
OVERLAY_COUNTS = {
    'website/lang/fa/ui.php': 1,
    'website/lang/en/ui.php': 1,
    'website/lang/tr/ui.php': 1,
}
PINS = (
    ("website/lang/en/birthday.php", "servernet_app/lang/en/birthday.php", "add",
     None, "00a3131e23388eb02a4224b0c421ad154c8151605e5ca2256ea71dcc0611dd2c", "00a3131e23388eb02a4224b0c421ad154c8151605e5ca2256ea71dcc0611dd2c"),
    ("website/lang/en/crypto-hosting.php", "servernet_app/lang/en/crypto-hosting.php", "add",
     None, "5370566af5fab0c0d3420deb1a8bb6e890949caea3f29da583e647bc37e673a9", "5370566af5fab0c0d3420deb1a8bb6e890949caea3f29da583e647bc37e673a9"),
    ("website/lang/en/home_discovery.php", "servernet_app/lang/en/home_discovery.php", "replace",
     "d2f63ffbc3e174f2442cf1df029c52bc85ee9a17fad76b4da7c4659d1a843f2d", "2f77032707a24668708fb431957563c8b14181263d24ad266275cd5c6fffaa59", "2f77032707a24668708fb431957563c8b14181263d24ad266275cd5c6fffaa59"),
    ("website/lang/en/invoices.php", "servernet_app/lang/en/invoices.php", "add",
     None, "b71a0c9036b271093031a673ce35c8f0cadec66eaf90a83475e07368ac0161fb", "b71a0c9036b271093031a673ce35c8f0cadec66eaf90a83475e07368ac0161fb"),
    ("website/lang/en/payment-security.php", "servernet_app/lang/en/payment-security.php", "add",
     None, "fd7c87d3cb1043edf4788c990d4cd57e45043130af1ebc435728140c645a728c", "fd7c87d3cb1043edf4788c990d4cd57e45043130af1ebc435728140c645a728c"),
    ("website/lang/en/ui.php", "servernet_app/lang/en/ui.php", "overlay",
     "060126f462f6a3f7ac85f537f8898c78ebbb7bc2585a47069f1a890a155f64b2", "089aba8e7aadc92c245f74b6bc418d7d5a5ee3fcaa82fa5c51c11ce9b983e9e4", "1a7dd870ef03b93a9345e065adb45d21eb9892ef83e5293a04c393137a1180e8"),
    ("website/lang/fa/birthday.php", "servernet_app/lang/fa/birthday.php", "add",
     None, "eb01aea5449954b4cccb1d4c4db30685a54aedc7320b6be9c1623094605808e7", "eb01aea5449954b4cccb1d4c4db30685a54aedc7320b6be9c1623094605808e7"),
    ("website/lang/fa/crypto-hosting.php", "servernet_app/lang/fa/crypto-hosting.php", "add",
     None, "42734ca96e46e52e5a40d83f1b225e43cffe6a8463fab20e1bbdd1c171d39e57", "42734ca96e46e52e5a40d83f1b225e43cffe6a8463fab20e1bbdd1c171d39e57"),
    ("website/lang/fa/home_discovery.php", "servernet_app/lang/fa/home_discovery.php", "replace",
     "ec846d0cbe027feb2d1c9468f11aa959af67031e5eea735e4365ac5d656970fc", "7590541a902eab41a40adc78adff4599576bbc2d052710f043e66160756d8f77", "7590541a902eab41a40adc78adff4599576bbc2d052710f043e66160756d8f77"),
    ("website/lang/fa/invoices.php", "servernet_app/lang/fa/invoices.php", "add",
     None, "82cb57a51b8c816ad3b9f2d41a728f97f5bb13dd211b0d8cc9553c9efdafd00f", "82cb57a51b8c816ad3b9f2d41a728f97f5bb13dd211b0d8cc9553c9efdafd00f"),
    ("website/lang/fa/payment-security.php", "servernet_app/lang/fa/payment-security.php", "add",
     None, "22536de9707fc2b96087e20b1fe64b37f86bbcd164ce8fadccb483af3054b511", "22536de9707fc2b96087e20b1fe64b37f86bbcd164ce8fadccb483af3054b511"),
    ("website/lang/fa/ui.php", "servernet_app/lang/fa/ui.php", "overlay",
     "7f79b15a029e6e4333c7c210fb686f0b4188d9d8a5a6805241c701dbab6eef91", "bc62d148e9c584b9b1366c6b0a5e820005f9900ac56fbbcf710be15cb04f601d", "105f13ae1249e0bc188d4b0aed8ecbb9353bab6c3acc4d7ebe0de8f6d497f88b"),
    ("website/lang/tr/birthday.php", "servernet_app/lang/tr/birthday.php", "add",
     None, "4061e2bba6d36f4d59c28549c9bff5d0c896a783db9f1d8eff67c1529da4d644", "4061e2bba6d36f4d59c28549c9bff5d0c896a783db9f1d8eff67c1529da4d644"),
    ("website/lang/tr/crypto-hosting.php", "servernet_app/lang/tr/crypto-hosting.php", "add",
     None, "fffa5a2a5e37bd7cb8ec89348b8dba9f8ac3c5a1ba425baec914158b6ff6d4b8", "fffa5a2a5e37bd7cb8ec89348b8dba9f8ac3c5a1ba425baec914158b6ff6d4b8"),
    ("website/lang/tr/home_discovery.php", "servernet_app/lang/tr/home_discovery.php", "replace",
     "29d617d709289c131f5a826d490cfc76ba87057d5655f7752fe7ffa50e74ae3a", "85ab316bfb24298ecda2ee50d3fcec462dce60f865adcf07f53d8dd02b0f62a8", "85ab316bfb24298ecda2ee50d3fcec462dce60f865adcf07f53d8dd02b0f62a8"),
    ("website/lang/tr/invoices.php", "servernet_app/lang/tr/invoices.php", "add",
     None, "31e151388851c63517b8ed421db775afb98537a448932ea8bd457ffa57a4dee3", "31e151388851c63517b8ed421db775afb98537a448932ea8bd457ffa57a4dee3"),
    ("website/lang/tr/payment-security.php", "servernet_app/lang/tr/payment-security.php", "add",
     None, "51ab370961e83162b388699c4266420cd597aaa06df1b382fc9436d857e63337", "51ab370961e83162b388699c4266420cd597aaa06df1b382fc9436d857e63337"),
    ("website/lang/tr/ui.php", "servernet_app/lang/tr/ui.php", "overlay",
     "4d48964afd066780e63df1d947d84fac8d66f18d9b092a1879b3101197f7f287", "c79410fb62ee70cbfd2b1c1892f92ad95f19009a305987bd550fd5ec48fedb86", "daecac585f576ccba9ac8bcdeb820c3243707af8716f3b123cf66f76afff6697"),
    ("website/resources/views/webtools/byte-converter.blade.php", "servernet_app/resources/views/webtools/byte-converter.blade.php", "replace",
     "7a1c4d7825870a87ed6dcf6c7efc5b0827a57fde5ce2ecb311da30482363bcea", "0703046764595caa8bb9fe2f5377ba27a078380a3a4ba10c5043bab560cf96cd", "0703046764595caa8bb9fe2f5377ba27a078380a3a4ba10c5043bab560cf96cd"),
    ("website/resources/views/webtools/clip-path-generator.blade.php", "servernet_app/resources/views/webtools/clip-path-generator.blade.php", "replace",
     "b815512c40afce27dda67ae29c2a96ec3c99d6d6611bbf1ad4cdc26c9dad895e", "86fccdcfd8ed65bd54d94037cac7f99c4e1836afcdfcfe6a0fcc549a657a2a2b", "86fccdcfd8ed65bd54d94037cac7f99c4e1836afcdfcfe6a0fcc549a657a2a2b"),
    ("website/resources/views/webtools/color-converter.blade.php", "servernet_app/resources/views/webtools/color-converter.blade.php", "replace",
     "8bc42db0f057e27500a8f8965f55eab369d5a496ff16a01f0004de2d476acc65", "67089eba0c0c1f6a92b04b58af06482a00307e4c34a5ad7e7ff9b2f07ce07740", "67089eba0c0c1f6a92b04b58af06482a00307e4c34a5ad7e7ff9b2f07ce07740"),
    ("website/resources/views/webtools/jwt-decoder.blade.php", "servernet_app/resources/views/webtools/jwt-decoder.blade.php", "replace",
     "7f7d50a2c8d5379c921cdb3d1c027a685fcb283ab1ccd1c18c68ede5feb46d86", "3cacd324de3e6ed6c94853e9b31b1a956c7d8b0d739d3c7978bb4c7a3c8983f5", "3cacd324de3e6ed6c94853e9b31b1a956c7d8b0d739d3c7978bb4c7a3c8983f5"),
    ("website/resources/views/webtools/password-generator.blade.php", "servernet_app/resources/views/webtools/password-generator.blade.php", "replace",
     "71d3afaefd0c46143031f222666435733fc60ef173813c19f802a037cc1614b0", "eb27c184a83769978c966e21897e10634f8ae3f70c028c9da45014886636b140", "eb27c184a83769978c966e21897e10634f8ae3f70c028c9da45014886636b140"),
    ("website/resources/views/webtools/timestamp-converter.blade.php", "servernet_app/resources/views/webtools/timestamp-converter.blade.php", "replace",
     "a391b29d727e20ad00e8695ea6556e424100515e6651b25d03d69d1cfd2b143e", "d0b8f60dbe10b1cffb9c34561f7ff7302acf4d675399e52a37895f8553a1a785", "d0b8f60dbe10b1cffb9c34561f7ff7302acf4d675399e52a37895f8553a1a785"),
)


def expected_rows():
    return [
        {'source': source, 'destination': destination, 'operation': operation,
         'before': before, 'after': after}
        for source, destination, operation, before, after, _ in PINS
    ]


def expected_profile():
    return {
        'release': PUBLIC_FOLLOWUP_RELEASE, 'repository': 'servernetir/server',
        'manifest_commit': MANIFEST_COMMIT, 'git_source_commit': SOURCE_COMMIT,
        'manifest_sha256': MANIFEST_SHA256, 'overlay_sha256': OVERLAY_SHA256,
        'git_blobs': [
            {'source': source, 'destination': destination, 'sha256': blob}
            for source, destination, _, _, _, blob in PINS
        ],
    }
