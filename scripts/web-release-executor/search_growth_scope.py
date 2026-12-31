"""Immutable scopes for the recurring site growth releases.

Every round is one exact, digest-pinned set of application files. All rounds
share one profile file and this registry, so registering a round changes two
operator files and adds none. scripts/releases/search-growth/build.py writes
both; earlier rounds stay registered for inspection and rollback.
"""
import hashlib
import json
from typing import NamedTuple

PROFILES = 'search-growth-profiles.json'


class Round(NamedTuple):
    profile: str
    rows: str


ROUNDS = {
    'search-growth-20261231-r1': Round(
        'ebc6167354ef0e0a7a6f1a524267f5cb5b743b2a98a1a591216b428f45bf0538',
        'b7f89d8f9bb901800ac048143140a14d0fb9a2de333c7a2c54f41585732b6338'),
    'search-growth-20261230-r4': Round(
        'd8370bd16288b3d253b5ecb2de65e8671ff75147e93cba5b86c33a6bca76be2d',
        'ef053ac3206f49e068560cc895a94722c06fa406b9dff9c3166886aeaa0c5c1c'),
    'search-growth-20261230-gpu': Round(
        '42397f1ff7a3e82200f1542372b1cdf5e582698c9745ab4fbe4d13a9b040777b',
        '542bc5ce70120ea977765dda0d83083ce576372f420e01e547e8de593e0325aa'),
    'search-growth-20261230-r3': Round(
        'eeca2e199728167cd3ae95ac60a6db494933bf8300fadf8d9b31f38a4a0b00cd',
        'a1129b85b1e9abf3470dcdb1e8f413e822a87c8891dff27abbd6a93e0bdfaa59'),
    'search-growth-20261230-r2': Round(
        '25ad1ab56cae914995bdea4f7e114d3e7ca4672aecf2ca28046067ba97867fd7',
        '087379770b8d72722d9017ba6ec05fb85aa707f1edc19214679987f84c38d305'),
    'search-growth-20261230-r1': Round(
        '99ebf79bec5926368c2211e6cb83bdbffc13c98154d8d1b1a7abe80549eee228',
        '827fae906fa0f29f8e815849578fbe89e5000429349872dd812bef1224fa3335'),
    'search-growth-20261229-r7': Round(
        '7e2a874dee728d2c547087adcb3f54e22d5dd2ce76e68305a38b1e8f78593c0f',
        '257d0c294075a942159166d2dc499a0b349e2ef957b9463f46f9c0603f445032'),
    'search-growth-20261229-r6': Round(
        '68569b01c59dd96439f255a48156a7bd7e4a941f3db62d96f297c18ef6ee04e7',
        '7dc9b4dedabe709a12bae95c619bf72f50cc22da46c2b0b3c1819a72ac5928c9'),
    'search-growth-20261229-r5': Round(
        'b491eeb759b8b75e9a97132592399429395361bfcbc9a1882c750e82b5aaf0a3',
        'b8d250a9c673155f915764143282a1cebf6c2721034cdf7b4914c6322e3eff65'),
    'search-growth-20261229-r4': Round(
        '9afb91855ddaa0c2bf42214b44ee767d3366a15892cb3fc50c0c9fa71f65526f',
        'bd81892f9ae3e82fe0a339a9673a46993686278375c9d520608cb6b24ae61205'),
    'search-growth-20261229-r3': Round(
        '730e5cbe65b144786d8af4ac33f2723c4f8a36acdf9be12277935fa580880cbd',
        '94fed0fae15ff8b568d1f75a43d0f474b2c72b76389d4fdaec2a918d04db2a4f'),
    'search-growth-20261229-r2': Round(
        'cee153dbf7f2fd8c498c314daad7e173a84b8ce007ea573f9c97404b66621cf6',
        '0df856a5986bf1c9fe5eb94aed5a6b24a423ba47a0756f6b7d354d914ac1c48c'),
    'search-growth-20261229': Round(
        '45f801b03f33a1f0ca4cdfffbf8ca747b2570b4ee9d077b18c9452b974dd89da',
        '5a4e1bd8b8f78409b1f41b88893fd2a353cd21619bde195f4439a1b33bdae74c'),
    'search-growth-20261228-r3': Round(
        '8e8327257d7978cbd8ad6549eff2491add3b68879cd3df560f8705d05156defd',
        '9ac865ba00d4765744b2ed4a975885bf0d7f3cd7890ccd2c5cd9b9882f7cdf0a'),
    'search-growth-20261228-r2': Round(
        'e3d46d421dfcf4f0f751e3664f0324ee6807d7743f973d23f6bbf59db37fece9',
        'd65a2169cd3884031203416707dba73b33f8e0258063a01122fe2bc01cee4149'),
    'search-growth-20261228': Round(
        '04c72ff86a32a5b8272588f59bcdded1d34c356b23276a20b601166c37142d2e',
        '6a785796ae55c75d28753792d4e67466359dff7fb3741eee2597bbdf2e1ad931'),
}


def matches(value, expected):
    encoded = json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'
    return hashlib.sha256(encoded).hexdigest() == expected


def valid_overlays(overlays):
    """Exact single-occurrence text edits only; the profile pins their digest."""
    return all(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
               and isinstance(entry['edits'], list) and 1 <= len(entry['edits']) <= 24
               and all(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                       and isinstance(edit['old'], str) and edit['old']
                       and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                       and type(edit['count']) is int and edit['count'] == 1 for edit in entry['edits'])
               for entry in overlays.values())
