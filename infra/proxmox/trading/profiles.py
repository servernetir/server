"""Offline provisioning steps for a confirmed, single trading order.

The caller supplies a server-side reservation, not fields submitted by a browser.
Only constructs the clone plan. The runner must hold the order / VM / IP locks,
reconcile pending copies and verify guest readiness before delivery.
"""
from dataclasses import dataclass
import re


@dataclass(frozen=True)
class Profile:
    template: int
    cores: int
    memory: int
    disk: int
    terminals: int
    monthly_irt: int


PROFILES = {
    "TR-1": Profile(9021, 2, 4096, 60, 2, 1280000),
    "TR-2": Profile(9022, 4, 8192, 100, 5, 2480000),
    "TR-3": Profile(9023, 8, 16384, 200, 10, 4880000),
}


def preflight(sku, *, template, status, free_gib, available_mib,
              reserved_gib, reserved_mib, vmid, owner, vmids, names, protected):
    profile = PROFILES[sku]
    if not re.fullmatch(r"SN-[0-9]{6}", owner) or owner.lower() in {v.lower() for v in names}:
        raise ValueError("invalid or duplicate owner label")
    if type(vmid) is not int or not 116 <= vmid < 9000 or vmid in set(vmids) | set(protected):
        raise ValueError("reserved VMID")
    if not all(type(v) is int and v >= 0 for v in (free_gib, available_mib, reserved_gib, reserved_mib)):
        raise ValueError("invalid capacity")
    if free_gib - reserved_gib < profile.disk + 32 or available_mib - reserved_mib < profile.memory + 4096:
        raise ValueError("insufficient unreserved capacity")
    ref = profile.template
    required = dict(template=1, name=f"sn-{sku.lower()}-win2022", cores=profile.cores,
                    memory=profile.memory, sockets=1, ostype="win10", citype="nocloud")
    if (status != "stopped" or any(str(template.get(k)) != str(v) for k, v in required.items())
            or template.get("sata0") != f"vmstoreid:base-9012-disk-0/base-{ref}-disk-0,size=40G"
            or template.get("ide2") != f"vmstoreid:vm-{ref}-cloudinit,media=cdrom,size=4M"
            or not re.fullmatch(r"e1000=[a-fA-F0-9:]{17},bridge=vmbr1", template.get("net0",""))
            or not str(template.get("agent","")).startswith(("enabled=1","1"))):
        raise ValueError("template mismatch")
    if any(re.match(r"^(lock|cipassword|ciuser|cicustom|ipconfig|sshkeys|args|hostpci|hookscript|virtio|scsi\d|unused|usb|serial|parallel|efidisk|tpmstate|rng|net\d|ide\d|sata\d)",k)
           and k not in ("ide2","net0","sata0") for k in template):
        raise ValueError("unexpected template state")
    return ["qm","clone",str(ref),str(vmid),"--name",owner,"--full","1",
            "--storage","local-lvm","--pool","customers","--bwlimit","51200"]


def resize(sku, *, vmid, owner, guest, status):
    if (type(vmid) is not int or not 116 <= vmid < 9000 or not re.fullmatch(r"SN-[0-9]{6}",owner)
            or status != "stopped" or guest.get("name") != owner or guest.get("template") or "lock" in guest
            or not re.fullmatch(rf"local-lvm:vm-{vmid}-disk-\d+,size=40G",guest.get("sata0",""))):
        raise ValueError("not a new, identified SSD copy")
    return ["qm","resize",str(vmid),"sata0",str(PROFILES[sku].disk)+"G"]


def verify(sku, *, guest_report, owner_bound, paid, rdp_ok, console_ok, exit_ok):
    p = PROFILES[sku]
    return (all(v is True for v in (owner_bound,paid,rdp_ok,console_ok,exit_ok))
            and guest_report.get("Profile") == sku and guest_report.get("Installations") == p.terminals
            and isinstance(guest_report.get("Versions"),list)
            and len(guest_report["Versions"]) == p.terminals
            and all(isinstance(v,str) and v.strip() for v in guest_report["Versions"])
            and p.disk - 2 <= guest_report.get("SystemGB",0) <= p.disk)
