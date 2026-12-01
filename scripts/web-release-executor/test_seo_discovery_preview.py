import copy
import json
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch

import seo_discovery_preview as preview
from seo_discovery_scope import (
    SEO_DISCOVERY_BASE_COMMIT, SEO_DISCOVERY_DEPENDENCY, SEO_DISCOVERY_PATHS,
    SEO_DISCOVERY_RELEASE, SEO_DISCOVERY_SOURCE_COMMIT,
)
from transaction import ReleaseError, SHARED

HERE = Path(__file__).resolve().parent
REPO = HERE.parents[1]
RAW = (HERE / preview.SPEC_FILE).read_bytes()


class PreviewUnitTest(unittest.TestCase):
    def setUp(self):
        self.spec = preview.validate_spec(RAW)

    def test_exact_eight_destinations_and_pins(self):
        self.assertEqual(SEO_DISCOVERY_RELEASE, self.spec['release'])
        self.assertEqual(list(SEO_DISCOVERY_PATHS),
                         [(r['source'], r['destination'], r['operation']) for r in self.spec['files']])
        self.assertEqual(8, len({r['destination'] for r in self.spec['files']}))
        self.assertEqual(7, len({r['source'] for r in self.spec['files']}))
        self.assertNotIn('ConsoleHost.php', [Path(r['source']).name for r in self.spec['files']])
        self.assertEqual([5, 1], [len(r['edits']) for r in self.spec['files'] if r['operation'] == 'overlay'])
        self.assertFalse(self.spec['deployment_authorized'])

    def test_modified_spec_stops_before_touching_home(self):
        with patch.object(preview, 'shared_locks') as locks:
            with self.assertRaisesRegex(ReleaseError, 'preview_spec_digest_mismatch'):
                preview.preview(Path('/unused'), RAW + b' ')
            locks.assert_not_called()

    def test_altered_scope_rejected_even_when_bytes_are_rehashed_in_test(self):
        def rejected(mutator):
            changed = copy.deepcopy(self.spec)
            mutator(changed)
            raw = json.dumps(changed).encode()
            with patch.object(preview, 'SEO_DISCOVERY_PREVIEW_SHA256', preview.sha(raw)):
                with self.assertRaises(ReleaseError):
                    preview.validate_spec(raw)

        rejected(lambda d: d['files'][0].update(destination='servernet_app/.env'))
        rejected(lambda d: d['files'][4].update(destination='servernet_app/app/Http/Middleware/ConsoleHost.php'))
        rejected(lambda d: d['files'][0].update(operation='add'))
        rejected(lambda d: d['files'].append(d['files'][0]))
        rejected(lambda d: d['files'].reverse())
        rejected(lambda d: d['files'][-1].update(expected_after='1' * 64))
        rejected(lambda d: d['files'][4]['edits'][0].update(count=True))
        rejected(lambda d: d.update(deployment_authorized=True))
        rejected(lambda d: d.update(git_source_commit='0' * 40))

    def test_forward_and_reverse_are_unique(self):
        edits = [{'old': 'reviewed anchor', 'new': 'reviewed replacement', 'count': 1}]
        self.assertEqual(preview.reconcile(b'prefix reviewed anchor suffix', edits),
                         b'prefix reviewed replacement suffix')
        for before in (b'no anchor', b'reviewed anchor reviewed anchor'):
            with self.assertRaisesRegex(ReleaseError, 'preview_overlay_anchor_mismatch'):
                preview.reconcile(before, edits)
        with self.assertRaisesRegex(ReleaseError, 'preview_reverse_anchor_mismatch'):
            preview.reconcile(b'reviewed anchor reviewed replacement', edits)

    def test_wrong_overlay_digest_rejected(self):
        before = b'one original'
        row = {'source': 'website/config/seo.php', 'destination': 'servernet_app/config/seo.php',
               'operation': 'overlay', 'before': preview.sha(before), 'expected_after': '0' * 64,
               'edits': [{'old': 'original', 'new': 'updated', 'count': 1}]}
        with self.assertRaisesRegex(ReleaseError, 'preview_result_mismatch'):
            preview.prove_row(row, before)
        with self.assertRaisesRegex(ReleaseError, 'preview_live_drift'):
            preview.prove_row(row, b'newer change')

    def test_full_hash_only_preview_on_disposable_fixture(self):
        with tempfile.TemporaryDirectory() as temp:
            home = Path(temp).resolve()
            def put(path, data):
                target = home / path
                target.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                target.write_bytes(data)

            fake = copy.deepcopy(self.spec)
            expected_after = {}
            for index, row in enumerate(fake['files']):
                if row['operation'] == 'overlay':
                    edits = [{'old': f'old-{index}-{i}|', 'new': f'new-{index}-{i}|', 'count': 1}
                             for i in range(len(row['edits']))]
                    before = ''.join(e['old'] for e in edits).encode() + b'independent live bytes'
                    after = ''.join(e['new'] for e in edits).encode() + b'independent live bytes'
                    row['edits'] = edits
                    row['expected_after'] = None if index == 4 else preview.sha(after)
                else:
                    # Both robots destinations have the same old/new bytes.
                    tag = 'robots' if index >= 6 else str(index)
                    before, after = ('before-' + tag).encode(), ('after-' + tag).encode()
                    row['git_sha256'] = row['expected_after'] = preview.sha(after)
                row['before'] = preview.sha(before)
                expected_after[row['destination']] = preview.sha(after)
                put(row['destination'], before)
            for path in SHARED:
                put(path, b'')
            dep_path = SEO_DISCOVERY_DEPENDENCY[0]
            dependency = b'reviewed compatible fixture'
            put(dep_path, dependency)
            dep_sha = preview.sha(dependency)
            fake['dependency']['allowed_sha256'] = [dep_sha]
            raw = json.dumps(fake).encode()
            def snapshot():
                return {str(p.relative_to(home)): (p.stat().st_ino, p.read_bytes())
                        for p in home.rglob('*') if p.is_file()}
            original = snapshot()
            with patch.object(preview, 'SEO_DISCOVERY_PREVIEW_SHA256', preview.sha(raw)), \
                 patch.object(preview, 'SEO_DISCOVERY_DEPENDENCY', (dep_path, (dep_sha,))):
                receipt = preview.preview(home, raw)
                self.assertEqual('read_only_preview_verified', receipt['status'])
                self.assertFalse(receipt['deployment_authorized'])
                self.assertEqual(0, receipt['runtime_source_writes'])
                self.assertEqual(expected_after, {r['destination']: r['after'] for r in receipt['files']})
                self.assertEqual(original, snapshot())
                self.assertNotIn('independent live bytes', json.dumps(receipt))
                # Do not silently rebaseline a changed target.
                put(fake['files'][0]['destination'], b'concurrent change')
                with self.assertRaisesRegex(ReleaseError, 'preview_live_drift'):
                    preview.preview(home, raw)


class PinnedSourceTest(unittest.TestCase):
    def git_file(self, commit, source):
        listing = subprocess.check_output(
            ['git', '--no-replace-objects', '-C', str(REPO), 'ls-tree', '-z', commit, '--', source])
        self.assertTrue(listing.startswith(b'100644 blob '))
        self.assertTrue(listing.endswith(b'\t' + source.encode() + b'\0'))
        return subprocess.check_output(
            ['git', '--no-replace-objects', '-C', str(REPO), 'cat-file', 'blob', f'{commit}:{source}'])

    def test_each_pinned_source_and_overlay_matches_the_merged_git_patch(self):
        spec = preview.validate_spec(RAW)
        for commit in (SEO_DISCOVERY_BASE_COMMIT, SEO_DISCOVERY_SOURCE_COMMIT):
            subprocess.run(['git', '--no-replace-objects', '-C', str(REPO), 'merge-base',
                            '--is-ancestor', commit, 'refs/remotes/origin/develop'], check=True)
        for row in spec['files']:
            before = self.git_file(SEO_DISCOVERY_BASE_COMMIT, row['source'])
            after = self.git_file(SEO_DISCOVERY_SOURCE_COMMIT, row['source'])
            self.assertEqual(row['git_sha256'], preview.sha(after))
            if row['operation'] == 'overlay':
                self.assertEqual(after, preview.reconcile(before, row['edits']))
                self.assertNotEqual(row['before'], preview.sha(before))
            else:
                self.assertEqual(row['before'], preview.sha(before))
                self.assertEqual(row['expected_after'], preview.sha(after))

    def test_both_market_dependency_pins_have_the_reviewed_interface(self):
        for commit, expected in zip((
                'e6773c7bf4c130053180b54d23c32a0b2c3d6bdb',
                '2a7e0f10246831d72e2bc91ef0dd0aacffc9045c',
        ), SEO_DISCOVERY_DEPENDENCY[1], strict=True):
            source = self.git_file(commit, 'website/app/Support/InternationalMarket.php')
            self.assertEqual(expected, preview.sha(source))
            for member in (b'const LANGUAGES', b'const PAGES',
                           b'function publishedLocales()', b'function content(', b'function url('):
                self.assertIn(member, source)


if __name__ == '__main__':
    unittest.main()
