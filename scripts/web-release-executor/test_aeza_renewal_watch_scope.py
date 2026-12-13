"""Offline contract checks for the exact Aeza renewal watch release."""
from copy import deepcopy
from pathlib import Path
import json
import unittest

from bundle import ReleaseError, canonical, profile, reproduce, validate_metadata, validate_scope
from aeza_renewal_watch_scope import RELEASE
from transaction import validate_transaction_scope


class AezaRenewalWatchScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.overlays = (self.root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, self.overlays, self.enrolled)

    def test_exact_three_rows(self):
        self.assertEqual([(r['operation'], r['destination']) for r in self.rows], [
            ('add', 'servernet_app/app/Console/Commands/AezaRenewalWatch.php'),
            ('replace', 'servernet_app/app/Services/Billing/BillingLifecycleActions.php'),
            ('overlay', 'servernet_app/routes/console.php'),
        ])
        self.assertEqual(set(self.edits), {'website/routes/console.php'})
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_overlay_adds_only_the_schedule_line(self):
        edit = json.loads(self.overlays)['website/routes/console.php']['edits'][0]
        added = edit['new'][len(edit['old']):]
        self.assertTrue(edit['new'].startswith(edit['old']))
        self.assertIn("Schedule::command('aeza:renewal-watch')", added)
        self.assertEqual(added.count('Schedule::'), 1)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[1]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_aeza_renewal_watch_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_aeza_renewal_watch_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)


if __name__ == '__main__':
    unittest.main()
