"""Immutable source-only scope for the reception desk. The two migrations are installed as files."""
import hashlib
import json

RELEASE = 'reception-desk-20261211'
PROFILE_DIGEST = 'd48f9b1f90783c2dc1942a0232591e0da53fbc8ff6ce5862407a1bc1e3fbf076'
ROWS_DIGEST = '256e4c140f459a0602b529c08fb99981d58b0301aa3b78ce38d62baef3993f8a'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/bootstrap/app.php',
    'servernet_app/database/migrations/2026_12_09_120000_create_reception_call_notes.php',
    'servernet_app/database/migrations/2026_12_09_130000_create_reception_access_settings.php',
))


def matches(value, expected):
    encoded = json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'
    return hashlib.sha256(encoded).hexdigest() == expected
