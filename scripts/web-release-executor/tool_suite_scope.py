"""Only the reviewed specialist tools pages changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'tool-suite-20261229'
PROFILE_DIGEST = 'd61a1acb5713f1fcf8715a7c636e11fbd5e6a3a0fa4927f23832bc7c5f79736d'
ROWS_DIGEST = '452ee833d28d242c2ecd0ed50ddc9957876c74d0a34f0b06174bbda05d1b271a'
OVERLAYS_DIGEST = '49ad345ea3036019823e861d51d96ac45c768c288b8698386e830726fb189ac6'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/resources/content/tool-suite.php',
    'servernet_app/public/assets/css/tool-suite.css',
    'servernet_app/public/assets/js/tool-suite.js',
    'servernet_app/public/assets/js/tools.js',
    'servernet_app/public/assets/js/lookup.js',
))
