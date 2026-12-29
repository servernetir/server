from pathlib import Path
import unittest
from profiles import PROFILES, preflight, resize, verify


def fixture(sku):
    p = PROFILES[sku]
    return dict(template=dict(name=f"sn-{sku.lower()}-win2022", template=1, cores=p.cores,
        sockets=1, memory=p.memory, citype="nocloud", ostype="win10", agent="enabled=1",
        net0="e1000=02:00:00:00:00:01,bridge=vmbr1",
        sata0=f"vmstoreid:base-9012-disk-0/base-{p.template}-disk-0,size=40G",
        ide2=f"vmstoreid:vm-{p.template}-cloudinit,media=cdrom,size=4M"),
        status="stopped", free_gib=300, available_mib=32768, reserved_gib=10, reserved_mib=512,
        vmid=321, owner="SN-000001", vmids=[120,233], names=["SN-000002"], protected=[888])


class Profiles(unittest.TestCase):
    def test_sizes_and_installs_match_website(self):
        src = Path(__file__).resolve().parents[3]
        php = (src/"website/app/Services/Cloud/TradingProfiles.php").read_text()
        ps = Path(__file__).with_name("Prepare-MT5.ps1").read_text()
        for sku,p in PROFILES.items():
            mem = p.memory // 1024
            self.assertIn(f"'{sku}' => ['cores'=>{p.cores}, 'ram'=>{mem}, 'disk'=>{p.disk}, 'terminals'=>{p.terminals}, 'irt'=>{p.monthly_irt}]",php)
            self.assertIn(f"'{sku}' = @({p.cores},{mem},{p.disk},{p.terminals})",ps)
            cmd = preflight(sku,**fixture(sku))
            self.assertEqual(cmd[2],str(p.template))
            self.assertIn("local-lvm",cmd)
            result=resize(sku,vmid=321,owner="SN-000001",status="stopped",
                guest={"name":"SN-000001","sata0":"local-lvm:vm-321-disk-0,size=40G"})
            self.assertEqual(result[-2:],["sata0",f"{p.disk}G"])

    def test_refuse_collisions_credentials_pressure_and_drift(self):
        for key,value in [("vmid",108),("vmid",120),("vmid",888),("vmid",9021),
                          ("owner","SN-000002"),("owner","SN-x;"),("status","running"),
                          ("free_gib",188),("available_mib",16000),("reserved_gib",-1)]:
            data=fixture("TR-3")
            data[key]=value
            with self.assertRaises(ValueError): preflight("TR-3",**data)
        for key in ["name","net0","cores","cipassword","ipconfig0","sshkeys","hookscript","sata1","lock","agent"]:
            data=fixture("TR-1")
            data["template"][key]="unexpected"
            with self.assertRaises(ValueError): preflight("TR-1",**data)
        for wrong in ["vmstoreid:vm-321-disk-0,size=40G","local-lvm:vm-123-disk-0,size=40G"]:
            with self.assertRaises(ValueError):
                resize("TR-2",vmid=321,owner="SN-000001",status="stopped",
                       guest={"name":"SN-000001","sata0":wrong})

    def test_never_release_on_partial_checks(self):
        for sku,p in PROFILES.items():
            status=dict(owner_bound=True,paid=True,rdp_ok=True,console_ok=True,exit_ok=True)
            data=dict(Profile=sku,Installations=p.terminals,Versions=["5"]*p.terminals,SystemGB=p.disk-1)
            self.assertTrue(verify(sku,guest_report=data,**status))
            for key in status:
                self.assertFalse(verify(sku,guest_report=data,**{**status,key:False}))
            data["Installations"]-=1
            self.assertFalse(verify(sku,guest_report=data,**status))
