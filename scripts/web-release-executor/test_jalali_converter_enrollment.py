"""Verify the independently pinned public calendar release on disposable files."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import MAX_BLOB, canonical, load_bundle, profile, reproduce, sha, validate_metadata
from jalali_converter_scope import (
    JALALI_CONVERTER_RELEASE as RELEASE, JALALI_CONVERTER_ROLLOUT,
    MANIFEST_COMMIT, SOURCE_COMMIT, PREIMAGE_COMMIT, expected_rows, expected_profile,
)
from release_operator import identity, approval_for
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / RELEASE


def date_block(data, source):
    indent, quote = ((b'                ', b"'") if source.endswith('/config/webtools.php')
                     else (b'    ', b'"'))
    first = indent + quote + b'jalali-converter' + quote + b' => [\n'
    next_entry = indent + quote + b'timestamp-converter' + quote + b' => [\n'
    assert data.count(first) == data.count(next_entry) == 1
    start = data.index(first)
    end = data.index(next_entry, start)
    return data[start:end]


class JalaliConverterEnrollmentTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlay = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.overlay, self.enrolled)

    def test_exact_profile_metadata_and_transaction(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual([row['operation'] for row in self.rows], ['replace', 'overlay', 'overlay'])
        self.assertEqual([len(entry['edits']) for entry in self.overlays.values()], [1, 1])
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(validate_transaction_scope(self.rows, release=RELEASE),
                         [{k: row[k] for k in ('destination', 'before', 'after')} for row in self.rows])
        for release in (None, 'seo-discovery-source-20261130', 'another-release'):
            with self.assertRaises(ReleaseError):
                validate_transaction_scope(self.rows, release=release)

    def test_mutation_never_extends_scope_or_changes_pins(self):
        for rows in (
            self.rows[:-1], self.rows[::-1],
            [self.rows[0] | {'after': '0' * 64}, *self.rows[1:]],
            [self.rows[0], self.rows[1] | {'destination': 'servernet_app/resources/content/other.php'}, self.rows[2]],
            [self.rows[0], self.rows[1] | {'operation': 'replace'}, self.rows[2]],
            [self.rows[0], self.rows[1] | {'before': '1' * 64}, self.rows[2]],
        ):
            with self.assertRaisesRegex(ReleaseError, 'invalid_jalali_converter_transaction_scope'):
                validate_transaction_scope(rows, release=RELEASE)
            raw = canonical(json.loads(self.manifest) | {'files': rows})
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, self.overlay, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_jalali_converter_profile'):
                validate_metadata(raw, self.overlay, self.enrolled | {'manifest_sha256': sha(raw)})
        overlays = copy.deepcopy(self.overlays)
        overlays[self.rows[1]['source']]['edits'][0]['new'] += ' '
        raw = canonical(overlays)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest, raw, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_jalali_converter_profile'):
            validate_metadata(self.manifest, raw, self.enrolled | {'overlay_sha256': sha(raw)})

    def test_existing_signed_fallback_and_new_exact_rollout(self):
        plan = identity(self.enrolled, Path(RELEASE+'-'+'1'*24), self.manifest,
                        b'fixture-key', self.rows)
        self.assertEqual(plan['rollout_contract'], JALALI_CONVERTER_ROLLOUT)
        self.assertEqual(plan['manifest_commit'], MANIFEST_COMMIT)
        self.assertFalse(plan['activation_included'])
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(approval['jalali_converter_only_preserve_live_locale_gates_confirmed_by_owner'])
        self.assertEqual(approval['plan_sha256'], sha(canonical(plan)))
        with self.assertRaisesRegex(ReleaseError, 'invalid_jalali_converter_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def candidates(self):
        before, after = [], []
        for row, pin in zip(self.rows, self.enrolled['git_blobs'], strict=True):
            old = integration_blob(REPO, PREIMAGE_COMMIT, row['source'], MAX_BLOB)
            source = integration_blob(REPO, SOURCE_COMMIT, row['source'], MAX_BLOB)
            self.assertEqual(sha(old), row['before'])
            self.assertEqual(sha(source), pin['sha256'])
            if row['operation'] == 'overlay':
                edit, = self.overlays[row['source']]['edits']
                self.assertEqual(edit['old'].encode(), date_block(old, row['source']))
                self.assertEqual(edit['new'].encode(), date_block(source, row['source']))
                candidate = reproduce(old, self.overlays[row['source']])
                self.assertEqual(candidate.replace(edit['new'].encode(), edit['old'].encode()), old)
            else:
                candidate = source
            self.assertEqual(sha(candidate), row['after'])
            before.append(old)
            after.append(candidate)
        return before, after

    def test_overlays_preserve_every_unrelated_byte_and_transaction_rolls_back(self):
        before, after = self.candidates()
        with TemporaryDirectory(prefix='jalali-converter-') as tmp:
            home = Path(tmp).resolve()
            backups = home/'deploy-backups'
            backups.mkdir(mode=0o700)
            state = backups/'web-release-executor'/'fixture'
            state.parent.mkdir(mode=0o700)
            state.mkdir(mode=0o700)
            for row, data in zip(self.rows, before, strict=True):
                target = home/row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(data)
                target.chmod(0o640)
            for relative in SHARED:
                lock = home/relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            with shared_locks(home):
                self.assertEqual(install(home, state, self.rows, after, release=RELEASE)['status'],
                                 'installed_pending_activation_and_http')
            for row, data in zip(self.rows, after, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), data)
            with shared_locks(home):
                self.assertEqual(rollback(home, state, self.rows, release=RELEASE)['status'],
                                 'rolled_back_pending_activation_and_http')
            for row, data in zip(self.rows, before, strict=True):
                target = home/row['destination']
                self.assertEqual(target.read_bytes(), data)
                self.assertEqual(target.stat().st_mode & 0o777, 0o640)

    def test_assembler_exports_only_pinned_regular_git_objects(self):
        with TemporaryDirectory(prefix='jalali-capsule-') as tmp:
            capsule = Path(tmp).resolve()/'capsule'
            self.assertEqual(assemble(REPO, capsule, self.enrolled), 3)
            manifest, rows, overlays, sources = load_bundle(capsule, self.enrolled)
            self.assertEqual(manifest, self.manifest)
            self.assertEqual(rows, self.rows)
            self.assertEqual(overlays, self.overlays)
            self.assertEqual([sha(s) for s in sources], [pin['sha256'] for pin in self.enrolled['git_blobs']])


if __name__ == '__main__':
    unittest.main()
