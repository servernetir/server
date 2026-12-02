"""Enrollment preflight for the one Studio release, not a Python path exemption."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from bundle import canonical, profile, sha, validate_metadata
from release_operator import approval_for, identity, lint
from studio_ads_scope import STUDIO_ADS_RELEASE, STUDIO_ADS_ROLLOUT, expected_rows, manifest
from transaction import ReleaseError, validate_transaction_scope


class StudioAdsScopeTest(unittest.TestCase):
    def test_exact_pins_and_fixed_order(self):
        raw = manifest()
        enrolled = profile(STUDIO_ADS_RELEASE)
        rows, overlays = validate_metadata(raw, canonical({}), enrolled)
        self.assertEqual(rows, expected_rows())
        self.assertEqual(overlays, {})
        self.assertEqual(len(rows), 6)
        self.assertFalse(json.loads(raw)['deployment_authorized'])
        self.assertTrue(rows[-1]['destination'].endswith('/dist/index.html'))
        self.assertEqual(len(validate_transaction_scope(rows, release=STUDIO_ADS_RELEASE)), 6)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows)

    def test_metadata_cannot_widen_release(self):
        enrolled = profile(STUDIO_ADS_RELEASE)
        self.assertNotIn('runtime/config.json', manifest().decode())
        for field, value in (('destination','public_html/index.php'),
                             ('destination','studio-stage.sOsXeb/servernet/runtime/config.json'),
                             ('before','a'*64), ('after','b'*64), ('operation','overlay')):
            changed = json.loads(manifest())
            changed['files'][0][field] = value
            altered = canonical(changed)
            with self.assertRaises(ReleaseError):
                validate_metadata(altered, canonical({}), enrolled | {'manifest_sha256': sha(altered)})
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed['files'], release=STUDIO_ADS_RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(manifest(), canonical({'replacement':{}}), enrolled)
        changed = copy.deepcopy(expected_rows()); changed.reverse()
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(changed, release=STUDIO_ADS_RELEASE)

    def test_plan_is_inert_and_uses_python_parser_only(self):
        rows = expected_rows()
        plan = identity(profile(STUDIO_ADS_RELEASE), Path(STUDIO_ADS_RELEASE + '-' + '1'*24), manifest(), b'fixture', rows)
        self.assertEqual(plan['rollout_contract'], STUDIO_ADS_ROLLOUT)
        self.assertEqual(plan['lint'], 'python_ast')
        self.assertFalse(plan['activation_included'])
        with self.assertRaisesRegex(ReleaseError, 'invalid_studio_ads_rollout'):
            approval_for(plan | {'rollout_contract':'changed'}, 'apply', 120, 2000000000)
        with TemporaryDirectory() as tmp:
            root = Path(tmp)
            candidate = root/'candidate'
            candidate.mkdir()
            for index in range(3):
                (candidate/f'{index:02}').write_text('raise RuntimeError("Not executed by syntax check")\n', encoding='utf-8')
            lint(root, root, rows)
            (candidate/'00').write_text('def broken(', encoding='utf-8')
            with self.assertRaisesRegex(ReleaseError, 'studio_python_lint_failed'):
                lint(root, root, rows)
