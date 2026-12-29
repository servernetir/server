"""Contract tests for the fixed Araz organization release."""
from copy import deepcopy
from pathlib import Path
import unittest
import subprocess
from hashlib import sha256

from bundle import ReleaseError, canonical, profile, validate_metadata, validate_scope
from araz_insight_scope import RELEASE
from transaction import validate_transaction_scope


class ArazInsightScopeTest(unittest.TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (self.root / 'manifest.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, (self.root / 'reconciliation-overlays.json').read_bytes(), self.enrolled)
        self.assertEqual(edits, {})

    def test_pins_match_git_history(self):
        repo = self.root.parents[2]
        def blob(commit, path):
            return subprocess.check_output(['git', 'show', commit + ':' + path], cwd=repo, timeout=15)

        for name in ('manifest.json', 'reconciliation-overlays.json'):
            self.assertEqual(blob(self.enrolled['manifest_commit'], str((self.root / name).relative_to(repo))),
                             (self.root / name).read_bytes())
        for row in self.rows:
            obj = blob(self.enrolled['git_source_commit'], row['source'])
            self.assertEqual(sha256(obj).hexdigest(), row['after'])

    def test_exact_files_and_order(self):
        self.assertEqual([r['destination'] for r in self.rows], [
            "servernet_app/app/Http/Controllers/Admin/ArazOrganizationController.php",
            "servernet_app/app/Services/ArazOrg/Director.php",
            "servernet_app/app/Services/ArazOrg/Models.php",
            "servernet_app/app/Services/ArazOrg/Trends.php",
            "servernet_app/resources/views/admin/araz-organization.blade.php"
])
        self.assertTrue(all(r['before'] and r['before']!=r['after'] for r in self.rows))
        validate_transaction_scope(self.rows, release=RELEASE)
        self.assertEqual([r['operation'] for r in self.rows], ['replace'] * len(self.rows))
        self.assertEqual([r['after'] for r in self.rows], [b['sha256'] for b in self.enrolled['git_blobs']])

    def test_incremental_enrollment_preserves_concurrent_profiles(self):
        import runpy
        installer = runpy.run_path(str(self.root / 'enroll_installed.py'))
        directory = Path(__file__).resolve().parent
        for name in installer['NEW']:
            self.assertEqual(sha256((directory/name).read_bytes()).hexdigest(), installer['AFTER'][name])
        for name in installer['CHANGED']:
            original = (directory/name).read_bytes()
            with self.assertRaises(RuntimeError):
                installer['extend'](name, original)
            # Round trip on the repository copy, including other releases.
            lines = original.splitlines(keepends=True)
            before = b''.join(line for i,line in enumerate(lines) if b'araz_insight' not in line
                              and not (line.strip()==b'return' and i and b'invalid_araz_insight_scope' in lines[i-1]))
            self.assertEqual(original, installer['extend'](name, before))
            with self.assertRaises(RuntimeError):
                installer['extend'](name, before.replace(b'araz_quality', b'changed_anchor'))

    def test_pinned_activation_with_no_job_execution(self):
        script = (self.root / 'activate.php').read_text(encoding='utf-8')
        self.assertIn(self.enrolled['manifest_sha256'], script)
        for anchor in ('admin.araz-org.action', 'araz-org.bridge', 'organization_guard_mismatch', 'organization_route_mismatch',
                       'verified_managers', 'opcache_invalidate', 'TOKEN_PARSE'):
            self.assertIn(anchor, script)
        self.assertIn('ReflectionClass', script)
        self.assertIn('blade.compiler', script)
        self.assertIn('$blade->compile($path)', script)
        self.assertIn('token_get_all(file_get_contents($compiled), TOKEN_PARSE)', script)
        self.assertIn('opcache_invalidate($compiled, true)', script)
        self.assertIn('unexpected_cache', script)
        self.assertIn('isset($seen[$dest])', script)
        self.assertEqual(len([r for r in self.rows if r['destination'].endswith('.blade.php')]), 1)
        self.assertNotIn('layout.blade.php', script)
        for row in self.rows:
            self.assertIn(row['destination'], script)
        runner = (self.root / 'activate.py').read_text(encoding='utf-8')
        self.assertIn("'artisan', 'list'", runner)
        self.assertIn('shared_locks(HOME)', runner)
        self.assertIn("result.get('classes') != 4", runner)
        self.assertIn("result.get('views') != 1", runner)
        self.assertIn("result.get('files') != 5", runner)
        self.assertNotIn("'artisan', 'araz:organization'", runner)

    def test_reject_other_profile_or_manifest(self):
        wrong = dict(self.enrolled, manifest_commit='0'*40)
        with self.assertRaisesRegex(ReleaseError, 'invalid_araz_insight_scope'):
            validate_scope(self.rows, wrong)
        with self.assertRaisesRegex(ReleaseError, 'manifest_digest_mismatch'):
            validate_metadata(self.manifest + b' ', canonical({}), self.enrolled)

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
            with self.assertRaisesRegex(ReleaseError, 'invalid_araz_insight_scope'):
                validate_scope(rows, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'invalid_araz_insight_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)

    def test_reject_other_overlays(self):
        with self.assertRaisesRegex(ReleaseError, 'overlay_digest_mismatch'):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_refuse_remapping_and_reordering(self):
        cases = [self.rows + self.rows, self.rows[:-1]]
        if len(self.rows)>1:
            cases.append(list(reversed(self.rows)))
        for rows in cases:
            with self.assertRaises(ReleaseError):
                validate_scope(rows, self.enrolled)
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(rows, release=RELEASE)
