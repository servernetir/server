"""Private Unix-socket client shared by the dashboard and bounded MCP tools."""
import http.client
import json
import socket

SOCKET = '/run/servernet-araz-workbench/api.sock'


class Connection(http.client.HTTPConnection):
    def __init__(self, path=SOCKET, timeout=5):
        super().__init__('localhost', timeout=timeout)
        self.path = path

    def connect(self):
        self.sock = socket.socket(socket.AF_UNIX, socket.SOCK_STREAM)
        self.sock.settimeout(self.timeout)
        self.sock.connect(self.path)


def request(method, path, body=None, socket_path=SOCKET, timeout=5):
    if method not in {'GET', 'POST'} or not path.startswith('/'):
        raise ValueError('invalid_request')
    connection = Connection(socket_path, timeout)
    try:
        data = None if body is None else json.dumps(body, ensure_ascii=False).encode()
        connection.request(method, path, data, {'Content-Type': 'application/json'})
        response = connection.getresponse()
        result = json.loads(response.read(4 * 1024 * 1024))
        if response.status >= 400:
            raise ValueError(result.get('error', 'workbench_request_failed'))
        return result
    finally:
        connection.close()
