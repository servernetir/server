import base64
import importlib.util
import json
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).parents[1]
sys.path.insert(0, str(ROOT))
from operations import Operations, note_source
from state import State
from mcp_server import dispatch


class OperationTests(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.state = State(Path(self.directory.name))
        self.operations = Operations({'runtime': self.directory.name, 'max_upload_bytes': 100}, self.state, ROOT)

    def tearDown(self):
        self.directory.cleanup()

    def test_upload_and_server_paths_are_bounded(self):
        item = self.operations.upload('note.md', base64.b64encode(b'hello').decode())
        path = self.operations.uploaded_path(item['upload_id'])
        self.assertEqual(path.read_text(), 'hello')
        self.assertEqual(path.stat().st_mode & 0o777, 0o600)
        for value in ['../note.md', '/etc/passwd', 'a.exe']:
            with self.assertRaises(ValueError):
                self.operations.upload(value, 'aGVsbG8=')
        for value in ['/etc/passwd', '../note.md']:
            with self.assertRaises(ValueError):
                self.operations.uploaded_path(value)
        with self.assertRaisesRegex(ValueError, 'too_large'):
            self.operations.upload('a.md', base64.b64encode(b'a' * 101).decode())
        with self.assertRaises(ValueError):
            self.operations.uploaded_path(item['upload_id'], audio=True)

    def test_symlink_cannot_substitute_an_uploaded_file(self):
        item = self.operations.upload('note.md', 'aGVsbG8=')
        path = self.operations.uploaded_path(item['upload_id'])
        path.unlink()
        path.symlink_to('/etc/passwd')
        with self.assertRaisesRegex(ValueError, 'invalid_upload'):
            self.operations.uploaded_path(item['upload_id'])

    def test_notes_cannot_escape_namespaces(self):
        self.assertEqual(note_source('Library/ServerNet/RTL.md'), 'Library/ServerNet/RTL.md')
        for name in ['private.md', '/etc/secret.md', 'Operations/../secret.md', 'Library/ServerNet\\bad.md',
                     'Operations//secret.md', 'Operations/./secret.md', 'Operations/a\nsecret.md',
                     'Operations Journal/Plugin Audit/2026-12-04.md',
                     'Operations Journal/Agent Notes/hermes/private.md', 'Operations Journal/Raw Tickets/a.md']:
            with self.assertRaises(ValueError):
                note_source(name)

    def test_curated_history_is_indexed_with_original_source_and_unicode(self):
        sources = ['Operations Journal/Support Lessons/2026-12-04.md',
                   'Operations Journal/GitHub Develop/2026-12-04.md']
        self.operations.config['brain_seed_notes'] = sources
        content = '# دانش پشتیبانی\nنتیجهٔ ثبت‌شده، تأیید رفع فعلی نیست.\n'
        vector = [1.0] + [0.0] * 1023
        def worker(kind, payload, _):
            return {'vectors': [vector, vector]} if kind == 'embed' else {'engine': 'explicit-links'}
        with patch.object(self.operations, 'read_note', return_value=content), patch.object(self.operations, 'worker', side_effect=worker):
            result = self.operations.execute('memory_sync', {}, 'd' * 32)
        self.assertEqual(result['sources'], sources)
        self.assertEqual(result['indexed_notes'], 2)
        citations = self.state.search('دانش', vector)
        self.assertEqual({c['source'] for c in citations}, set(sources))
        self.assertTrue(all('دانش' in c['excerpt'] and c['line_start'] >= 1 for c in citations))

    def test_gpu_shell_text_and_invalid_capacity_never_spawn(self):
        with patch('operations.subprocess.run') as run:
            for value in [{'model': '$(unsafe)/test'}, {'model': 'Qwen/test', 'memory_gib': True},
                          {'model': 'Qwen/test', 'context_tokens': 10000000}]:
                with self.assertRaises(ValueError):
                    self.operations.execute('gpu_fit', value, 'a' * 32)
            run.assert_not_called()

    def test_voice_engine_is_bounded_and_default_is_local_whisper(self):
        item = self.operations.upload('voice.wav', base64.b64encode(b'synthetic').decode())
        with patch.object(self.operations, 'worker', return_value={'text': 'test', 'model': {'repo_id': 'pinned-local'}}) as worker:
            self.operations.execute('transcribe', {'upload_id': item['upload_id']}, 'a' * 32)
            self.assertEqual(worker.call_args.args[0], 'transcribe_whisper')
            self.assertEqual(self.state.checks()['transcribe']['evidence']['engine'], {'repo_id': 'pinned-local'})
            worker.reset_mock()
            with self.assertRaisesRegex(ValueError, 'unsupported_audio_engine'):
                self.operations.execute('transcribe', {'upload_id': item['upload_id'], 'engine': '/arbitrary/code'}, 'b' * 32)
            worker.assert_not_called()

    def test_brain_optimistic_revision_is_passed_without_shell(self):
        payload = {'slug': 'verified-note', 'title': 'Verified note', 'summary': 'Local result',
                   'evidence': 'Synthetic fixture passed', 'next_step': 'Review later', 'revision': 'b' * 32}
        with patch('operations.subprocess.run') as run:
            run.return_value.returncode = 0
            run.return_value.stdout = json.dumps({'status': 'updated', 'revision': 'c' * 32})
            self.operations.execute('memory_note', payload, 'a' * 32)
            self.assertEqual(run.call_args.args[0][-2:], ['--revision', 'b' * 32])
            self.assertNotIn('shell', run.call_args.kwargs)
        with patch('operations.subprocess.run') as run:
            run.return_value.returncode = 1
            run.return_value.stdout = json.dumps({'status': 'conflict'})
            with self.assertRaisesRegex(RuntimeError, 'rejected'):
                self.operations.execute('memory_note', payload, 'a' * 32)
            self.assertEqual(run.call_count, 1)

    def test_missing_metrics_are_unknown_and_never_mutate(self):
        with patch('operations.urllib.request.urlopen', side_effect=OSError('unavailable')), patch('operations.subprocess.run') as run:
            result = self.operations.execute('incident_snapshot', {}, 'a' * 32)
        self.assertTrue(all(v['status'] == 'unknown' for v in result['evidence'].values()))
        self.assertEqual(result['actions_executed'], [])
        run.assert_not_called()

    def test_mcp_has_no_generic_execution_tool(self):
        names = {t['name'] for t in dispatch({'method': 'tools/list'})['tools']}
        self.assertEqual(names, {'workbench_status', 'workbench_run', 'workbench_job', 'brain_note_revision'})
        result = dispatch({'method': 'tools/call', 'params': {'name': 'shell', 'arguments': {'command': 'unsafe'}}})
        self.assertTrue(result['isError'])

    def test_partial_qa_failure_retains_the_completed_cases(self):
        folder = self.operations.runs / ('c' * 32)
        output = folder / 'site-qa'
        output.mkdir(parents=True)
        (output / 'result.json').write_text(json.dumps({'status': 'failed', 'results': [
            {'browser': 'chromium', 'findings': []}, {'browser': 'webkit', 'findings': ['horizontal_overflow']}]}))
        with patch('operations.subprocess.run') as run:
            run.return_value.returncode = 2
            run.return_value.stdout = ''
            run.return_value.stderr = 'Synthetic browser startup error'
            result = self.operations.execute('site_qa', {}, 'c' * 32)
        self.assertEqual(result['case_count'], 2)
        self.assertEqual(result['cases_with_findings'], 1)
        self.assertEqual(self.state.checks()['site_qa']['status'], 'failed')
        self.assertTrue((folder / 'qa-process.log').is_file())

    def test_missing_brain_note_is_a_readable_status(self):
        from mcp_server import call
        with patch('mcp_server.subprocess.run') as run:
            run.return_value.returncode = 3
            run.return_value.stdout = '{"status":"not_found"}'
            self.assertEqual(call('brain_note_revision', {'slug': 'new-note'}), {'status': 'not_found'})


class HookTests(unittest.TestCase):
    def test_content_and_customer_identifiers_are_not_projected(self):
        spec = importlib.util.spec_from_file_location('wb_hooks', ROOT / 'plugin/__init__.py')
        plugin = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(plugin)
        raw = {'model': 'Qwen/test', 'provider': 'gateway', 'session_id': 'customer-private-id',
               'api_request_id': 'request-private-id', 'api_duration': 1.25,
               'usage': {'input_tokens': 15, 'output_tokens': 7},
               'messages': ['secret content'], 'response': 'secret reply', 'tool_args': {'token': 'secret'}}
        event = plugin.project('llm', raw)
        self.assertEqual(event['elapsed_ms'], 1250)
        self.assertEqual(event['input_tokens'], 15)
        encoded = json.dumps(event)
        for value in ['customer-private-id', 'request-private-id', 'secret content', 'secret reply', 'tool_args']:
            self.assertNotIn(value, encoded)
        self.assertNotIn('cost_usd', event)
        self.assertEqual(plugin.identifier('https://credential.example/token'), 'unknown')


if __name__ == '__main__':
    unittest.main()
