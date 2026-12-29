"""Only the reviewed standalone Remote and connection-aware timing changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'remote-pagespeed-20261229'
PROFILE_DIGEST = '20c47880335fbffb41fa64bc3002acfbdc13b660a7418d5056ab774d37d15a47'
ROWS_DIGEST = 'd45e6cb612256bb6ecf7c20b874c550e1911b59da99741882fbd693320486254'
OVERLAYS_DIGEST = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/resources/content/measure-pagespeed.php',
    'servernet_app/public/assets/js/lookup.js',
    'servernet_app/resources/content/remote-downloads.php',
    'servernet_app/public/assets/css/remote-downloads.css',
    'servernet_app/public/assets/js/remote-downloads.js',
    'public_html/assets/img/remote-tablet.webp',
    'servernet_app/public/assets/img/remote-tablet.webp',
    'public_html/assets/img/remote-phone.webp',
    'servernet_app/public/assets/img/remote-phone.webp',
    'servernet_app/public/assets/js/tools.js',
    'servernet_app/public/assets/css/tool-suite.css',
))
