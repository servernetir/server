import importlib.util
import hashlib
import json
from pathlib import Path
import sys
import tempfile
import subprocess
import errno
import shutil
import unittest
from unittest.mock import patch

import yaml

ROOT = Path(__file__).parents[1]
sys.path.insert(0, str(ROOT))
import deploy


class ReleaseTests(unittest.TestCase):
    def test_staged_update_recovers_the_exact_prior_native_skill_receipt(self):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            backup = root / 'specific-attempt'
            backup.mkdir()
            old = {'source_sha': 'a' * 40, 'native_skill_files': {'araz-brain-memory/SKILL.md': 'b' * 64}}
            (backup / 'previous-installation.json').write_text(json.dumps(old))
            staged = {'phase': 'services_started_pending_acceptance', 'source_sha': 'c' * 40,
                      'previous': 'a' * 40, 'backup': str(backup)}
            with patch.object(deploy, 'BACKUPS', root):
                self.assertEqual(deploy.native_skill_preimage(staged), old['native_skill_files'])
                old['source_sha'] = 'd' * 40
                (backup / 'previous-installation.json').write_text(json.dumps(old))
                with self.assertRaisesRegex(ValueError, 'identity_changed'):
                    deploy.native_skill_preimage(staged)
            with self.assertRaisesRegex(ValueError, 'backup_invalid'):
                deploy.native_skill_preimage(staged)

    def test_native_skill_receipt_cannot_follow_a_symlink_or_unrecorded_phase(self):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            backup = root / 'attempt'
            backup.mkdir()
            target = root / 'unrelated.json'
            target.write_text(json.dumps({'source_sha': 'a' * 40, 'native_skill_files': {}}))
            (backup / 'previous-installation.json').symlink_to(target)
            staged = {'phase': 'services_started_pending_acceptance', 'previous': 'a' * 40, 'backup': str(backup)}
            with patch.object(deploy, 'BACKUPS', root):
                with self.assertRaisesRegex(ValueError, 'backup_invalid'):
                    deploy.native_skill_preimage(staged)
                with self.assertRaisesRegex(ValueError, 'incomplete'):
                    deploy.native_skill_preimage({**staged, 'phase': 'unknown'})
        self.assertIsNone(deploy.native_skill_preimage({'source_sha': 'a' * 40}))
        for value in (None, [], {'a.md': 'bad'}, {'../a.md': 'a' * 64}):
            with self.assertRaisesRegex(ValueError, 'receipt_invalid'):
                deploy.native_skill_preimage({'native_skill_files': value})
        self.assertEqual(deploy.native_skill_preimage({'native_skill_files': {}}), {})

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


class ActivationTransitionTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        root = Path(self.temp.name)
        self.home, self.runtime, self.backups = root / 'home', root / 'runtime', root / 'backups'
        self.source = self.runtime / 'releases' / ('a' * 40) / 'source'
        self.skill_source = self.source / 'skills/example/SKILL.md'
        self.skill_source.parent.mkdir(parents=True)
        self.skill_source.write_text('new skill')
        self.skills = self.home / '.hermes/skills/servernet-workbench'
        old = self.skills / 'example/SKILL.md'
        old.parent.mkdir(parents=True)
        old.write_text('old skill')
        (self.home / '.hermes/plugins').mkdir()
        self.native = self.home / '.hermes/config.yaml'
        self.original = yaml.safe_dump({'model': 'keep', 'plugins': {'enabled': [], 'disabled': []}})
        self.native.write_text(self.original)
        backup = self.backups / 'specific-attempt'
        backup.mkdir(parents=True)
        self.receipt = {'phase': 'services_started_pending_acceptance', 'source_sha': 'a' * 40,
                        'backup': str(backup), 'native_skill_files': deploy.skill_files(self.skills)}
        self.record = self.runtime / 'installation.json'
        self.record.write_text(json.dumps(self.receipt))
        self.patches = [patch.object(deploy, name, value) for name, value in
                        [('HOME', self.home), ('ROOT', self.runtime), ('NATIVE', self.native), ('BACKUPS', self.backups)]]
        self.patches += [patch.object(deploy.os, 'chown'), patch.object(deploy.os, 'lchown'),
                         patch.object(deploy, 'owned', side_effect=self.write)]
        for item in self.patches:
            item.start()

    def write(self, path, text=None):
        path.parent.mkdir(parents=True, exist_ok=True)
        if text is not None:
            path.write_text(text)

    def tearDown(self):
        for item in reversed(self.patches):
            item.stop()
        self.temp.cleanup()

    def run_activation(self):
        receipt = json.loads(self.record.read_text())
        return deploy.apply_native(self.source, 'a' * 40, deploy.sha(self.native), receipt, self.record)

    def states(self, generation):
        return {unit: {'InvocationID': generation * 32, 'ActiveState': 'active', 'MainPID': '123'}
                for unit in deploy.NATIVE_UNITS}

    def test_configuration_conflict_cannot_replace_native_skills(self):
        self.native.write_text(yaml.safe_dump({'plugins': {'enabled': [], 'disabled': ['araz-workbench']}}))
        with self.assertRaisesRegex(ValueError, 'policy_conflict'):
            self.run_activation()
        self.assertEqual((self.skills / 'example/SKILL.md').read_text(), 'old skill')
        self.assertEqual(json.loads(self.record.read_text())['phase'], 'services_started_pending_acceptance')
        self.assertEqual(list(self.runtime.glob('skill-stage-*')), [])

    def test_failure_after_skill_replacement_resumes_without_overwriting_changes(self):
        def fail_native(path, text=None):
            if path == self.native:
                raise OSError('simulated config write interruption')
            self.write(path, text)
        with patch.object(deploy, 'owned', side_effect=fail_native):
            with self.assertRaisesRegex(OSError, 'interruption'):
                self.run_activation()
        self.assertEqual(json.loads(self.record.read_text())['phase'], 'native_activation_prepared')
        self.assertEqual((self.skills / 'example/SKILL.md').read_text(), 'new skill')
        self.assertEqual(self.native.read_text(), self.original)
        receipt, restart = self.run_activation()
        self.assertTrue(restart)
        self.assertEqual(receipt['phase'], 'native_installed_pending_restart')
        with patch.object(deploy, 'native_unit_states', side_effect=[self.states('b'), self.states('c')]), \
                patch.object(deploy.subprocess, 'run'):
            deploy.complete_native_restart(receipt, self.record)
        with patch.object(deploy, 'owned', side_effect=AssertionError('completed activation must not write')):
            self.assertFalse(self.run_activation()[1])

    def test_recorded_archive_gap_can_resume_and_later_edits_are_preserved(self):
        real_replace = deploy.os.replace
        def fail_replacement(source, target):
            if target == self.skills:
                raise OSError('simulated directory replacement interruption')
            return real_replace(source, target)
        with patch.object(deploy.os, 'replace', side_effect=fail_replacement):
            with self.assertRaisesRegex(OSError, 'interruption'):
                self.run_activation()
        self.assertFalse(self.skills.exists())
        self.assertTrue(self.run_activation()[1])
        (self.skills / 'example/SKILL.md').write_text('later owner edit')
        with self.assertRaisesRegex(ValueError, 'activation_changed'):
            self.run_activation()
        self.assertEqual((self.skills / 'example/SKILL.md').read_text(), 'later owner edit')

    def test_failed_or_unknown_restart_is_reconciled_without_blind_replay(self):
        receipt, _ = self.run_activation()
        with patch.object(deploy, 'native_unit_states', return_value=self.states('b')), \
                patch.object(deploy.subprocess, 'run', side_effect=subprocess.CalledProcessError(1, ['systemctl'])) as run:
            with self.assertRaises(subprocess.CalledProcessError):
                deploy.complete_native_restart(receipt, self.record)
            pending = json.loads(self.record.read_text())
            self.assertEqual(pending['phase'], 'native_restart_pending_reconciliation')
            with self.assertRaisesRegex(ValueError, 'requires_reconciliation'):
                deploy.complete_native_restart(pending, self.record)
            self.assertEqual(run.call_count, 1)
        with patch.object(deploy, 'native_unit_states', return_value=self.states('c')), \
                patch.object(deploy.subprocess, 'run') as run:
            deploy.complete_native_restart(pending, self.record)
            run.assert_not_called()
        self.assertFalse(self.run_activation()[1])

    def test_completed_replay_requires_the_native_plugin_link(self):
        receipt, _ = self.run_activation()
        with patch.object(deploy, 'native_unit_states', side_effect=[self.states('b'), self.states('c')]), \
                patch.object(deploy.subprocess, 'run'):
            deploy.complete_native_restart(receipt, self.record)
        (self.home / '.hermes/plugins/araz-workbench').unlink()
        with self.assertRaisesRegex(ValueError, 'activation_changed'):
            self.run_activation()

    def test_skill_archiving_never_renames_across_home_and_backup_filesystems(self):
        real_replace = deploy.os.replace
        def cross_device(source, target):
            source, target = Path(source), Path(target)
            if source.is_relative_to(self.home) and target.is_relative_to(self.backups):
                raise OSError(errno.EXDEV, 'simulated separate backup filesystem')
            return real_replace(source, target)
        with patch.object(deploy.os, 'replace', side_effect=cross_device):
            receipt, restart = self.run_activation()
        self.assertTrue(restart)
        old = receipt['native_activation']['skills_before']
        self.assertEqual(deploy.skill_files(Path(receipt['backup']) / 'previous-native-skills'), old)
        self.assertEqual(deploy.skill_files(Path(receipt['native_activation']['old_archive'])), old)

    def test_missing_old_skill_directory_is_not_treated_as_a_first_install(self):
        shutil.rmtree(self.skills)
        with self.assertRaisesRegex(ValueError, 'preimage_changed'):
            self.run_activation()
        self.assertEqual(json.loads(self.record.read_text())['phase'], 'services_started_pending_acceptance')


if __name__ == '__main__':
    unittest.main()
