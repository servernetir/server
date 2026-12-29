"""Only the reviewed standalone Remote and connection-aware timing changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'remote-pagespeed-20261229'
PROFILE_DIGEST = 'ef94fccc001385f02d265af79467955257e5a8378896db89c9c7c1bd2761fb11'
ROWS_DIGEST = 'f625885fe89c7d1469390065f60becc2108cf68dcf341e90370623e679f52d84'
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
))
