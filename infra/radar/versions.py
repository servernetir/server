#!/usr/bin/python3
import time,os,json,re,subprocess,pathlib
base=pathlib.Path('/var/lib/servernet-radar')
os.umask(0o077)
def run(*a):
    return subprocess.check_output(a,text=True,timeout=18,stderr=subprocess.DEVNULL)
def val(s):
    if re.fullmatch('[a-zA-Z0-9._+() /~-]{1,72}',s):return s
items={}
# Only owner-operated infrastructure. Never execute commands in customer guests.
for n in [101,108,117,127,128]:
    try:
        r=json.loads(run('qm','guest','cmd',str(n),'get-osinfo'))
        v=val(r['pretty-name'])
        if v:items[str(n)]=v
    except Exception:pass
for n in [105,111,113,115]:
    try:
        s=run('pct','exec',str(n),'--','cat','/etc/os-release')
        v=val(re.search(r'^PRETTY_NAME="?([^"\n]+)',s,re.M)[1])
        if v:items[str(n)]=v
    except Exception:pass
services=[]
for n in sorted(items):
    probe=['dpkg-query','-W','-f='+chr(36)+'{Package} '+chr(36)+'{Version} '+chr(36)+'{db:Status-Abbrev}\\n',
           'nginx','apache2','mariadb-server','postgresql','mysql-server','redis-server','docker-ce','containerd.io','docker.io','openssh-server','grafana','prometheus','prometheus-node-exporter','qemu-guest-agent','wireguard-tools','nodejs','php-fpm','asterisk','unbound','bind9','haproxy','cloudflared','zabbix-agent']
    try:
        if n in ['105','111','113','115']:
            out=subprocess.run(['pct','exec',n,'--',*probe],capture_output=True,timeout=18,text=True).stdout
        else:
            report=json.loads(run('qm','guest','exec',n,'--timeout','4','--',*probe))
            out=report.get('out-data','')
        for line in out.splitlines():
            tok=line.split()
            if len(tok)==3 and tok[0] in probe[3:] and tok[2]=='ii' and re.fullmatch('[a-zA-Z0-9.+_:~-]{1,95}',tok[1]):
                services.append([int(n),tok[0],tok[1]])
    except Exception:pass
if not items:raise SystemExit('No OS observations')
p=base/'os.tmp'
p.write_text(json.dumps({'at':int(time.time()),'items':items,'services':services}))
os.replace(p,base/'os.json')
