"""One fixed owner-only dashboard link, preserving the existing live layout."""
ARAZ_ADMIN_RELEASE = 'araz-admin-entry-20261202'
ARAZ_ADMIN_ROLLOUT = 'owner_dashboard_navigation_only_preserve_live_layout/v1'
MANIFEST_COMMIT = '157ea2e7abbc4dadb5f69c4c079ec954ed4d5733'
SOURCE_COMMIT = 'abb0df408190c90953b42caca2d7c650d4f06aa8'
MANIFEST_SHA256 = 'c3de6cc595d3f04561e7a637a4c6eddca5e2fc4e29e3b183aadd058317d2f1fc'
OVERLAY_SHA256 = 'dcbde14475c336bc607212225a100d948776657d8d4bf0deab01d712945a9cef'
SOURCE = 'website/resources/views/admin/layout.blade.php'
DESTINATION = 'servernet_app/resources/views/admin/layout.blade.php'
BEFORE = 'cfe7a803e2e76bc64b73f8009b688c65ef036bff45eb59707d9d2575bb5bcc8b'
AFTER = '14419775a5b8b2f7437b16e0740e8d0e825cb4889d40619ffe937a07c9b78e92'
BLOB = '6590a338b6aacfe9d7492d1caa8058aedf03c065649e30abae8ef91e5fff2242'
ANCHOR = '      <a href="/admin/mcp"><svg class="icon"><use href="#i-lock"/></svg>{{ __(\'mcp_admin.title\') }}</a>\n'
APPEND = '      @if(\\App\\Services\\Mcp\\AdminAccess::owner(auth()->user()))\n      <a href="https://araz.servernet.cloud/" target="_blank" rel="noopener noreferrer" title="مدیریت مدل\u200cها، مهارت\u200cها و حافظهٔ آراز"><svg class="icon"><use href="#i-zap"/></svg>داشبورد آراز</a>\n      @endif\n'

def expected_rows():
    return [dict(source=SOURCE, destination=DESTINATION, operation="overlay", before=BEFORE, after=AFTER)]

def expected_profile():
    return dict(release=ARAZ_ADMIN_RELEASE, repository="servernetir/server", manifest_commit=MANIFEST_COMMIT, git_source_commit=SOURCE_COMMIT, manifest_sha256=MANIFEST_SHA256, overlay_sha256=OVERLAY_SHA256, git_blobs=[dict(source=SOURCE, destination=DESTINATION, sha256=BLOB)])

def expected_overlays():
    return {SOURCE: dict(source_sha256=BEFORE, proposed_sha256=AFTER, edits=[dict(old=ANCHOR, new=ANCHOR+APPEND, count=1)])}
