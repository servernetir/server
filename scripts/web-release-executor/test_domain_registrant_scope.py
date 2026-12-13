import copy
from pathlib import Path
import unittest
from unittest.mock import patch

import bundle
import domain_registrant_scope as scope
import release_operator
from transaction import ReleaseError, validate_transaction_scope


class DomainRegistrantScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = bundle.profile(scope.RELEASE)
        self.directory = Path(__file__).parent.parent / 'releases' / scope.RELEASE

    def test_exact_published_metadata_and_runtime_destinations(self):
        manifest = (self.directory / 'manifest.json').read_bytes()
        overlays = (self.directory / 'reconciliation-overlays.json').read_bytes()
        rows, _ = bundle.validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(len(rows), 17)
        self.assertEqual(len(validate_transaction_scope(rows, release=scope.RELEASE)), 17)
        self.assertTrue(all(row['operation'] == 'replace' for row in rows))

    def test_modified_scope_or_overlay_is_rejected(self):
        rows = copy.deepcopy(scope.expected_rows())
        rows[0]['destination'] = 'servernet_app/config/app.php'
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows, release=scope.RELEASE)
        with self.assertRaises(ReleaseError):
            bundle.validate_metadata((self.directory / 'manifest.json').read_bytes(), b'{"a":1}\n', self.enrolled)

    def test_live_dependencies_are_required_before_install(self):
        with patch.object(release_operator, 'read_relative', return_value=(b'old', 0o600)):
            with self.assertRaisesRegex(ReleaseError, 'domain_registrant_dependency_drift'):
                release_operator.check_domain_registrant_dependencies(Path('/isolated-test'), scope.RELEASE)
        with patch.object(release_operator, 'read_relative', return_value=(b'approved', 0o600)), patch.object(
            release_operator, 'sha', side_effect=[digest for _, digest in scope.DEPENDENCIES]
        ):
            release_operator.check_domain_registrant_dependencies(Path('/isolated-test'), scope.RELEASE)

    def test_wallet_floor_has_one_exact_overlay_and_keeps_original_profile(self):
        release = scope.WALLET_FLOOR_RELEASE
        directory = self.directory.parent / release
        enrolled = bundle.profile(release)
        rows, overlay = bundle.validate_metadata((directory / 'manifest.json').read_bytes(),
                                                 (directory / 'reconciliation-overlays.json').read_bytes(), enrolled)
        row, = rows
        self.assertEqual(row['destination'], 'servernet_app/app/Services/Domain/LiveDomainPricing.php')
        self.assertEqual(len(validate_transaction_scope(rows, release=release)), 1)
        self.assertEqual(len(overlay[row['source']]['edits']), 1)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows, release=scope.RELEASE)
        self.assertEqual(bundle.profile(scope.RELEASE), self.enrolled)
