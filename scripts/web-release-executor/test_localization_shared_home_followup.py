"""Exact visible-copy follow-up and home-only public publication tests."""

import copy
import json
from collections import Counter
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import MAX_BLOB, canonical, load_bundle, profile, reproduce, sha, validate_metadata, validate_scope
from delegated_authorization import MODE as DELEGATED
from localization_shared_home_scope import (
    ACTIVATE, COPY_QA, HOME_ONLY, FOLLOWUP_RELEASES, DEPENDENCIES, OVERLAY_COUNTS,
    FOLLOWUP_SOURCE_COMMIT, expected_rows, expected_profile, rollout,
)
from release_operator import identity, approval_for
from transaction import ReleaseError, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
GATE = 'servernet_app/config/international-market.php'
BASE = 'c5731a981ad20b37aaeed86f917a189cb7455f3d'


class SharedHomeCopyFollowupTest(unittest.TestCase):
    def metadata(self, release):
        folder = REPO/'scripts/releases'/release
        enrolled = profile(release)
        m = (folder/'manifest.json').read_bytes()
        o = (folder/'reconciliation-overlays.json').read_bytes()
        rows, overlays = validate_metadata(m, o, enrolled)
        return enrolled,m,o,rows,overlays

    def test_exact_metadata_and_dependency_chain(self):
        self.assertEqual(FOLLOWUP_RELEASES, (COPY_QA,HOME_ONLY))
        stage = expected_rows(COPY_QA)
        self.assertEqual(Counter(r['operation'] for r in stage), {'replace':7,'overlay':4})
        self.assertEqual([r['destination'] for r in stage[:7]],
            [f'servernet_app/lang/{l}/atlas.php' for l in ('fa','en','tr','ru','az','fr','ar')])
        activation, = expected_rows(HOME_ONLY)
        self.assertEqual(activation['destination'],GATE)
        self.assertEqual(activation['operation'],'overlay')
        self.assertEqual(dict(DEPENDENCIES[COPY_QA])[GATE],activation['before'])
        deps = dict(DEPENDENCIES[HOME_ONLY])
        self.assertEqual(len(deps),89)
        for r in stage:
            self.assertEqual(deps[r['destination']],r['after'])
        for locale in ('fr','ar'):
            self.assertEqual(sum(p.startswith('servernet_app/lang/'+locale+'/') for p in deps),13)
        self.assertIn('servernet_app/app/Services/Customer/IranSalesVisibility.php',deps)
        self.assertIn('servernet_app/app/Services/ServerMenu.php',deps)
        self.assertIn('servernet_app/routes/international-market.php',deps)
        for release in FOLLOWUP_RELEASES:
            enrolled,m,o,rows,overlays = self.metadata(release)
            self.assertEqual(enrolled,expected_profile(release))
            self.assertEqual(rows,expected_rows(release))
            self.assertFalse(json.loads(m)['deployment_authorized'])
            self.assertEqual({k:len(v['edits']) for k,v in overlays.items()},OVERLAY_COUNTS[release])
            self.assertEqual(validate_transaction_scope(rows,release=release),
                [{k:r[k] for k in ('destination','before','after')} for r in rows])
            for changed in [rows[:-1], [rows[0]|{'destination':'servernet_app/routes/web.php'},*rows[1:]],
                            [rows[0]|{'after':'0'*64},*rows[1:]]]:
                with self.assertRaises(ReleaseError):
                    validate_transaction_scope(changed,release=release)
                with self.assertRaisesRegex(ReleaseError,'unexpected_shared_home_scope'):
                    validate_scope(changed,enrolled)
            bad=copy.deepcopy(overlays)
            bad[next(iter(bad))]['edits'][0]['new']+=' '
            raw=canonical(bad)
            with self.assertRaisesRegex(ReleaseError,'unexpected_shared_home_profile'):
                validate_metadata(m,raw,enrolled|{'overlay_sha256':sha(raw)})
            for entry in overlays.values():
                for edit in entry['edits']:
                    before,after=edit['old'].encode(),edit['new'].encode()
                    self.assertEqual(reproduce(before,dict(source_sha256=sha(before),
                        proposed_sha256=sha(after),edits=[edit])),after)

    def test_real_gate_and_inert_source(self):
        enrolled,m,o,rows,overlays=self.metadata(HOME_ONLY)
        row,=rows
        prior = REPO/'scripts/releases'/ACTIVATE/'reconciliation-overlays.json'
        old = json.loads(prior.read_bytes())[row['source']]['edits'][0]['new'].encode()
        self.assertEqual(sha(old),row['before'])
        target = reproduce(old,overlays[row['source']])
        inert = integration_blob(REPO,FOLLOWUP_SOURCE_COMMIT,row['source'],MAX_BLOB)
        self.assertEqual(inert.count(b"'home_only_locales' => [],"),1)
        self.assertEqual(target,inert.replace(b"'home_only_locales' => [],",b"'home_only_locales' => ['fr', 'ar'],",1))
        self.assertIn(b"'shared_home_locales' => ['ru', 'az', 'fr', 'ar']",target)
        self.assertEqual(target.count(b"env('INTERNATIONAL_MARKET_LOCALES', '')"),1)
        self.assertEqual(sha(target),row['after'])

    def test_plan_model_overlay_only_changes_display_methods(self):
        enrolled,m,o,rows,overlays=self.metadata(COPY_QA)
        path='website/app/Models/CloudPlan.php'
        edit,=overlays[path]['edits']
        old=integration_blob(REPO,BASE,path,MAX_BLOB)
        new=integration_blob(REPO,FOLLOWUP_SOURCE_COMMIT,path,MAX_BLOB)
        self.assertEqual(old.count(edit['old'].encode()),1)
        self.assertEqual(new,old.replace(edit['old'].encode(),edit['new'].encode(),1))
        self.assertTrue(edit['old'].startswith('    public function diskLabel(): string'))
        self.assertIn('public function trafficLabel',edit['new'])
        self.assertNotIn('public function isMetal',edit['new'])
        self.assertEqual(edit['new'].count("'ar' =>"),11)

    def test_git_capsules_and_rollout(self):
        with TemporaryDirectory(prefix='home-copy-followup-') as tmp:
            for release in FOLLOWUP_RELEASES:
                enrolled,m,o,rows,overlays=self.metadata(release)
                capsule=Path(tmp).resolve()/release
                self.assertEqual(assemble(REPO,capsule,enrolled),len(rows))
                a,b,c,blobs=load_bundle(capsule,enrolled)
                self.assertEqual((a,b,c),(m,rows,overlays))
                self.assertEqual([sha(blob) for blob in blobs],[p['sha256'] for p in enrolled['git_blobs']])
                state=Path(release+'-'+'1'*24)
                plan=identity(enrolled,state,m,None,rows,{'mode':DELEGATED})
                window=approval_for(plan,'apply',600,2000000000)
                self.assertEqual(window['rollout_contract'],rollout(release))
                self.assertFalse(any(k.endswith('_confirmed_by_owner') for k in window))
                self.assertFalse(window['activation_included'])
                with self.assertRaisesRegex(ReleaseError,'invalid_shared_home_rollout'):
                    approval_for(plan|{'rollout_contract':'wrong'},'apply',600,2000000000)


if __name__ == '__main__':
    unittest.main()
