import unittest
from dataclasses import replace

import ordinary_web_delegation_rehearsal as model
from seo_discovery_scope import SEO_DISCOVERY_PATHS


class OrdinaryWebRehearsalTest(unittest.TestCase):
    NOW = 1_800_000_000

    def grant(self):
        return model.GrantSnapshot('web-lease-example', 'isolated-runner-example',
                                   model.digest(model.policy_document()), self.NOW - 3_600,
                                   self.NOW + 86_400, self.NOW, True, True)

    def rows(self):
        return tuple(model.FileRow(source, destination, operation,
                                   f'{(index if index < 6 else 6) + 1:064x}',
                                   f'{(index if index < 6 else 6) + 21:064x}')
                     for index, (source, destination, operation) in enumerate(SEO_DISCOVERY_PATHS))

    def admission(self, rows=None, identity=1):
        state = model.AdmissionSnapshot(
            f'fixture-web-{identity}', model.REPOSITORY, model.ENVIRONMENT,
            f'{identity:040x}', '0' * 64, f'{identity:064x}',
            self.rows() if rows is None else rows, self.NOW, True, True, True, True, True)
        return replace(state, manifest_sha256=model.digest(model.manifest_for(state)))

    def prepared(self, grant, admission, identity=1):
        attempt = f'{identity:032x}'
        return model.PreparedSnapshot(
            attempt, model.plan_digest(grant, admission, attempt), self.NOW, 'prepared_unclaimed',
            tuple((row.destination, row.before) for row in admission.rows), True, True, True, True, True)

    def invoke(self, *, grant=None, admission=None, prepared=None, request=None):
        grant = self.grant() if grant is None else grant
        admission = self.admission() if admission is None else admission
        prepared = self.prepared(grant, admission) if prepared is None else prepared
        request = model.request_for(admission, prepared.attempt_id) if request is None else request
        return model.assess(request, grant=grant, admission=admission, prepared=prepared, now=self.NOW)

    def test_one_independent_grant_covers_two_independently_reviewed_releases(self):
        grant = self.grant()
        first = self.admission(identity=1)
        second = self.admission(rows=self.rows()[:4], identity=2)
        outcomes = []
        for index, admission in enumerate((first, second), 1):
            result = self.invoke(grant=grant, admission=admission,
                                 prepared=self.prepared(grant, admission, index))
            self.assertEqual(result['outcome'], 'eligible_in_offline_rehearsal')
            self.assertIs(result['production_writes_authorized'], False)
            self.assertIs(result['production_work_performed'], False)
            self.assertEqual(result['grant_id'], grant.grant_id)
            outcomes.append(result)
        self.assertNotEqual(outcomes[0]['plan_sha256'], outcomes[1]['plan_sha256'])
        self.assertNotEqual(outcomes[0]['attempt_id'], outcomes[1]['attempt_id'])

    def test_scope_is_exact_and_does_not_admit_shared_middleware(self):
        document = model.policy_document()
        self.assertEqual(len(document['destinations']), 8)
        self.assertFalse(document['production_writes_authorized'])
        self.assertNotIn('ConsoleHost.php', str(document['destinations']))
        for name in ('.env', 'bootstrap/providers.php', 'routes/web.php', 'vendor/', 'database/migrations/'):
            self.assertNotIn(name, str(document['destinations']))

    def test_absent_revoked_expired_or_stale_grant_stops(self):
        grant = self.grant()
        for changes in (
                {'owner_grant_verified': False}, {'active': False}, {'policy_sha256': '0' * 64},
                {'expires_at': self.NOW}, {'not_before': self.NOW + 1},
                {'expires_at': grant.not_before + model.MAX_LEASE_SECONDS + 1},
                {'checked_at': self.NOW - 61}, {'checked_at': self.NOW + 1},
        ):
            with self.subTest(changes=changes), self.assertRaises(model.RehearsalStop):
                self.invoke(grant=replace(grant, **changes))
        admission = self.admission()
        prepared = self.prepared(grant, admission)
        with self.assertRaisesRegex(model.RehearsalStop, 'missing_independent_registry_state'):
            model.assess(model.request_for(admission, prepared.attempt_id), grant=None,
                         admission=admission, prepared=prepared, now=self.NOW)

    def test_request_cannot_enroll_or_authorize_itself(self):
        admission = self.admission()
        prepared = self.prepared(self.grant(), admission)
        request = model.request_for(admission, prepared.attempt_id)
        for change in (
                {'owner_grant_verified': True}, {'approval': 'automatic'}, {'command': 'ignored'},
                {'destination': 'servernet_app/.env'}, {'git_source_commit': 'a' * 40},
                {'manifest_sha256': 'b' * 64}, {'artifact_sha256': 'c' * 64},
                {'environment': 'production:other.invalid'}, {'intent': 'deploy_anything'},
                {'attempt_id': 'd' * 32},
        ):
            with self.subTest(change=change), self.assertRaises(model.RehearsalStop):
                self.invoke(admission=admission, prepared=prepared, request=request | change)

    def test_each_release_still_requires_independent_review_and_exact_artifact(self):
        original = self.admission()
        for changes in (
                {'source_reviewed': False}, {'source_in_reviewed_develop': False},
                {'ci_verified': False}, {'artifact_verified': False},
                {'sequential_compatibility_verified': False},
                {'manifest_sha256': '0' * 64}, {'artifact_sha256': 'not-a-digest'},
                {'admitted_at': self.NOW - model.MAX_ADMISSION_AGE - 1},
        ):
            with self.subTest(changes=changes), self.assertRaises(model.RehearsalStop):
                self.invoke(admission=replace(original, **changes))

    def test_unknown_paths_changed_operations_duplicates_and_order_stop_even_with_review(self):
        rows = self.rows()
        for candidate in (
                (replace(rows[0], destination='servernet_app/.env'),),
                (replace(rows[0], source='website/.env'),),
                (replace(rows[0], operation='add'),),
                (replace(rows[0], source='website/app/Http/Middleware/ConsoleHost.php',
                          destination='servernet_app/app/Http/Middleware/ConsoleHost.php'),),
                (replace(rows[0], destination='public_html/../servernet_app/.env'),),
                (rows[0], rows[0]), tuple(reversed(rows[:4])), (),
                (replace(rows[0], before=rows[0].after),),
        ):
            with self.subTest(candidate=candidate), self.assertRaises(model.RehearsalStop):
                self.invoke(admission=self.admission(candidate))

    def test_two_robots_copies_are_required_and_must_match(self):
        rows = self.rows()
        self.assertEqual(self.invoke(admission=self.admission(rows[-2:]))['outcome'],
                         'eligible_in_offline_rehearsal')
        for candidate in ((rows[-1],), (rows[-2], replace(rows[-1], after='f' * 64))):
            with self.assertRaisesRegex(model.RehearsalStop, 'robots_copies_must_remain_identical'):
                self.invoke(admission=self.admission(candidate))

    def test_preparation_must_be_fresh_locked_and_preserve_preimages(self):
        grant, admission = self.grant(), self.admission()
        prepared = self.prepared(grant, admission)
        for changes in (
                {'lock_held': False}, {'backup_verified': False}, {'lint_verified': False},
                {'runtime_review_verified': False}, {'activation_plan_verified': False},
                {'checked_at': self.NOW - 61}, {'checked_at': self.NOW + 1},
                {'observed_preimages': prepared.observed_preimages[:-1]},
                {'observed_preimages': ((prepared.observed_preimages[0][0], '0' * 64),
                                       *prepared.observed_preimages[1:])},
                {'plan_sha256': 'f' * 64},
        ):
            with self.subTest(changes=changes), self.assertRaises(model.RehearsalStop):
                self.invoke(grant=grant, admission=admission, prepared=replace(prepared, **changes))

    def test_an_unknown_or_previously_claimed_attempt_is_not_replayed(self):
        grant, admission = self.grant(), self.admission()
        prepared = self.prepared(grant, admission)
        for state in ('claimed', 'applying', 'unknown', 'failed', 'installed', 'verified', 'rolled_back'):
            with self.subTest(state=state), self.assertRaisesRegex(model.RehearsalStop, 'attempt_unavailable'):
                self.invoke(grant=grant, admission=admission, prepared=replace(prepared, state=state))


if __name__ == '__main__':
    unittest.main()
