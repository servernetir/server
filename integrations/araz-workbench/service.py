#!/usr/bin/env python3
"""Owner-local operations service, one heavy worker, private Unix socket only."""
import argparse
import json
import os
from pathlib import Path
import re
import signal
import socketserver
import threading
import time
import urllib.request
from http.server import BaseHTTPRequestHandler

from operations import Operations
from state import State
from telemetry import Telemetry


def probe(url):
    try:
        with urllib.request.urlopen(url, timeout=1) as response:
            return {'reachable': response.status == 200}
    except Exception:
        return {'reachable': False}


class Workbench:
    def __init__(self, config, source):
        self.config = config
        self.source = source
        self.state = State(Path(config['state']))
        self.operations = Operations(config, self.state, source)
        self.telemetry = Telemetry(self.state)
        self.stop = threading.Event()
        self.wake = threading.Event()
        self.state.interrupt_running()

    def worker(self):
        while not self.stop.is_set():
            job = self.state.claim()
            if job is None:
                self.wake.wait(1)
                self.wake.clear()
                continue
            start = time.monotonic()
            status, error_type = 'done', None
            try:
                result = self.operations.execute(job['operation'], job['payload'], job['id'])
                if job['operation'] == 'site_qa' and result.get('status') == 'failed':
                    status, error_type = 'failed', 'QualityCheckFailed'
                if job['operation'] == 'memory_note':
                    self.state.finish_note_and_index(job['id'], result)
                else:
                    self.state.finish(job['id'], result, error_type=error_type)
            except Exception as error:
                status, error_type = 'failed', type(error).__name__
                self.state.finish(job['id'], error_type=error_type)
                # Private logs stay private; only the exception class reaches telemetry.
                import traceback
                with (self.state.root / 'errors.log').open('a') as output:
                    output.write(job['id'] + '\n')
                    traceback.print_exc(file=output)
            self.telemetry.emit({'kind': 'job', 'tool': job['operation'], 'status': status,
                                 'elapsed_ms': int((time.monotonic() - start) * 1000),
                                 'error_type': error_type, 'correlation': job['id']})

    def summary(self):
        jobs = [{k: v for k, v in item.items() if k != 'result'} for item in self.state.jobs()]
        memory = {}
        for line in Path('/proc/meminfo').read_text().splitlines():
            if line.split(':')[0] in {'MemTotal', 'MemAvailable'}:
                memory[line.split(':')[0]] = int(line.split()[1]) * 1024
        runtime = Path(self.config['runtime'])
        models = json.loads((runtime / 'models.lock.json').read_text()) if (runtime / 'models.lock.json').exists() else {}
        skills = []
        root = Path('/home/hermes/.hermes/skills')
        for file in sorted(root.glob('**/SKILL.md')):
            if any(part.startswith('.') for part in file.relative_to(root).parts):
                continue
            text = file.read_text(errors='replace')[:6000]
            match = re.search(r'^description:\s*(.+)$', text, re.M)
            skills.append({'name': file.parent.name, 'group': file.relative_to(root).parts[0],
                           'description': match.group(1).strip('"\' ')[:160] if match else ''})
        model = self.config['model_connection']
        services = {'prometheus': probe('http://127.0.0.1:9090/-/ready'),
                    'grafana': probe('http://127.0.0.1:3300/api/health'),
                    'loki': probe('http://127.0.0.1:3100/ready'),
                    'langfuse_lite': probe('http://127.0.0.1:3301/api/public/health')}
        return {'version': '1.0.0', 'jobs': jobs, 'checks': self.state.checks(), 'events': self.state.events(),
                'services': services, 'memory': memory, 'models': models, 'skills': skills,
                'graph': self.state.graph(), 'model_connection': model,
                'limits': {'max_upload_bytes': self.config['max_upload_bytes'], 'audio_seconds': 120,
                           'pdf_pages': 30, 'parallel_heavy_jobs': 1, 'queue_cap': 5},
                'privacy': 'metadata_only', 'cost': {'billed_total_usd': None, 'reason': 'provider_receipt_required'},
                'langfuse_mode': 'loopback_internal_beta_emulator'}


class Handler(BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'

    def log_message(self, *_):
        pass

    def respond(self, code, payload):
        data = json.dumps(payload, ensure_ascii=False).encode()
        self.send_response(code)
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        self.send_header('Content-Length', str(len(data)))
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):
        try:
            app = self.server.app
            if self.path == '/health':
                return self.respond(200, {'status': 'ready', 'transport': 'private_unix_socket'})
            if self.path == '/summary':
                return self.respond(200, app.summary())
            if re.fullmatch('/jobs/[a-f0-9]{32}', self.path):
                return self.respond(200, app.state.job(self.path.rsplit('/', 1)[1]))
            return self.respond(404, {'error': 'not_found'})
        except (ValueError, LookupError) as error:
            self.respond(400, {'error': str(error)})
        except Exception:
            self.respond(503, {'error': 'service_unavailable'})

    def do_POST(self):
        try:
            length = int(self.headers.get('Content-Length', '0'))
            maximum = 15 * 1024 * 1024 if self.path == '/uploads' else 32000
            if not 0 < length <= maximum:
                return self.respond(413, {'error': 'body_too_large'})
            data = json.loads(self.rfile.read(length))
            if not isinstance(data, dict):
                raise ValueError('invalid_payload')
            app = self.server.app
            if self.path == '/jobs':
                job = app.state.submit(data['operation'], data.get('payload', {}), data['request_key'])
                app.wake.set()
                return self.respond(202, job)
            if self.path == '/uploads':
                return self.respond(201, app.operations.upload(data['name'], data['base64']))
            if self.path == '/events':
                app.telemetry.emit(data)
                return self.respond(202, {'accepted': True})
            return self.respond(404, {'error': 'not_found'})
        except (ValueError, KeyError, TypeError) as error:
            self.respond(400, {'error': str(error)[:160] if isinstance(error, ValueError) else 'invalid_payload'})
        except Exception:
            self.respond(503, {'error': 'service_unavailable'})


class Server(socketserver.ThreadingMixIn, socketserver.UnixStreamServer):
    daemon_threads = True
    request_queue_size = 8

    def get_request(self):
        connection, address = super().get_request()
        connection.settimeout(10)
        return connection, address


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--config', required=True, type=Path)
    args = parser.parse_args()
    os.umask(0o077)
    app = Workbench(json.loads(args.config.read_text()), Path(__file__).parent)
    sock = Path(app.config['socket'])
    if sock.exists():
        if not sock.is_socket():
            raise ValueError('unsafe_socket_path')
        sock.unlink()
    with Server(str(sock), Handler) as server:
        server.app = app
        sock.chmod(0o600)
        threading.Thread(target=app.worker, name='bounded-worker', daemon=True).start()
        def terminate(*_):
            app.stop.set()
            threading.Thread(target=server.shutdown, daemon=True).start()
        signal.signal(signal.SIGTERM, terminate)
        signal.signal(signal.SIGINT, terminate)
        server.serve_forever(poll_interval=0.5)
    sock.unlink(missing_ok=True)


if __name__ == '__main__':
    main()
