"""Fail-open, bounded metadata observers. Never inspect prompts or tool arguments."""
import hashlib
import http.client
import json
import queue
import re
import socket
import threading

_queue = queue.Queue(maxsize=128)
_started = False
_lock = threading.Lock()


def identifier(value):
    value = str(value or '')
    return value if re.fullmatch(r'[A-Za-z0-9_./:+ -]{1,140}', value) and '://' not in value else 'unknown'


def project(kind, values, failed=False):
    event = {'kind': kind, 'status': 'failed' if failed else 'done'}
    if kind == 'llm':
        event['model'] = identifier(values.get('response_model') or values.get('model'))
        event['provider'] = identifier(values.get('provider'))
        usage = values.get('usage') or {}
        for field in ('input_tokens', 'output_tokens'):
            value = usage.get(field)
            if type(value) is int and value >= 0:
                event[field] = value
        duration = values.get('api_duration')
        if type(duration) in (float, int) and 0 <= duration <= 86400:
            event['elapsed_ms'] = int(duration * 1000)
        event['cost_source'] = 'provider_receipt_required'
    else:
        event['tool'] = identifier(values.get('tool_name'))
    key = str(values.get('session_id', '')) + ':' + str(values.get('api_request_id', values.get('tool_call_id', '')))
    event['correlation'] = hashlib.sha256(key.encode()).hexdigest()[:24]
    return event


class Connection(http.client.HTTPConnection):
    def connect(self):
        self.sock = socket.socket(socket.AF_UNIX, socket.SOCK_STREAM)
        self.sock.settimeout(0.5)
        self.sock.connect('/run/servernet-araz-workbench/api.sock')


def send_loop():
    while True:
        event = _queue.get()
        connection = Connection('localhost', timeout=0.5)
        try:
            connection.request('POST', '/events', json.dumps(event), {'Content-Type': 'application/json'})
            response = connection.getresponse()
            response.read(1000)
        except Exception:
            pass
        finally:
            connection.close()
            _queue.task_done()


def observe(kind, values, failed=False):
    try:
        _queue.put_nowait(project(kind, values, failed))
    except Exception:
        pass


def register(ctx):
    global _started
    with _lock:
        if not _started:
            threading.Thread(target=send_loop, name='araz-metadata', daemon=True).start()
            _started = True
    ctx.register_hook('post_api_request', lambda **kw: observe('llm', kw))
    ctx.register_hook('post_auxiliary_call', lambda **kw: observe('llm', kw))
    ctx.register_hook('api_request_error', lambda **kw: observe('llm', kw, True))
    ctx.register_hook('post_tool_call', lambda **kw: observe('tool', kw, bool(kw.get('error'))))
