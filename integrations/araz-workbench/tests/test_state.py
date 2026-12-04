import importlib.util
import json
from pathlib import Path
import tempfile
import unittest

spec = importlib.util.spec_from_file_location('state', Path(__file__).parents[1] / 'state.py')
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
State, safe_event = module.State, module.safe_event


class StateTests(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.state = State(Path(self.directory.name))

    def tearDown(self):
        self.directory.cleanup()

    def test_request_replay_conflict_and_no_replay_after_failure(self):
        a = self.state.submit('document', {'upload_id': 'example'}, 'request-key-0001')
        self.assertEqual(self.state.submit('document', {'upload_id': 'example'}, 'request-key-0001')['id'], a['id'])
        with self.assertRaisesRegex(ValueError, 'conflict'):
            self.state.submit('document', {'upload_id': 'other'}, 'request-key-0001')
        self.state.claim()
        self.state.finish(a['id'], error_type='TimeoutError')
        self.assertEqual(self.state.submit('document', {'upload_id': 'example'}, 'request-key-0001')['status'], 'failed')
        self.assertIsNone(self.state.claim())

    def test_interrupted_job_is_not_replayed(self):
        a = self.state.submit('site_qa', {}, 'request-key-0002')
        self.state.claim()
        self.state.interrupt_running()
        self.assertEqual(self.state.job(a['id'])['status'], 'interrupted')
        self.assertIsNone(self.state.claim())

    def test_committed_note_and_readonly_index_followup_are_atomic(self):
        note = self.state.submit('memory_note', {'slug': 'note'}, 'request-key-note')
        self.state.claim()
        for i in range(4):
            self.state.submit('document', {}, f'request-wait-{i:04d}')
        result = self.state.finish_note_and_index(note['id'], {'revision': 'a' * 32,
                        'status': 'created', 'source': 'Operations Journal/Agent Notes/araz/note.md'})
        self.assertEqual(self.state.job(note['id'])['status'], 'done')
        followup = self.state.job(result['index_job_id'])
        self.assertEqual(followup['operation'], 'memory_sync')
        self.assertEqual(followup['status'], 'queued')
        self.assertEqual(sum(j['status'] in {'running', 'queued'} for j in self.state.jobs()), 5)
        with self.assertRaisesRegex(ValueError, 'note_job_not_running'):
            self.state.finish_note_and_index(note['id'], {'revision': 'a' * 32, 'source': 'Operations Journal/Agent Notes/araz/note.md'})

    def test_search_normalizes_persian_and_keeps_citations(self):
        self.state.index('Library/ServerNet/RTL.md', 'راهنمای فارسی', 'حروف فارسی و چینش راست به چپ')
        found = self.state.search('فارسي')
        self.assertEqual(found[0]['source'], 'Library/ServerNet/RTL.md')
        self.assertEqual(found[0]['retrieval'], 'lexical')
        self.assertEqual(len(found[0]['digest']), 64)
        self.assertEqual(found[0]['line_start'], 1)

    def test_reindex_replaces_links_and_vectors_checked(self):
        self.state.index('One.md', 'One', '[[Two]]')
        self.assertEqual(self.state.graph()['edges'][0]['target'], 'Two')
        self.state.index('One.md', 'One', '[[Three]]')
        self.assertEqual(self.state.graph()['edges'][0]['target'], 'Three')
        with self.assertRaisesRegex(ValueError, 'invalid_vector'):
            self.state.index('Two.md', 'Two', '', [float('nan')] * 1024)

    def test_citation_excerpt_contains_the_matching_lines(self):
        lines = ['boilerplate'] * 80 + ['متن فارسی هدف'] + ['later'] * 50
        self.state.index('Library/ServerNet/Long.md', 'Long note', '\n'.join(lines))
        found = self.state.search('هدف')[0]
        self.assertIn('متن فارسی هدف', found['excerpt'])
        self.assertEqual(found['excerpt'], '\n'.join(lines[found['line_start'] - 1:found['line_end']]))

    def test_metadata_cannot_capture_bodies_or_arbitrary_labels(self):
        result = safe_event({'kind': 'llm', 'model': 'Qwen/test', 'input_tokens': 12,
                             'request': {'messages': ['private']}, 'output': 'private',
                             'tool_args': {'token': 'private'}, 'provider': 'https://private/path',
                             'error_type': 'person@example.com'})
        self.assertEqual(result, {'kind': 'llm', 'model': 'Qwen/test', 'input_tokens': 12})

    def test_queue_and_path_boundaries(self):
        for i in range(5):
            self.state.submit('site_qa', {}, f'request-key-{i:04d}')
        with self.assertRaisesRegex(ValueError, 'queue_full'):
            self.state.submit('site_qa', {}, 'request-key-next')
        with self.assertRaisesRegex(ValueError, 'invalid_note_source'):
            self.state.index('../credentials.md', 'bad', 'bad')
        with self.assertRaisesRegex(ValueError, 'invalid_operation'):
            self.state.submit('shell', {'command': 'bad'}, 'request-key-next')


if __name__ == '__main__':
    unittest.main()
