"""Verify exact Git data, dependency chain and narrow already-published selection."""

import copy
import json
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

from assemble import assemble, integration_blob
from bundle import (
    MAX_BLOB, canonical, load_bundle, profile, reproduce, sha,
    validate_metadata, validate_scope,
)
from delegated_authorization import MODE as DELEGATED
from localization_shared_home_scope import (
    ACTIVATE, DATA_FIRST, DEPENDENCIES, OVERLAY_COUNTS, RELEASES,
    expected_profile, expected_rows, rollout,
)
from release_operator import identity, approval_for, check_shared_home_dependencies
from transaction import ReleaseError, validate_transaction_scope

REPO = Path(__file__).resolve().parents[2]
BASE = 'a8312d9f1726fc183e676074b99b46bf52098dd9'
GATE = 'servernet_app/config/international-market.php'
MENU = 'servernet_app/config/servernet.php'
CSS = 'servernet_app/public/assets/css/home-localization.css'


class SharedHomeLocalizationTest(unittest.TestCase):
    def metadata(self, release):
        folder = REPO/'scripts/releases'/release
        enrolled = profile(release)
        manifest = (folder/'manifest.json').read_bytes()
        overlay = (folder/'reconciliation-overlays.json').read_bytes()
        rows, overlays = validate_metadata(manifest, overlay, enrolled)
        return enrolled, manifest, overlay, rows, overlays

    def test_exact_profiles_metadata_and_scope(self):
        self.assertEqual(len(RELEASES), 9)
        self.assertEqual(sum(len(expected_rows(r)) for r in RELEASES), 25)
        for release in RELEASES:
            with self.subTest(release=release):
                enrolled, manifest, overlay, rows, overlays = self.metadata(release)
                self.assertEqual(enrolled, expected_profile(release))
                self.assertEqual(rows, expected_rows(release))
                self.assertEqual({k:len(v['edits']) for k,v in overlays.items()}, OVERLAY_COUNTS[release])
                self.assertFalse(json.loads(manifest)['deployment_authorized'])
                self.assertEqual(validate_transaction_scope(rows, release=release),
                                 [{k:r[k] for k in ('destination','before','after')} for r in rows])
                self.assertTrue(all(not r['destination'].startswith('servernet_app/routes/')
                                    and '/admin/' not in r['destination'] for r in rows))
                changes = [rows[:-1], [rows[0]|{'destination':'servernet_app/routes/web.php'},*rows[1:]],
                           [rows[0]|{'after':'0'*64},*rows[1:]]]
                if len(rows) > 1:
                    changes.append(rows[::-1])
                for changed in changes:
                    with self.assertRaises(ReleaseError):
                        validate_transaction_scope(changed, release=release)
                    with self.assertRaisesRegex(ReleaseError, 'unexpected_shared_home_scope'):
                        validate_scope(changed, enrolled)
                    raw = canonical(json.loads(manifest)|{'files':changed})
                    with self.assertRaisesRegex(ReleaseError, 'unexpected_shared_home_profile'):
                        validate_metadata(raw, overlay, enrolled|{'manifest_sha256':sha(raw)})
                modified = copy.deepcopy(overlays)
                modified[next(iter(modified))]['edits'][0]['new'] += ' '
                raw = canonical(modified)
                with self.assertRaisesRegex(ReleaseError, 'unexpected_shared_home_profile'):
                    validate_metadata(manifest, raw, enrolled|{'overlay_sha256':sha(raw)})
                for entry in overlays.values():
                    # The complete live bytes are checked under the locks
                    # before installation, not exported into the public repo.
                    # Every exact edit additionally exercises the reversible
                    # anchor on a bounded synthetic fixture here.
                    for edit in entry['edits']:
                        old, new = edit['old'].encode(), edit['new'].encode()
                        self.assertEqual(reproduce(old, {'source_sha256':sha(old),
                            'proposed_sha256':sha(new), 'edits':[edit]}), new)

    def test_config_chain_and_dependencies(self):
        data = RELEASES[:6]
        self.assertEqual(data[0], DATA_FIRST)
        self.assertEqual(RELEASES[-1], ACTIVATE)
        self.assertEqual([OVERLAY_COUNTS[r]['website/config/servernet.php'] for r in data],
                         [13,3,32,32,32,14])
        gate = expected_rows(ACTIVATE)[0]
        self.assertEqual(gate['destination'], GATE)
        staged = {}
        previous = None
        for release in RELEASES[:-1]:
            rows = expected_rows(release)
            deps = dict(DEPENDENCIES[release])
            self.assertEqual(deps[GATE], gate['before'])
            if release in data:
                row = next(r for r in rows if r['destination'] == MENU)
                if previous is not None:
                    self.assertEqual(row['before'], previous)
                previous = row['after']
            else:
                self.assertEqual(deps, staged|{GATE:gate['before']})
            staged.update({r['destination']:r['after'] for r in rows})
        final_deps = dict(DEPENDENCIES[ACTIVATE])
        self.assertEqual(len(final_deps), 58)
        for path, digest in staged.items():
            self.assertEqual(final_deps[path], digest)
        self.assertIn('servernet_app/app/Services/Customer/IranSalesVisibility.php', final_deps)
        self.assertIn('servernet_app/app/Services/ServerMenu.php', final_deps)
        self.assertEqual(sum(p.startswith('servernet_app/lang/') for p in final_deps),34)
        css = next(r for r in expected_rows(DATA_FIRST) if r['destination'] == CSS)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope([css])
        with self.assertRaises(ReleaseError):
            validate_transaction_scope([css], release=DATA_FIRST)

    def test_real_gate_before_and_narrow_selection(self):
        enrolled, manifest, overlay, rows, overlays = self.metadata(ACTIVATE)
        row, = rows
        old = integration_blob(REPO, BASE, row['source'], MAX_BLOB)
        self.assertEqual(sha(old),row['before'])
        new = reproduce(old,overlays[row['source']])
        self.assertEqual(sha(new), row['after'])
        self.assertIn(b"'shared_home_locales' => ['ru', 'az']", new)
        self.assertNotIn(b"'fr'",new)
        self.assertNotIn(b"'ar'",new)
        self.assertEqual(new.count(b"env('INTERNATIONAL_MARKET_LOCALES', '')"),1)
        with TemporaryDirectory(prefix='home-localization-dependency-') as tmp:
            home = Path(tmp).resolve()
            f = home/GATE
            f.parent.mkdir(parents=True)
            f.write_bytes(old)
            check_shared_home_dependencies(home, DATA_FIRST)
            f.write_bytes(new)
            with self.assertRaisesRegex(ReleaseError,'shared_home_dependency_drift'):
                check_shared_home_dependencies(home, DATA_FIRST)

    def test_real_pinned_git_capsules_and_rollout_contracts(self):
        with TemporaryDirectory(prefix='shared-home-localization-') as tmp:
            for release in RELEASES:
                with self.subTest(release=release):
                    enrolled, manifest, overlay, rows, overlays = self.metadata(release)
                    capsule = Path(tmp).resolve()/release
                    self.assertEqual(assemble(REPO,capsule,enrolled),len(rows))
                    m,r,o,sources = load_bundle(capsule,enrolled)
                    self.assertEqual((m,r,o),(manifest,rows,overlays))
                    self.assertEqual([sha(b) for b in sources],[p['sha256'] for p in enrolled['git_blobs']])
                    state = Path(release+'-'+'1'*24)
                    plan = identity(enrolled,state,manifest,None,rows,{'mode':DELEGATED})
                    window = approval_for(plan,'apply',600,2000000000)
                    self.assertEqual(window['rollout_contract'],rollout(release))
                    self.assertFalse(window['activation_included'])
                    self.assertFalse(any(k.endswith('_confirmed_by_owner') for k in window))
                    with self.assertRaisesRegex(ReleaseError,'invalid_shared_home_rollout'):
                        approval_for(plan|{'rollout_contract':'changed'},'apply',600,2000000000)


if __name__ == '__main__':
    unittest.main()
