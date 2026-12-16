"""Exercise the additive multilingual guidance release and both scope guards."""
from pathlib import Path
import unittest

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from order_checks_scope import RELEASE
from transaction import validate_transaction_scope


class OrderChecksScopeTest(unittest.TestCase):
    def setUp(self):
        folder = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (folder / 'manifest.json').read_bytes()
        self.rows, self.edits = validate_metadata(
            self.manifest, (folder / 'reconciliation-overlays.json').read_bytes(), self.enrolled)

    def test_exact_public_files_and_additive_templates(self):
        lang = {'website/lang/' + loc + '/order-checks.php' for loc in 'fa en tr ru az ar fr'.split()}
        pages = {'website/resources/views/pages/' + name + '.blade.php'
                 for name in ['hosting', 'vps-hourly', 'cloud', 'gpu', 'ai/home', 'n8n']}
        self.assertEqual(len(self.rows), 14)
        self.assertEqual({row['source'] for row in self.rows if row['operation'] == 'add'},
                         lang | {'website/resources/views/partials/order-checks.blade.php'})
        self.assertEqual(set(self.edits), pages)
        for row in self.rows:
            self.assertEqual(row['destination'], row['source'].replace('website/', 'servernet_app/', 1))
            if row['source'] in pages:
                self.assertEqual(row['operation'], 'overlay')
                [edit] = self.edits[row['source']]['edits']
                self.assertTrue(edit['new'].endswith(edit['old']))
                self.assertEqual(edit['new'].count("include('partials.order-checks'"), 1)
        validate_transaction_scope(self.rows, release=RELEASE)

    def test_reject_unreviewed_paths_hashes_order_and_overlays(self):
        for change in (dict(before='0' * 64), dict(destination='servernet_app/routes/web.php')):
            wrong = self.rows[:-1] + [dict(self.rows[-1], **change)]
            with self.assertRaises(ReleaseError):
                validate_scope(wrong, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(wrong, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(self.rows[::-1], release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({}), self.enrolled)
