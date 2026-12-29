"""Only the reviewed speed test transfer pacing changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'speedtest-transfer-20261229'
PROFILE_DIGEST = 'c35af891348eb45383390ce25aa96293efd52e1376332f83c9339bf4f95d57b2'
ROWS_DIGEST = '4b96dea6c464b88cb438caf1d6af9755ac03da4936b3bc90d4c11b8f4d85aa3c'
OVERLAYS_DIGEST = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'
EXTRA_DESTINATIONS = frozenset((
    'servernet_app/public/assets/js/tools.js',
))
