"""Verify every owner-requested parts page follow-up: exact pins, chaining and rollback."""

import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import git, integration_blob
from bundle import MAX_BLOB, PROFILE_NAMES, canonical, checked_candidates, profile, sha, validate_metadata
from parts_product_page_scope import (
    FOLLOWUPS, PARTS_PAGE_RELEASE, PARTS_PAGE_RELEASES, PARTS_PAGE_ROLLOUT, profile_for, rows_for,
)
from release_operator import approval_for, identity
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
ALLOWED = ('servernet_app/lang/', 'servernet_app/resources/views/', 'public_html/assets/')


def installed_after(release):
    """Destination -> hash after every earlier parts page release, in order."""
    state = {}
    for earlier in PARTS_PAGE_RELEASES[:PARTS_PAGE_RELEASES.index(release)]:
        for row in rows_for(earlier):
            state[row['destination']] = row['after']
    return state


class PartsPageFollowupsTest(unittest.TestCase):
    def test_registry_is_ordered_and_profiles_are_enrolled(self):
        self.assertEqual(PARTS_PAGE_RELEASES[0], PARTS_PAGE_RELEASE)
        self.assertIn('parts-product-page-stroke-20261206', FOLLOWUPS)
        self.assertEqual(len(set(PARTS_PAGE_RELEASES)), len(PARTS_PAGE_RELEASES))
        for release in PARTS_PAGE_RELEASES:
            self.assertEqual(PROFILE_NAMES[release], release + '-profile.json')
            self.assertEqual(profile(release), profile_for(release))

    def test_each_followup_is_exact_chained_and_tamper_evident(self):
        for release in FOLLOWUPS:
            with self.subTest(release=release):
                folder = REPO/'scripts/releases'/release
                manifest = (folder/'manifest.json').read_bytes()
                raw = (folder/'reconciliation-overlays.json').read_bytes()
                enrolled = profile(release)
                rows, overlays = validate_metadata(manifest, raw, enrolled)
                self.assertEqual(rows, rows_for(release))
                self.assertEqual(overlays, {})
                previous = installed_after(release)
                for row in rows:
                    self.assertEqual(row['operation'], 'replace')
                    self.assertTrue(row['destination'].startswith(ALLOWED))
                    # A follow-up only replaces what earlier parts page releases installed.
                    self.assertEqual(previous[row['destination']], row['before'])
                for mutate in (lambda m: m.update(deployment_authorized=True),
                               lambda m: m['files'][0].update(destination='servernet_app/config/app.php'),
                               lambda m: m['files'][-1].update(after='1'*64),
                               lambda m: m['files'].reverse()):
                    obj = json.loads(manifest)
                    mutate(obj)
                    with self.assertRaises(ReleaseError):
                        validate_metadata(canonical(obj), raw, enrolled)
                with self.assertRaises(ReleaseError):
                    validate_metadata(manifest, canonical({'unexpected': []}), enrolled)
                with self.assertRaisesRegex(ReleaseError, 'invalid_parts_page_transaction_scope'):
                    validate_transaction_scope(rows[:-1], release=release)
                # Another release's profile can never authorize these rows.
                with self.assertRaises(ReleaseError):
                    validate_metadata(manifest, raw, profile(PARTS_PAGE_RELEASE))

    def test_plans_stay_presentation_only(self):
        for release in FOLLOWUPS:
            enrolled = profile(release)
            manifest = (REPO/'scripts/releases'/release/'manifest.json').read_bytes()
            plan = identity(enrolled, Path(release+'-'+'1'*24), manifest, b'fixture-key', rows_for(release))
            self.assertEqual(plan['rollout_contract'], PARTS_PAGE_ROLLOUT)
            approval = approval_for(plan, 'apply', 120, 2000000000)
            self.assertTrue(approval['parts_product_page_presentation_only_approved_by_owner'])
            self.assertFalse(approval['activation_included'])

    def test_pinned_git_inputs_install_and_rollback(self):
        for release in FOLLOWUPS:
            with self.subTest(release=release):
                spec = FOLLOWUPS[release]
                git(REPO, 'merge-base', '--is-ancestor', spec['manifest_commit'], 'HEAD')
                git(REPO, 'merge-base', '--is-ancestor', spec['source_commit'], 'refs/remotes/origin/develop')
                rows = rows_for(release)
                old = [integration_blob(REPO, spec['source_base'], r['source'], MAX_BLOB) for r in rows]
                new = [integration_blob(REPO, spec['source_commit'], r['source'], MAX_BLOB) for r in rows]
                self.assertEqual([sha(b) for b in old], [r['before'] for r in rows])
                self.assertEqual([sha(b) for b in new], [r['after'] for r in rows])
                self.assertTrue(all(b'<?' not in b for b in new))
                with TemporaryDirectory() as temp:
                    home = Path(temp).resolve()
                    state = home/'deploy-backups/web-release-executor/fixture'
                    state.mkdir(parents=True, mode=0o700)
                    (home/'deploy-backups').chmod(0o700)
                    state.parent.chmod(0o700)
                    for row, data in zip(rows, old, strict=True):
                        dest = home/row['destination']
                        dest.parent.mkdir(parents=True, exist_ok=True)
                        dest.write_bytes(data)
                        dest.chmod(0o640)
                    for rel in SHARED:
                        lock = home/rel
                        lock.parent.mkdir(parents=True, exist_ok=True)
                        lock.touch(mode=0o600)
                    candidates = checked_candidates(home, rows, {}, new)
                    with shared_locks(home):
                        result = install(home, state, rows, candidates, release=release)
                    self.assertEqual(result['files'], len(rows))
                    self.assertEqual([(home/r['destination']).read_bytes() for r in rows], new)
                    with shared_locks(home):
                        rollback(home, state, rows, release=release)
                    self.assertEqual([(home/r['destination']).read_bytes() for r in rows], old)


if __name__ == '__main__':
    unittest.main()
