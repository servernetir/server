import copy
import unittest

from check import evaluate


class RestorePreflightTest(unittest.TestCase):
    def setUp(self):
        source = dict(service_id=70, server_id=100, ipv4_id=200, ipv4="192.0.2.10", ipv6=None)
        target = dict(service_id=71, server_id=101, ipv4_id=201, ipv4="198.51.100.11",
                      ipv6=dict(id=301, ip="2001:db8:1::/64"))
        self.plan = dict(schema="servernet.relay-restore-preflight.v1", source=source, candidate=target,
                         management_ipv4="203.0.113.20", firewall_id=400)
        self.source = self.server(source, 20, [])
        self.target = self.server(target, 40, [dict(id=400, status="applied")])
        self.firewall = dict(id=400, applied_to=[dict(type="server", server=dict(id=101))], rules=[
            dict(direction="in", protocol="tcp", port="22", source_ips=["203.0.113.20/32"]),
            dict(direction="out", protocol="tcp", port="9", destination_ips=["192.0.2.1/32"]),
        ])
        self.data = dict(observed_at=1000, source=dict(server=self.source),
                         candidate=dict(server=self.target), firewall=dict(firewall=self.firewall))

    @staticmethod
    def server(pin, disk, firewalls):
        return dict(id=pin["server_id"], status="running", locked=False, volumes=[], private_net=[],
                    server_type=dict(disk=disk, architecture="x86"),
                    public_net=dict(ipv4=dict(id=pin["ipv4_id"], ip=pin["ipv4"]),
                                    ipv6=copy.deepcopy(pin["ipv6"]), firewalls=firewalls))

    def report(self, now=1001):
        result = evaluate(self.plan, self.data, now)
        self.assertTrue(result["read_only"])
        self.assertIs(False, result["authorizes_effects"])
        return result

    def blockers(self):
        return self.report()["blockers"]

    def test_matching_readback_does_not_authorize(self):
        before = copy.deepcopy((self.plan, self.data))
        self.assertTrue(self.report()["comparison_matches"])
        self.assertEqual(before, (self.plan, self.data))

    def test_stale_or_future_readback(self):
        for now in (999, 1301):
            with self.subTest(now=now):
                self.assertIn("PROVIDER_READBACK_MISSING_OR_STALE", self.report(now)["blockers"])

    def test_source_identity_cannot_match_candidate(self):
        self.plan["candidate"]["server_id"] = self.plan["source"]["server_id"]
        self.assertEqual(["INVALID_OR_OVERLAPPING_PLAN"], self.blockers())

    def test_target_primary_ip_id_changed(self):
        self.target["public_net"]["ipv4"]["id"] += 100
        self.assertIn("CANDIDATE_IDENTITY_NOT_PROVEN", self.blockers())

    def test_target_ipv6_changed(self):
        self.target["public_net"]["ipv6"]["ip"] = "2001:db8:2::/64"
        self.assertIn("CANDIDATE_IDENTITY_NOT_PROVEN", self.blockers())

    def test_missing_ipv6_not_treated_as_absent(self):
        del self.source["public_net"]["ipv6"]
        self.assertIn("SOURCE_IDENTITY_NOT_PROVEN", self.blockers())

    def test_target_disk_and_architecture(self):
        self.target["server_type"] = dict(disk=19, architecture="arm")
        self.assertIn("TARGET_DISK_SIZE_NOT_VERIFIED", self.blockers())
        self.assertIn("ARCHITECTURE_NOT_VERIFIED", self.blockers())

    def test_volume_and_unknown_network_are_blocked(self):
        self.source["volumes"] = [999]
        del self.target["private_net"]
        self.assertIn("ATTACHED_OR_UNVERIFIED_STORAGE_OR_NETWORK", self.blockers())

    def test_unknown_state_and_lock_are_blocked(self):
        self.source["status"] = "stopping"
        self.target["locked"] = True
        self.assertIn("SOURCE_PROVIDER_STATE_UNCERTAIN", self.blockers())
        self.assertIn("CANDIDATE_NOT_READY_FOR_MANAGEMENT_TEST", self.blockers())

    def test_any_additional_firewall_is_blocked(self):
        self.target["public_net"]["firewalls"].append(dict(id=401, status="applied"))
        self.assertIn("DEDICATED_CANDIDATE_QUARANTINE_NOT_VERIFIED", self.blockers())

    def test_firewall_must_be_applied_and_dedicated(self):
        for status, server in (("pending", 101), ("applied", 100)):
            with self.subTest(status=status, server=server):
                self.target["public_net"]["firewalls"][0]["status"] = status
                self.firewall["applied_to"][0]["server"]["id"] = server
                self.assertIn("DEDICATED_CANDIDATE_QUARANTINE_NOT_VERIFIED", self.blockers())

    def test_empty_egress_is_not_isolation(self):
        self.firewall["rules"].pop()
        self.assertIn("DEDICATED_CANDIDATE_QUARANTINE_NOT_VERIFIED", self.blockers())

    def test_broad_egress_or_ingress_is_not_isolation(self):
        for rule, field, value in ((0, "source_ips", "0.0.0.0/0"), (1, "destination_ips", "::/0")):
            with self.subTest(rule=rule):
                self.firewall["rules"][rule][field].append(value)
                self.assertIn("DEDICATED_CANDIDATE_QUARANTINE_NOT_VERIFIED", self.blockers())
                self.firewall["rules"][rule][field].pop()

    def test_malformed_data_returns_a_hold(self):
        self.data = {"source": {"server": {"public_net": None}}, "candidate": []}
        self.assertFalse(self.report()["comparison_matches"])


if __name__ == "__main__":
    unittest.main()
