"""Only the reviewed global ping changes and five local Circle Flags."""
from reception_desk_scope import matches

RELEASE = 'global-ping-20261215'
PROFILE_DIGEST = '3731dcae9f09ddfb639cb6021d257c980d9ed27aa64f87c379c573955ff7e6a4'
ROWS_DIGEST = '5fc2712cdc1f725592c315e9ac75468890c426c821851bc0af3ca06c325621c3'
FLAGS = frozenset((
    'public_html/assets/flags/az.svg',
    'public_html/assets/flags/hu.svg',
    'public_html/assets/flags/pt.svg',
    'public_html/assets/flags/rs.svg',
    'public_html/assets/flags/si.svg',
))
