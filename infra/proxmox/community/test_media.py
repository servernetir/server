import importlib.machinery
import importlib.util
import pathlib
import unittest


loader = importlib.machinery.SourceFileLoader("media_hook", str(pathlib.Path(__file__).with_name("servernet-community-media")))
spec = importlib.util.spec_from_loader(loader.name, loader)
media = importlib.util.module_from_spec(spec)
loader.exec_module(media)


class MediaMappingTest(unittest.TestCase):
    def setUp(self):
        self.policy = {"subnet": "10.10.10.0/24", "public_ip": "9.9.9.9", "port_base": 34000, "interface": "uplink0"}
        self.config = ("name: sn-svc-123\nipconfig0: ip=10.10.10.65/24,gw=10.10.10.1\n"
                       "description: managed-by=servernet service=123 application=community media-ip=9.9.9.9 media-port=34065\n")

    def test_only_the_two_reserved_ingress_rules_are_created(self):
        lines = media.mapping("110", self.config, self.policy)
        rules = [line for line in lines if line.startswith("add rule")]
        self.assertEqual(len(rules), 2)
        for protocol, rule in zip(("tcp", "udp"), rules):
            self.assertIn(f'ip daddr 9.9.9.9 {protocol} dport 34065 dnat to 10.10.10.65:34065', rule)
            self.assertIn('iifname "uplink0"', rule)

    def test_other_networks_ports_and_vm_identities_are_refused(self):
        for old, new in (("sn-svc-123", "sn-svc-456"), ("application=community", "application=n8n"),
                         ("media-port=34065", "media-port=22"), ("10.10.10.65/24", "10.10.11.65/24"),
                         ("media-ip=9.9.9.9", "media-ip=1.1.1.1")):
            with self.subTest(old=old), self.assertRaises(ValueError):
                media.mapping("110", self.config.replace(old, new), self.policy)
        with self.assertRaises(ValueError):
            media.mapping("110", self.config + "template: 1\n", self.policy)
        with self.assertRaises(ValueError):
            media.table_name("-a")
