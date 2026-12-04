import importlib.util
import hashlib
import json
from pathlib import Path
import sys
import unittest

import yaml

ROOT = Path(__file__).parents[1]
sys.path.insert(0, str(ROOT))
import deploy


class ReleaseTests(unittest.TestCase):
    def test_partial_or_unreviewed_qa_cannot_activate(self):
        rows = [{'browser': browser, 'locale': locale, 'width': width, 'findings': []}
                for browser in ['chromium', 'webkit'] for locale in ['fa', 'en', 'tr', 'az', 'ar', 'fr', 'ru'] for width in [390, 1440]]
        report = {'status': 'passed', 'results': rows}
        deploy.reviewed_qa(report, {}, 'a' * 40, 'job')
        with self.assertRaisesRegex(ValueError, 'incomplete'):
            deploy.reviewed_qa({**report, 'results': rows[:17]}, {}, 'a' * 40, 'job')
        rows[0]['findings'] = ['http_status']
        report['status'] = 'completed_with_findings'
        with self.assertRaisesRegex(ValueError, 'exact_review'):
            deploy.reviewed_qa(report, {}, 'a' * 40, 'job')
        review = {'source_sha': 'a' * 40, 'qa_job_id': 'job',
                  'report_sha256': hashlib.sha256(json.dumps(report, sort_keys=True, ensure_ascii=False).encode()).hexdigest(),
                  'disposition': 'workbench_activation_only_website_findings_remain_open',
                  'acknowledgements': [{'case': 'chromium:fa:390', 'reason': 'Observed access denial; public page findings remain open.'}]}
        deploy.reviewed_qa(report, review, 'a' * 40, 'job')
        with self.assertRaisesRegex(ValueError, 'exact_review'):
            deploy.reviewed_qa(report, review, 'b' * 40, 'job')

    def test_native_model_auth_and_existing_servers_are_preserved(self):
        original = {'model': {'model': 'existing-model', 'base_url': 'https://gateway.invalid/v1'},
                    'mcp_servers': {'servernet_ops': {'command': '/existing/ops', 'args': []}},
                    'platform_toolsets': {'api_server': ['mcp-servernet_ops'], 'cli': ['hermes-cli']},
                    'plugins': {'enabled': ['servernet_dashboard'], 'disabled': []},
                    'unrelated': {'auth_policy': 'existing'}}
        result = yaml.safe_load(deploy.native_config(yaml.safe_dump(original), deploy.ROOT / 'current'))
        self.assertEqual(result['model'], original['model'])
        self.assertEqual(result['mcp_servers']['servernet_ops'], original['mcp_servers']['servernet_ops'])
        self.assertEqual(result['unrelated'], original['unrelated'])
        self.assertEqual(result['platform_toolsets']['cli'], ['hermes-cli'])
        self.assertIn('--disable-write', result['mcp_servers']['araz_grafana']['args'])
        self.assertIn('--disable-api', result['mcp_servers']['araz_grafana']['args'])
        self.assertNotIn('--enable-query', result['mcp_servers']['araz_grafana']['args'])
        self.assertEqual(yaml.safe_load(deploy.native_config(yaml.safe_dump(result), deploy.ROOT / 'current')), result)

    def test_native_conflicts_fail_closed(self):
        for value in [{'plugins': {'enabled': [], 'disabled': ['araz-workbench']}},
                      {'mcp_servers': {'araz_workbench': {'command': '/unexpected'}}}]:
            with self.assertRaises(ValueError):
                deploy.native_config(yaml.safe_dump(value), deploy.ROOT / 'current')

    def test_six_skills_have_native_os_gate_and_short_descriptions(self):
        files = sorted((ROOT / 'skills').glob('*/SKILL.md'))
        self.assertEqual(len(files), 6)
        for file in files:
            front = yaml.safe_load(file.read_text().split('---', 2)[1])
            self.assertEqual(front['name'], file.parent.name)
            self.assertLessEqual(len(front['description']), 60)
            self.assertTrue(front['description'].endswith('.'))
            self.assertEqual(front['platforms'], ['linux'])
            self.assertTrue(front['author'].startswith('Ehsan Ebrahimi'))
            text = file.read_text()
            for heading in ['When to Use', 'Prerequisites', 'How to Run', 'Quick Reference', 'Procedure', 'Pitfalls', 'Verification']:
                self.assertIn('## ' + heading, text)


if __name__ == '__main__':
    unittest.main()
