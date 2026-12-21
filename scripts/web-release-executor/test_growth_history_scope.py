"""Contract tests for the pinned admin workspace."""
from copy import deepcopy
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from growth_history_scope import RELEASE
from transaction import validate_transaction_scope


class GrowthHistoryScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            'servernet_app/app/Http/Controllers/Admin/RelationshipController.php',
            'servernet_app/app/Services/CloudPhone/CallTranscript.php',
            'servernet_app/app/Services/Growth/GrowthPulse.php',
            'servernet_app/app/Services/Hermes/RelationshipHistory.php',
            'servernet_app/resources/views/admin/growth/pulse.blade.php',
            'servernet_app/resources/views/admin/relationship.blade.php',
            'servernet_app/app/Console/Commands/GoogleDiscoverBlog.php',
            'servernet_app/app/Http/Controllers/Admin/CallHistoryController.php',
            'servernet_app/app/Http/Controllers/Admin/GrowthController.php',
            'servernet_app/app/Services/CloudPhone/ReceptionRecording.php',
            'servernet_app/app/Services/Growth/DailyBlogArticle.php',
            'servernet_app/app/Services/Growth/DailyBlogPublisher.php',
            'servernet_app/app/Services/Growth/GoogleDiscovery.php',
            'servernet_app/app/Services/Growth/GrowthDesk.php',
            'servernet_app/app/Services/Growth/SearchConsoleClient.php',
            'servernet_app/app/Services/Hermes/ArazReply.php',
            'servernet_app/app/Services/Hermes/ArazSmartDraft.php',
            'servernet_app/lang/en/google-discovery.php',
            'servernet_app/lang/fa/google-discovery.php',
            'servernet_app/lang/tr/google-discovery.php',
            'servernet_app/resources/views/admin/growth/desk.blade.php',
            'servernet_app/resources/views/admin/growth/google-discovery.blade.php',
            'servernet_app/resources/views/admin/partials/call-history.blade.php',
            'servernet_app/routes/reception.php',
            'servernet_app/resources/views/admin/layout.blade.php',
        ])
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual(sum(r['operation'] == 'replace' for r in self.rows), 19)
        self.assertEqual(sum(r['operation'] == 'overlay' for r in self.rows), 0)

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
                rows[0]['destination'] = 'servernet_app/routes/web.php'
            with self.assertRaisesRegex(ReleaseError, 'invalid_growth_history_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_growth_history_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)
