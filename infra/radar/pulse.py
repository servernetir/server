#!/usr/bin/python3
import sys,os,time,pathlib,subprocess,shutil,re,json,urllib.request,concurrent.futures as cf
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey
from cryptography.hazmat.primitives.serialization import Encoding,PublicFormat,PrivateFormat,NoEncryption
P=pathlib.Path
base=P('/var/lib/servernet-radar')
node=sys.argv[1]
assert node in ('iran','relay')
os.umask(0o077)
base.mkdir(mode=0o700,exist_ok=True)
keyfile=base/'signing.key'
if not keyfile.exists() and node=='relay' and '--init' in sys.argv:
    with keyfile.open('xb') as f:f.write(Ed25519PrivateKey.generate().private_bytes(Encoding.Raw,PrivateFormat.Raw,NoEncryption()))
assert not keyfile.is_symlink() and keyfile.stat().st_mode&0o077==0
key=Ed25519PrivateKey.from_private_bytes(keyfile.read_bytes())
if '--init' in sys.argv:
    print(key.public_key().public_bytes(Encoding.Raw,PublicFormat.Raw).hex())
    sys.exit()
def cmd(*args,timeout=8,env=None):
    return subprocess.run(args,capture_output=True,timeout=timeout,env=env).stdout.decode(errors='replace').strip()
def net():
    dev='nic0' if node=='iran' else next(x.split()[0] for x in open('/proc/net/route') if x.split()[1]=='00000000')
    return [int((P('/sys/class/net')/dev/'statistics'/k).read_text()) for k in ['rx_bytes','tx_bytes']]
def snap():
    cpu=[list(map(int,l.split()[1:9])) for l in open('/proc/stat') if l.startswith('cpu')]
    io=sum(int(l[3])+int(l[7]) for l in map(str.split,open('/proc/diskstats')) if re.fullmatch('(?:sd[a-z]|vd[a-z]|nvme[0-9]+n[0-9]+)',l[2]))
    watts=[int(p.read_text()) for p in sorted(P('/sys/class/powercap').glob('intel-rapl:[0-9]/energy_uj'))]
    return time.monotonic(),cpu,io,net(),watts
def perf():
    a,c,i,n,w=snap()
    time.sleep(2)
    b,d,j,m,x=snap()
    def busy(ids):
        dz=[(sum(d[k])-sum(c[k]),sum(d[k][3:5])-sum(c[k][3:5])) for k in ids]
        return round(100*(1-sum(q for p,q in dz)/max(1,sum(p for p,q in dz))))
    mem={l[0]:int(l[1]) for l in map(str.split,open('/proc/meminfo'))}
    v={'cpu':busy([0]),'cores':len(c)-1,'load':round(os.getloadavg()[0]*100),'ram':round(100*(1-mem['MemAvailable:']/mem['MemTotal:'])),'mb':mem['MemTotal:']//1024,'io':round((j-i)/(b-a)),'rx':round((m[0]-n[0])*8/1000/(b-a)),'tx':round((m[1]-n[1])*8/1000/(b-a))}
    disk=shutil.disk_usage('/')
    v.update(root=round(disk.used*100/disk.total),free=disk.free//1048576)
    if node=='iran':
        for k in range(2):
            v['busy'+str(k)]=busy([int(p.parent.parent.name[3:])+1 for p in P('/sys/devices/system/cpu').glob('cpu[0-9]*/topology/physical_package_id') if int(p.read_text())==k])
            if len(x)>k and len(w)>k and x[k]>=w[k]:v['w'+str(k)]=round((x[k]-w[k])/1e6/(b-a))
    return v
def temps():
    v={}
    for p in P('/sys/class/hwmon').glob('*/temp1_label'):
        if p.read_text().startswith('Package id'):
            k=p.read_text().strip()[-1]
            for f,t in [('input','t'),('max','max'),('crit','crit')]:
                v[t+k]=round(int(p.with_name('temp1_'+f).read_text())/1000)
    cnt=[int(p.read_text()) for p in P('/sys/devices/system/cpu').glob('cpu*/thermal_throttle/package_throttle_count')]
    if cnt:v['throttle']=max(cnt)
    return v
def ipmi():
    path='/usr/local/lib/servernet-radar/diag1221'
    raw=cmd(path+'/usr/bin/ipmitool','sdr','elist','all',env=dict(os.environ,LD_LIBRARY_PATH=path+'/usr/lib/x86_64-linux-gnu'),timeout=16)
    v={}
    for row in raw.splitlines():
        bits=list(map(str.strip,row.split('|')))
        if len(bits)<5:continue
        name,_,ok,_,s=bits[:5]
        for field,pattern in [('fan',r'Fan ([1-7])'),('ps',r'Power Supply ([12])'),('bmc',r'0[23]-CPU ([12])'),('inlet',r'01-Inlet Ambient')]:
            hit=re.fullmatch(pattern,name)
            if hit and re.match(r'\d',s):v[field+(hit[1] if hit.groups() else '')]=round(float(s.split()[0]))
        if name in ['Fans','Power Supplies']:v['fans' if name=='Fans' else 'psu']=int(ok=='ok' and 'Fully Redundant' in s)
    return v
def smart():
    v={}
    for k in range(9):
        args=['-d','cciss,'+str(k),'/dev/sda'] if k<8 else ['/dev/sdb']
        out=cmd('smartctl','-H',*args,timeout=2)
        if 'Health Status: OK' in out or 'result: PASSED' in out:v['disk'+str(k)]=1
        elif 'FAIL' in out:v['disk'+str(k)]=0
    v['raid']=int(any('1(+0)' in p.read_text() for p in P('/sys/class/scsi_disk').glob('*/device/raid_level')))
    return v
def machines():
    a=json.loads(cmd('pvesh','get','/cluster/resources','--type','vm','--output-format','json'))
    return {'guests':[[r['vmid'],int(r['type']=='lxc'),int(r['status']=='running'),int(r.get('template',0)),round(r.get('cpu',0)*100),r.get('mem',0)//1048576,r.get('maxmem',0)//1048576,r.get('maxcpu',0),r.get('uptime',0),r.get('maxdisk',0)//1048576] for r in a][:300]}
def storage():
    v={}
    for row in cmd('pvesm','status').splitlines()[1:]:
        r=row.split()
        if r[0] in ('local-lvm','vmstoreid','backups') and r[2]=='active':
            k={'local-lvm':'lvm','vmstoreid':'pool','backups':'vault'}[r[0]]
            v[k]=round(float(r[-1].strip('%'))*100)
            v[k+'free']=int(r[5])//1024
    z=cmd('zpool','list','-H','-o','capacity,health','vmstore').split()
    if z:v.update(zused=int(z[0].strip('%')),zok=int(z[1]=='ONLINE'))
    jobs=P('/etc/pve/jobs.cfg').read_text().split('vzdump:')[1:]
    v['jobs']=sum(not re.search(r'(?m)^\s+enabled\s+0\s*$',x) for x in jobs)
    snaps=cmd('zfs','list','-Hpt','snapshot','-o','creation,name','-s','creation').splitlines()
    stamps=[int(r.split()[0]) for r in snaps if '@SN_' in r]
    if stamps:v['snap']=max(stamps)
    files=list(P('/vmstore/backup/dump').glob('vzdump-*.zst'))
    v['archives']=len(files)
    if files:
        p=max(files,key=lambda x:x.stat().st_mtime)
        v['backup']=int(p.stat().st_mtime)
        proof=base/'restore.json'
        if proof.exists():
            test=json.loads(proof.read_text())
            if test['mtime']==v['backup']:v.update(restoreAt=test['at'],restoreDisks=test['disks'])
        r=base/'verify.json'
        if r.exists():
            receipt=json.loads(r.read_text())
            if receipt['mtime']==v['backup']:v.update(verified=receipt['ok'],testat=receipt['at'])
    return v
def ping():
    dest='65.109.176.14' if node=='iran' else '85.9.108.116'
    out=cmd('ping','-n','-c','5','-i','0.5','-W','2',dest)
    m=re.search(r'([\d.]+)% packet loss',out)
    v={'loss':round(float(m[1]))} if m else {}
    m=re.search(r'= [\d.]+/([\d.]+)/',out)
    if m:v['ping']=round(float(m[1]))
    return v
def package_list():
    raw=cmd('apt','list','--upgradable',timeout=6)
    if not raw.startswith('Listing'):return {}
    items=[]
    for row in raw.splitlines():
        m=re.fullmatch(r'([a-zA-Z0-9+._:-]+)/\S+ (\S+) \S+ \[upgradable from: (\S+)\]',row)
        if m and all(re.fullmatch('[a-zA-Z0-9.+_:~-]{1,95}',s) for s in m.groups()):
            items.append([m[1],m[3],m[2]])
    return {'apt':len(raw.splitlines())-1,'packages':items[:180]}

def versions():
    v={'kernel':os.uname().release}
    v.update(package_list())
    stamps=[p.stat().st_mtime for p in P('/var/lib/apt/lists').glob('*InRelease')]
    if stamps:v['index']=int(max(stamps))
    return v
jobs=[perf,ping,versions]+([ipmi,smart,temps,machines,storage] if node=='iran' else [])
data={}
with cf.ThreadPoolExecutor(max_workers=7) as ex:
    for f in cf.as_completed([ex.submit(fn) for fn in jobs]):
        try:data.update(f.result())
        except Exception as e:print(type(e).__name__,file=sys.stderr)
if node=='iran' and (base/'os.json').exists():
    try:
        info=json.loads((base/'os.json').read_text())
        if 0<=time.time()-info['at']<25200:
            data.update(os=info['items'],osat=info['at'],services=info.get('services',[]))
    except (ValueError,OSError,KeyError):pass
data['at']=int(time.time())
body=json.dumps(data,separators=(',',':')).encode()
for k in ['packages','services','guests']:
    if len(body)>39000:
        data.pop(k,None)
        body=json.dumps(data,separators=(',',':')).encode()
if '--sample' in sys.argv: print(body.decode());sys.exit()
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a):return None
sig=key.sign(b'servernet-pulse-v2\n'+node.encode()+b'\n'+body).hex()
req=urllib.request.Request('https://console.servernet.cloud/api/ops/radar/observation',body,{'Content-Type':'application/json','X-Radar-Signature':sig,'X-Radar-Node':node})
with urllib.request.build_opener(NoRedirect(),urllib.request.ProxyHandler({})).open(req,timeout=8) as r:
    if r.status!=204:raise RuntimeError('not accepted')
