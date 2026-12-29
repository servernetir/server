"""Only the reviewed report accessibility changes and asset mirrors."""
from reception_desk_scope import matches

RELEASE = 'tool-labels-20261229'
PROFILE_DIGEST = '4b3ec9ee4fd829dd6e8542300bc71ed273665424a857626683e1eaa76c0680fc'
ROWS_DIGEST = 'f66005900e48fbf32f9f60c219cef3577e36d8ef02cef6b11406d13249864485'
OVERLAYS_DIGEST = 'ca3d163bab055381827226140568f3bef7eaac187cebd76878e0b63e9e442356'
EXTRA_DESTINATIONS = frozenset(('servernet_app/public/assets/js/tools.js',))
