"""The SEO follow-up can replace only two reviewed public Blade templates."""
import copy
import importlib.util
import unittest
from pathlib import Path

from assemble import MAX_BLOB, integration_blob
from bundle import ReleaseError, canonical, profile, sha, validate_metadata
from seo_commercial_scope import COMMUNITY_SEO_RELEASE as RELEASE
from transaction import validate_transaction_scope

ROOT = Path(__file__).resolve().parents[2]
FILES = ROOT / 'scripts/releases' / RELEASE


class CommunitySeoScopeTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.manifest = (FILES / 'manifest.json').read_bytes()
        self.overlays = (FILES / 'reconciliation-overlays.json').read_bytes()
        self.rows, edits = validate_metadata(self.manifest, self.overlays, self.enrolled)
        self.assertEqual(edits, {})

    def test_exact_git_sources_without_infrastructure_or_data_writes(self):
        self.assertEqual(len(validate_transaction_scope(self.rows, release=RELEASE)), 2)
        self.assertEqual([row['destination'] for row in self.rows], [
            'servernet_app/resources/views/pages/community.blade.php',
            'servernet_app/resources/views/pages/blog-post.blade.php',
        ])
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            self.assertEqual(row['operation'], 'replace')
            data = integration_blob(ROOT, self.enrolled['git_source_commit'], pin['source'], MAX_BLOB)
            self.assertEqual(sha(data), pin['sha256'])
            self.assertEqual(sha(data), row['after'])
        for name, raw in [('manifest.json', self.manifest),
                          ('reconciliation-overlays.json', self.overlays)]:
            pinned = integration_blob(ROOT, self.enrolled['manifest_commit'],
                                      f'scripts/releases/{RELEASE}/{name}', MAX_BLOB)
            self.assertEqual(pinned, raw)

    def test_scope_and_preimage_cannot_be_substituted(self):
        for mutation in ({'before': '1' * 64}, {'after': '2' * 64},
                         {'destination': 'servernet_app/routes/web.php'},
                         {'destination': 'servernet_app/.env'},
                         {'destination': 'servernet_app/resources/blog/posts/iranian-discord-servers.json'}):
            with self.subTest(mutation=mutation):
                changed = copy.deepcopy(self.rows)
                changed[0].update(mutation)
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope(changed, release=RELEASE)
        for changed in (self.rows[:1], self.rows[::-1], self.rows + [self.rows[0]]):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(changed, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, canonical({'unexpected': {}}), self.enrolled)

    def test_enrollment_preserves_unrelated_operator_and_delegation_files(self):
        spec = importlib.util.spec_from_file_location('community_seo_enroll', FILES / 'enroll_profile.py')
        enrollment = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(enrollment)
        before = enrollment.BEFORE | {'delegated_authorization.py': 'a' * 64,
                                      'existing-profile.json': 'b' * 64}
        after = before | enrollment.AFTER
        enrollment.validate_scope(before, after)
        self.assertEqual(enrollment.CHANGED, {'bundle.py', 'seo_commercial_scope.py'})
        self.assertEqual(enrollment.NEW, {RELEASE + '-profile.json'})
        for name, digest in enrollment.AFTER.items():
            # The installer pins its own historical catalogue snapshot.
            data = integration_blob(ROOT, 'd9256d897b62b142e1b8c337f19b909053308d5f',
                                    'scripts/web-release-executor/' + name, MAX_BLOB)
            self.assertEqual(sha(data), digest)
        changed = after | {'delegated_authorization.py': 'c' * 64}
        with self.assertRaises(RuntimeError):
            enrollment.validate_scope(before, changed)
        del after['existing-profile.json']
        with self.assertRaises(RuntimeError):
            enrollment.validate_scope(before, after)


if __name__ == '__main__':
    unittest.main()
