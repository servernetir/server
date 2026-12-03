import json
from pathlib import Path
import sys
import tempfile
import threading
import unittest
from unittest.mock import Mock

ROOT = Path(__file__).parents[1]
sys.path.insert(0, str(ROOT))
from client import request
from service import Server, Handler
from state import State


class TransportTests(unittest.TestCase):
    def test_private_socket_job_replay_validation_and_result(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            app = Mock()
            app.state = State(root)
            app.summary.return_value = {'privacy': 'metadata_only'}
            app.operations.upload.side_effect = ValueError('unsupported_upload')
            sock = str(root / 'private.sock')
            with Server(sock, Handler) as server:
                server.app = app
                thread = threading.Thread(target=server.serve_forever, daemon=True)
                thread.start()
                try:
                    self.assertEqual(request('GET', '/health', socket_path=sock)['status'], 'ready')
                    body = {'operation': 'site_qa', 'payload': {}, 'request_key': 'request-key-once'}
                    first = request('POST', '/jobs', body, socket_path=sock)
                    again = request('POST', '/jobs', body, socket_path=sock)
                    self.assertEqual(first['id'], again['id'])
                    with self.assertRaisesRegex(ValueError, 'invalid_operation'):
                        request('POST', '/jobs', {**body, 'operation': 'shell'}, socket_path=sock)
                    with self.assertRaisesRegex(ValueError, 'unsupported_upload'):
                        request('POST', '/uploads', {'name': 'bad.exe', 'base64': 'aA=='}, socket_path=sock)
                    app.state.claim()
                    app.state.finish(first['id'], {'scope': 'synthetic'})
                    self.assertEqual(request('GET', '/jobs/' + first['id'], socket_path=sock)['result']['scope'], 'synthetic')
                finally:
                    server.shutdown()
                    thread.join(timeout=3)


if __name__ == '__main__':
    unittest.main()
