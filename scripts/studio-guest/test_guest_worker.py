import json
import time
import unittest
from unittest.mock import patch
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey

import guest_worker as g


class GuestTest(unittest.TestCase):
    def setUp(self):
        self.job=dict(id="d"*32, service=123, vm=765, command="uptime", until=time.time()+18)
        self.config="name: sn-svc-123\ndescription: managed-by=servernet service=123\nagent: enabled=1\n"

    def test_denies_arbitrary_arguments_expired_or_unscoped_requests(self):
        with patch.object(g,"run") as call:
            for override in [dict(vm=888),dict(vm="765"),dict(until=time.time()-1),
                             dict(command="uptime -x"),dict(command="uptime\n"),dict(command="pwd")]:
                with self.assertRaises(ValueError):
                    g.execute(self.job|override,"765")
            call.assert_not_called()

    def test_verify_identity_before_execution(self):
        for config in [self.config.replace("=123","=124"),self.config+"template: 1\n",
                       self.config.replace("svc-123","svc-124"),self.config.replace("enabled=1","enabled=0")]:
            with patch.object(g,"run",return_value=config) as call:
                with self.assertRaises(ValueError):
                    g.execute(self.job,"managed")
                self.assertEqual(call.call_count,1)

    def test_actual_argv_and_exit_required(self):
        with patch.object(g,"run",side_effect=[self.config,json.dumps({"exited":1,"exitcode":0,"out-data":"OK"})]) as call:
            self.assertEqual("OK",g.execute(self.job|dict(command="df -h /"),"managed"))
            self.assertEqual(call.call_args.args[0][-4:],["--","/usr/bin/df","-h","/"])
        for bad in [{"pid":222},{"exited":1,"exitcode":1,"out-data":"bad"}]:
            with patch.object(g,"run",side_effect=[self.config,json.dumps(bad)]):
                with self.assertRaises(ValueError):
                    g.execute(self.job,"managed")

    def test_challenge(self):
        key=Ed25519PrivateKey.generate()
        with self.assertRaises(ValueError):
            g.exchange(key,"managed",transport=lambda b,s:{"nonce":"expired"})

    def test_service_requires_a_real_active_state(self):
        started=json.dumps({"exitcode":0,"exited":1})
        active=json.dumps({"exitcode":0,"exited":1,"out-data":"active\n"})
        with patch.object(g,"run",side_effect=[self.config,started,active]) as call:
            self.assertEqual(g.execute(self.job|dict(command="systemctl restart cron"),"managed"),"active\n")
            self.assertEqual(call.call_args_list[-1].args[0][-2:],["is-active","cron.service"])
        with patch.object(g,"run",side_effect=[self.config,started,started]):
            with self.assertRaises(ValueError):
                g.execute(self.job|dict(command="systemctl restart cron"),"managed")
        with patch.object(g,"run") as call:
            for cmd in ["systemctl start other","systemctl restart cron; ls","systemctl restart ../cron"]:
                with self.assertRaises(ValueError):
                    g.execute(self.job|dict(command=cmd),"managed")
            call.assert_not_called()
