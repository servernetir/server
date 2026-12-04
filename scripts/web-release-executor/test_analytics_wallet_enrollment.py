"""Pinned one-file analytics release, tested only on disposable source copies."""
import copy
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from analytics_wallet_scope import (
    ANALYTICS_WALLET_RELEASE as RELEASE, ANALYTICS_WALLET_ROLLOUT,
    MANIFEST_COMMIT, SOURCE_COMMIT, PREIMAGE_COMMIT, expected_rows, expected_profile,
)
from assemble import assemble, integration_blob
from bundle import MAX_BLOB, canonical, load_bundle, profile, sha, validate_metadata
from release_operator import identity, approval_for
from transaction import ReleaseError, SHARED, install, rollback, shared_locks, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
FOLDER = REPO/'scripts/releases'/RELEASE


class AnalyticsWalletEnrollmentTest(unittest.TestCase):
    def setUp(self):
        self.enrolled = profile(RELEASE)
        self.manifest = (FOLDER/'manifest.json').read_bytes()
        self.overlay = (FOLDER/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest, self.overlay, self.enrolled)

    def test_exact_single_replacement_and_no_overlay_or_financial_destination(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 1)
        self.assertEqual(self.overlays, {})
        self.assertEqual(validate_transaction_scope(self.rows, release=RELEASE),
                         [{k: row[k] for k in ('destination','before','after')} for row in self.rows])

    def test_manifest_and_profile_mutations_cannot_extend_scope(self):
        for field, value in [('before','0'*64),('after','1'*64),
                             ('destination','servernet_app/app/Services/Billing.php'),('operation','add')]:
            rows=copy.deepcopy(self.rows);rows[0][field]=value
            with self.assertRaisesRegex(ReleaseError,'invalid_analytics_wallet_transaction_scope'):
                validate_transaction_scope(rows,release=RELEASE)
        for profile_field in ['git_source_commit','manifest_sha256','overlay_sha256']:
            with self.assertRaises(ReleaseError):
                validate_metadata(self.manifest,self.overlay,self.enrolled | {profile_field:'0'*40})

    def test_unknown_overlay_is_rejected(self):
        raw=canonical({'unreviewed':{'edits':[]}})
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest,raw,self.enrolled)
        with self.assertRaises(ReleaseError):
            validate_metadata(self.manifest,raw,self.enrolled | {'overlay_sha256':sha(raw)})

    def test_real_git_preimage_and_candidate_are_exact_and_regular(self):
        row, = self.rows
        old=integration_blob(REPO,PREIMAGE_COMMIT,row['source'],MAX_BLOB)
        new=integration_blob(REPO,SOURCE_COMMIT,row['source'],MAX_BLOB)
        self.assertEqual(sha(old),row['before']);self.assertEqual(sha(new),row['after'])
        self.assertNotIn(b"'wallet_topup'",old);self.assertIn(b"'wallet_topup'",new)
        self.assertEqual(integration_blob(REPO,MANIFEST_COMMIT,
                         f'scripts/releases/{RELEASE}/manifest.json',MAX_BLOB),self.manifest)

    def test_assembly_accepts_only_reviewed_git_bytes(self):
        with TemporaryDirectory() as tmp:
            out=Path(tmp).resolve()/'capsule'
            self.assertEqual(assemble(REPO,out,self.enrolled),1)
            manifest,rows,overlays,blobs=load_bundle(out,self.enrolled)
            self.assertEqual(manifest,self.manifest);self.assertEqual(rows,self.rows)
            self.assertEqual(overlays,{})
            self.assertEqual(sha(blobs[0]),self.rows[0]['after'])

    def test_delegation_and_signed_fallback_preserve_specific_rollout(self):
        state=Path(RELEASE+'-'+'1'*24)
        plan=identity(self.enrolled,state,self.manifest,b'fixture-key',self.rows)
        self.assertEqual(plan['rollout_contract'],ANALYTICS_WALLET_ROLLOUT)
        self.assertFalse(plan['activation_included'])
        approved=approval_for(plan,'apply',600,2000000000)
        self.assertTrue(approved['analytics_event_only_no_financial_operations_confirmed_by_owner'])
        with self.assertRaises(ReleaseError):
            approval_for(plan | {'rollout_contract':'unreviewed'},'apply',600,2000000000)
        authorization={'mode':'owner_delegated','policy_id':'1'*32,'policy_sha256':'2'*64}
        delegated=identity(self.enrolled,state,self.manifest,None,self.rows,authorization)
        self.assertEqual(approval_for(delegated,'apply',600,2000000000)['authorization'],authorization)

    def test_install_backup_conflict_rejection_and_rollback_on_disposable_files(self):
        row,=self.rows
        old=integration_blob(REPO,PREIMAGE_COMMIT,row['source'],MAX_BLOB)
        new=integration_blob(REPO,SOURCE_COMMIT,row['source'],MAX_BLOB)
        with TemporaryDirectory() as tmp:
            home=Path(tmp).resolve();target=home/row['destination']
            target.parent.mkdir(parents=True);target.write_bytes(old);target.chmod(0o640)
            state=home/'deploy-backups/web-release-executor'/('fixture-'+'1'*24)
            state.mkdir(parents=True,mode=0o700)
            state.parent.chmod(0o700)
            state.parent.parent.chmod(0o700)
            for name in SHARED:
                p=home/name;p.parent.mkdir(parents=True,exist_ok=True);p.touch(mode=0o600)
            with shared_locks(home):
                install(home,state,self.rows,[new],release=RELEASE)
                self.assertEqual(target.read_bytes(),new)
                rollback(home,state,self.rows,release=RELEASE)
                self.assertEqual(target.read_bytes(),old)
                self.assertEqual(target.stat().st_mode & 0o777,0o640)

    def test_rollback_preserves_a_newer_edit_even_when_hash_can_be_recreated(self):
        row,=self.rows
        old=integration_blob(REPO,PREIMAGE_COMMIT,row['source'],MAX_BLOB)
        new=integration_blob(REPO,SOURCE_COMMIT,row['source'],MAX_BLOB)
        with TemporaryDirectory() as tmp:
            home=Path(tmp).resolve();target=home/row['destination']
            target.parent.mkdir(parents=True);target.write_bytes(old)
            state=home/'deploy-backups/web-release-executor'/('fixture-'+'2'*24)
            state.mkdir(parents=True,mode=0o700)
            state.parent.chmod(0o700);state.parent.parent.chmod(0o700)
            for name in SHARED:
                p=home/name;p.parent.mkdir(parents=True,exist_ok=True);p.touch(mode=0o600)
            with shared_locks(home):
                install(home,state,self.rows,[new],release=RELEASE)
                target.write_bytes(new+b'\n')
                with self.assertRaises(ReleaseError):rollback(home,state,self.rows,release=RELEASE)
                self.assertEqual(target.read_bytes(),new+b'\n')


if __name__ == '__main__':
    unittest.main()
