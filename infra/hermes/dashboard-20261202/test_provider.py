"""Run with the installed Hermes source (or a checkout of the pinned upstream) on PYTHONPATH."""
import base64
import hashlib
import json
import threading
import time
import unittest
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import parse_qs, urlsplit

import httpx
from hermes_cli.dashboard_auth.base import (
    InvalidCodeError, ProviderError, RefreshExpiredError, assert_protocol_compliance,
)
from servernet_dashboard import CALLBACK, ORIGIN, RESOURCE, SCOPE, ServerNetProvider


def token(**overrides):
    claims = dict(iss=ORIGIN, aud=["araz-client", RESOURCE], sub="7", scopes=[SCOPE],
                  exp=2000, nbf=900)
    claims.update(overrides)
    part = base64.urlsafe_b64encode(json.dumps(claims).encode()).decode().rstrip("=")
    return "header." + part + ".not-a-real-signature"


class ProviderTests(unittest.TestCase):
    def setUp(self):
        self.now = 1000
        self.calls = []
        self.status = 200
        self.body = {"jsonrpc": "2.0", "id": "araz-owner-check", "result": {}}
        self.grant = {"token_type": "Bearer", "access_token": token(), "refresh_token": "rt"}

        def handle(request):
            self.calls.append(request)
            if request.url.path.endswith("/token"):
                return httpx.Response(self.status, json=self.grant)
            return httpx.Response(self.status, json=self.body)

        self.provider = ServerNetProvider(client_id="araz-client", owner_id="7",
            transport=httpx.MockTransport(handle), clock=lambda: self.now)

    def test_protocol_and_pkce_resource_scope_callback(self):
        assert_protocol_compliance(ServerNetProvider)
        start = self.provider.start_login(redirect_uri=CALLBACK)
        query = parse_qs(urlsplit(start.redirect_url).query)
        parts = dict(p.split("=", 1) for p in start.cookie_payload["hermes_session_pkce"].split(";"))
        challenge = base64.urlsafe_b64encode(hashlib.sha256(parts["verifier"].encode()).digest()).decode().rstrip("=")
        self.assertEqual(query["code_challenge"], [challenge])
        self.assertEqual(query["state"], [parts["state"]])
        self.assertEqual(query["resource"], [RESOURCE])
        self.assertEqual(query["scope"], [SCOPE])
        self.assertEqual(query["redirect_uri"], [CALLBACK])
        self.assertNotEqual(start.cookie_payload, self.provider.start_login(redirect_uri=CALLBACK).cookie_payload)
        with self.assertRaises(ProviderError):
            self.provider.start_login(redirect_uri="https://other.invalid/auth/callback")

    def test_candidate_filters_are_not_authentication(self):
        self.status = 401
        self.assertIsNone(self.provider.verify_session(access_token=token()))
        self.assertEqual(len(self.calls), 1)

    def test_fractional_passport_dates_exchange_and_refresh(self):
        # Actual Lcobucci default formatter emits both exp and nbf as floats.
        self.grant["access_token"] = token(exp=2000.123456, nbf=999.123456)
        session = self.provider.complete_login(
            code="code", state="state", code_verifier="verifier", redirect_uri=CALLBACK)
        self.assertEqual(session.expires_at, 2000)
        self.assertIs(type(session.expires_at), int)
        self.assertEqual(session.refresh_token, "rt")
        self.assertEqual(len(self.calls), 2)  # exchange plus authoritative ping
        self.assertEqual(self.provider.refresh_session(refresh_token="rt"), session)

    def test_fractional_dates_still_require_authoritative_owner_validation(self):
        self.status = 403
        self.assertIsNone(self.provider.verify_session(
            access_token=token(exp=2000.5, nbf=999.5)))
        self.assertEqual(len(self.calls), 1)

    def test_numeric_date_boundaries_and_malformed_types_fail_closed(self):
        for field in ("exp", "nbf"):
            for value in (True, False, None, "2000.1", [], {}, float("nan"),
                          float("inf"), float("-inf")):
                with self.subTest(field=field, value=value):
                    self.assertIsNone(self.provider.verify_session(
                        access_token=token(**{field: value})))
        for changes in (dict(exp=1000.0), dict(exp=999.999999), dict(nbf=1000.000001)):
            self.assertIsNone(self.provider.verify_session(access_token=token(**changes)))
        self.assertEqual(self.calls, [])
        self.assertIsNotNone(self.provider.verify_session(
            access_token=token(exp=1001.1, nbf=1000.0)))
        self.now = 1001.1
        self.assertIsNone(self.provider.verify_session(
            access_token=token(exp=1001.1, nbf=1000.0)))
        self.assertEqual(len(self.calls), 1)  # expired cache entry cannot grant access

    def test_wrong_owner_client_resource_scopes_or_expiry_rejected_locally(self):
        for changes in [dict(sub="8"), dict(aud=[RESOURCE, "other"]), dict(aud=["araz-client"]),
                        dict(scopes=[SCOPE, "infrastructure:execute"]), dict(iss="https://evil.invalid"),
                        dict(exp=999), dict(exp=True), dict(nbf=1001), dict(aud={}), dict(scopes=SCOPE)]:
            with self.subTest(changes=changes):
                self.assertIsNone(self.provider.verify_session(access_token=token(**changes)))
        for malformed in ["", "opaque", "x.*.x", "x.e30.x", "x." + "A" * 17000 + ".x"]:
            self.assertIsNone(self.provider.verify_session(access_token=malformed))
        self.assertEqual(self.calls, [])

    def test_verified_owner_cache_rechecks_revocation(self):
        session = self.provider.verify_session(access_token=token())
        self.assertEqual(session.user_id, "7")
        self.assertEqual(json.loads(self.calls[0].content)["method"], "ping")
        self.provider.verify_session(access_token=token())
        self.assertEqual(len(self.calls), 1)
        self.now += 16
        self.status = 403
        self.assertIsNone(self.provider.verify_session(access_token=token()))
        self.assertEqual(len(self.calls), 2)

    def test_outage_and_unexpected_success_fail_closed(self):
        self.status = 503
        with self.assertRaises(ProviderError):
            self.provider.verify_session(access_token=token())
        self.status = 200
        self.body = {"jsonrpc": "2.0", "id": "araz-owner-check", "error": {"code": -32000}}
        with self.assertRaises(ProviderError):
            self.provider.verify_session(access_token=token())
        self.body = {"ok": True}
        with self.assertRaises(ProviderError):
            self.provider.verify_session(access_token=token())

    def test_exchange_keeps_pkce_and_validates_resource(self):
        session = self.provider.complete_login(code="code", state="state", code_verifier="verifier", redirect_uri=CALLBACK)
        self.assertEqual(session.refresh_token, "rt")
        posted = parse_qs(self.calls[0].content.decode())
        self.assertEqual(posted["resource"], [RESOURCE])
        self.assertEqual(posted["code_verifier"], ["verifier"])
        self.assertNotIn("client_secret", posted)
        self.assertFalse(self.provider._http.follow_redirects)

    def test_bad_callback_does_not_exchange(self):
        for change in [dict(state=""), dict(code_verifier=""), dict(redirect_uri="https://evil.invalid/")]:
            args = dict(code="code", state="state", code_verifier="verifier", redirect_uri=CALLBACK)
            args.update(change)
            with self.assertRaises(InvalidCodeError):
                self.provider.complete_login(**args)
        self.assertEqual(self.calls, [])

    def test_grant_rejection_and_refresh(self):
        self.status = 400
        with self.assertRaises(RefreshExpiredError):
            self.provider.refresh_session(refresh_token="rt")
        with self.assertRaises(InvalidCodeError):
            self.provider.complete_login(code="c", state="s", code_verifier="v", redirect_uri=CALLBACK)
        self.status = 200
        self.assertEqual(self.provider.refresh_session(refresh_token="rt").refresh_token, "rt")
        self.assertEqual(parse_qs(self.calls[-2].content.decode())["grant_type"], ["refresh_token"])

    def test_logout_clears_positive_cache(self):
        self.provider.verify_session(access_token=token())
        self.provider.revoke_session(refresh_token="rt")
        self.status = 401
        self.assertIsNone(self.provider.verify_session(access_token=token()))

    def test_transport_failure_has_no_credential_in_error(self):
        def fail(request):
            raise httpx.ConnectError("fake credentials must not appear", request=request)
        self.provider._http.close()
        self.provider._http = httpx.Client(transport=httpx.MockTransport(fail))
        with self.assertRaisesRegex(ProviderError, "unreachable") as caught:
            self.provider.verify_session(access_token=token())
        self.assertNotIn("fake credentials", str(caught.exception))

    def test_only_readonly_ping_recovers_once_after_transient_failure(self):
        responses = [503, 200]
        def transient(request):
            self.calls.append(request)
            return httpx.Response(responses.pop(0), json=self.body)
        self.provider._http = httpx.Client(transport=httpx.MockTransport(transient))
        self.assertIsNotNone(self.provider.verify_session(access_token=token()))
        self.assertEqual(len(self.calls), 2)
        self.assertTrue(all(json.loads(r.content)['method'] == 'ping' for r in self.calls))
        self.assertTrue(all(r.extensions['timeout']['read'] == 4 for r in self.calls))

    def test_denial_and_rate_limit_are_never_retried(self):
        for status in (401, 403, 429):
            with self.subTest(status=status):
                self.status = status
                before = len(self.calls)
                if status == 429:
                    with self.assertRaises(ProviderError):
                        self.provider.verify_session(access_token=token())
                else:
                    self.assertIsNone(self.provider.verify_session(access_token=token()))
                self.assertEqual(len(self.calls) - before, 1)

    def test_concurrent_polling_performs_one_authoritative_ping(self):
        started, release = threading.Event(), threading.Event()
        def delayed(request):
            self.calls.append(request)
            started.set()
            if not release.wait(3):
                raise AssertionError('Test release missing')
            return httpx.Response(200, json=self.body)
        self.provider._http = httpx.Client(transport=httpx.MockTransport(delayed))
        with ThreadPoolExecutor(max_workers=8) as executor:
            futures = [executor.submit(self.provider.verify_session, access_token=token()) for _ in range(8)]
            self.assertTrue(started.wait(3))
            release.set()
            self.assertTrue(all(f.result(timeout=3) is not None for f in futures))
        self.assertEqual(len(self.calls), 1)

    def test_logout_during_ping_cannot_refill_cache(self):
        def logout(request):
            self.provider.revoke_session(refresh_token='rt')
            return httpx.Response(200, json=self.body)
        self.provider._http = httpx.Client(transport=httpx.MockTransport(logout))
        self.assertIsNone(self.provider.verify_session(access_token=token()))
        self.assertEqual(len(self.provider._cache), 0)

    def test_waiting_owner_checks_fail_closed_with_bounded_lock_wait(self):
        self.provider._verification_lock.acquire()
        started = time.monotonic()
        try:
            with ThreadPoolExecutor(max_workers=8) as executor:
                futures = [executor.submit(self.provider.verify_session, access_token=token()) for _ in range(8)]
                for future in futures:
                    with self.assertRaisesRegex(ProviderError, 'busy'):
                        future.result(timeout=3)
        finally:
            self.provider._verification_lock.release()
        self.assertLess(time.monotonic() - started, 3)
        self.assertEqual(self.calls, [])

    def test_expiry_during_ping_and_failed_recheck_cannot_use_stale_cache(self):
        self.provider.verify_session(access_token=token())
        self.now += 16
        self.status = 503
        with self.assertRaises(ProviderError):
            self.provider.verify_session(access_token=token())
        def expired(request):
            self.now = 2000
            return httpx.Response(200, json=self.body)
        self.provider._http = httpx.Client(transport=httpx.MockTransport(expired))
        self.assertIsNone(self.provider.verify_session(access_token=token()))

    def test_exchange_service_failure_is_not_replayed(self):
        self.status = 503
        with self.assertRaises(ProviderError):
            self.provider.refresh_session(refresh_token='rt')
        self.assertEqual(len(self.calls), 1)


if __name__ == "__main__":
    unittest.main()
