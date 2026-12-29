"""Only the reviewed standalone Remote and connection-aware timing changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'remote-pagespeed-20261229'
PROFILE_DIGEST = '838062f52e4bc75b10c280816997c98ff94c186cdf40b99cb12e06b6cb77d0ab'
ROWS_DIGEST = 'f97870763af441ecc3fa9295838bc79c9bf55decdc24a2291be752b12f0e0ef1'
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
