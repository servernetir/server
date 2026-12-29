"""Only the reviewed audit, metadata and heading changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'tool-accuracy-20261229'
PROFILE_DIGEST = 'df93db518f40c2a99953d55284d7b5a6b20b25d12f4d8784a2ce26488a390b64'
ROWS_DIGEST = '31ff9d091b9731fbc9cff0c85d4edc982a94e3017a2e2f68565ae7bf0548580b'
OVERLAYS_DIGEST = 'e830f7ca27a6f07c99a4c14add76e28f3e60a2f8d94e4e01a7c26f0d293bf4cb'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/resources/content/tools-seo.php',
    'servernet_app/public/assets/css/site.css',
    'servernet_app/public/assets/css/tool-accuracy.css',
))
