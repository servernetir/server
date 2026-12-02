import contextlib
import hashlib
import importlib.util
import io
import json
import os
from pathlib import Path
import sqlite3
import subprocess
import sys
import tempfile
import threading
from types import SimpleNamespace
import unittest
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[1]


def load(name, file):
    spec = importlib.util.spec_from_file_location(name, file)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


audit = load('pack_audit', ROOT / 'skills/skill-auditor/scripts/audit_skills.py')
self_check = load('pack_self_check', ROOT / 'skills/hermes-self-evaluation/scripts/self_check.py')
watermark = load('pack_watermark', ROOT / 'skills/watchers/scripts/_watermark.py')
installer = load('pack_installer', ROOT / 'install.py')


class WatcherTest(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.directory = Path(temp.name)
        env = patch.dict(os.environ, {'WATCHER_STATE_DIR': str(self.directory)})
        env.start()
        self.addCleanup(env.stop)

    def poll(self, items, *, name='feed', limit=None):
        wm = watermark.Watermark.load(name)
        result = wm.filter_new(items, limit=limit)
        wm.save()
        return result

    def test_baseline_silent_then_one_new_and_silent_replay(self):
        first = [{'id': 'old', 'title': 'old'}]
        self.assertEqual(self.poll(first), [])
        self.assertEqual(self.poll(first), [])
        new = {'id': 'fresh', 'title': 'fresh'}
        self.assertEqual(self.poll([new] + first), [new])
        self.assertEqual(self.poll([new] + first), [])

    def test_duplicates_and_capped_events_are_not_acknowledged_early(self):
        self.poll([{'id': 'old'}])
        feed = [{'id': 'a'}, {'id': 'a'}, {'id': 'b'}, {'id': 'c'}]
        self.assertEqual(self.poll(feed, limit=1), [{'id': 'a'}])
        self.assertEqual(self.poll(feed, limit=1), [{'id': 'b'}])
        self.assertEqual(self.poll(feed, limit=1), [{'id': 'c'}])
        self.assertEqual(self.poll(feed, limit=1), [])

    def test_state_is_private_ordered_and_bounded(self):
        wm = watermark.Watermark.load('bounded', max_seen=2)
        wm.filter_new([{'id': 'a'}, {'id': 'b'}]); wm.save()
        wm = watermark.Watermark.load('bounded', max_seen=2)
        self.assertEqual(wm.filter_new([{'id': 'c'}]), [{'id': 'c'}]); wm.save()
        self.assertEqual(json.loads((self.directory / 'bounded.json').read_text())['seen_ids'], ['b', 'c'])
        self.assertEqual((self.directory / 'bounded.json').stat().st_mode & 0o077, 0)

    def test_oversized_source_is_refused_without_baseline_or_state_change(self):
        values = [{'id': str(i)} for i in range(501)]
        wm = watermark.Watermark.load('oversized')
        with self.assertRaisesRegex(ValueError, 'exceeds bounded history'):
            wm.filter_new(values)
        self.assertFalse((self.directory / 'oversized.json').exists())
        self.poll([{'id': 'existing'}], name='oversized')
        before = (self.directory / 'oversized.json').read_bytes()
        wm = watermark.Watermark.load('oversized')
        with self.assertRaises(ValueError):
            wm.filter_new(values)
        self.assertEqual((self.directory / 'oversized.json').read_bytes(), before)

    def test_current_window_is_not_evicted_during_capped_polling(self):
        wm = watermark.Watermark.load('window', max_seen=3)
        wm.filter_new([{'id': i} for i in ['old-visible', 'old-hidden-a', 'old-hidden-b']]); wm.save()
        feed = [{'id': i} for i in ['old-visible', 'new-a', 'new-b']]
        wm = watermark.Watermark.load('window', max_seen=3)
        self.assertEqual(wm.filter_new(feed, limit=1), [{'id': 'new-a'}]); wm.save()
        wm = watermark.Watermark.load('window', max_seen=3)
        self.assertEqual(wm.filter_new(feed, limit=1), [{'id': 'new-b'}]); wm.save()
        wm = watermark.Watermark.load('window', max_seen=3)
        self.assertEqual(wm.filter_new(feed, limit=1), []); wm.save()

    def test_overlapping_poll_does_not_replace_state(self):
        first = watermark.Watermark.load('locked')
        try:
            with self.assertRaises(BlockingIOError):
                watermark.Watermark.load('locked')
            first.filter_new([{'id': 'baseline'}]); first.save()
        finally:
            if first._lock:
                first._lock.close()

    def test_corrupt_state_and_symlink_are_not_overwritten(self):
        path = self.directory / 'bad.json'
        path.write_text('broken')
        with self.assertRaises(ValueError):
            watermark.Watermark.load('bad')
        self.assertEqual(path.read_text(), 'broken')
        target = self.directory / 'target'
        target.write_text('preserve')
        (self.directory / 'linked.json').symlink_to(target)
        with self.assertRaises(OSError):
            watermark.Watermark.load('linked')
        self.assertEqual(target.read_text(), 'preserve')

    def test_http_json_script_baseline_new_repeat_and_fetch_error(self):
        data = {'items': [{'id': 'one', 'title': 'one'}], 'status': 200}
        class Handler(BaseHTTPRequestHandler):
            def do_GET(self):
                self.send_response(data['status']); self.end_headers()
                self.wfile.write(json.dumps(data['items']).encode())
            def log_message(self, *args):
                pass
        server = ThreadingHTTPServer(('127.0.0.1', 0), Handler)
        thread = threading.Thread(target=server.serve_forever, daemon=True); thread.start()
        try:
            args = [sys.executable, '-B', str(ROOT / 'skills/watchers/scripts/watch_http_json.py'), '--name', 'http', '--url',
                    'http://127.0.0.1:' + str(server.server_port), '--max', '1']
            def call():
                return subprocess.run(args, capture_output=True, text=True, timeout=5)
            baseline = call(); self.assertEqual((baseline.returncode, baseline.stdout), (0, ''))
            data['items'].insert(0, {'id': 'new', 'title': 'new item'})
            fresh = call(); self.assertEqual(fresh.returncode, 0); self.assertIn('new item', fresh.stdout)
            self.assertEqual(call().stdout, '')
            before = (self.directory / 'http.json').read_bytes()
            data['status'] = 503
            failure = call(); self.assertNotEqual(failure.returncode, 0); self.assertEqual(failure.stdout, '')
            self.assertEqual((self.directory / 'http.json').read_bytes(), before)
        finally:
            server.shutdown(); server.server_close(); thread.join(timeout=3)

    def test_cross_origin_redirect_is_refused(self):
        request = watermark.urllib.request.Request('https://example.com/feed')
        with self.assertRaises(ValueError):
            watermark.SameOriginRedirect().redirect_request(request, None, 302, 'redirect', {}, 'https://other.example/feed')


class MetadataReviewTest(unittest.TestCase):
    def test_audit_catches_missing_reference_cli_and_bad_yaml(self):
        with tempfile.TemporaryDirectory() as temp:
            path = Path(temp) / 'SKILL.md'
            path.write_text('---\nname: hf-cli\ndescription: "Find public model metadata on Hugging Face."\n---\n'
                            '# Example\n```bash\nhf --help\n```\n## Pitfalls\nA limit.\n## Verify\nCheck it.\n[x](references/missing.md)\n')
            with patch.object(audit.shutil, 'which', return_value=None):
                report = audit.inspect_skill(path, Path(temp) / 'bin')
            self.assertIn('missing_linked_files', report['findings'])
            self.assertIn('missing_cli:hf', report['findings'])
            path.write_text('---\nname: [unclosed\n---\nbody')
            self.assertIn('invalid_yaml', audit.inspect_skill(path)['findings'])
            path.write_text('---\nname: {invalid: mapping}\ndescription: "An invalid name type for testing."\n---\nbody')
            self.assertEqual(audit.inspect_tree(Path(temp))['count'], 1)

    def test_metadata_aggregate_does_not_read_messages_or_change_database(self):
        with tempfile.TemporaryDirectory() as temp:
            path = Path(temp) / 'state.db'
            with sqlite3.connect(path) as db:
                db.execute('CREATE TABLE sessions (model TEXT,input_tokens INTEGER,estimated_cost_usd REAL,ended_at INTEGER)')
                db.executemany('INSERT INTO sessions VALUES (?,?,?,?)', [('a', 10, .1, None), ('a', 20, None, 1), ('b', None, None, 1)])
                db.execute('CREATE TABLE messages (content TEXT)'); db.execute('INSERT INTO messages VALUES (?)', ('private-message-sentinel',))
            before = path.read_bytes()
            report = self_check.summarize(path)
            self.assertEqual(report['session_count'], 3)
            self.assertEqual(report['metrics']['input_tokens']['value'], 30)
            self.assertEqual(report['metrics']['input_tokens']['rows_with_value'], 2)
            self.assertEqual(report['metrics']['output_tokens']['state'], 'column_unavailable')
            self.assertEqual(report['metrics']['estimated_cost_usd']['kind'], 'estimate')
            self.assertNotIn('private-message-sentinel', json.dumps(report))
            self.assertEqual(path.read_bytes(), before)

    def test_null_cost_and_missing_database_remain_unknown(self):
        with tempfile.TemporaryDirectory() as temp:
            path = Path(temp) / 'state.db'
            self.assertEqual(self_check.summarize(path)['status'], 'unavailable')
            with sqlite3.connect(path) as db:
                db.execute('CREATE TABLE sessions (estimated_cost_usd REAL)'); db.execute('INSERT INTO sessions VALUES (NULL)')
            report = self_check.summarize(path)['metrics']['estimated_cost_usd']
            self.assertIsNone(report['value']); self.assertEqual(report['state'], 'unavailable')


class CliWrapperTest(unittest.TestCase):
    def invoke(self, arguments):
        with tempfile.TemporaryDirectory() as temporary:
            root = Path(temporary)
            node = root / 'node/bin/node'
            node.parent.mkdir(parents=True)
            node.write_text('#!/usr/bin/env python3\nimport json,sys\nprint(json.dumps(sys.argv[1:]))\n')
            node.chmod(0o700)
            wrapper = root / 'wrapper'
            wrapper.write_text((ROOT / 'bin/playwright-cli').read_text().replace(
                '/home/hermes/.local/share/servernet-araz-skills/approved-v1-20261202', str(root)))
            wrapper.chmod(0o700)
            result = subprocess.run([str(wrapper), *arguments], capture_output=True, text=True, timeout=5)
            self.assertEqual(result.returncode, 0, result.stderr)
            return json.loads(result.stdout)

    def test_browser_configuration_is_supplied_when_opening(self):
        for prefix in [[], ['-s=review'], ['-s', 'review'], ['--json', '--session', 'review']]:
            arguments = prefix + ['open', 'https://servernet.cloud/en']
            with self.subTest(arguments=arguments):
                actual = self.invoke(arguments)
                self.assertEqual(actual[1], '--config')
                self.assertTrue(actual[2].endswith('/playwright.config.json'))
                self.assertEqual(actual[3:], arguments)

    def test_existing_session_commands_receive_only_supported_arguments(self):
        for command in [['snapshot'], ['eval', '() => document.title'], ['screenshot'], ['close'],
                        ['snapshot', 'open'], ['--help']]:
            arguments = ['-s=review', *command]
            with self.subTest(command=command):
                actual = self.invoke(arguments)
                self.assertEqual(actual[1:], arguments)
                self.assertNotIn('--config', actual)


class PackageTest(unittest.TestCase):
    def test_payload_manifest_and_skill_scope(self):
        manifest = installer.verify_package(ROOT)
        self.assertEqual(set(manifest['skills']), installer.EXPECTED)
        for path in (ROOT / 'skills').glob('*/SKILL.md'):
            record = audit.inspect_skill(path)
            self.assertNotIn('invalid_yaml', record['findings'])
            self.assertEqual(record['missing_files'], [])

    def test_tampering_and_path_escape_are_rejected(self):
        import shutil
        with tempfile.TemporaryDirectory() as temp:
            copy = Path(temp) / 'package'; shutil.copytree(ROOT, copy)
            target = copy / 'skills/hf-mem/SKILL.md'; target.write_text(target.read_text() + 'changed')
            with self.assertRaisesRegex(ValueError, 'hash mismatch'):
                installer.verify_package(copy)
            manifest = json.loads((copy / 'manifest.json').read_text())
            manifest['files']['../outside'] = '0' * 64
            (copy / 'manifest.json').write_text(json.dumps(manifest))
            target.write_bytes((ROOT / 'skills/hf-mem/SKILL.md').read_bytes())
            with self.assertRaisesRegex(ValueError, 'Unsafe relative path'):
                installer.verify_package(copy)


class InstallationTest(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory()
        self.addCleanup(temporary.cleanup)
        self.root = Path(temporary.name)
        home = self.root / 'home'
        skills = home / '.hermes/skills'
        state = self.root / 'receipts'
        tools = home / '.local/share/private-tools'
        for directory in [skills / 'existing', home / '.local/bin', state, tools / 'javascript']:
            directory.mkdir(parents=True, exist_ok=True)
        self.existing = skills / 'existing/SKILL.md'
        self.existing.write_text('Existing owner-authored skill; retain byte for byte.')
        (tools / 'requirements.lock').write_text('fixture-python-lock')
        (tools / 'javascript/package-lock.json').write_text('fixture-node-lock')
        self.manifest = json.loads((ROOT / 'manifest.json').read_text())
        locks = {'requirements_sha256': installer.sha(tools / 'requirements.lock'),
                 'npm_lock_sha256': installer.sha(tools / 'javascript/package-lock.json')}
        self.manifest['tool_locks'] = locks
        self.manifest['package_id'] = hashlib.sha256(json.dumps({k: v for k, v in self.manifest.items() if k != 'package_id'},
            sort_keys=True, separators=(',', ':')).encode()).hexdigest()
        (tools / 'status.json').write_text(json.dumps({'stage': 'prepared', **locks}))
        stack = contextlib.ExitStack()
        self.addCleanup(stack.close)
        for name, value in {'HOME': home, 'SKILLS': skills, 'DEST': skills / 'servernet-approved', 'STATE': state,
                            'ARCHIVES': skills.parent / 'servernet-skill-archives',
                            'TOOLS': tools, 'ENGINE': home / 'engine'}.items():
            stack.enter_context(patch.object(installer, name, value))
        stack.enter_context(patch.object(installer.subprocess, 'run', return_value=SimpleNamespace(stdout=self.manifest['engine_sha'] + '\n')))
        stack.enter_context(patch.object(installer.pwd, 'getpwnam', return_value=SimpleNamespace(pw_uid=os.getuid(), pw_gid=os.getgid())))

    def test_additive_install_idempotence_and_scoped_rollback(self):
        before = self.existing.read_bytes()
        result = installer.apply(ROOT, self.manifest)
        self.assertEqual(result['status'], 'installed')
        self.assertTrue(installer.installed_matches(self.manifest))
        self.assertEqual(self.existing.read_bytes(), before)
        self.assertEqual(installer.apply(ROOT, self.manifest)['status'], 'already_installed')
        self.assertEqual(installer.rollback(self.manifest)['status'], 'rolled_back')
        self.assertFalse(installer.DEST.exists())
        self.assertTrue((installer.TOOLS / 'requirements.lock').exists())
        self.assertEqual(self.existing.read_bytes(), before)
        self.assertFalse((installer.HOME / '.local/bin/hf').exists())
        self.assertEqual(list(installer.SKILLS.rglob('SKILL.md')), [self.existing])
        self.assertEqual(len(list(installer.ARCHIVES.rglob('SKILL.md'))), 8)

    def test_rollback_refuses_a_later_manual_edit(self):
        installer.apply(ROOT, self.manifest)
        edited = installer.DEST / 'hf-cli/SKILL.md'
        edited.write_text(edited.read_text() + '\nOwner revision\n')
        before = edited.read_bytes()
        with self.assertRaisesRegex(ValueError, 'Changed live payload'):
            installer.rollback(self.manifest)
        self.assertEqual(edited.read_bytes(), before)

    def test_interrupted_rollback_can_finish_from_its_recorded_progress(self):
        installer.apply(ROOT, self.manifest)
        unlink = Path.unlink
        def fail_one(path, *args, **kwargs):
            if path.name == 'hf-mem':
                raise PermissionError('fixture unlink interruption')
            return unlink(path, *args, **kwargs)
        with patch.object(Path, 'unlink', fail_one):
            with self.assertRaises(PermissionError):
                installer.rollback(self.manifest)
        receipt = installer.STATE / ('install-' + self.manifest['package_id'][:16] + '.json')
        self.assertEqual(json.loads(receipt.read_text())['status'], 'rolling_back')
        self.assertEqual(installer.rollback(self.manifest)['status'], 'rolled_back')
        self.assertEqual(installer.rollback(self.manifest)['status'], 'already_rolled_back')
        self.assertFalse(installer.DEST.exists())
        self.assertEqual(list((installer.HOME / '.local/bin').glob('*')), [])

    def test_inactive_archive_does_not_block_a_distinct_reviewed_package(self):
        installer.apply(ROOT, self.manifest)
        installer.rollback(self.manifest)
        next_manifest = dict(self.manifest, reviewed_revision='next')
        next_manifest['package_id'] = hashlib.sha256(json.dumps({k: v for k, v in next_manifest.items() if k != 'package_id'},
            sort_keys=True, separators=(',', ':')).encode()).hexdigest()
        self.assertEqual(installer.apply(ROOT, next_manifest)['status'], 'installed')
        self.assertTrue(installer.installed_matches(next_manifest))

    def test_preexisting_wrapper_blocks_before_any_activation(self):
        binary = installer.HOME / '.local/bin/hf'
        binary.write_text('existing executable')
        with self.assertRaisesRegex(ValueError, 'wrapper already exists'):
            installer.apply(ROOT, self.manifest)
        self.assertEqual(binary.read_text(), 'existing executable')
        self.assertFalse(installer.DEST.exists())

    def test_archive_symlink_is_rejected_before_activation(self):
        elsewhere = self.root / 'elsewhere'; elsewhere.mkdir()
        installer.ARCHIVES.symlink_to(elsewhere, target_is_directory=True)
        with self.assertRaisesRegex(ValueError, 'archive directory'):
            installer.apply(ROOT, self.manifest)
        self.assertFalse(installer.DEST.exists())
        self.assertEqual(list(installer.SKILLS.rglob('SKILL.md')), [self.existing])
        self.assertEqual(list(elsewhere.iterdir()), [])

    def test_staged_copies_are_absent_from_the_native_index(self):
        rename = os.rename
        checked = []
        def verify_before_rename(source, target):
            if Path(target) == installer.DEST:
                self.assertEqual(list(installer.SKILLS.rglob('SKILL.md')), [self.existing])
                self.assertEqual(Path(source).parent, installer.ARCHIVES)
                checked.append(True)
            return rename(source, target)
        with patch.object(installer.os, 'rename', side_effect=verify_before_rename):
            installer.apply(ROOT, self.manifest)
        self.assertEqual(checked, [True])

    def test_partial_wrapper_failure_rolls_back_only_the_new_payload(self):
        real_link = os.link
        calls = []
        def link(source, target):
            calls.append(str(target))
            if len(calls) == 2:
                raise OSError('fixture write failure')
            return real_link(source, target)
        before = self.existing.read_bytes()
        with patch.object(installer.os, 'link', side_effect=link):
            with self.assertRaisesRegex(OSError, 'fixture write failure'):
                installer.apply(ROOT, self.manifest)
        self.assertFalse(installer.DEST.exists())
        self.assertEqual(self.existing.read_bytes(), before)
        self.assertEqual(list((installer.HOME / '.local/bin').glob('*')), [])
        self.assertEqual(list(installer.SKILLS.rglob('SKILL.md')), [self.existing])
        receipt = installer.STATE / ('install-' + self.manifest['package_id'][:16] + '.json')
        self.assertEqual(json.loads(receipt.read_text())['status'], 'rolled_back')


if __name__ == '__main__':
    unittest.main()
