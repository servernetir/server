"""Only the reviewed WHOIS, SEO and centered heading changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'tool-insights-20261229'
PROFILE_DIGEST = '4df516fcee5312fcbfca531f6d7f4be329e627f9a8249f42a3fa35711d2bd84a'
ROWS_DIGEST = '4aacc5d091e70400875b6d693a5445b07dfbd3658a81f23ceeee30f1305afe1f'
OVERLAYS_DIGEST = '5d7bb14241fe56828c92bd7a6f3fb9ec4e7331bfdac32b673adc93db8ab8ee9c'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/resources/content/tools-seo.php',
    'servernet_app/public/assets/css/site.css',
    'servernet_app/public/assets/css/tool-insights.css',
    'servernet_app/public/assets/js/tools.js',
))
