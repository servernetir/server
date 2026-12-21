from pathlib import Path
import hashlib,shutil,os,runpy
p=Path('/usr/local/lib/servernet-radar/observer.py')
assert hashlib.sha256(p.read_bytes()).hexdigest()=='a9ddd0fb286f5e3a31546bbf5b904f635b20b88aad07428481d26f328e9a9e7b'
s=p.read_text().replace('def measure():',r'''def hermes():
    report=read_hermes()
    return report if report["hermes_current"]>=0 else read_hermes()


def read_hermes():
    # Report the running gateway, even when a new checkout is already on disk.
    sample = """import json,subprocess
d=json.load(open('/home/hermes/.hermes/gateway_state.json'))
pid=subprocess.check_output(['systemctl','show','servernet-hermes.service','-p','MainPID','--value'],text=True).strip()
if pid.isdecimal() and int(pid)>0 and str(d.get('pid'))==pid and d.get('gateway_state')=='running':
    print(d.get('code_version',''))"""
    rc,raw=command(['/usr/sbin/qm','guest','exec','127','--timeout','5','--','/usr/sbin/runuser','-u','hermes','--','/usr/bin/python3','-I','-c',sample],12)
    try:
        result=json.loads(raw)
        if rc==0 and result.get('exitcode')==0:
            val=result.get('out-data','').strip()
            if re.fullmatch(r'(0|[1-9]\d?)\.(0|[1-9]\d{0,2})\.(0|[1-9]\d{0,2})',val,re.ASCII):
                a,b,c=map(int,val.split('.'))
                return {'hermes_current':a*1000000+b*1000+c}
    except (ValueError,TypeError,AttributeError):
        pass
    return {'hermes_current':-1}


def measure():''').replace('disks, packages)', 'disks, packages, hermes)').replace('max_workers=4','max_workers=5')
tmp=p.with_suffix('.r1221')
tmp.write_text(s)
shutil.copymode(p,tmp)
v=runpy.run_path(str(tmp))['hermes']()
print(v)
assert v['hermes_current'] >=0
shutil.copy2(p,p.with_suffix('.pre1221'))
os.replace(tmp,p)
