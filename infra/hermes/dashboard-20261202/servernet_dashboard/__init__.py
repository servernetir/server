"""Owner login for the existing Araz dashboard, using ServerNet OAuth + PKCE.

OAuth tokens are validated by the protected resource, including its owner, client,
scope and revocation gates. JWT payload parsing here is only a rejection filter;
it never establishes trust. No website password or client secret is needed.
"""
from __future__ import annotations

import base64
import hashlib
import json
import math
import os
import secrets
import threading
import time
from collections import OrderedDict
from urllib.parse import urlencode

import httpx

from hermes_cli.dashboard_auth.base import (
    DashboardAuthProvider, InvalidCodeError, LoginStart, ProviderError,
    RefreshExpiredError, Session,
)

ORIGIN = "https://console.servernet.cloud"
RESOURCE = ORIGIN + "/api/mcp/admin"
CALLBACK = "https://araz.servernet.cloud/auth/callback"
SCOPE = "infrastructure:read"
CACHE_SECONDS = 15
MAX_CACHE_ENTRIES = 128
MAX_TOKEN_BYTES = 16384


def _b64(raw: bytes) -> str:
    return base64.urlsafe_b64encode(raw).decode("ascii").rstrip("=")


def _numeric_date(value) -> bool:
    # Passport/Lcobucci emits fractional NumericDates. Booleans, strings and
    # non-finite floats are not dates; do not coerce untrusted claim values.
    return type(value) is int or (type(value) is float and math.isfinite(value))


class ServerNetProvider(DashboardAuthProvider):
    name = "servernet"
    display_name = "ServerNet — Araz owner"

    def __init__(self, *, client_id: str, owner_id: str, transport=None, clock=time.time):
        if not client_id or not owner_id.isdecimal():
            raise ValueError("Dashboard OAuth client and owner must be provisioned")
        self.client_id, self.owner_id = client_id, owner_id
        self._clock = clock
        self._http = httpx.Client(
            timeout=httpx.Timeout(10, connect=5), follow_redirects=False,
            transport=transport, headers={"Accept": "application/json"},
        )
        self._cache = OrderedDict()
        self._lock = threading.Lock()
        self._verification_lock = threading.Lock()
        self._generation = 0

    def start_login(self, *, redirect_uri: str) -> LoginStart:
        if redirect_uri != CALLBACK:
            raise ProviderError("Dashboard callback does not match the provisioned URL")
        verifier, state = _b64(secrets.token_bytes(64)), _b64(secrets.token_bytes(32))
        params = dict(
            response_type="code", client_id=self.client_id, redirect_uri=CALLBACK,
            scope=SCOPE, resource=RESOURCE, state=state,
            code_challenge=_b64(hashlib.sha256(verifier.encode("ascii")).digest()),
            code_challenge_method="S256",
        )
        return LoginStart(
            redirect_url=ORIGIN + "/admin/mcp/oauth/authorize?" + urlencode(params),
            cookie_payload={"hermes_session_pkce": f"state={state};verifier={verifier}"},
        )

    def _exchange(self, data, rejected):
        try:
            response = self._http.post(ORIGIN + "/api/mcp/oauth/token", data={
                "client_id": self.client_id, "resource": RESOURCE, **data,
            })
        except httpx.RequestError:
            raise ProviderError("ServerNet login service is unreachable") from None
        if response.status_code in (400, 401):
            raise rejected("ServerNet rejected this grant; sign in again")
        if response.status_code != 200:
            raise ProviderError("ServerNet login service is unavailable")
        try:
            payload = response.json()
            access = payload["access_token"]
            refresh = payload.get("refresh_token", "")
            if (not isinstance(access, str) or not access
                    or not isinstance(refresh, str)
                    or payload.get("token_type", "").lower() != "bearer"):
                raise ValueError
        except (ValueError, KeyError, TypeError, AttributeError):
            raise ProviderError("Invalid ServerNet login response") from None
        session = self.verify_session(access_token=access)
        if session is None:
            raise rejected("The grant is not valid for this Araz owner")
        return Session(**{**session.__dict__, "refresh_token": refresh})

    def complete_login(self, *, code: str, state: str, code_verifier: str,
                       redirect_uri: str) -> Session:
        # Native Hermes routes compare the callback state with their HttpOnly PKCE
        # cookie before invoking this method. The token server checks the verifier.
        if redirect_uri != CALLBACK or not code or not state or not code_verifier:
            raise InvalidCodeError("Invalid dashboard callback")
        return self._exchange({
            "grant_type": "authorization_code", "code": code,
            "code_verifier": code_verifier, "redirect_uri": CALLBACK,
        }, InvalidCodeError)

    def _candidate(self, raw):
        """Reject wrong resource/client/owner/expiry before contacting the resource."""
        if not isinstance(raw, str) or not raw or len(raw) > MAX_TOKEN_BYTES:
            return None
        try:
            parts = raw.split(".")
            if len(parts) != 3:
                return None
            data = json.loads(base64.urlsafe_b64decode(parts[1] + "=" * (-len(parts[1]) % 4)))
            now = self._clock()
            aud = data.get("aud")
            if (not isinstance(aud, list) or set(aud) != {self.client_id, RESOURCE}
                    or data.get("iss") != ORIGIN or str(data.get("sub")) != self.owner_id
                    or data.get("scopes") != [SCOPE]
                    or not _numeric_date(data.get("exp")) or data["exp"] <= now
                    or not _numeric_date(data.get("nbf")) or data["nbf"] > now):
                return None
            return data
        except (ValueError, TypeError, AttributeError, UnicodeError):
            return None

    def verify_session(self, *, access_token: str):
        # Concurrent polling must share one authoritative check after cache expiry.
        # No stale result is accepted when the resource cannot be reached.
        # A failed check must not serialize an outage into N verification windows.
        # Waiting requests fail closed promptly instead of occupying all workers.
        if not self._verification_lock.acquire(timeout=1):
            raise ProviderError("ServerNet owner verification is busy")
        try:
            return self._verify_session(access_token)
        finally:
            self._verification_lock.release()

    def _verify_session(self, access_token: str):
        claims = self._candidate(access_token)
        if claims is None:
            return None
        key = hashlib.sha256(access_token.encode()).digest()
        with self._lock:
            cached = self._cache.get(key)
            if cached and cached[0] > self._clock():
                return cached[1]
            generation = self._generation
        # Only the read-only MCP ping may retry. Never replay a code exchange or
        # refresh-token grant, and never retry denial, throttling or invalid JSON.
        for attempt in range(2):
            try:
                response = self._http.post(
                    RESOURCE, headers={"Authorization": "Bearer " + access_token},
                    json={"jsonrpc": "2.0", "id": "araz-owner-check", "method": "ping"},
                    timeout=httpx.Timeout(4, connect=2),
                )
            except httpx.RequestError:
                if attempt == 0:
                    continue
                raise ProviderError("ServerNet owner verification is unreachable") from None
            if attempt == 0 and response.status_code in (502, 503, 504):
                continue
            break
        if response.status_code in (401, 403):
            with self._lock:
                self._cache.pop(key, None)
            return None
        if response.status_code != 200:
            raise ProviderError("ServerNet owner verification is unavailable")
        try:
            result = response.json()
            if (result.get("jsonrpc") != "2.0" or result.get("id") != "araz-owner-check"
                    or result.get("result") != {} or "error" in result):
                raise ValueError
        except (ValueError, AttributeError):
            raise ProviderError("Unexpected ServerNet owner verification response") from None
        session = Session(
            user_id=self.owner_id, email="", display_name="ServerNet owner", org_id="",
            provider=self.name, expires_at=int(claims["exp"]),
            access_token=access_token, refresh_token="",
        )
        with self._lock:
            if generation != self._generation or claims["exp"] <= self._clock():
                return None
            self._cache[key] = (min(self._clock() + CACHE_SECONDS, claims["exp"]), session)
            self._cache.move_to_end(key)
            while len(self._cache) > MAX_CACHE_ENTRIES:
                self._cache.popitem(last=False)
        return session

    def refresh_session(self, *, refresh_token: str) -> Session:
        if not refresh_token or len(refresh_token) > MAX_TOKEN_BYTES:
            raise RefreshExpiredError("Sign in again")
        return self._exchange({"grant_type": "refresh_token", "refresh_token": refresh_token},
                              RefreshExpiredError)

    def revoke_session(self, *, refresh_token: str) -> None:
        # Passport exposes owner revocation in /admin/mcp, not a public RFC7009
        # endpoint. Hermes removes the browser cookies. Clear local positive cache;
        # explicit connection revocation remains available in the owner's panel.
        with self._lock:
            self._generation += 1
            self._cache.clear()


def register(ctx):
    # Other Araz processes discover the plugin too; only the dashboard unit gets
    # these variables. Never change the existing gateway's login/provider settings.
    client_id = os.environ.get("SERVERNET_DASHBOARD_CLIENT_ID", "")
    owner_id = os.environ.get("SERVERNET_DASHBOARD_OWNER_ID", "")
    if client_id and owner_id:
        ctx.register_dashboard_auth_provider(ServerNetProvider(client_id=client_id, owner_id=owner_id))
