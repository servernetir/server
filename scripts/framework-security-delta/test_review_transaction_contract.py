import os
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch

import review_transaction_contract as c
import verify_release_candidate as v

# Inspect the actual ordinary transaction validator without modifying it.
sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'web-release-executor'))
import transaction as t


def fixture():
    paths = sorted(v.METADATA) + [v.FRAMEWORK + f'src/Synthetic{i:02}.php' for i in range(45)]
    return {p: {'before': None if i >= 48 else v.sha(('old:' + p).encode()),
                'after': v.sha(('new:' + p).encode())} for i, p in enumerate(paths)}


def write_private_fixture(root, pins):
    root.chmod(0o700)
    for path in pins:
        target = root / path
        target.parent.mkdir(parents=True, exist_ok=True)
        for directory in target.parents:
            if directory == root:
                break
            directory.chmod(0o700)
        target.write_bytes(('new:' + path).encode())
        target.chmod(0o600)


class ReviewTests(unittest.TestCase):
    def contract(self, pins):
        # Only the synthetic test substitutes the digest; runtime cannot.
        with patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            return c.review_contract(pins)

    def test_exact_shape_order_and_journal(self):
        pins = fixture()
        result = self.contract(pins)
        self.assertEqual(len(result['rows']), 50)
        self.assertEqual(result['rows'][-1]['destination'], 'servernet_app/composer.lock')
        self.assertEqual(sum(r['before'] is None for r in result['rows']), 2)
        self.assertLessEqual(result['journal_upper_bound_bytes'], t.JOURNAL_LIMIT)
        self.assertEqual(c.JOURNAL_LIMIT, t.JOURNAL_LIMIT)
        self.assertEqual(result, self.contract(dict(reversed(list(pins.items())))))
        self.assertFalse(result['production_install_authorized'])
        self.assertFalse(result['operator_enrolled'])
        self.assertFalse(result['runtime_transition_verified'])

    def test_wrong_digest(self):
        with self.assertRaisesRegex(ValueError, 'reviewed pins mismatch'):
            c.review_contract(fixture())

    def test_scope_size_and_missing_metadata(self):
        pins = fixture()
        pins.pop('composer.lock')
        with self.assertRaisesRegex(ValueError, 'exact 50'):
            self.contract(pins)
        pins[v.FRAMEWORK + 'src/Replacement.php'] = {'before': 'a'*64, 'after': 'b'*64}
        with self.assertRaisesRegex(ValueError, 'missing metadata'):
            self.contract(pins)

    def test_other_vendor_path_rejected_even_with_fixture_digest(self):
        pins = fixture()
        pins['vendor/other/example.php'] = pins.pop(v.FRAMEWORK + 'src/Synthetic00.php')
        with self.assertRaisesRegex(ValueError, 'outside reviewed scope'):
            self.contract(pins)

    def test_path_escape_case_collision_and_bad_hash(self):
        for bad in ('../escape.php', 'src/../escape.php', 'src/synthetic01.php'):
            pins = fixture()
            pins[v.FRAMEWORK + bad] = pins.pop(v.FRAMEWORK + 'src/Synthetic00.php')
            with self.subTest(bad=bad), self.assertRaises(ValueError):
                self.contract(pins)
        pins = fixture()
        pins['composer.lock']['after'] = 'bad'
        with self.assertRaisesRegex(ValueError, 'invalid or unchanged hashes'):
            self.contract(pins)

    def test_addition_and_metadata_guards(self):
        pins = fixture()
        pins['composer.lock']['before'] = None
        with self.assertRaisesRegex(ValueError, 'metadata must be replacement'):
            self.contract(pins)
        pins = fixture()
        pins[v.FRAMEWORK + 'src/Synthetic00.php']['before'] = None
        with self.assertRaisesRegex(ValueError, 'two additions'):
            self.contract(pins)

    def test_ordinary_operator_stays_closed_to_vendor_and_50_rows(self):
        rows = self.contract(fixture())['rows']
        for release in (None, c.RELEASE):
            with self.subTest(release=release), self.assertRaises(t.ReleaseError):
                t.validate_transaction_scope(rows, release=release)
            with self.assertRaises(t.ReleaseError):
                t.validate_transaction_scope(rows[:1], release=release)
        ordinary = [{'destination': 'servernet_app/app/Test%d.php' % i,
                     'before': 'a'*64, 'after': 'b'*64} for i in range(33)]
        self.assertEqual(len(t.validate_transaction_scope(ordinary[:32])), 32)
        with self.assertRaises(t.ReleaseError):
            t.validate_transaction_scope(ordinary)

    def test_journal_limit_fails_closed(self):
        with patch.object(c, 'JOURNAL_LIMIT', 1):
            with self.assertRaisesRegex(ValueError, 'journal limit exceeded'):
                self.contract(fixture())


    def test_payload_capacity_and_reconciled_map_boundary(self):
        pins = fixture()
        payload = {p: ('new:' + p).encode() for p in pins}
        with patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            result = c.review_payload_capacity(payload, pins, reconciled=True)
            self.assertEqual(result['payload_files'], 50)
            self.assertTrue(result['reconciled_stage_verified'])
            self.assertFalse(result['production_install_authorized'])
            self.assertEqual(c.PAYLOAD_LIMIT, t.LIMIT)
            raw = dict(payload)
            raw[next(iter(v.MAPS))] = b'raw synthetic Composer map'
            with self.assertRaisesRegex(ValueError, 'postimage mismatch'):
                c.review_payload_capacity(raw, pins, reconciled=False)
            with patch.object(c, 'RAW_MAP_SHA', {p: v.sha(raw[p]) for p in v.MAPS}):
                report = c.review_payload_capacity(raw, pins, reconciled=False)
                self.assertFalse(report['reconciled_stage_verified'])
                self.assertFalse(report['production_install_authorized'])
                with self.assertRaisesRegex(ValueError, 'postimage mismatch'):
                    c.review_payload_capacity(raw, pins, reconciled=True)
                raw['composer.lock'] = b'wrong'
                with self.assertRaisesRegex(ValueError, 'postimage mismatch'):
                    c.review_payload_capacity(raw, pins, reconciled=False)
            with self.assertRaisesRegex(ValueError, 'payload scope'):
                c.review_payload_capacity({}, pins, reconciled=True)
            with patch.object(c, 'PAYLOAD_LIMIT', 1), self.assertRaisesRegex(ValueError, 'byte limit'):
                c.review_payload_capacity(payload, pins, reconciled=True)

    def test_private_stage_assembly_exact_and_non_overwriting(self):
        pins = fixture()
        payload = {p: ('new:' + p).encode() for p in pins}
        maps = {p: payload[p] for p in v.MAPS}
        raw = dict(payload)
        raw.update({p: ('raw-ci:' + p).encode() for p in v.MAPS})
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)), patch.object(c, 'RAW_MAP_SHA', {p: v.sha(raw[p]) for p in v.MAPS}):
            parent = Path(directory).resolve()
            sentinel = parent / 'existing'
            sentinel.write_bytes(b'preserve')
            with patch.object(c, 'archive_payload', return_value=(pins, raw)) as verified:
                root, report = c.assemble_private_stage(b'pinned-fixture', maps, parent)
                verified.assert_called_once_with(b'pinned-fixture')
            self.assertEqual(root.parent, parent)
            self.assertEqual(root.stat().st_mode & 0o777, 0o700)
            self.assertEqual(report['payload_files'], 50)
            self.assertTrue(report['reconciled_stage_verified'])
            self.assertFalse(report['production_install_authorized'])
            self.assertEqual({p: (root / p).read_bytes() for p in pins}, payload)
            for path in root.rglob('*'):
                self.assertEqual(path.stat().st_mode & 0o777, 0o700 if path.is_dir() else 0o600)
            root2, _ = c._assemble_verified_payload(raw, pins, maps, parent)
            self.assertNotEqual(root, root2)
            self.assertEqual(sentinel.read_bytes(), b'preserve')

    def test_private_stage_rejects_invalid_maps_and_unsafe_parent(self):
        pins = fixture()
        payload = {p: ('new:' + p).encode() for p in pins}
        maps = {p: payload[p] for p in v.MAPS}
        raw = dict(payload)
        raw.update({p: ('raw-ci:' + p).encode() for p in v.MAPS})
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)), patch.object(c, 'RAW_MAP_SHA', {p: v.sha(raw[p]) for p in v.MAPS}):
            parent = Path(directory).resolve()
            for bad in ({}, {**maps, 'extra': b'extra'}, {p: raw[p] for p in v.MAPS}):
                with self.subTest(bad=list(bad)), self.assertRaises(ValueError):
                    c._assemble_verified_payload(raw, pins, bad, parent)
                self.assertEqual(list(parent.iterdir()), [])
            bad_raw = dict(raw)
            bad_raw['composer.lock'] = b'wrong'
            with self.assertRaisesRegex(ValueError, 'postimage mismatch'):
                c._assemble_verified_payload(bad_raw, pins, maps, parent)
            self.assertEqual(list(parent.iterdir()), [])
            parent.chmod(0o755)
            with self.assertRaisesRegex(ValueError, 'private stage parent required'):
                c._assemble_verified_payload(raw, pins, maps, parent)
            self.assertEqual(list(parent.iterdir()), [])
            parent.chmod(0o700)
            alias = parent / 'alias'
            alias.symlink_to(parent, target_is_directory=True)
            with self.assertRaisesRegex(ValueError, 'invalid private stage parent'):
                c._assemble_verified_payload(raw, pins, maps, alias)
            self.assertEqual(list(parent.iterdir()), [alias])

    def test_private_stage_failure_removes_only_new_candidate(self):
        pins = fixture()
        payload = {p: ('new:' + p).encode() for p in pins}
        maps = {p: payload[p] for p in v.MAPS}
        raw = dict(payload)
        raw.update({p: ('raw-ci:' + p).encode() for p in v.MAPS})
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)), patch.object(c, 'RAW_MAP_SHA', {p: v.sha(raw[p]) for p in v.MAPS}):
            parent = Path(directory).resolve()
            existing = parent / 'framework-candidate-existing'
            existing.mkdir()
            with patch.object(c, 'inspect_stage', side_effect=ValueError('failed post-write verification')):
                with self.assertRaisesRegex(ValueError, 'failed post-write verification'):
                    c._assemble_verified_payload(raw, pins, maps, parent)
            self.assertEqual(list(parent.iterdir()), [existing])

    def test_stage_rejects_extra_missing_and_symlink(self):
        pins = fixture()
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            root = Path(directory).resolve()
            write_private_fixture(root, pins)
            self.assertTrue(c.inspect_stage(root, pins)['reconciled_stage_verified'])
            extra = root / 'extra'
            extra.write_bytes(b'wrong')
            with self.assertRaisesRegex(ValueError, 'unexpected stage entry'):
                c.inspect_stage(root, pins)
            extra.unlink()
            target = root / 'composer.lock'
            target.unlink()
            with self.assertRaisesRegex(ValueError, 'payload scope'):
                c.inspect_stage(root, pins)
            target.symlink_to(root / 'vendor/composer/installed.json')
            with self.assertRaisesRegex(ValueError, 'nonregular stage entry'):
                c.inspect_stage(root, pins)


    def test_stage_rejects_empty_extra_directory_hardlink_and_fifo(self):
        pins = fixture()
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            base = Path(directory).resolve()
            root = base / 'stage'
            root.mkdir()
            write_private_fixture(root, pins)
            self.assertTrue(c.inspect_stage(root, pins)['reconciled_stage_verified'])
            extra = root / 'empty-extra'
            extra.mkdir()
            with self.assertRaisesRegex(ValueError, 'unexpected stage entry'):
                c.inspect_stage(root, pins)
            extra.rmdir()
            target = root / 'composer.lock'
            alias = base / 'alias'
            os.link(target, alias)
            with self.assertRaisesRegex(ValueError, 'linked stage file'):
                c.inspect_stage(root, pins)
            alias.unlink()
            target.unlink()
            os.mkfifo(target)
            with self.assertRaisesRegex(ValueError, 'nonregular stage entry'):
                c.inspect_stage(root, pins)

    def test_stage_rejects_mutation_during_read_even_with_identical_bytes(self):
        pins = fixture()
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            root = Path(directory).resolve()
            write_private_fixture(root, pins)
            original_read = os.read
            target = root / 'composer.lock'
            target_ino = target.stat().st_ino
            changed = False

            def mutate_after_read(fd, size):
                nonlocal changed
                block = original_read(fd, size)
                if not changed and os.fstat(fd).st_ino == target_ino:
                    changed = True
                    target.write_bytes(b'new:composer.lock')
                    # Make the metadata change deterministic on any filesystem.
                    os.chmod(target, 0o400)
                return block

            with patch.object(c.os, 'read', side_effect=mutate_after_read):
                with self.assertRaisesRegex(ValueError, 'stage entry changed'):
                    c.inspect_stage(root, pins)
            self.assertTrue(changed)


    def test_stage_rejects_nonprivate_root_directory_and_file_modes(self):
        pins = fixture()
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            root = Path(directory).resolve()
            write_private_fixture(root, pins)
            self.assertTrue(c.inspect_stage(root, pins)['reconciled_stage_verified'])
            for path, valid, bad_modes in (
                (root, 0o700, (0o755, 0o770, 0o1700)),
                (root / 'vendor', 0o700, (0o750, 0o710, 0o2700)),
                (root / 'composer.lock', 0o600, (0o644, 0o660, 0o400, 0o4600)),
            ):
                for bad in bad_modes:
                    with self.subTest(path=path.name, mode=oct(bad)):
                        path.chmod(bad)
                        try:
                            with self.assertRaisesRegex(ValueError, 'nonprivate stage permissions or owner'):
                                c.inspect_stage(root, pins)
                        finally:
                            path.chmod(valid)
            self.assertTrue(c.inspect_stage(root, pins)['reconciled_stage_verified'])

    def test_stage_rejects_wrong_owner_even_when_mode_and_hash_match(self):
        pins = fixture()
        with tempfile.TemporaryDirectory() as directory, patch.object(c, 'PIN_DIGEST', v.digest(pins)):
            root = Path(directory).resolve()
            write_private_fixture(root, pins)
            with patch.object(c.os, 'geteuid', return_value=os.geteuid() + 1):
                with self.assertRaisesRegex(ValueError, 'nonprivate stage permissions or owner'):
                    c.inspect_stage(root, pins)
            self.assertTrue(c.inspect_stage(root, pins)['reconciled_stage_verified'])


@unittest.skipUnless(os.environ.get('FRAMEWORK_REBUILD'), 'exact rebuild not supplied')
class ExactRebuild(unittest.TestCase):
    def test_actual_reviewed_pins_and_journal(self):
        pins, capacity = c.inspect_rebuild(Path(os.environ['FRAMEWORK_REBUILD']).resolve())
        self.assertEqual(capacity['payload_files'], 50)
        self.assertFalse(capacity['reconciled_stage_verified'])
        self.assertFalse(capacity['production_install_authorized'])
        result = c.review_contract(pins)
        self.assertEqual(len(result['rows']), 50)
        self.assertEqual(result['pin_digest'], v.PINS_SHA)
        self.assertLessEqual(result['journal_upper_bound_bytes'], t.JOURNAL_LIMIT)
        self.assertFalse(result['production_install_authorized'])
        # Candidate contract remains non-executable in the installed transaction API.
        with self.assertRaises(t.ReleaseError):
            t.validate_transaction_scope(result['rows'], release=c.RELEASE)
        print('EXACT_REVIEW_JOURNAL_BOUND_BYTES=' + str(result['journal_upper_bound_bytes']))


if __name__ == '__main__':
    unittest.main()
