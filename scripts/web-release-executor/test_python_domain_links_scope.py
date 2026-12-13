"""Offline contract checks for the exact Python hosting release."""
import hashlib
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from python_domain_links_scope import RELEASE
from transaction import validate_transaction_scope


class PythonDomainLinksScopeTest(unittest.TestCase):
    def setUp(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        manifest = (root / 'manifest.json').read_bytes()
        overlays = (root / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(manifest, overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_comparison_partial(self):
        self.assertEqual(len(self.rows), 1)
        self.assertEqual(self.rows[0]['operation'], 'replace')
        # The deployed #1021 source is immutable. The working view has advanced.
        self.assertEqual(self.rows[0]['source'], 'website/resources/views/partials/seo-python-fit.blade.php')
        source = Path(__file__).resolve().parents[1] / 'releases' / RELEASE / 'fixtures' / 'seo-python-fit.blade.php'
        self.assertEqual(hashlib.sha256(source.read_bytes()).hexdigest(), self.rows[0]['after'])
        validate_scope(self.rows, self.enrolled)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_preimage_mismatch_is_rejected_by_both_gates(self):
        rows = deepcopy(self.rows)
        rows[0]['before'] = '0' * 64
        with self.assertRaisesRegex(ReleaseError, 'invalid_python_domain_links_scope'):
            validate_scope(rows, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'invalid_python_domain_links_transaction_scope'):
            validate_transaction_scope(rows, release=RELEASE)

    def test_unreviewed_overlays_are_rejected(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata((root / 'manifest.json').read_bytes(), canonical({'unexpected': {}}), self.enrolled)
