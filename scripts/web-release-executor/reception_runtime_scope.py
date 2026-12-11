"""Immutable web routing and source scope for the separately audited reception runtime."""
from reception_desk_scope import matches

RELEASE = 'reception-audited-web-20261211'
PROFILE_DIGEST = 'f5341660155b762a13d49599169d6d4c0d53b669e26aa46646d6e5a33d66dd1b'
ROWS_DIGEST = '76985781db92d1886c26fb8d6c7af536664af6dbb74133564c48bbdbb8a4849c'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/bootstrap/app.php',
    'servernet_app/database/migrations/2026_12_09_120000_create_reception_call_notes.php',
    'servernet_app/database/migrations/2026_12_09_130000_create_reception_access_settings.php',
    'public_html/snet-reception.php',
    'public_html/.htaccess',
))
