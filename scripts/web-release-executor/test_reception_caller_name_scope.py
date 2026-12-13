"""Keep the receptionist's name field change limited to its two static assets."""
from pathlib import Path
import unittest

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, profile, sha, validate_metadata, validate_scope
from reception_caller_name_scope import RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]


class ReceptionCallerNameTest(unittest.TestCase):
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

    def test_only_pinned_reception_assets(self):
        scope = validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([row['destination'] for row in scope], [
            'public_html/assets/css/reception-desk.css',
            'public_html/assets/js/reception-desk.js',
        ])
        for pin in self.profile['git_blobs']:
            data = integration_blob(ROOT, self.profile['git_source_commit'], pin['source'], MAX_BLOB)
            self.assertEqual(sha(data), pin['sha256'])

    def test_reject_incomplete_or_changed_release(self):
        for rows in (self.rows[:1], self.rows[::-1], [dict(self.rows[0], before='0'*64), self.rows[1]]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.profile)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
