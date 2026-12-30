"""Offline checks for the exact storage redirect release and route recovery."""
from importlib.util import module_from_spec, spec_from_file_location
from pathlib import Path
from unittest import TestCase, mock

from bundle import profile
from storage_login_scope import RELEASE


class StorageLoginCacheTest(TestCase):
    def setUp(self):
        self.root = Path(__file__).resolve().parents[1]/'releases'/RELEASE
        spec = spec_from_file_location('storage_route_cache', self.root/'route_cache_install.py')
        self.plan = module_from_spec(spec)
        spec.loader.exec_module(self.plan)
        self.attempt = RELEASE + '-' + '0' * 24
        self.tool = mock.Mock()
        self.plan_result = {'attempt': self.attempt, 'status': 'prepared_automatically_authorized', 'files': 1}
        self.tool.operate.return_value = self.plan_result

    def test_exact_cache_helper_and_manifest(self):
        self.assertEqual(self.plan.helper().DIGEST, self.plan.CACHE)
        raw = (self.root/'manifest.json').read_bytes()
        self.plan.validate(raw, profile(RELEASE))
        with self.assertRaisesRegex(RuntimeError, 'invalid_manifest'):
            self.plan.validate(raw + b' ', profile(RELEASE))
        with self.assertRaisesRegex(RuntimeError, 'invalid_manifest'):
            self.plan.validate(raw, dict(profile(RELEASE), release='other'))

    def test_refuse_changed_scope_or_missing_authorization(self):
        for changed in [{'files': 2}, {'status': 'pending'}, {'attempt': 'other'}]:
            self.tool.operate.reset_mock()
            self.tool.operate.return_value = self.plan_result | changed
            with self.assertRaisesRegex(RuntimeError, 'review_required'):
                self.plan.apply(self.tool, self.root, ['one'])
            self.tool.operate.assert_called_once_with(RELEASE, 'prepare', str(self.root))

    def test_rollback_only_the_applied_attempt_if_routes_change(self):
        self.tool.routes.return_value = ['one']
        self.assertEqual(self.plan.apply(self.tool, self.root, ['one']), self.attempt)
        self.tool.operate.assert_called_with(RELEASE, 'apply', self.attempt)
        with self.assertRaisesRegex(RuntimeError, 'routes_changed'):
            self.plan.apply(self.tool, self.root, ['different'])
        self.tool.operate.assert_called_with(RELEASE, 'rollback', self.attempt)
