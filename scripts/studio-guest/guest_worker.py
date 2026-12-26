"""Outbound Studio diagnostics and reviewed service operations for managed Linux guests."""
import argparse
import base64
import http.client
import json
from pathlib import Path
import re
import secrets
import subprocess
import time

from cryptography.hazmat.primitives.serialization import load_pem_private_key

COMMANDS = {
    "uptime": ["/usr/bin/uptime"],
    "df -h /": ["/usr/bin/df", "-h", "/"],
    "uname -r": ["/usr/bin/uname", "-r"],
    "free -m": ["/usr/bin/free", "-m"],
    "nproc": ["/usr/bin/nproc"],
    "date -u": ["/usr/bin/date", "-u"],
    "getconf LONG_BIT": ["/usr/bin/getconf", "LONG_BIT"],
    "uptime -p": ["/usr/bin/uptime","-p"],
    "df -h": ["/usr/bin/df","-h","-l"],
    "df -i /": ["/usr/bin/df","-i","/"],
    "free -h": ["/usr/bin/free","-h"],
    "uname -a": ["/usr/bin/uname","-a"],
    "hostname": ["/usr/bin/hostname"],
    "lsblk": ["/usr/bin/lsblk","-o","NAME,SIZE,TYPE,MOUNTPOINT"],
    "vmstat": ["/usr/bin/vmstat"],
    "timedatectl status": ["/usr/bin/timedatectl","status","--no-pager"],
    "systemctl --failed": ["/usr/bin/systemctl","--failed","--no-pager","--no-legend","--plain"],
    "docker --version": ["/usr/bin/docker","--version"],
    "php -v": ["/usr/bin/php","-n","-v"],
    "python3 --version": ["/usr/bin/python3","-I","--version"],
    "node --version": ["/usr/bin/node","--version"],
    "nginx -v": ["/usr/sbin/nginx","-v"],
    "git --version": ["/usr/bin/git","--version"],
}
UNITS = ["nginx","apache2","httpd","caddy","cron","crond","redis-server","redis","php8.1-fpm","php8.2-fpm","php8.3-fpm","php8.4-fpm","php8.5-fpm","php-fpm","mariadb","mysql","postgresql","supervisor"]
for unit in UNITS:
    for verb in ("is-active", "restart", "start", "reload"):
        COMMANDS[f"systemctl {verb} {unit}"] = ["/usr/bin/systemctl", verb, unit+".service"]


def run(args, timeout=5):
    return subprocess.run(args, timeout=timeout, check=True, text=True, capture_output=True,
                          stdin=subprocess.DEVNULL, env={"PATH": "/usr/sbin:/usr/bin:/sbin:/bin", "LC_ALL": "C"}).stdout


def execute(task, scope):
    vm, service = task["vm"], task["service"]
    if (type(vm) is not int or not 100 <= vm <= 999999999 or type(service) is not int or service <= 0
            or scope not in ("managed", str(vm)) or not re.fullmatch("[a-f0-9]{32}", task["id"])
            or task["command"] not in COMMANDS or not time.time() <= task["until"] <= time.time()+30):
        raise ValueError()
    v = str(vm)
    prefix = ["/usr/sbin/qm"]
    cfg = dict(row.split(": ", 1) for row in run(prefix+["config",v,"--current"]).splitlines() if ": " in row)
    desc = cfg.get("description","").split()
    if (cfg.get("name") != "sn-svc-"+str(service) or "managed-by=servernet" not in desc
            or [w for w in desc if w.startswith("service=")] != ["service="+str(service)]
            or "template" in cfg or "lock" in cfg or not re.match(r"^(enabled=)?1(,|$)",cfg.get("agent",""))
            or cfg.get("ostype","").startswith("win") or time.time() > task["until"]):
        raise ValueError()
    cmd=task["command"]
    argv=COMMANDS[cmd]
    def invoke(args):
        return json.loads(run(prefix+["guest","exec",v,"--timeout","5","--"]+args,8))

    result=invoke(argv)
    if cmd.startswith("systemctl ") and len(cmd.split()) == 3:
        if argv[1]!="is-active":
            if not result.get("exited") or result.get("exitcode")!=0:
                raise ValueError()
            result=invoke([argv[0],"is-active",argv[2]])
            if result.get("out-data","").strip()!="active":
                raise ValueError()
        elif (result.get("exitcode")==3 and result.get("exited") and
              result.get("out-data","").strip() in {"inactive","failed","activating","deactivating"}):
            return result["out-data"].strip()
    out = result.get("out-data","")
    if cmd=="nginx -v":
        out=result.get("err-data","")
    if cmd=="systemctl --failed" and out=="":
        out="0 failed units"
    if (not result.get("exited") or result.get("exitcode") != 0 or result.get("out-truncated") or
            not out.strip() or len(out.encode())>4096 or re.search(r"[\x00-\x08\x0b-\x1f\x7f]",out)):
        raise ValueError()
    return out


def post(body, sig):
    conn = http.client.HTTPSConnection("servernet.cloud", timeout=7)
    try:
        conn.request("POST","/v1/studio/resources",body,
                     {"Content-Type":"application/json","X-Studio-Worker":sig})
        res=conn.getresponse()
        if res.status != 200:
            raise ValueError()
        return json.loads(res.read(4096))
    finally:
        conn.close()


def exchange(key,scope,result=None,transport=post):
    data={"nonce":secrets.token_hex(16),"ts":int(time.time()),"scope":scope,"protocol":2}
    if result is not None:
        data["result"]=result
    body=json.dumps(data,separators=(",",":")).encode()
    sig=base64.b64encode(key.sign(b"studio-guest-v1\n"+body)).decode()
    response=transport(body,sig)
    if response["nonce"]!=data["nonce"]:
        raise ValueError()
    return response.get("task")


def cycle(key,scope,transport=post):
    task=exchange(key,scope,transport=transport)
    if task is None:
        return False
    result={k:task[k] for k in ("id","vm","service","command")}
    try:
        result.update(output=execute(task,scope),exit=0)
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        result.update(output="",exit=1)
    exchange(key,scope,result,transport)
    return True


if __name__=="__main__":
    parser=argparse.ArgumentParser()
    parser.add_argument("--scope",required=True)
    parser.add_argument("--key",type=Path,required=True)
    args=parser.parse_args()
    if not re.fullmatch(r"managed|[1-9]\d{2,8}",args.scope):
        parser.error("invalid scope")
    key=load_pem_private_key(args.key.read_bytes(),None)
    while True:
        try:
            if not cycle(key,args.scope):
                time.sleep(6)
        except (OSError,ValueError,TypeError,KeyError,http.client.HTTPException):
            time.sleep(12)
