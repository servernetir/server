"""One fixed owner dashboard link and its three dictionaries; preserve live bytes."""
ARAZ_ADMIN_RELEASE = 'araz-admin-entry-20261202'
ARAZ_ADMIN_ROLLOUT = 'owner_dashboard_navigation_only_preserve_live_layout/v1'
MANIFEST_COMMIT = '3bccaddcef5ed2d403e995b0c441459740dca57a'
SOURCE_COMMIT = 'ed639d1b1a21f2e9ba2a7200055af8c554303838'
MANIFEST_SHA256 = 'f23414b8a8551f030cba046c3b1fba9fd3c0892a91285ea75d6545072772bd1c'
OVERLAY_SHA256 = '76e78efc5339dd440dc79bdc628e77ab3908e2193622eafb5de086fc593986f7'
PINS = (('website/resources/views/admin/layout.blade.php', 'servernet_app/resources/views/admin/layout.blade.php', 'overlay', 'cfe7a803e2e76bc64b73f8009b688c65ef036bff45eb59707d9d2575bb5bcc8b', 'a25951349e34a9d190cd91a0e2c84860d8ead86458b39afcce12109fce89fb84', '0fc460b0920a1b29e9f4db458d5c5ccbc4c3974b6f7eab121f4deb669a6aeaa1'), ('website/lang/fa/araz_dashboard.php', 'servernet_app/lang/fa/araz_dashboard.php', 'add', None, '910d28836e540a0a507e677519b8fe200f7f2533a53c010e2a161513899050fd', '910d28836e540a0a507e677519b8fe200f7f2533a53c010e2a161513899050fd'), ('website/lang/en/araz_dashboard.php', 'servernet_app/lang/en/araz_dashboard.php', 'add', None, '31d3a99ba0fe0828bfd34b3c42f72d1480271a2306906c6c573c41bf184f8a59', '31d3a99ba0fe0828bfd34b3c42f72d1480271a2306906c6c573c41bf184f8a59'), ('website/lang/tr/araz_dashboard.php', 'servernet_app/lang/tr/araz_dashboard.php', 'add', None, 'aa5afb7537c885e65e996d6ee7cd58a0727d29f92ebb254bcd081bb03ca2b5bb', 'aa5afb7537c885e65e996d6ee7cd58a0727d29f92ebb254bcd081bb03ca2b5bb'))
ANCHOR = '      <a href="/admin/mcp"><svg class="icon"><use href="#i-lock"/></svg>{{ __(\'mcp_admin.title\') }}</a>\n'
APPEND = '      @if(\\App\\Services\\Mcp\\AdminAccess::owner(auth()->user()))\n      <a href="https://araz.servernet.cloud/" target="_blank" rel="noopener noreferrer" title="{{ __(\'araz_dashboard.tooltip\') }}"><svg class="icon"><use href="#i-zap"/></svg>{{ __(\'araz_dashboard.nav\') }}</a>\n      @endif\n'

def expected_rows():
    return [dict(source=s,destination=d,operation=o,before=b,after=a) for s,d,o,b,a,_ in PINS]

def expected_profile():
    return dict(release=ARAZ_ADMIN_RELEASE,repository="servernetir/server",manifest_commit=MANIFEST_COMMIT,git_source_commit=SOURCE_COMMIT,manifest_sha256=MANIFEST_SHA256,overlay_sha256=OVERLAY_SHA256,git_blobs=[dict(source=s,destination=d,sha256=h) for s,d,_,_,_,h in PINS])

def expected_overlays():
    s,d,o,b,a,h=PINS[0]
    return {s:dict(source_sha256=b,proposed_sha256=a,edits=[dict(old=ANCHOR,new=ANCHOR+APPEND,count=1)])}
