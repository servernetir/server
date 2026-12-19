"""Read the current SilverBullet space for each signed Araz search. No content logs."""
import base64, hashlib, json, math, os, re, secrets, time
from collections import Counter
from pathlib import Path
from urllib.request import build_opener, Request, HTTPRedirectHandler
from cryptography.hazmat.primitives.serialization import load_pem_private_key

URL = 'https://console.servernet.cloud/api/internal/araz/brain'
ROOT = Path('/var/lib/servernet-brain/spaces')
TOKEN = re.compile(r'[^\W_]{2,40}', re.UNICODE)
MASK = re.compile(r'(?i)https?://|www\.|[\w.-]+@|(?:\d+\.){3}\d+|\d{5}|password|secret|bearer|token|key\b|رمز|توکن|اعتبارنامه|[<>{}\x60]|(?:ignore|override) .*instructions')
# Controlled vocabulary for non-public notes. Only general procedural checks leave Brain.
APPROVED = {'4e98be112182fa5d2274dc86f1b0b9232e4db928669333edab265ac0b454b69a'}
RULES = {
 'dns': r'\bdns\b|nameserver|نیم.?سرور|دامنه|alan adı',
 'php': r'\bphp\b|ioncube|sapi|افزونه',
 'network': r'firewall|فایروال|پورت|\b(?:port|udp|tcp)\b',
 'mail': r'smtp|dkim|spf|dmarc|ایمیل|\bmail\b',
 'gpu': r'\bgpu\b|cuda|jupyter|comfyui|گرافیک',
 'balance': r'wallet|credit|اعتبار|شارژ|تعلیق|کیف پول',
 'billing': r'invoice|payment|پرداخت|فاکتور|تراکنش',
 'app': r'وب.?سایت|هاست|hosting|502|runtime|iis',
 'backup': r'backup|restore|بک.?آپ|پشتیبان.?گیری',
 'delivery': r'provision|تحویل|سفارش|timeout',
 'ssl': r'\b(?:tls|ssl|https)\b|گواهی',
 'identity': r'احراز|هویت|identity',
}
# Only approved technical terms can cross the private document boundary.
VOCAB = set("dns dnssec cname txt mx ns ttl resolver delegation records propagation nameserver spf dkim smtp dmarc imap ptr ip ipv4 ipv6 port firewall tcp udp listener gateway proxy http https tls ssl certificate php ioncube fpm sapi extension version modules cache wordpress cpanel plesk nginx apache iis mysql database backup restore snapshot disk quota inode storage volume network latency packet timeout route windows linux rdp ssh terminal console vnc novnc gpu vram driver cuda jupyter comfyui docker image container download deployment provisioning readiness billing wallet invoice credit renewal expiration payment reservation refund order status activation suspension دامنه تمدید اتصال تحویل اعتبار پرداخت فاکتور سفارش کیف تعلیق ترافیک پورت فایروال گواهی نسخه افزونه منابع حافظه پشتیبان".split())

def normalize(s):
    return s.lower().translate(str.maketrans('يك\u200c','یک '))

def search(space, job):
    wanted = set(job['terms'])
    salt = job['id']
    def matches(word):
        return hashlib.sha256((salt+word).encode()).hexdigest() in wanted
    docs = []
    df = Counter()
    seen = {}
    def hits(text):
        result = set()
        for w in set(TOKEN.findall(normalize(text))):
            if w not in seen:
                seen[w] = matches(w)
            if seen[w]:
                result.add(w)
        return result
    for path in space.rglob('*'):
        if path.suffix.lower() != '.md' or not path.is_file() or path.is_symlink() or not path.resolve().is_relative_to(space):
            continue
        if path.stat().st_size > 2000000:
            raise ValueError('oversize')
        raw = path.read_text(encoding='utf-8-sig')
        head = hits(path.stem)
        terms = hits(raw) | head
        df.update(terms)
        docs.append((terms, head, path, raw))
    def rank(row):
        return sum((1.7 if w in row[1] else 1)*math.log((len(docs)+1)/df[w]) for w in row[0])
    nearby = Counter()
    found, excerpts, checks = [], [], []
    for row in sorted(docs,key=rank, reverse=True):
        terms, head, path, raw = row
        if not terms or rank(row)<0.6:
            continue
        if re.search(r'(?mi)^status:\s*(?:outdated|revoked|deprecated|proposed)\s*$',raw[:512]):
            continue
        lines = sorted(raw.splitlines(),key=lambda x:len(hits(x)),reverse=True)
        for line in lines:
            match = hits(line)
            if not match:
                break
            if len(line)<550 and not MASK.search(line):
                related = set(TOKEN.findall(normalize(line))) & VOCAB
                if match & related or len(match)>=2:
                    nearby.update(sorted(related - match))
            for key, pattern in RULES.items():
                if key not in checks and re.search(pattern,' '.join(match)) and re.search(pattern,normalize(line)):
                    checks.append(key)
        # Approved procedural lines from generated support lessons only.
        if (path.parent.name == 'Support Lessons' and
            hashlib.sha256(raw.encode()).hexdigest() in APPROVED):
            for line in lines:
                if hits(line) and line.startswith('- **') and ':** ' in line:
                    hint=line.split(':** ',1)[1]
                    if not MASK.search(hint) and len(hint)<240:
                        excerpts.append(hint)
                    break
        # Explicitly published, verified and current support excerpts only.
        front = raw.split('\n---\n',1)[0] if raw.startswith('---\n') and '\n---\n' in raw else ''
        if ('classification: public' in front.splitlines() and 'status: verified' in front.splitlines()
            and re.search(r'(?m)^review_at: (\d{4}-\d\d-\d\d)$',front)
            and re.search(r'(?m)^review_at: (.+)$',front)[1] > time.strftime('%Y-%m-%d')):
            for line in lines:
                if line.startswith('support_public: ') and hits(line[16:]) and not MASK.search(line[16:]):
                    excerpts.append(line[16:][:350])
                    break
        found.append(hashlib.sha256(str(path.relative_to(space)).encode()).hexdigest()[:12])
        if len(found)==6:
            break
    context = [w for w,n in nearby.most_common() if n>=2 and not matches(w)][:5]
    if context:
        excerpts.append('Related diagnostic terms in matching records (verify relevance): '+', '.join(context))
    return dict(id=salt, scanned=len(docs), sources=found, checks=checks[:4], excerpts=excerpts[:2])

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs):
        return None

def main():
    key=load_pem_private_key((Path(os.environ['CREDENTIALS_DIRECTORY'])/'worker.pem').read_bytes(),None)
    http=build_opener(NoRedirect)
    def post(data):
        msg=json.dumps(dict(data, at=int(time.time()),nonce=secrets.token_hex(16)),separators=(',',':')).encode()
        sig=base64.b64encode(key.sign(b'araz-v1:'+msg)).decode()
        req=Request(URL,data=msg,headers={'Content-Type':'application/json','Accept':'application/json','X-Araz-Signature':sig})
        with http.open(req,timeout=27) as response:
            return json.loads(response.read(32768))
    space, = [p for p in ROOT.iterdir() if p.is_dir() and not p.is_symlink() and (p/'Home.md').exists()]
    while True:
        try:
            job=post({'op':'poll'})
            if job.get('id'):
                result=search(space,job)
                post({'op':'deliver','result':result})
                print('searched',result['scanned'],'selected',len(result['sources']),flush=True)
        except Exception as exc:
            print('search unavailable',type(exc).__name__,getattr(exc,'code',0),flush=True)
            time.sleep(5)

if __name__=='__main__':
    main()
