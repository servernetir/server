"""Verify the immutable application scope and preserve all other profiles."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, reproduce, validate_metadata, validate_scope
from cloud_prevention_scope import RELEASE
from transaction import validate_transaction_scope


class CloudPreventionScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, self.edits = validate_metadata(self.manifest, overlays, self.enrolled)

    def test_exact_application_scope(self):
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(len(self.rows), 11)
        self.assertEqual([r['operation'] for r in self.rows].count('replace'), 2)
        self.assertEqual([r['source'] for r in self.rows if r['operation'] == 'add'],
                         ['website/app/Services/Cloud/AezaRenewalReadiness.php'])
        self.assertEqual(set(self.edits), {r['source'] for r in self.rows if r['operation'] == 'overlay'})
        self.assertEqual(len(self.edits), 8)
        self.assertTrue(all(r['destination'].startswith('servernet_app/app/') or
                            r['destination'] == 'servernet_app/config/seo.php' for r in self.rows))

    def test_exact_drift_reconciliation(self):
        for entry in self.edits.values():
            with self.assertRaises(ReleaseError):
                reproduce(b'drift', entry)
        checkout, start, verify = self.edits['website/app/Services/Payment/PaymentService.php']['edits']
        self.assertIn('AezaRenewalReadiness::stillMatches', checkout['new'])
        self.assertIn("where('status', 'pending')", start['new'])
        self.assertIn("whereIn('status', ['pending', 'redirected'])", verify['new'])
        self.assertIn('alreadySettled: true', verify['new'])
        for edit in (checkout, start, verify):
            self.assertNotIn('->credit(', edit['new'])
            self.assertNotIn('->applyPaid(', edit['new'])
        vendor = self.edits['website/app/Services/Cloud/AezaClient.php']['edits']
        self.assertTrue(any("['complete']" in e['new'] for e in vendor))
        self.assertTrue(any("'api' =>" in e['new'] for e in vendor))
        self.assertTrue(all('->req(' not in e['new'] for e in vendor))

    def test_reject_both_scope_and_destination_changes(self):
        for field, value in [('before', '0'*64), ('after', '1'*64), ('destination', 'servernet_app/app/Other.php')]:
            rows = deepcopy(self.rows)
            rows[0][field] = value
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({}), self.enrolled)
