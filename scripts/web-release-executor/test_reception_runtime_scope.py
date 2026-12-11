import copy
import unittest
from pathlib import Path
from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, profile, sha, validate_metadata, validate_scope
from reception_runtime_scope import RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]


class ReceptionRuntimeScopeTest(unittest.TestCase):
    def test_scoped_web_activation_and_file_integrity(self):
        enrolled = profile(RELEASE)
        folder = ROOT / 'scripts/releases' / RELEASE
        metadata = []
        for name in ('manifest.json', 'reconciliation-overlays.json'):
            raw = (folder / name).read_bytes()
            self.assertEqual(raw, integration_blob(ROOT, enrolled['manifest_commit'], f'scripts/releases/{RELEASE}/{name}', MAX_BLOB))
            metadata.append(raw)
        rows, overlays = validate_metadata(*metadata, enrolled)
        self.assertEqual(len(validate_transaction_scope(rows, release=RELEASE)), 21)
        self.assertEqual(rows[-1]['destination'], 'public_html/.htaccess')
        self.assertEqual(len(overlays), 2)
        for pin in enrolled['git_blobs']:
            self.assertEqual(sha(integration_blob(ROOT, enrolled['git_source_commit'], pin['source'], MAX_BLOB)), pin['sha256'])
        for key, value in [('after', '0'*64), ('destination', 'public_html/.user.ini')]:
            changed = copy.deepcopy(rows)
            changed[-1][key] = value
            with self.assertRaises(ReleaseError):
                validate_scope(changed, enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows)
