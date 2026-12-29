"""Contract tests for the fixed public tools release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from remote_pagespeed_scope import RELEASE
from transaction import validate_transaction_scope


class RemotePagespeedScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), set())
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/app/Services/WebProbe.php', 'servernet_app/app/Http/Controllers/LookupController.php', 'servernet_app/resources/content/measure-pagespeed.php', 'servernet_app/resources/views/pages/lookup.blade.php', 'public_html/assets/js/lookup.js', 'servernet_app/public/assets/js/lookup.js', 'servernet_app/app/Services/RemoteRelease.php', 'servernet_app/app/Http/Controllers/SolutionController.php', 'servernet_app/config/solutions.php', 'servernet_app/resources/content/remote-downloads.php', 'servernet_app/resources/views/pages/remote.blade.php', 'public_html/assets/css/remote-downloads.css', 'servernet_app/public/assets/css/remote-downloads.css', 'public_html/assets/js/remote-downloads.js', 'servernet_app/public/assets/js/remote-downloads.js', 'public_html/assets/img/remote-tablet.webp', 'servernet_app/public/assets/img/remote-tablet.webp', 'public_html/assets/img/remote-phone.webp', 'servernet_app/public/assets/img/remote-phone.webp', 'public_html/assets/js/tools.js', 'servernet_app/public/assets/js/tools.js', 'servernet_app/resources/views/partials/tools/speedtest.blade.php', 'public_html/assets/css/tool-suite.css', 'servernet_app/public/assets/css/tool-suite.css'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 13)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 0)

        self.assertEqual(sum(r['operation'] == 'add' for r in self.rows), 11)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_remote_pagespeed_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_remote_pagespeed_transaction_scope'):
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
