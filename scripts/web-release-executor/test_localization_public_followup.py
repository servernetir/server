"""Exact public/customer follow-up metadata with real pinned Git preimages."""

from collections import Counter
import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import (
    MAX_BLOB, canonical, load_bundle, profile, reproduce, sha, validate_metadata, validate_scope,
)
from delegated_authorization import MODE as DELEGATED
from localization_public_followup_scope import (
    PUBLIC_FOLLOWUP_RELEASE as RELEASE, PUBLIC_FOLLOWUP_ROLLOUT as ROLLOUT,
    SOURCE_COMMIT, expected_rows, expected_profile, OVERLAY_COUNTS,
)
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
HOME_PREIMAGE = 'a8312d9f1726fc183e676074b99b46bf52098dd9'
TOOLS_PREIMAGE = 'c3991baaddec4ba2811c98a2e371703a1624c44a'


class PublicLocalizationFollowupTest(unittest.TestCase):
    def setUp(self):
        folder = REPO/'scripts/releases'/RELEASE
        self.enrolled = profile(RELEASE)
        self.manifest = (folder/'manifest.json').read_bytes()
        self.overlay = (folder/'reconciliation-overlays.json').read_bytes()
        self.rows, self.overlays = validate_metadata(self.manifest,self.overlay,self.enrolled)

    def test_exact_customer_scope_and_immutable_pins(self):
        self.assertEqual(self.enrolled, expected_profile())
        self.assertEqual(self.rows, expected_rows())
        self.assertEqual(len(self.rows), 24)
        self.assertEqual(Counter(r['operation'] for r in self.rows), {'add':12,'replace':9,'overlay':3})
        self.assertEqual({k:len(v['edits']) for k,v in self.overlays.items()}, OVERLAY_COUNTS)
        self.assertFalse(json.loads(self.manifest)['deployment_authorized'])
        self.assertEqual(validate_transaction_scope(self.rows, release=RELEASE),
                         [{k:r[k] for k in ('destination','before','after')} for r in self.rows])
        for r in self.rows:
            self.assertRegex(r['source'], r'^website/(lang/(fa|en|tr)/|resources/views/webtools/)[A-Za-z0-9_-]+\.(?:blade\.)?php$')
            self.assertEqual(r['destination'],r['source'].replace('website/','servernet_app/',1))
        changes = [self.rows[:-1], self.rows[::-1],
                   [self.rows[0]|{'destination':'servernet_app/routes/web.php'},*self.rows[1:]],
                   [self.rows[0]|{'operation':'overlay'},*self.rows[1:]],
                   [self.rows[0]|{'after':'0'*64},*self.rows[1:]]]
        for rows in changes:
            with self.assertRaisesRegex(ReleaseError,'invalid_public_followup_transaction_scope'):
                validate_transaction_scope(rows,release=RELEASE)
            with self.assertRaisesRegex(ReleaseError,'unexpected_public_followup_scope'):
                validate_scope(rows,self.enrolled)
            raw=canonical(json.loads(self.manifest)|{'files':rows})
            with self.assertRaisesRegex(ReleaseError,'unexpected_public_followup_profile'):
                validate_metadata(raw,self.overlay,self.enrolled|{'manifest_sha256':sha(raw)})
        overlays=copy.deepcopy(self.overlays)
        overlays[next(iter(overlays))]['edits'][0]['new']+=' '
        raw=canonical(overlays)
        with self.assertRaisesRegex(ReleaseError,'unexpected_public_followup_profile'):
            validate_metadata(self.manifest,raw,self.enrolled|{'overlay_sha256':sha(raw)})

    def test_rollout_and_delegated_authorization_do_not_activate_routes(self):
        state=Path(RELEASE+'-'+'1'*24)
        plan=identity(self.enrolled,state,self.manifest,b'fixture-key',self.rows)
        self.assertEqual(plan['rollout_contract'],ROLLOUT)
        self.assertFalse(plan['activation_included'])
        self.assertTrue(approval_for(plan,'apply',600,2000000000)['customer_public_copy_only_preserve_live_locale_gates_confirmed_by_owner'])
        with self.assertRaisesRegex(ReleaseError,'invalid_public_followup_rollout'):
            approval_for(plan|{'rollout_contract':'changed'},'apply',600,2000000000)
        plan=identity(self.enrolled,state,self.manifest,None,self.rows,{'mode':DELEGATED})
        window=approval_for(plan,'apply',600,2000000000)
        self.assertEqual(window['rollout_contract'],ROLLOUT)
        self.assertFalse(window['activation_included'])
        self.assertFalse(any(k.endswith('_confirmed_by_owner') for k in window))

    def test_real_git_capsule_known_preimages_and_overlay_reverse(self):
        with TemporaryDirectory(prefix='public-localization-') as tmp:
            capsule=Path(tmp).resolve()/'capsule'
            self.assertEqual(assemble(REPO,capsule,self.enrolled),24)
            m,r,o,sources=load_bundle(capsule,self.enrolled)
            self.assertEqual((m,r,o),(self.manifest,self.rows,self.overlays))
            self.assertEqual([sha(b) for b in sources],[p['sha256'] for p in self.enrolled['git_blobs']])
            for row,source in zip(self.rows,sources,strict=True):
                if row['operation']=='replace':
                    ref=TOOLS_PREIMAGE if '/webtools/' in row['source'] else HOME_PREIMAGE
                    old=integration_blob(REPO,ref,row['source'],MAX_BLOB)
                    self.assertEqual(sha(old),row['before'])
                    self.assertEqual(sha(source),row['after'])
                elif row['operation']=='add':
                    self.assertEqual(sha(source),row['after'])
                else:
                    edit,=self.overlays[row['source']]['edits']
                    self.assertTrue(edit['new'].startswith(edit['old']))
                    self.assertEqual(edit['new'].count("'iran_purchase_verify'"),1)
                    self.assertNotIn("'iran_purchase_verify'",edit['old'])
                    inserted=edit['new'][len(edit['old']):].encode()
                    self.assertEqual(source.count(inserted),1)
                    old=b"<?php\nreturn [\n"+edit['old'].encode()+b"];\n"
                    new=b"<?php\nreturn [\n"+edit['new'].encode()+b"];\n"
                    overlay={'source_sha256':sha(old),'proposed_sha256':sha(new),'edits':[edit]}
                    self.assertEqual(reproduce(old,overlay),new)


if __name__ == '__main__':
    unittest.main()
