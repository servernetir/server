"""Check both the immutable source inputs and the scoped reception transaction."""
import copy
import unittest
from pathlib import Path

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, profile, sha, validate_metadata, validate_scope
from reception_desk_scope import RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]


class ReceptionReleaseTest(unittest.TestCase):
    def setUp(self):
        self.profile = profile(RELEASE)
        directory = ROOT / 'scripts/releases' / RELEASE
        metadata = []
        for name in ('manifest.json', 'reconciliation-overlays.json'):
            data = (directory / name).read_bytes()
            self.assertEqual(data, integration_blob(ROOT, self.profile['manifest_commit'],
                             f'scripts/releases/{RELEASE}/{name}', MAX_BLOB))
            metadata.append(data)
        self.rows, self.overlays = validate_metadata(*metadata, self.profile)

    def test_pins_every_source_and_installs_routes_last(self):
        self.assertEqual(len(validate_transaction_scope(self.rows, release=RELEASE)), 18)
        self.assertEqual(set(self.overlays), {'website/routes/web.php'})
        self.assertEqual(self.rows[-1]['destination'], 'servernet_app/routes/web.php')
        for pin in self.profile['git_blobs']:
            data = integration_blob(ROOT, self.profile['git_source_commit'], pin['source'], MAX_BLOB)
            self.assertEqual(sha(data), pin['sha256'])

    def test_changed_destinations_preimages_and_subsets_fail_closed(self):
        for mutation in ({'destination': 'servernet_app/bootstrap/providers.php'},
                         {'before': '0' * 64}, {'after': '1' * 64}):
            changed = copy.deepcopy(self.rows)
            changed[0].update(mutation)
            for candidate in (changed, changed[1:]):
                with self.assertRaises(ReleaseError):
                    validate_scope(candidate, self.profile)
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope(candidate, release=RELEASE)
