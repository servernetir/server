"""Exact 59-file localization enrollment, with disposable fixtures only."""

import copy
import shutil
import subprocess
import tempfile
import unittest
from pathlib import Path

from assemble import assemble
from bundle import (HERE, LOCALIZATION_FR_AR_RELEASE, LOCALIZATION_PATHS, LOCALIZATION_RU_AZ_RELEASE,
                    canonical, load_bundle, parse, profile, sha, validate_metadata)
from release_operator import (FR_AR_STAGING_ROLLOUT, INTEGRATION_ROLLOUT, approval_for, identity,
                              verify_approval)
from transaction import ReleaseError


def reviewed(release):
    folder = HERE.parents[1]/'scripts/releases'/release
    manifest = (folder/'manifest.json').read_bytes()
    overlays = (folder/'reconciliation-overlays.json').read_bytes()
    return manifest, overlays, profile(release)


class LocalizationScopeTest(unittest.TestCase):
    def test_exact_enrolled_paths_and_pin_hashes(self):
        destinations = set()
        for release, count in ((LOCALIZATION_RU_AZ_RELEASE, 31), (LOCALIZATION_FR_AR_RELEASE, 28)):
            manifest, overlays, enrolled = reviewed(release)
            rows, edits = validate_metadata(manifest, overlays, enrolled)
            self.assertEqual(len(rows), count)
            self.assertEqual(len(LOCALIZATION_PATHS[release]), count)
            self.assertFalse(parse(manifest)['deployment_authorized'])
            for row, pin in zip(rows, enrolled['git_blobs'], strict=True):
                self.assertNotIn(row['destination'], destinations)
                destinations.add(row['destination'])
                if row['operation'] != 'overlay':
                    self.assertEqual(row['after'], pin['sha256'])
                if row['operation'] == 'add':
                    self.assertIsNone(row['before'])
            if release == LOCALIZATION_RU_AZ_RELEASE:
                self.assertEqual([x['operation'] for x in rows], ['add']*28+['replace', 'overlay', 'replace'])
                self.assertEqual(rows[-3]['source'], 'website/app/Support/InternationalMarket.php')
                self.assertEqual(list(edits), ['website/resources/views/partials/header.blade.php'])
                self.assertEqual(len(next(iter(edits.values()))['edits']), 1)
            else:
                self.assertTrue(all(x['operation'] == 'add' for x in rows))
                self.assertEqual(edits, {})
        self.assertEqual(len(destinations), 59)

    def test_overbroad_scope_is_rejected_even_if_untrusted_metadata_hash_is_recomputed(self):
        for release in LOCALIZATION_PATHS:
            raw, overlay, original = reviewed(release)
            for case in ('swap', 'extra', 'replace', 'other_locale', 'other_group', 'different_destination'):
                with self.subTest(release=release, case=case):
                    manifest, enrolled = parse(raw), copy.deepcopy(original)
                    rows = manifest['files']
                    if case == 'swap':
                        rows[0], rows[1] = rows[1], rows[0]
                    elif case == 'extra':
                        rows.append(copy.deepcopy(rows[-1]))
                    elif case == 'replace':
                        rows[0]['operation'], rows[0]['before'] = 'replace', '1'*64
                    elif case == 'other_locale':
                        rows[0]['source'] = 'website/lang/en/auth_notice.php'
                        rows[0]['destination'] = 'servernet_app/lang/en/auth_notice.php'
                    elif case == 'other_group':
                        rows[0]['source'] = rows[0]['source'].replace('auth_notice.php', 'ui.php')
                        rows[0]['destination'] = rows[0]['destination'].replace('auth_notice.php', 'ui.php')
                    else:
                        rows[0]['destination'] = 'public_html/index.php'
                    mutated = canonical(manifest)
                    enrolled['manifest_sha256'] = sha(mutated)
                    with self.assertRaisesRegex(ReleaseError, 'unexpected_localization_scope'):
                        validate_metadata(mutated, overlay, enrolled)

    def test_overlay_and_profile_pins_cannot_be_redefined(self):
        raw, overlay, enrolled = reviewed(LOCALIZATION_RU_AZ_RELEASE)
        altered = parse(overlay)
        entry = next(iter(altered.values()))
        entry['edits'].append(copy.deepcopy(entry['edits'][0]))
        changed = canonical(altered)
        with self.assertRaisesRegex(ReleaseError, 'unexpected_localization_overlay_count'):
            validate_metadata(raw, changed, enrolled | {'overlay_sha256': sha(changed)})
        altered_profile = copy.deepcopy(enrolled)
        altered_profile['git_blobs'][0]['destination'] = 'servernet_app/lang/en/auth_notice.php'
        with self.assertRaisesRegex(ReleaseError, 'unexpected_localization_pin'):
            validate_metadata(raw, overlay, altered_profile)
        raw, overlay, enrolled = reviewed(LOCALIZATION_FR_AR_RELEASE)
        changed = canonical({'extra': {}})
        with self.assertRaisesRegex(ReleaseError, 'fr_ar_overlays_not_allowed'):
            validate_metadata(raw, changed, enrolled | {'overlay_sha256': sha(changed)})

    def test_actual_pinned_capsules_are_read_only_data(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory).resolve()
            for release, count in ((LOCALIZATION_RU_AZ_RELEASE, 31), (LOCALIZATION_FR_AR_RELEASE, 28)):
                enrolled = profile(release)
                capsule = root/release
                self.assertEqual(assemble(HERE.parents[1], capsule, enrolled), count)
                _, rows, _, blobs = load_bundle(capsule, enrolled)
                self.assertEqual(len(blobs), count)
                self.assertEqual([sha(b) for b in blobs], [r['sha256'] for r in enrolled['git_blobs']])
                self.assertEqual({p.name for p in capsule.iterdir()}, {'manifest.json', 'reconciliation-overlays.json', 'sources'})
                self.assertEqual(len(list((capsule/'sources').iterdir())), count)
                self.assertTrue(all(p.stat().st_mode & 0o777 == 0o600 for p in (capsule/'sources').iterdir()))
                (capsule/'sources/00').write_bytes(b'changed payload')
                with self.assertRaisesRegex(ReleaseError, 'git_blob_digest_mismatch'):
                    load_bundle(capsule, enrolled)

    def test_contracts_require_independent_owner_attestation(self):
        for release, contract, claim in ((LOCALIZATION_RU_AZ_RELEASE, INTEGRATION_ROLLOUT,
                                          'live_ru_az_stable_urls_and_sequential_rollout_confirmed_by_owner'),
                                         (LOCALIZATION_FR_AR_RELEASE, FR_AR_STAGING_ROLLOUT,
                                          'fr_ar_stay_unpublished_and_dictionary_only_confirmed_by_owner')):
            raw, _, enrolled = reviewed(release)
            plan = identity(enrolled, Path('/fixture/'+release+'-'+'a'*24), raw,
                            b'fixture-public-key', parse(raw)['files'])
            self.assertEqual(plan['rollout_contract'], contract)
            window = approval_for(plan, 'apply', 120, now=1800000000)
            self.assertIs(window[claim], True)
            self.assertIs(window['activation_included'], False)
            self.assertNotIn(claim, approval_for(plan, 'rollback', 120, now=1800000000))
            with self.assertRaisesRegex(ReleaseError, 'invalid_.*contract'):
                approval_for(plan | {'rollout_contract': 'not-the-reviewed-contract'}, 'apply', 120, now=1800000000)

    @unittest.skipUnless(shutil.which('openssl'), 'OpenSSL required for disposable signature fixture')
    def test_signature_for_one_package_does_not_authorize_the_other(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory).resolve()
            key, pub, message, signature = (root/name for name in ('fixture-private.pem', 'fixture-public.pem', 'message.json', 'signature.bin'))

            def openssl(*args):
                subprocess.run(['/usr/bin/openssl', *args], capture_output=True, check=True, timeout=6)

            openssl('genpkey', '-algorithm', 'ED25519', '-out', str(key))
            openssl('pkey', '-in', str(key), '-pubout', '-out', str(pub))
            plans = []
            for release in LOCALIZATION_PATHS:
                raw, _, enrolled = reviewed(release)
                plans.append(identity(enrolled, root/(release+'-'+'a'*24), raw, pub.read_bytes(), parse(raw)['files']))
            now = 1800000000
            raw = canonical(approval_for(plans[0], 'apply', 120, now))
            message.write_bytes(raw)
            openssl('pkeyutl', '-sign', '-inkey', str(key), '-rawin', '-in', str(message), '-out', str(signature))
            prove = signature.read_bytes()
            verify_approval(plans[0], raw, prove, pub.read_bytes(), root, 'apply', now+1)
            with self.assertRaisesRegex(ReleaseError, 'approval_identity_mismatch'):
                verify_approval(plans[1], raw, prove, pub.read_bytes(), root, 'apply', now+1)
