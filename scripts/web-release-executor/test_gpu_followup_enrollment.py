"""Offline exact scope and published-source tests; no production snapshots or calls."""

from collections import Counter
import copy
import difflib
import json
from pathlib import Path
import re
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import MAX_BLOB, canonical, load_bundle, profile, sha, validate_metadata
from gpu_followup_scope import (
    GPU_FAQ_MORE_RELEASE, GPU_IDLE_RETENTION_RELEASE, GPU_DISCLOSURE_FINAL_RELEASE, GPU_FOLLOWUP_RELEASES,
    OVERLAY_COUNTS, FINAL_OVERLAY_COUNTS, expected_profile, expected_rows, rollout,
)
from release_operator import approval_for, identity
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FAQ_BASE = 'f67e8e5535f95349bb559892892b2549e5ee96f3'
IDLE_BASE = 'aaf91f251c12502b26fd84a3b3da3f5e3d47efd3'


def metadata(release):
    folder = REPO / 'scripts/releases' / release
    return (folder / 'manifest.json').read_bytes(), (folder / 'reconciliation-overlays.json').read_bytes()


def delta(before, after):
    a, b = before.splitlines(keepends=True), after.splitlines(keepends=True)
    ops = difflib.SequenceMatcher(None, a, b, autojunk=False).get_opcodes()
    return (Counter(x for tag, i, j, k, l in ops if tag != 'equal' for x in a[i:j]),
            Counter(x for tag, i, j, k, l in ops if tag != 'equal' for x in b[k:l]))


class GpuFollowupEnrollmentTest(unittest.TestCase):
    def test_exact_profiles_and_metadata(self):
        for release in GPU_FOLLOWUP_RELEASES:
            enrolled = profile(release)
            self.assertEqual(enrolled, expected_profile(release))
            manifest, overlay = metadata(release)
            rows, overlays = validate_metadata(manifest, overlay, enrolled)
            self.assertEqual(rows, expected_rows(release))
            self.assertFalse(json.loads(manifest)['deployment_authorized'])
            self.assertEqual(validate_transaction_scope(rows, release=release),
                             [{k: row[k] for k in ('destination', 'before', 'after')} for row in rows])
            if release == GPU_FAQ_MORE_RELEASE:
                self.assertEqual(overlays, {})
                self.assertEqual([r['source'] for r in rows],
                                 [f'website/lang/{l}/gpu.php' for l in ('az', 'ru', 'ar', 'fr')])
                self.assertTrue(all(r['operation'] == 'replace' for r in rows))
            elif release == GPU_IDLE_RETENTION_RELEASE:
                self.assertEqual(Counter(r['operation'] for r in rows),
                                 {'add': 10, 'replace': 3, 'overlay': 6})
                self.assertEqual({p: len(e['edits']) for p, e in overlays.items()}, OVERLAY_COUNTS)
                self.assertEqual(rows[0]['destination'], 'servernet_app/config/gpu_idle.php')
            else:
                self.assertEqual(Counter(r['operation'] for r in rows), {'replace': 7, 'overlay': 1})
                self.assertEqual({p: len(e['edits']) for p, e in overlays.items()}, FINAL_OVERLAY_COUNTS)

    def test_metadata_and_transaction_tampering_fail_closed(self):
        for release in GPU_FOLLOWUP_RELEASES:
            enrolled = profile(release)
            raw, overlays = metadata(release)
            rows, _ = validate_metadata(raw, overlays, enrolled)
            for mutation in (
                lambda r: r[:-1], lambda r: r[::-1],
                lambda r: [r[0] | {'after': '0' * 64}, *r[1:]],
                lambda r: [r[0] | {'destination': 'servernet_app/config/app.php'}, *r[1:]],
                lambda r: [r[0] | {'source': 'website/config/app.php'}, *r[1:]],
                lambda r: [r[0] | {'operation': 'add' if r[0]['operation'] != 'add' else 'replace'}, *r[1:]],
            ):
                changed = mutation(copy.deepcopy(rows))
                with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_followup_transaction_scope'):
                    validate_transaction_scope(changed, release=release)
                with self.assertRaises(ReleaseError):
                    install(Path('/unused-home'), Path('/unused-state'), changed, [], release=release)
                with self.assertRaises(ReleaseError):
                    rollback(Path('/unused-home'), Path('/unused-state'), changed, release=release)
                edited = json.loads(raw) | {'files': changed}
                with self.assertRaises(ReleaseError):
                    validate_metadata(canonical(edited), overlays, enrolled)
                with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_followup_profile'):
                    validate_metadata(canonical(edited), overlays,
                                      enrolled | {'manifest_sha256': sha(canonical(edited))})
            bad = canonical({'foreign': {'edits': []}})
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, bad, enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_followup_profile'):
                validate_metadata(raw, bad, enrolled | {'overlay_sha256': sha(bad)})

    def test_exact_release_contracts_and_signed_fallback(self):
        for release in GPU_FOLLOWUP_RELEASES:
            enrolled = profile(release)
            raw, _ = metadata(release)
            plan = identity(enrolled, Path(release+'-'+'1'*24), raw, b'fixture-key', expected_rows(release))
            self.assertEqual(plan['rollout_contract'], rollout(release))
            self.assertFalse(plan['activation_included'])
            window = approval_for(plan, 'apply', 600, 2000000000)
            self.assertFalse(window['activation_included'])
            self.assertEqual(window['plan_sha256'], sha(canonical(plan)))
            with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_followup_rollout'):
                approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_all_overlays_are_only_the_reviewed_idle_feature_delta(self):
        release = GPU_IDLE_RETENTION_RELEASE
        enrolled = profile(release)
        manifest, raw = metadata(release)
        rows, overlays = validate_metadata(manifest, raw, enrolled)
        for row, pin in zip(rows, enrolled['git_blobs'], strict=True):
            path = row['source']
            source = integration_blob(REPO, enrolled['git_source_commit'], path, MAX_BLOB)
            self.assertEqual(sha(source), pin['sha256'])
            if row['operation'] != 'overlay':
                self.assertEqual(row['after'], pin['sha256'])
                if row['operation'] == 'replace':
                    self.assertEqual(sha(integration_blob(REPO, IDLE_BASE, path, MAX_BLOB)), row['before'])
                continue
            original = integration_blob(REPO, IDLE_BASE, path, MAX_BLOB)
            expected = delta(original.decode(), source.decode())
            removed, added = Counter(), Counter()
            for edit in overlays[path]['edits']:
                left, right = delta(edit['old'], edit['new'])
                removed.update(left)
                added.update(right)
                # All anchors come from the reviewed source except one context
                # where the unrelated dedicated GPU branch is absent in live.
                if edit['old'] not in original.decode() or edit['new'] not in source.decode():
                    self.assertEqual(path, 'website/app/Services/Cloud/CloudProvisioner.php')
                    self.assertIn("gpu_idle_retention.closed_at", edit['new'])
                    self.assertNotIn('RobotGpuSales', edit['new'])
            self.assertEqual((removed, added), expected, path)
        config = integration_blob(REPO, enrolled['git_source_commit'], 'website/config/gpu_idle.php', MAX_BLOB)
        self.assertIn(b"env('GPU_IDLE_RETENTION_ENABLED', false)", config)
        self.assertIn(b"env('GPU_IDLE_RETENTION_ENFORCE', false)", config)

    def test_four_reviewed_dictionaries_install_and_rollback(self):
        release = GPU_FAQ_MORE_RELEASE
        enrolled = profile(release)
        raw, overlay = metadata(release)
        rows, _ = validate_metadata(raw, overlay, enrolled)
        old, new = [], []
        for row in rows:
            before = integration_blob(REPO, FAQ_BASE, row['source'], MAX_BLOB)
            after = integration_blob(REPO, enrolled['git_source_commit'], row['source'], MAX_BLOB)
            self.assertEqual(sha(before), row['before'])
            self.assertEqual(sha(after), row['after'])
            def keys(blob):
                return dict(re.findall(rb"(?m)^    '([^']+)' => (.*),$", blob))
            p, q = keys(before), keys(after)
            self.assertEqual(list(p), list(q))
            self.assertEqual({k for k in p if p[k] != q[k]}, {b'continue_note', b'faq5_a', b'faq6_q', b'faq6_a'})
            old.append(before)
            new.append(after)
        with TemporaryDirectory(prefix='gpu-faq-followup-') as tmp:
            home = Path(tmp).resolve()
            backups = home/'deploy-backups'
            backups.mkdir(mode=0o700)
            state = backups/'web-release-executor'/'fixture'
            state.parent.mkdir(mode=0o700)
            state.mkdir(mode=0o700)
            for row, before in zip(rows, old, strict=True):
                target = home/row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(before)
                target.chmod(0o640)
            for relative in SHARED:
                lock = home/relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            with shared_locks(home):
                self.assertEqual(install(home, state, rows, new, release=release)['status'],
                                 'installed_pending_activation_and_http')
            for row, after in zip(rows, new, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), after)
            with shared_locks(home):
                self.assertEqual(rollback(home, state, rows, release=release)['status'],
                                 'rolled_back_pending_activation_and_http')
            for row, before in zip(rows, old, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), before)
                self.assertEqual((home/row['destination']).stat().st_mode & 0o777, 0o640)

    def test_final_disclosure_changes_only_wording_and_pilot_gpu_markup(self):
        release = GPU_DISCLOSURE_FINAL_RELEASE
        enrolled = profile(release)
        raw, overlay = metadata(release)
        rows, overlays = validate_metadata(raw, overlay, enrolled)
        for row, pin in zip(rows, enrolled['git_blobs'], strict=True):
            path = row['source']
            candidate = integration_blob(REPO, enrolled['git_source_commit'], path, MAX_BLOB)
            self.assertEqual(sha(candidate), pin['sha256'])
            if row['operation'] == 'replace':
                before = integration_blob(REPO, '29e2b59ba3ee3a3101d5abe448a55e07260d7271', path, MAX_BLOB)
                self.assertEqual(sha(before), row['before'])
                self.assertEqual(sha(candidate), row['after'])
                def entries(blob):
                    return dict(re.findall(rb"(?m)^    '([^']+)' => (.*),$", blob))
                a, b = entries(before), entries(candidate)
                self.assertEqual(list(a), list(b))
                self.assertEqual({k for k in a if a[k] != b[k]},
                                 {b'policy', b'hourly_policy', b'confirm_off', b'email_body'})
                self.assertEqual(set(re.findall(rb':([a-z_]+)', b[b'email_body'])), {b'service', b'deadline'})
            else:
                original = integration_blob(REPO, '9de277db1f04cc8687eeeac35c5e781a5ecb9c37', path, MAX_BLOB)
                expected = delta(original.decode(), candidate.decode())
                removed, added = Counter(), Counter()
                for edit in overlays[path]['edits']:
                    self.assertIn(edit['old'], original.decode())
                    self.assertIn(edit['new'], candidate.decode())
                    left, right = delta(edit['old'], edit['new'])
                    removed.update(left)
                    added.update(right)
                self.assertEqual((removed, added), expected)

    def test_capsule_assembler_exports_only_pinned_regular_git_objects(self):
        for release in GPU_FOLLOWUP_RELEASES:
            with TemporaryDirectory(prefix='gpu-followup-') as tmp:
                enrolled = profile(release)
                output = Path(tmp).resolve()/'capsule'
                self.assertEqual(assemble(REPO, output, enrolled), len(enrolled['git_blobs']))
                manifest, rows, overlays, sources = load_bundle(output, enrolled)
                self.assertEqual(manifest, metadata(release)[0])
                self.assertEqual(rows, expected_rows(release))
                self.assertEqual([sha(s) for s in sources], [p['sha256'] for p in enrolled['git_blobs']])


if __name__ == '__main__':
    unittest.main()
