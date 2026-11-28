"""Fixtures for the separate public-market integration enrollment; no live input."""

import copy
import os
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path

from assemble import assemble, integration_blob
from bundle import (INTEGRATION_PATHS, INTEGRATION_RELEASE, RELAY_RELEASE, RELEASE, canonical,
                    checked_candidates, integration_destination, load_bundle, sha, validate_metadata)
from release_operator import (INTEGRATION_ROLLOUT, approval_for, identity, verify_approval)
from transaction import ReleaseError


def fixture():
    rows, pins, source_bytes, live_bytes, overlays = [], [], [], [], {}
    for index, (path, op) in enumerate(INTEGRATION_PATHS):
        source, dest = 'website/'+path, integration_destination(path)
        before = None if op == 'add' else f'old {index}\nkeep independent live edit\n'.encode()
        git_source = f'Git new {index}\n'.encode()
        after = git_source
        if op == 'overlay':
            after = before.replace(f'old {index}'.encode(), f'new {index}'.encode())
            overlays[source] = {'source_sha256': sha(before), 'proposed_sha256': sha(after),
                                'edits': [{'old': f'old {index}', 'new': f'new {index}', 'count': 1}]}
        rows.append({'source': source, 'destination': dest, 'operation': op,
                     'before': sha(before) if before is not None else None, 'after': sha(after)})
        pins.append({'source': source, 'destination': dest, 'sha256': sha(git_source)})
        source_bytes.append(git_source)
        live_bytes.append(before)
    manifest = {'schema': 'servernet-web-release/v1', 'release': INTEGRATION_RELEASE,
                'git_source_commit': 'a'*40, 'deployment_authorized': False, 'files': rows}
    enrolled = {'release': INTEGRATION_RELEASE, 'repository': 'servernetir/server',
                'manifest_commit': 'b'*40, 'git_source_commit': manifest['git_source_commit'],
                'manifest_sha256': sha(canonical(manifest)), 'overlay_sha256': sha(canonical(overlays)),
                'git_blobs': pins}
    return manifest, enrolled, overlays, source_bytes, live_bytes


class IntegrationScopeTest(unittest.TestCase):
    def test_order_mapping_and_operations_are_fixed_outside_the_manifest(self):
        manifest, enrolled, overlays, _, _ = fixture()
        verified, _ = validate_metadata(canonical(manifest), canonical(overlays), enrolled)
        self.assertEqual(verified, manifest['files'])
        self.assertEqual([row['operation'] for row in verified],
                         ['add']*4+['replace']*2+['overlay']*2+['replace']*2)
        self.assertEqual(verified[3]['destination'], 'public_html/assets/css/international-market-shared.css')
        self.assertEqual(verified[-1]['source'], 'website/resources/views/pages/international-market.blade.php')
        for what in ('wrong_order', 'asset_old_path', 'asset_app_root', 'overlay_replace', 'extra_row'):
            with self.subTest(what=what):
                changed, forged = copy.deepcopy(manifest), copy.deepcopy(enrolled)
                rows = changed['files']
                if what == 'wrong_order':
                    rows[0], rows[1] = rows[1], rows[0]
                elif what == 'asset_old_path':
                    rows[3]['destination'] = 'public_html/assets/css/international-market.css'
                elif what == 'asset_app_root':
                    rows[3]['destination'] = 'servernet_app/public/assets/css/international-market-shared.css'
                elif what == 'overlay_replace':
                    rows[6]['operation'] = 'replace'
                else:
                    rows.append(copy.deepcopy(rows[-1]))
                forged['manifest_sha256'] = sha(canonical(changed))
                with self.assertRaisesRegex(ReleaseError, 'unexpected_integration_scope'):
                    validate_metadata(canonical(changed), canonical(overlays), forged)

    def test_reject_non_pinned_or_malformed_profile_and_overlay(self):
        manifest, enrolled, overlays, _, _ = fixture()
        for changes, error in (({'git_source_commit': 'develop'}, 'invalid_integration_pin'),
                               ({'repository': 'different/repo'}, 'invalid_integration_profile')):
            with self.subTest(changes=changes):
                changed = manifest | {'git_source_commit': changes.get('git_source_commit', manifest['git_source_commit'])}
                raw = canonical(changed)
                forged = enrolled | changes | {'manifest_sha256': sha(raw)}
                with self.assertRaisesRegex(ReleaseError, error):
                    validate_metadata(raw, canonical(overlays), forged)
        first = next(iter(overlays.values()))
        first['edits'][0]['count'] = True
        with self.assertRaisesRegex(ReleaseError, 'invalid_integration_overlay'):
            validate_metadata(canonical(manifest), canonical(overlays),
                              enrolled | {'overlay_sha256': sha(canonical(overlays))})

    def test_live_preimages_fail_closed_and_overlays_preserve_independent_edits(self):
        manifest, enrolled, overlays, sources, observed = fixture()
        rows, _ = validate_metadata(canonical(manifest), canonical(overlays), enrolled)
        with tempfile.TemporaryDirectory() as directory:
            home = Path(directory).resolve()
            for row, before in zip(rows, observed, strict=True):
                target = home/row['destination']
                target.parent.mkdir(parents=True, exist_ok=True)
                if before is not None:
                    target.write_bytes(before)
            candidates = checked_candidates(home, rows, overlays, sources)
            self.assertEqual([sha(data) for data in candidates], [row['after'] for row in rows])
            self.assertIn(b'keep independent live edit', candidates[6])
            self.assertIn(b'keep independent live edit', candidates[7])
            (home/rows[6]['destination']).write_bytes(b'changed after review')
            with self.assertRaisesRegex(ReleaseError, 'live_drift:.*header.blade.php'):
                checked_candidates(home, rows, overlays, sources)

    def test_signed_claims_stay_profile_specific(self):
        manifest, enrolled, _, _, _ = fixture()
        state = Path('/disposable/'+INTEGRATION_RELEASE+'-'+'c'*24)
        plan = identity(enrolled, state, canonical(manifest), b'owner-public-fixture', manifest['files'])
        self.assertEqual(plan['rollout_contract'], INTEGRATION_ROLLOUT)
        apply = approval_for(plan, 'apply', 120, now=1800000000)
        self.assertIs(apply['live_ru_az_stable_urls_and_sequential_rollout_confirmed_by_owner'], True)
        self.assertNotIn('disabled_feature_and_activation_plan_confirmed_by_operator', apply)
        self.assertNotIn('live_ru_az_stable_urls_and_sequential_rollout_confirmed_by_owner',
                         approval_for(plan, 'rollback', 120, now=1800000000))
        for release in (RELEASE, RELAY_RELEASE):
            old_plan = identity(enrolled | {'release': release}, state, canonical(manifest),
                                b'owner-public-fixture', manifest['files'])
            self.assertNotIn('rollout_contract', old_plan)
            self.assertIs(approval_for(old_plan, 'apply', 120, now=1800000000)
                          ['disabled_feature_and_activation_plan_confirmed_by_operator'], True)
        with self.assertRaisesRegex(ReleaseError, 'invalid_integration_rollout_contract'):
            approval_for(plan | {'rollout_contract': 'tampered'}, 'apply', 120, now=1800000000)


@unittest.skipUnless(shutil.which('git'), 'Git required for disposable object fixtures')
class IntegrationCapsuleTest(unittest.TestCase):
    def test_assemble_requires_develop_ancestry_and_regular_git_objects(self):
        manifest, enrolled, overlays, source_data, _ = fixture()
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory).resolve()
            repo = root/'repo'
            repo.mkdir()

            def git(*args):
                return subprocess.check_output(['git', '-C', str(repo), '-c', 'user.name=Fixture',
                                                '-c', 'user.email=fixture@example.invalid', *args],
                                               stderr=subprocess.DEVNULL, timeout=10).decode().strip()

            git('init', '-q', '-b', 'develop')
            for row, data in zip(manifest['files'], source_data, strict=True):
                path = repo/row['source']
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(data)
            git('add', 'website')
            git('commit', '-qm', 'synthetic source')
            enrolled['git_source_commit'] = manifest['git_source_commit'] = git('rev-parse', 'HEAD')
            folder = repo/'scripts/releases'/INTEGRATION_RELEASE
            folder.mkdir(parents=True)
            (folder/'manifest.json').write_bytes(canonical(manifest))
            (folder/'reconciliation-overlays.json').write_bytes(canonical(overlays))
            enrolled['manifest_sha256'] = sha(canonical(manifest))
            git('add', 'scripts')
            git('commit', '-qm', 'synthetic frozen manifest')
            enrolled['manifest_commit'] = git('rev-parse', 'HEAD')
            capsule = root/'capsule'
            with self.assertRaises(subprocess.CalledProcessError):
                assemble(repo, capsule, enrolled)
            self.assertFalse(capsule.exists())
            git('update-ref', 'refs/remotes/origin/develop', 'HEAD')
            self.assertEqual(assemble(repo, capsule, enrolled), 10)
            self.assertEqual(load_bundle(capsule, enrolled)[3], source_data)
            self.assertEqual(os.stat(capsule/'sources/00').st_mode & 0o777, 0o600)

            first = manifest['files'][0]['source']
            (repo/first).unlink()
            (repo/first).symlink_to('local-directory-outside-capsule')
            git('add', '--', first)
            git('commit', '-qm', 'synthetic ineligible source link')
            with self.assertRaisesRegex(ReleaseError, 'not_a_regular_git_file'):
                integration_blob(repo, git('rev-parse', 'HEAD'), first, 2048)


@unittest.skipUnless(shutil.which('openssl'), 'OpenSSL required for signed fixture')
class IntegrationApprovalTest(unittest.TestCase):
    def test_new_owner_signature_cannot_be_replaced_with_other_release_signature(self):
        manifest, enrolled, _, _, _ = fixture()
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory).resolve()
            key, public = root/'fixture-private.pem', root/'fixture-public.pem'

            def openssl(*args):
                subprocess.run(['/usr/bin/openssl', *args], capture_output=True, check=True, timeout=6)

            openssl('genpkey', '-algorithm', 'ED25519', '-out', str(key))
            openssl('pkey', '-in', str(key), '-pubout', '-out', str(public))
            signer, now = public.read_bytes(), 1800000000
            state = root/(INTEGRATION_RELEASE+'-'+'c'*24)
            plan = identity(enrolled, state, canonical(manifest), signer, manifest['files'])
            msg, signature = root/'approval.json', root/'approval.sig'

            def sign(raw):
                msg.write_bytes(raw)
                openssl('pkeyutl', '-sign', '-inkey', str(key), '-rawin', '-in', str(msg), '-out', str(signature))
                return signature.read_bytes()

            old_plan = plan | {'release': RELEASE}
            old = canonical(approval_for(old_plan, 'apply', 120, now))
            with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
                verify_approval(plan, old, sign(old), signer, root, 'apply', now+1)
            new = canonical(approval_for(plan, 'apply', 120, now))
            verify_approval(plan, new, sign(new), signer, root, 'apply', now+1)
