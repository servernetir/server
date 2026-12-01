"""Test the eight exact dictionary scopes on disposable application trees."""

from collections import Counter
import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import (
    MAX_BLOB, PROFILE_NAMES, canonical, checked_candidates, load_bundle,
    profile, reproduce, sha, validate_metadata, validate_scope,
)
from delegated_authorization import MODE as DELEGATED
from localization_dictionary_completion_scope import (
    MANIFEST_COMMIT, SOURCE_COMMIT, RELEASES, ROLLOUT, OVERLAY_COUNTS,
    expected_rows, expected_profile,
)
from release_operator import identity, approval_for
from transaction import (
    ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope,
)

REPO = Path(__file__).resolve().parents[2]
PREIMAGE = '2a7e0f10246831d72e2bc91ef0dd0aacffc9045c'


def metadata(release):
    folder = REPO / 'scripts/releases' / release
    enrolled = profile(release)
    manifest = (folder/'manifest.json').read_bytes()
    overlay = (folder/'reconciliation-overlays.json').read_bytes()
    rows, overlays = validate_metadata(manifest, overlay, enrolled)
    return enrolled, manifest, overlay, rows, overlays


class LocalizationDictionaryCompletionTest(unittest.TestCase):
    def test_exact_profiles_and_no_overlapping_scope(self):
        all_rows = []
        self.assertEqual(len(RELEASES), 8)
        self.assertTrue(set(RELEASES).issubset(PROFILE_NAMES))
        for release in RELEASES:
            enrolled, manifest, _, rows, overlays = metadata(release)
            self.assertEqual(enrolled, expected_profile(release))
            self.assertEqual(rows, expected_rows(release))
            self.assertEqual(enrolled['manifest_commit'], MANIFEST_COMMIT)
            self.assertEqual(enrolled['git_source_commit'], SOURCE_COMMIT)
            self.assertFalse(json.loads(manifest)['deployment_authorized'])
            self.assertEqual(len(rows), 11 if release == RELEASES[-1] else 31)
            self.assertEqual(
                validate_transaction_scope(rows, release=release),
                [{k: row[k] for k in ('destination', 'before', 'after')} for row in rows],
            )
            self.assertEqual(
                {k: len(v['edits']) for k,v in overlays.items()},
                OVERLAY_COUNTS if release == RELEASES[-1] else {},
            )
            for row in rows:
                self.assertRegex(row['source'], r'^website/lang/(fa|en|tr|ru|az|fr|ar)/[A-Za-z0-9_-]+\.php$')
                self.assertEqual(row['destination'], row['source'].replace('website/', 'servernet_app/', 1))
            all_rows.extend(rows)
        self.assertEqual(len(all_rows), 228)
        self.assertEqual(len({row['destination'] for row in all_rows}), 228)
        self.assertEqual(Counter(row['operation'] for row in all_rows), {'add': 212, 'replace': 13, 'overlay': 3})
        self.assertEqual({row['source'].split('/')[2] for row in all_rows}, {'fa','en','tr','ru','az','fr','ar'})
        with self.assertRaises(ReleaseError):
            profile('localization-dictionaries-20261202-09')

    def test_mutation_cannot_change_exact_destination_operation_or_pin(self):
        for release in RELEASES:
            enrolled, manifest, overlay, rows, overlays = metadata(release)
            changed = [
                rows[:-1], list(reversed(rows)),
                [rows[0] | {'after': '0'*64}, *rows[1:]],
                [rows[0] | {'destination': 'servernet_app/routes/web.php'}, *rows[1:]],
                [rows[0] | {'operation': 'overlay'}, *rows[1:]],
                [rows[0] | {'before': '1'*64}, *rows[1:]],
            ]
            for candidate in changed:
                with self.assertRaisesRegex(ReleaseError, 'invalid_dictionary_completion_transaction_scope'):
                    validate_transaction_scope(candidate, release=release)
                with self.assertRaisesRegex(ReleaseError, 'unexpected_dictionary_completion_scope'):
                    validate_scope(candidate, enrolled)
                raw = canonical(json.loads(manifest) | {'files': candidate})
                with self.assertRaises(ReleaseError):
                    validate_metadata(raw, overlay, enrolled)
                with self.assertRaisesRegex(ReleaseError, 'unexpected_dictionary_completion_profile'):
                    validate_metadata(raw, overlay, enrolled | {'manifest_sha256': sha(raw)})
            tampered = copy.deepcopy(enrolled)
            tampered['git_blobs'][0]['sha256'] = '2'*64
            with self.assertRaisesRegex(ReleaseError, 'unexpected_dictionary_completion_profile'):
                validate_metadata(manifest, overlay, tampered)
            wrong = RELEASES[(RELEASES.index(release)+1) % len(RELEASES)]
            with self.assertRaisesRegex(ReleaseError, 'invalid_dictionary_completion_transaction_scope'):
                validate_transaction_scope(rows, release=wrong)
            if overlays:
                modified = copy.deepcopy(overlays)
                modified[next(iter(modified))]['edits'][0]['new'] += ' '
                raw = canonical(modified)
                with self.assertRaises(ReleaseError):
                    validate_metadata(manifest, raw, enrolled)
                with self.assertRaisesRegex(ReleaseError, 'unexpected_dictionary_completion_profile'):
                    validate_metadata(manifest, raw, enrolled | {'overlay_sha256': sha(raw)})

    def test_exact_rollout_preserves_gates_and_previous_signed_fallback(self):
        for release in RELEASES:
            enrolled, manifest, _, rows, _ = metadata(release)
            path = Path(release+'-'+'1'*24)
            plan = identity(enrolled, path, manifest, b'fixture-key', rows)
            self.assertEqual(plan['rollout_contract'], ROLLOUT)
            self.assertFalse(plan['activation_included'])
            approval = approval_for(plan, 'apply', 600, 2000000000)
            self.assertTrue(approval['dictionary_only_preserve_live_locale_gates_confirmed_by_owner'])
            with self.assertRaisesRegex(ReleaseError, 'invalid_dictionary_completion_rollout'):
                approval_for(plan | {'rollout_contract':'changed'}, 'apply', 600, 2000000000)
            delegated = identity(enrolled, path, manifest, None, rows, {'mode': DELEGATED})
            window = approval_for(delegated, 'apply', 600, 2000000000)
            self.assertEqual(window['rollout_contract'], ROLLOUT)
            self.assertFalse(window['activation_included'])
            self.assertFalse(any(k.endswith('_confirmed_by_owner') for k in window))

    def test_real_git_capsules_and_source_only_transactions(self):
        # The first seven releases contain exact additions and replacement
        # preimages matching the previously enrolled initial locale stage.
        # Test all new-language paths in isolated roots, not production.
        for release in RELEASES:
            enrolled, manifest, _, rows, overlays = metadata(release)
            with TemporaryDirectory(prefix='locale-capsule-') as tmp:
                root = Path(tmp).resolve()
                capsule = root/'capsule'
                self.assertEqual(assemble(REPO, capsule, enrolled), len(rows))
                m, r, o, sources = load_bundle(capsule, enrolled)
                self.assertEqual((m,r,o), (manifest,rows,overlays))
                self.assertEqual([sha(s) for s in sources], [p['sha256'] for p in enrolled['git_blobs']])
                if release == RELEASES[-1]:
                    # The three base UI overlays have independently observed
                    # live-only preimages; the actual operator must verify
                    # their exact full before/after hashes. Test their literal
                    # edits reversibly on unrelated disposable bytes here.
                    for entry in overlays.values():
                        old = b'\n'.join(e['old'].encode() for e in entry['edits'])
                        new = b'\n'.join(e['new'].encode() for e in entry['edits'])
                        fixture = {'source_sha256':sha(old),'proposed_sha256':sha(new),'edits':entry['edits']}
                        self.assertEqual(reproduce(old, fixture), new)
                    continue
                home = root/'home'
                home.mkdir(mode=0o700)
                backups = home/'deploy-backups'
                backups.mkdir(mode=0o700)
                state = backups/'web-release-executor'/'fixture'
                state.parent.mkdir(mode=0o700)
                state.mkdir(mode=0o700)
                originals = {}
                for row in rows:
                    target = home/row['destination']
                    target.parent.mkdir(parents=True, exist_ok=True)
                    if row['operation'] == 'replace':
                        original = integration_blob(REPO, PREIMAGE, row['source'], MAX_BLOB)
                        self.assertEqual(sha(original), row['before'])
                        target.write_bytes(original)
                        target.chmod(0o640)
                        originals[row['destination']] = original
                for relative in SHARED:
                    lock = home/relative
                    lock.parent.mkdir(parents=True, exist_ok=True)
                    lock.touch(mode=0o600)
                with shared_locks(home):
                    candidates = checked_candidates(home, rows, overlays, sources)
                    self.assertEqual(install(home,state,rows,candidates,release=release)['status'],
                                     'installed_pending_activation_and_http')
                for row, data in zip(rows,sources,strict=True):
                    self.assertEqual((home/row['destination']).read_bytes(),data)
                with shared_locks(home):
                    self.assertEqual(rollback(home,state,rows,release=release)['status'],
                                     'rolled_back_pending_activation_and_http')
                for row in rows:
                    target = home/row['destination']
                    if row['destination'] in originals:
                        self.assertEqual(target.read_bytes(),originals[row['destination']])
                        self.assertEqual(target.stat().st_mode & 0o777, 0o640)
                    else:
                        self.assertFalse(target.exists())


if __name__ == '__main__':
    unittest.main()
