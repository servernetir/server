import copy
import json
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from assemble import git, integration_blob
from bundle import (BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B, HERE, MAX_BLOB, MAX_JSON,
                    canonical, profile, reproduce, sha, validate_metadata)
from release_operator import (BROWSER_PUSH_INERT_ROLLOUT, BROWSER_PUSH_WIRING_ROLLOUT,
                              approval_for, identity, load_prepared, prepare, put, verify_approval)
from transaction import ReleaseError


STAGES = (BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B)
REPO = HERE.parents[1]


def inputs(release):
    folder = REPO/'scripts/releases'/release
    return profile(release), (folder/'manifest.json').read_bytes(), (folder/'reconciliation-overlays.json').read_bytes()


class BrowserPushScopeTest(unittest.TestCase):
    def test_prepare_rejects_transaction_incompatible_row_before_lock_or_staging(self):
        enrolled, manifest, overlay_bytes = inputs(BROWSER_PUSH_SOURCE_A)
        rows, overlays = validate_metadata(manifest, overlay_bytes, enrolled)
        changed = [row | {'after': 'a'*64} if row['destination'] == 'public_html/console.webmanifest'
                   else row for row in rows]
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            capsule = root/'capsule'
            capsule.mkdir(mode=0o700)
            with (patch('release_operator.load_bundle', return_value=(manifest, changed, overlays, [])),
                  patch('release_operator.shared_locks') as locks):
                with self.assertRaisesRegex(ReleaseError, 'invalid_transaction_scope'):
                    prepare(root/'home', capsule, enrolled, 120)
                locks.assert_not_called()
            self.assertFalse((root/'home').exists())

    def test_v1_browser_push_plans_cannot_be_reused_after_transaction_fix(self):
        for stage in STAGES:
            with self.subTest(stage=stage), tempfile.TemporaryDirectory() as temp:
                enrolled, manifest, overlays = inputs(stage)
                rows, _ = validate_metadata(manifest, overlays, enrolled)
                state = Path(temp)/(stage+'-'+'2'*24)
                state.mkdir(mode=0o700)
                public = b'test-only signer identity'
                current = identity(enrolled, state, manifest, public, rows)
                self.assertTrue(current['rollout_contract'].endswith('/v2'))
                old = current | {'rollout_contract': current['rollout_contract'].removesuffix('/v2')+'/v1'}
                put(state/'manifest.json', manifest)
                put(state/'plan.json', canonical(old))
                with self.assertRaisesRegex(ReleaseError, 'plan_identity_mismatch'):
                    load_prepared(state, enrolled, public)

    def test_profile_enrolls_only_the_two_fixed_source_stages(self):
        for stage, count, adds, overlays in ((STAGES[0], 31, 31, 0), (STAGES[1], 9, 0, 3)):
            with self.subTest(stage=stage):
                enrolled, manifest, overlay_bytes = inputs(stage)
                rows, edits = validate_metadata(manifest, overlay_bytes, enrolled)
                self.assertEqual(count, len(rows))
                self.assertEqual(adds, sum(row['operation'] == 'add' for row in rows))
                self.assertEqual(overlays, len(edits))
                self.assertEqual(7 if stage == STAGES[0] else 0,
                                 sum(row['destination'].startswith('public_html/') for row in rows))
                self.assertFalse(any('composer.' in row['source'] or '/migrations/' in row['source']
                                     for row in rows))

    def test_order_and_targets_cannot_be_widened_even_if_manifest_digest_is_recomputed(self):
        for stage in STAGES:
            enrolled, manifest, overlay_bytes = inputs(stage)
            listed = json.loads(manifest)
            for edit in ('add', 'reorder', 'destination', 'operation'):
                with self.subTest(stage=stage, edit=edit):
                    draft = copy.deepcopy(listed)
                    rows = draft['files']
                    if edit == 'add':
                        rows.append(copy.deepcopy(rows[0]))
                    elif edit == 'reorder':
                        rows[0], rows[1] = rows[1], rows[0]
                    elif edit == 'destination':
                        rows[0]['destination'] = 'servernet_app/config/app.php'
                    else:
                        rows[0]['operation'] = 'overlay'
                    raw = canonical(draft)
                    with self.assertRaisesRegex(ReleaseError, 'unexpected_browser_push_scope'):
                        validate_metadata(raw, overlay_bytes, enrolled | {'manifest_sha256': sha(raw)})

    def test_anchored_additions_round_trip_without_discarding_unrelated_edits(self):
        enrolled, manifest, raw = inputs(BROWSER_PUSH_SOURCE_B)
        _, overlays = validate_metadata(manifest, raw, enrolled)
        for path, entry in overlays.items():
            with self.subTest(path=path):
                # A synthetic preimage; never check in a copy of production.
                independent = b'\n// independent production edits preserved\n'
                old = tuple(e['old'].encode() for e in entry['edits'])
                new = tuple(e['new'].encode() for e in entry['edits'])
                before = independent + independent.join(old) + independent
                after = independent + independent.join(new) + independent
                self.assertEqual(after, reproduce(before, entry | {'source_sha256': sha(before),
                                                                    'proposed_sha256': sha(after)}))
                with self.assertRaisesRegex(ReleaseError, 'overlay_preimage_mismatch'):
                    reproduce(before, entry)
        malformed = json.loads(raw)
        next(iter(malformed.values()))['edits'].clear()
        invalid = canonical(malformed)
        with self.assertRaisesRegex(ReleaseError, 'invalid_browser_push_overlay'):
            validate_metadata(manifest, invalid, enrolled | {'overlay_sha256': sha(invalid)})

    def test_independent_signed_stage_and_disabled_rollout_attestations(self):
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            private, pem = root/'fixture-private.pem', root/'fixture-public.pem'
            subprocess.run(['/usr/bin/openssl', 'genpkey', '-algorithm', 'ED25519', '-out', str(private)], check=True)
            subprocess.run(['/usr/bin/openssl', 'pkey', '-in', str(private), '-pubout', '-out', str(pem)], check=True)
            public = pem.read_bytes()
            plans = []
            windows = []
            expected = (
                (BROWSER_PUSH_INERT_ROLLOUT, 'browser_push_source_a_inert_and_both_flags_off_confirmed_by_owner'),
                (BROWSER_PUSH_WIRING_ROLLOUT, 'browser_push_source_a_vendor_schema_ready_and_both_flags_off_confirmed_by_owner'),
            )
            for stage, (contract, attestation) in zip(STAGES, expected, strict=True):
                enrolled, manifest, overlays = inputs(stage)
                rows, _ = validate_metadata(manifest, overlays, enrolled)
                plan = identity(enrolled, root/(stage+'-'+'1'*24), manifest, public, rows)
                self.assertEqual(plan['rollout_contract'], contract)
                self.assertFalse(plan['activation_included'])
                approval = approval_for(plan, 'apply', 120, 1000)
                self.assertIs(approval[attestation], True)
                self.assertNotIn(attestation, approval_for(plan, 'rollback', 120, 1000))
                with self.assertRaisesRegex(ReleaseError, 'invalid_browser_push_rollout'):
                    approval_for(plan | {'rollout_contract': ''}, 'apply', 120, 1000)
                plans.append(plan)
                windows.append(canonical(approval))
            statement, sig_file = root/'approval.json', root/'approval.sig'
            statement.write_bytes(windows[0])
            subprocess.run(['/usr/bin/openssl', 'pkeyutl', '-sign', '-inkey', str(private), '-rawin', '-in',
                            str(statement), '-out', str(sig_file)], check=True)
            signature = sig_file.read_bytes()
            verify_approval(plans[0], windows[0], signature, public, root, 'apply', 1001)
            with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
                verify_approval(plans[1], windows[0], signature, public, root, 'apply', 1001)
            with self.assertRaisesRegex(ReleaseError, 'invalid_owner_signature'):
                verify_approval(plans[1], windows[1], signature, public, root, 'apply', 1001)


class BrowserPushPinnedGitTest(unittest.TestCase):
    def test_reviewed_history_contains_the_exact_metadata_and_regular_source_files(self):
        for stage in STAGES:
            with self.subTest(stage=stage):
                enrolled, local_manifest, local_overlays = inputs(stage)
                # In the enrollment PR the metadata commit is an ancestor of
                # the reviewed head, not yet in develop. assemble() independently
                # requires both pins to be ancestors of origin/develop.
                git(REPO, 'merge-base', '--is-ancestor', enrolled['manifest_commit'], 'HEAD')
                git(REPO, 'merge-base', '--is-ancestor', enrolled['git_source_commit'], 'refs/remotes/origin/develop')
                folder = f'scripts/releases/{stage}'
                manifest = integration_blob(REPO, enrolled['manifest_commit'], f'{folder}/manifest.json', MAX_JSON)
                overlays = integration_blob(REPO, enrolled['manifest_commit'], f'{folder}/reconciliation-overlays.json',
                                            MAX_JSON)
                self.assertEqual((manifest, overlays), (local_manifest, local_overlays))
                validate_metadata(manifest, overlays, enrolled)
                for pinned in enrolled['git_blobs']:
                    data = integration_blob(REPO, enrolled['git_source_commit'], pinned['source'], MAX_BLOB)
                    self.assertEqual(pinned['sha256'], sha(data), pinned['source'])
