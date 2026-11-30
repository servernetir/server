"""Exercise the exact FAQ language-only release with no production operations."""

import copy
import json
from pathlib import Path
import re
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import MAX_BLOB, canonical, load_bundle, profile, sha, validate_metadata
from gpu_storage_faq_scope import (
    GPU_STORAGE_FAQ_BASE_COMMIT, GPU_STORAGE_FAQ_MANIFEST_COMMIT,
    GPU_STORAGE_FAQ_RELEASE, GPU_STORAGE_FAQ_SOURCE_COMMIT,
    expected_profile, expected_rows,
)
from release_operator import GPU_STORAGE_FAQ_ROLLOUT, approval_for, identity
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope


REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO / 'scripts/releases' / GPU_STORAGE_FAQ_RELEASE
MANIFEST = (FOLDER / 'manifest.json').read_bytes()
OVERLAYS = (FOLDER / 'reconciliation-overlays.json').read_bytes()


class GpuStorageFaqEnrollmentTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(GPU_STORAGE_FAQ_RELEASE)
        self.rows, self.overlays = validate_metadata(MANIFEST, OVERLAYS, self.enrolled)

    def test_three_and_only_three_public_dictionary_replacements(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(self.overlays, {})
        self.assertFalse(json.loads(MANIFEST)['deployment_authorized'])
        self.assertEqual(
            [(row['source'], row['destination'], row['operation']) for row in self.rows],
            [(f'website/lang/{locale}/gpu.php', f'servernet_app/lang/{locale}/gpu.php', 'replace')
             for locale in ('fa', 'en', 'tr')],
        )
        self.assertEqual(validate_transaction_scope(self.rows, release=GPU_STORAGE_FAQ_RELEASE),
                         [{key: row[key] for key in ('destination', 'before', 'after')} for row in self.rows])

    def test_modified_metadata_cannot_re_enroll_itself(self):
        for change in (
                lambda m: m.update(deployment_authorized=True),
                lambda m: m['files'][0].update(destination='servernet_app/config/gpu_idle.php'),
                lambda m: m['files'][0].update(before='1' * 64),
                lambda m: m['files'][-1].update(after='2' * 64),
                lambda m: m['files'].append(copy.deepcopy(m['files'][0])),
        ):
            edited = json.loads(MANIFEST)
            change(edited)
            raw = canonical(edited)
            with self.assertRaises(ReleaseError):
                validate_metadata(raw, OVERLAYS, self.enrolled)
            with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_storage_faq_profile'):
                validate_metadata(raw, OVERLAYS, self.enrolled | {'manifest_sha256': sha(raw)})
        edited_overlay = canonical({'website/lang/fa/gpu.php': {'edits': []}})
        with self.assertRaises(ReleaseError):
            validate_metadata(MANIFEST, edited_overlay, self.enrolled)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_gpu_storage_faq_profile'):
            validate_metadata(MANIFEST, edited_overlay, self.enrolled | {'overlay_sha256': sha(edited_overlay)})

    def test_prepare_install_and_rollback_have_same_exact_order_and_digests(self):
        modified = [
            self.rows[:-1], self.rows[::-1],
            [self.rows[0] | {'operation': 'add', 'before': None}, *self.rows[1:]],
            [self.rows[0] | {'source': 'website/lang/fa/ui.php'}, *self.rows[1:]],
            [self.rows[0] | {'destination': 'servernet_app/lang/fr/gpu.php'}, *self.rows[1:]],
            [self.rows[0] | {'before': '1' * 64}, *self.rows[1:]],
            [self.rows[0] | {'after': '2' * 64}, *self.rows[1:]],
            [*self.rows, self.rows[0]],
        ]
        for rows in modified:
            with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_storage_faq_transaction_scope'):
                validate_transaction_scope(rows, release=GPU_STORAGE_FAQ_RELEASE)
            with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_storage_faq_transaction_scope'):
                install(Path('/unused-home'), Path('/unused-state'), rows, [], release=GPU_STORAGE_FAQ_RELEASE)
            with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_storage_faq_transaction_scope'):
                rollback(Path('/unused-home'), Path('/unused-state'), rows, release=GPU_STORAGE_FAQ_RELEASE)

    def test_owner_approval_is_bound_to_this_text_only_plan(self):
        state = Path(GPU_STORAGE_FAQ_RELEASE + '-' + '1' * 24)
        plan = identity(self.enrolled, state, MANIFEST, b'fixture-signer', self.rows)
        self.assertEqual(plan['rollout_contract'], GPU_STORAGE_FAQ_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        approval = approval_for(plan, 'apply', 600, 2000000000)
        self.assertTrue(approval['gpu_storage_faq_three_dictionaries_only_no_activation_confirmed_by_owner'])
        self.assertEqual(approval['plan_sha256'], sha(canonical(plan)))
        self.assertFalse(approval['activation_included'])
        self.assertNotIn('gpu_storage_faq_three_dictionaries_only_no_activation_confirmed_by_owner',
                         approval_for(plan, 'rollback', 600, 2000000000))
        with self.assertRaisesRegex(ReleaseError, 'invalid_gpu_storage_faq_rollout'):
            approval_for(plan | {'rollout_contract': 'changed'}, 'apply', 600, 2000000000)

    def test_pinned_git_sources_and_exact_install_rollback_on_disposable_home(self):
        # Actual preimages are public, reviewed Git dictionaries, not production
        # data. The release scope cannot include another live file.
        self.assertEqual(integration_blob(REPO, GPU_STORAGE_FAQ_MANIFEST_COMMIT,
                                          f'scripts/releases/{GPU_STORAGE_FAQ_RELEASE}/manifest.json', MAX_BLOB),
                         MANIFEST)
        originals, candidates = [], []
        for row in self.rows:
            original = integration_blob(REPO, GPU_STORAGE_FAQ_BASE_COMMIT, row['source'], MAX_BLOB)
            candidate = integration_blob(REPO, GPU_STORAGE_FAQ_SOURCE_COMMIT, row['source'], MAX_BLOB)
            self.assertEqual(sha(original), row['before'])
            self.assertEqual(sha(candidate), row['after'])
            # Keep all existing keys and change only the four reviewed lines.
            def entries(blob):
                return dict(re.findall(rb"(?m)^    '([^']+)' => (.*),$", blob))
            previous, updated = entries(original), entries(candidate)
            self.assertEqual(list(previous), list(updated))
            self.assertEqual({key for key in previous if previous[key] != updated[key]},
                             {b'continue_note', b'faq5_a', b'faq6_q', b'faq6_a'})
            originals.append(original)
            candidates.append(candidate)
        with TemporaryDirectory(prefix='gpu-faq-offline-') as temp:
            home = Path(temp).resolve()
            root = home / 'deploy-backups/web-release-executor'
            root.mkdir(parents=True, mode=0o700)
            (home/'deploy-backups').chmod(0o700)
            state = root/'fixture'
            state.mkdir(mode=0o700)
            for row, original in zip(self.rows, originals, strict=True):
                target = home/row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(original)
                target.chmod(0o640)
            protected = home/'servernet_app/lang/fa/ui.php'
            protected.write_bytes(b'independent fixture')
            for relative in SHARED:
                lock = home/relative
                lock.parent.mkdir(parents=True, exist_ok=True)
                lock.touch(mode=0o600)
            with shared_locks(home):
                result = install(home, state, self.rows, candidates, release=GPU_STORAGE_FAQ_RELEASE)
            self.assertEqual(result['status'], 'installed_pending_activation_and_http')
            for row, candidate in zip(self.rows, candidates, strict=True):
                self.assertEqual((home/row['destination']).read_bytes(), candidate)
            with shared_locks(home):
                result = rollback(home, state, self.rows, release=GPU_STORAGE_FAQ_RELEASE)
            self.assertEqual(result['status'], 'rolled_back_pending_activation_and_http')
            for row, original in zip(self.rows, originals, strict=True):
                target = home/row['destination']
                self.assertEqual(target.read_bytes(), original)
                self.assertEqual(target.stat().st_mode & 0o777, 0o640)
            self.assertEqual(protected.read_bytes(), b'independent fixture')

    def test_assembler_exports_only_reviewed_git_objects(self):
        with TemporaryDirectory(prefix='gpu-faq-capsule-') as temp:
            output = Path(temp).resolve()/'capsule'
            self.assertEqual(assemble(REPO, output, self.enrolled), 3)
            manifest, rows, overlays, sources = load_bundle(output, self.enrolled)
            self.assertEqual(manifest, MANIFEST)
            self.assertEqual(rows, self.rows)
            self.assertEqual(overlays, {})
            self.assertEqual([sha(blob) for blob in sources], [row['after'] for row in rows])
            self.assertEqual(sorted(p.name for p in (output/'sources').iterdir()), ['00', '01', '02'])


if __name__ == '__main__':
    unittest.main()
