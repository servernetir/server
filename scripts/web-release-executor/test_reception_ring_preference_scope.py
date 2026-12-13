"""Verify that the reception ring switch can replace only the reviewed script."""
from pathlib import Path
import unittest

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, profile, sha, validate_metadata, validate_scope
from reception_ring_preference_scope import RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]


class ReceptionRingPreferenceScopeTest(unittest.TestCase):
    def setUp(self):
        self.profile = profile(RELEASE)
        metadata = []
        for name in ('manifest.json', 'reconciliation-overlays.json'):
            path = f'scripts/releases/{RELEASE}/{name}'
            data = (ROOT / path).read_bytes()
            self.assertEqual(data, integration_blob(ROOT, self.profile['manifest_commit'], path, MAX_BLOB))
            metadata.append(data)
        self.rows, overlays = validate_metadata(*metadata, self.profile)
        self.assertEqual(overlays, {})

    def test_only_desk_script(self):
        row, = validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(row['destination'], 'public_html/assets/js/reception-desk.js')
        self.assertEqual(self.rows[0]['operation'], 'replace')
        pin, = self.profile['git_blobs']
        data = integration_blob(ROOT, self.profile['git_source_commit'], pin['source'], MAX_BLOB)
        self.assertEqual(sha(data), pin['sha256'])
        self.assertEqual(sha(data), row['after'])

    def test_reject_modified_scope(self):
        row, = self.rows
        for rows in ([], self.rows * 2, [dict(row, before='0'*64)], [dict(row, after='0'*64)],
                     [dict(row, destination='public_html/assets/js/other.js')]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.profile)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
