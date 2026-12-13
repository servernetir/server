"""Contract tests for the pinned, domain lookup release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from domain_lookup_scope import RELEASE
from transaction import validate_transaction_scope


class DomainLookupScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(len(edits), 4)

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Services/Domain/DomainProcurement.php',
            'servernet_app/app/Services/Domain/DomainSearch.php',
            'servernet_app/app/Http/Controllers/DomainCheckController.php',
            'servernet_app/resources/views/pages/domain-search.blade.php',
            'servernet_app/resources/views/account/domains.blade.php',
            'servernet_app/resources/views/account/domain-checkout.blade.php',
            'public_html/assets/js/domain-home-discovery.js',
            'public_html/assets/css/domain-home-discovery.css',
            'servernet_app/resources/views/pages/home.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 5)

    def test_reject_drift_reorder_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'order', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'order':
                rows.reverse()
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/web.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_domain_lookup_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_domain_lookup_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_unpinned_overlays_rejected(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
