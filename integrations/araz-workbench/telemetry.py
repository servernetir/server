"""Export only the metadata projection. Provider bills remain unknown without a receipt."""
import json
import queue
import threading
import time
import urllib.request

from state import safe_event


class Telemetry:
    def __init__(self, state):
        self.state = state
        self.queue = queue.Queue(maxsize=256)
        self.client = None
        threading.Thread(target=self.run, name='metadata-export', daemon=True).start()

    def emit(self, event):
        clean = self.state.event(event)
        try:
            self.queue.put_nowait(clean)
        except queue.Full:
            self.state.check('telemetry_export', 'degraded', {'reason': 'export_queue_full'})

    def export(self, event):
        event = safe_event(event)
        if self.client is None:
            from langfuse import Langfuse
            self.client = Langfuse(public_key='pk-lf-araz-local', secret_key='sk-lf-araz-local',
                                   base_url='http://127.0.0.1:3301', timeout=3,
                                   flush_at=1, flush_interval=1)
        kind = 'generation' if event['kind'] == 'llm' else 'span'
        arguments = {'name': 'araz-' + event['kind'], 'as_type': kind,
                     'metadata': event, 'level': 'ERROR' if event.get('status') == 'failed' else 'DEFAULT'}
        if kind == 'generation':
            arguments['model'] = event.get('model')
            arguments['usage_details'] = {k: event[v] for k, v in [('input', 'input_tokens'), ('output', 'output_tokens')] if v in event}
            if 'cost_usd' in event:
                arguments['cost_details'] = {'total': event['cost_usd']}
        with self.client.start_as_current_observation(**arguments):
            pass
        self.client.flush()
        payload = {'streams': [{'stream': {'app': 'araz-workbench', 'kind': event['kind']},
                                'values': [[str(time.time_ns()), json.dumps(event)]]}]}
        request = urllib.request.Request('http://127.0.0.1:3100/loki/api/v1/push',
                                         data=json.dumps(payload).encode(), headers={'Content-Type': 'application/json'})
        with urllib.request.urlopen(request, timeout=3) as response:
            if response.status != 204:
                raise RuntimeError('loki_write_failed')

    def run(self):
        while True:
            event = self.queue.get()
            try:
                self.export(event)
                self.state.check('telemetry_export', 'passed', {'projection': 'metadata_only', 'backend': 'Langfuse Lite internal pilot and Loki'})
            except Exception as error:
                self.state.check('telemetry_export', 'degraded', {'error_type': type(error).__name__})
            finally:
                self.queue.task_done()
