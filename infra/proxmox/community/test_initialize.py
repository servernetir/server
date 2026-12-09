import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location("community_guest", Path(__file__).with_name("initialize.py"))
guest = importlib.util.module_from_spec(spec)
spec.loader.exec_module(guest)


def request():
    return {"hostname": "customer-42.host.test", "service_id": 42, "nonce": "x" * 36,
            "admin_password": "P9Strong" * 4, "private_ip": "10.1.1.5",
            "media_public_ip": "1.1.1.1", "media_port": 31005}


class GuestInitTest(unittest.TestCase):
    def test_media_and_dns_injection_rejected_before_io(self):
        for key, value in (("hostname", "good.site; include *.conf"), ("private_ip", "127.0.0.1"),
                           ("media_public_ip", "10.1.2.3"), ("media_public_ip", "224.1.1.1"),
                           ("media_port", 0), ("nonce", "tiny")):
            with self.subTest(key=key), self.assertRaises(ValueError):
                guest.validate({**request(), key: value})
        self.assertNotIn("admin_password", guest.validate(request()))

    def test_owner_identity_and_permission_are_verified_with_user_session(self):
        calls = []
        def api(host, method, path, body=None, token=None, operator=False):
            calls.append((path, token, operator))
            if path.startswith("/admin/users?"):
                return {"users": []}
            if path == "/admin/users":
                return {"user": {"username": "owner", "acls": ["*"], "id": "42"},
                        "password_reset": {"url": "https://" + host + "/reset#token=" + "a" * 64}}
            if path.endswith("/auth/reset"):
                return {"token": "test-token"}
            if path.endswith("/users/@me"):
                return {"username": "owner", "id": "42"}
            if path.endswith("/instance/config"):
                return body
            return {}
        with tempfile.TemporaryDirectory() as work:
            config = Path(work)
            (config / "branding.env").write_text("FLUXER_APP_PRODUCT_NAME=گفت‌وگو")
            with patch.object(guest, "CONFIG", config), patch.object(guest, "api", side_effect=api):
                guest.configure_owner(request(), request()["admin_password"])
        self.assertIn(("/api/v1/admin/instance/config", "test-token", False), calls)

    def test_existing_unprivileged_account_is_never_promoted_or_reset(self):
        with patch.object(guest, "api", return_value={"users": [{"username": "owner", "acls": []}]}) as api:
            with self.assertRaisesRegex(ValueError, "owner_acl"):
                guest.configure_owner(request(), request()["admin_password"])
            self.assertEqual(api.call_count, 1)
