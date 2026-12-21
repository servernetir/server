"""Contract tests for the fixed visitor language release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from visitor_language_scope import RELEASE
from transaction import validate_transaction_scope


class VisitorLanguageScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), {
            'website/routes/web.php', 'website/resources/views/layouts/site.blade.php', 'website/resources/views/partials/header.blade.php',
        })
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Support/VisitorLanguage.php',
            'servernet_app/app/Http/Controllers/Admin/LanguagePolicyController.php',
            'servernet_app/resources/views/admin/language-policy.blade.php',
            'servernet_app/resources/views/partials/visitor-language.blade.php',
            'servernet_app/routes/web.php',
            'servernet_app/resources/views/admin/settings.blade.php',
            'servernet_app/resources/views/partials/header.blade.php',
            'servernet_app/resources/views/layouts/site.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 1)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 3)

    def test_reject_drift_source_extra_file_or_sensitive_destination(self):
        for kind in ('hash', 'source', 'extra', 'route'):
            rows = deepcopy(self.rows)
            if kind == 'hash':
                rows[-1]['before'] = '0' * 64
            elif kind == 'source':
                rows[0]['source'] = 'website/public/other.css'
            elif kind == 'extra':
                rows.append(dict(rows[0]))
            else:
                rows[0]['destination'] = 'servernet_app/routes/other.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_visitor_language_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_visitor_language_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        for rows in (self.rows[::-1], self.rows[:-1]):
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
