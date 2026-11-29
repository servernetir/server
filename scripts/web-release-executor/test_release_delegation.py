import json
import subprocess
import tempfile
import unittest
from dataclasses import replace
from pathlib import Path

from bundle import canonical, sha
from release_delegation import ACTIONS, ControlSnapshot, ProgressSnapshot, assess, subject
from rollout_rehearsal import proposal
from transaction import ReleaseError


class ReleaseDelegationTest(unittest.TestCase):
    NOW = 1_800_000_000
    RUNNER = 'release-runner-01'
    ATTEMPT = 'c47ec5984d31358ead2ac1df514176e3'
    SCHEMA = 'servernet-release-delegation/v1'

    @classmethod
    def setUpClass(cls):
        tmp = tempfile.TemporaryDirectory(prefix='release-delegation-test-')
        cls.addClassCleanup(tmp.cleanup)
        cls.root = Path(tmp.name)
        cls.signer = cls.root / 'signer.pem'
        cls.other_signer = cls.root / 'different-signer.pem'
        for path in (cls.signer, cls.other_signer):
            cls.openssl('genpkey', '-algorithm', 'ED25519', '-out', str(path))
        cls.signer_public = cls.openssl('pkey', '-in', str(cls.signer), '-pubout')
        cls.other_public = cls.openssl('pkey', '-in', str(cls.other_signer), '-pubout')

    @staticmethod
    def openssl(*args):
        return subprocess.run(['/usr/bin/openssl', *args], check=True, capture_output=True,
                              timeout=5).stdout

    def sign(self, data, *, key=None):
        with tempfile.TemporaryDirectory(dir=self.root) as entry:
            data_path = Path(entry) / 'policy.json'
            data_path.write_bytes(data)
            return self.openssl('pkeyutl', '-sign', '-rawin', '-inkey', str(key or self.signer),
                                '-in', str(data_path))

    def policy(self):
        return {'schema': self.SCHEMA, 'subject': subject(), 'runner_id': self.RUNNER,
                'not_before': self.NOW - 5, 'expires_at': self.NOW + 300,
                'allowed_actions': list(ACTIONS)}

    def request(self, action=None):
        return {'subject': subject(), 'action': ACTIONS[0] if action is None else action,
                'attempt_id': self.ATTEMPT}

    def progress(self, prefix=()):
        return ProgressSnapshot(self.ATTEMPT, sha(canonical(proposal())), 'active', prefix)

    def control(self, data):
        return ControlSnapshot(self.RUNNER, sha(data), self.signer_public, self.NOW)

    def call(self, *, policy=None, data=None, signature=None, request=None, control=None,
             progress=None):
        if data is None:
            data = canonical(self.policy() if policy is None else policy)
        if signature is None:
            signature = self.sign(data)
        return assess(data, signature, request=self.request() if request is None else request,
                      control=self.control(data) if control is None else control,
                      progress=self.progress() if progress is None else progress, now=self.NOW)

    def assert_dry_run(self, result):
        self.assertEqual('eligible_in_rehearsal', result['outcome'])
        self.assertIs(False, result['production_writes_authorized'])

    def test_signed_full_scope_admits_each_next_phase_only_in_rehearsal(self):
        plan = proposal()
        self.assertEqual(tuple(s['id'] for s in plan['steps']), ACTIONS)
        self.assertEqual(13, len(set(ACTIONS)))
        self.assertEqual(sha(canonical(plan)), subject()['plan_sha256'])
        data = canonical(self.policy())
        signature = self.sign(data)
        for index, action in enumerate(ACTIONS):
            with self.subTest(action=action):
                self.assert_dry_run(self.call(data=data, signature=signature,
                                              request=self.request(action),
                                              progress=self.progress(ACTIONS[:index])))

    def test_signed_single_phase_does_not_grant_another_valid_phase(self):
        action = 'apply_additive_schema'
        prefix = ACTIONS[:ACTIONS.index(action)]
        policy = self.policy() | {'allowed_actions': [action]}
        self.assert_dry_run(self.call(policy=policy, request=self.request(action),
                                      progress=self.progress(prefix)))
        with self.assertRaises(ReleaseError):
            self.call(policy=policy, request=self.request('prepare_source_b'),
                      progress=self.progress(prefix + (action,)))

    def test_untrusted_signatures_and_wrong_signers_are_refused(self):
        data = canonical(self.policy())
        signature = self.sign(data)
        wrong_key = self.sign(data, key=self.other_signer)
        corrupt = signature[:-1] + bytes([signature[-1] ^ 1])
        for bad_signature, control in (
            (wrong_key, self.control(data)),
            (corrupt, self.control(data)),
            (signature[:-1], self.control(data)),
            (signature, replace(self.control(data), signer_public_pem=self.other_public)),
        ):
            with self.subTest(signature_length=len(bad_signature)), self.assertRaises(ReleaseError):
                self.call(data=data, signature=bad_signature, control=control)

    def test_even_a_valid_signature_does_not_grant_wrong_subject_or_arbitrary_actions(self):
        real = subject()
        # Pin the target regardless of whether it is named environment or target in the subject.
        target_keys = [k for k, v in real.items() if v == 'production:servernet.cloud']
        self.assertTrue(target_keys)
        wrong_target = real | {target_keys[0]: 'production:different.invalid'}
        for changes in (
            {'schema': 'servernet-release-delegation/v2'},
            {'subject': wrong_target},
            {'subject': real | {'plan_sha256': 'f' * 64}},
            {'allowed_actions': [ACTIONS[0], 'unreviewed_action']},
            {'allowed_actions': [ACTIONS[0], ACTIONS[0]]},
            {'allowed_actions': list(reversed(ACTIONS))},
        ):
            with self.subTest(changes=changes), self.assertRaises(ReleaseError):
                self.call(policy=self.policy() | changes)

    def test_noncanonical_bytes_and_unknown_fields_are_refused_even_if_signed(self):
        pretty = json.dumps(self.policy(), indent=2).encode('utf-8')
        extra_field = canonical(self.policy() | {'note': 'not in the schema'})
        for data in (pretty, extra_field):
            with self.subTest(size=len(data)), self.assertRaises(ReleaseError):
                self.call(data=data)

    def test_policy_time_window_must_be_current_and_bounded(self):
        for changes in (
            {'not_before': self.NOW + 1},
            {'expires_at': self.NOW - 1},
            {'expires_at': self.NOW},
            {'not_before': self.NOW, 'expires_at': self.NOW + 30 * 86_400 + 1},
            {'not_before': False},
        ):
            with self.subTest(changes=changes), self.assertRaises(ReleaseError):
                self.call(policy=self.policy() | changes)

    def test_trusted_control_can_revoke_and_must_be_fresh_and_exact(self):
        data = canonical(self.policy())
        control = self.control(data)
        signature = self.sign(data)
        for changes in (
            {'policy_sha256': None},
            {'policy_sha256': '0' * 64},
            {'runner_id': 'different-runner-01'},
            {'checked_at': self.NOW - 61},
            {'checked_at': self.NOW + 1},
        ):
            with self.subTest(changes=changes), self.assertRaises(ReleaseError):
                self.call(data=data, signature=signature, control=replace(control, **changes))

    def test_caller_cannot_replace_target_plan_attempt_or_progress(self):
        data = canonical(self.policy())
        signature = self.sign(data)
        for changes in (
            {'subject': subject() | {'plan_sha256': '3' * 64}},
            {'attempt_id': '7' * 32},
            {'attempt_id': self.ATTEMPT.upper()},
            {'action': '*'},
            {'completed_actions': []},
        ):
            with self.subTest(request=changes), self.assertRaises(ReleaseError):
                self.call(data=data, signature=signature, request=self.request() | changes)
        for changes in (
            {'attempt_id': '7' * 32},
            {'plan_sha256': '3' * 64},
            {'status': 'unknown'},
            {'status': 'failed'},
            {'status': 'complete'},
            {'completed_actions': []},
            {'completed_actions': (ACTIONS[1],)},
        ):
            with self.subTest(progress=changes), self.assertRaises(ReleaseError):
                self.call(data=data, signature=signature, progress=replace(self.progress(), **changes))

    def test_missing_predecessor_and_replayed_action_are_refused(self):
        data = canonical(self.policy())
        signature = self.sign(data)
        for action, prefix in (
            (ACTIONS[1], ()),
            (ACTIONS[0], ACTIONS[:1]),
            (ACTIONS[-1], ACTIONS),
            (ACTIONS[2], ACTIONS[:1] + (ACTIONS[0],)),
        ):
            with self.subTest(action=action, prefix=prefix), self.assertRaises(ReleaseError):
                self.call(data=data, signature=signature, request=self.request(action),
                          progress=self.progress(prefix))
