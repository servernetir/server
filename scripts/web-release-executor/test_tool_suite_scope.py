"""Contract tests for the fixed public tools release."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from tool_suite_scope import RELEASE
from transaction import validate_transaction_scope


class ToolSuiteScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(set(edits), {'website/resources/views/pages/solutions.blade.php'})
        for entry in edits.values():
            self.assertTrue(entry['edits'])
            for edit in entry['edits']:
                self.assertEqual(edit['count'], 1)
                self.assertNotEqual(edit['old'], edit['new'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], ['servernet_app/resources/views/pages/lookup.blade.php', 'servernet_app/resources/views/pages/toolhub.blade.php', 'servernet_app/resources/views/pages/tool.blade.php', 'servernet_app/resources/views/pages/webtools.blade.php', 'servernet_app/resources/views/pages/solution.blade.php', 'servernet_app/resources/views/pages/solutions.blade.php', 'servernet_app/resources/views/partials/tools/speedtest.blade.php', 'servernet_app/resources/views/partials/tools/ip.blade.php', 'servernet_app/resources/views/partials/tools/domain-ideas.blade.php', 'servernet_app/resources/views/partials/tools/meet.blade.php', 'servernet_app/resources/views/partials/tools/app-builder.blade.php', 'servernet_app/resources/views/partials/tools/global-ping.blade.php', 'servernet_app/resources/views/partials/tools/_suite-open.blade.php', 'servernet_app/resources/views/partials/tools/_suite-guide.blade.php', 'servernet_app/resources/views/partials/tools/_suite-art.blade.php', 'servernet_app/resources/views/partials/tools/_suite-find.blade.php', 'servernet_app/resources/content/tool-suite.php', 'public_html/assets/css/tool-suite.css', 'servernet_app/public/assets/css/tool-suite.css', 'public_html/assets/js/tool-suite.js', 'servernet_app/public/assets/js/tool-suite.js', 'public_html/assets/js/tools.js', 'servernet_app/public/assets/js/tools.js', 'public_html/assets/js/lookup.js', 'servernet_app/public/assets/js/lookup.js'])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 15)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 1)

        self.assertEqual(sum(r['operation'] == 'add' for r in self.rows), 9)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_tool_suite_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_tool_suite_transaction_scope'):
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
