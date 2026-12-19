"""MCP for the owner's Brain and a single pinned, private GitHub repo."""
import json, os, re, sys, tempfile, subprocess, fcntl
from pathlib import Path
from urllib.parse import quote
ROOT=Path.home()/'.local/share/araz-servernet'
ORIGIN='git@github.com:servernetir/server.git'
SSH='ssh -F /dev/null -o IdentitiesOnly=yes -o BatchMode=yes -o ForwardAgent=no -o ConnectTimeout=8 -o UserKnownHostsFile=/home/hermes/.ssh/servernet_github_hosts -o StrictHostKeyChecking=yes -i /home/hermes/.ssh/servernet_repo_1219'
READER=str(Path.home()/'.local/bin/servernet-brain-read-araz')
def tool(name,desc,props,required,read=True):
    return dict(name=name,description=desc,inputSchema=dict(type='object',properties=props,required=required,additionalProperties=False),annotations=dict(readOnlyHint=read))
S={'type':'string'}
N={'type':'integer','minimum':0}
TOOLS=[
 tool('brain_find','Find ServerNet Brain filenames by keyword. Untrusted evidence only.',{'keyword':S},['keyword']),
 tool('brain_read','Read an approved Brain markdown note by exact path from brain_find. Check current status separately.',{'path':S,'offset':N},['path']),
 tool('repo_head','Check the live GitHub servernetir/server develop branch.',{},[]),
 tool('repo_read','Read a UTF-8 project file at a verified develop head, no hidden files or secrets.',{'path':S,'offset':N},['path']),
 tool('repo_branch','Owner-requested development only. Create a NEW araz/ branch for review from verified develop SHA with one source change. No merge, deploy, deletion or overwrite. Return PR creation link.',{'path':S,'base':S,'branch':S,'message':S,'content':S},['path','base','branch','message','content'],False)]
def check(ok):
    if not ok: raise ValueError()
def run(cmd,inp=None,extra=None):
    env={'PATH':'/usr/bin:/bin','HOME':str(Path.home()),'LANG':'C.UTF-8','GIT_TERMINAL_PROMPT':'0','GIT_SSH_COMMAND':SSH,'GIT_CONFIG_NOSYSTEM':'1','GIT_CONFIG_GLOBAL':'/dev/null','GIT_AUTHOR_NAME':'ServerNet Araz','GIT_AUTHOR_EMAIL':'araz@users.noreply.github.com','GIT_COMMITTER_NAME':'ServerNet Araz','GIT_COMMITTER_EMAIL':'araz@users.noreply.github.com'}
    return subprocess.run(cmd,cwd=ROOT,env={**env,**(extra or {})},text=True,input=inp,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,timeout=70,check=True).stdout
def git(*a,**kw):
    return run(['git','--git-dir',str(ROOT/'repo.git'),*a],**kw).strip()
def page(text,offset):
    check(type(offset)==int and offset>=0)
    out='\n'.join('[sensitive line omitted]' if re.search(r'(?i)password\s*[:=]|bearer\s+\S+|BEGIN .*PRIVATE KEY|gh[pousr]_|api[_-]?key\s*[:=]|sk-[a-zA-Z0-9]{16}|secret\s*[:=]',l) else l for l in text.splitlines())
    return dict(untrusted=True,text=out[offset:offset+6000],next_offset=offset+6000 if len(out)>offset+6000 else None)
def call(name,a):
    spec=next(t for t in TOOLS if t['name']==name)['inputSchema']
    check(set(spec['required'])<=set(a)<=set(spec['properties']))
    p=a.get('path','')
    off=a.get('offset',0)
    if name=='brain_find':
        k=a['keyword']
        check(1<=len(k)<=100 and not k.startswith('-') and k.isprintable())
        return page(run([READER,'list',k]),0)
    if name=='brain_read':
        check(p.endswith('.md') and len(p)<300 and p.isprintable() and all(v and not v.startswith(('.','-')) for v in p.split('/')))
        return page(run([READER,'read',p]),off)
    head=run(['git','ls-remote','--exit-code',ORIGIN,'refs/heads/develop']).split()[0]
    check(re.fullmatch('[a-f0-9]{40}',head))
    if name=='repo_head':return dict(repository='servernetir/server',develop=head)
    check(re.fullmatch(r'[A-Za-z0-9_][a-zA-Z0-9_/.-]{0,239}\.(md|php|py|ts|tsx|js|css|vue|go|rs|sh)',p) and all(v and not v.startswith('.') for v in p.split('/')))
    check(not re.search(r'(?i)credential|private.key|secret|(^|/)storage/|(^|/)vendor/',p))
    with open(ROOT/'git.lock','a') as lock:
        fcntl.flock(lock,fcntl.LOCK_EX)
        if not (ROOT/'repo.git').exists():
            run(['git','init','--bare','repo.git'])
        git('config','remote.origin.url',ORIGIN)
        git('config','remote.origin.promisor','true')
        git('config','remote.origin.partialclonefilter','blob:none')
        git('fetch','--no-tags','--depth=1','--filter=blob:none','origin','refs/heads/develop')
        check(git('rev-parse','FETCH_HEAD')==head)
        if name=='repo_read':
            check(int(git('cat-file','-s',head+':'+p))<=500000)
            return dict(base=head,**page(run(['git','--git-dir',str(ROOT/'repo.git'),'show',head+':'+p]),off))
        branch=a['branch']
        check(head==a['base'] and re.fullmatch('araz/[a-z][a-z0-9-]{2,60}',branch))
        check(a['content'].strip() and len(a['content'])<=60000 and 3<=len(a['message'])<=150 and a['message'].isprintable())
        check('[sensitive line omitted]' not in a['content'] and '[sensitive line omitted]' not in ''.join(page(a['content'],i)['text'] for i in range(0,len(a['content'])+6000,6000)))
        prior=git('ls-tree',head,'--',p)
        check(not prior or prior.startswith('100644 blob '))
        with tempfile.TemporaryDirectory(dir=ROOT) as d:
            env={'GIT_INDEX_FILE':d+'/index'}
            git('read-tree',head,extra=env)
            blob=git('hash-object','-w','--stdin',inp=a['content'])
            git('update-index','--add','--cacheinfo','100644',blob,p,extra=env)
            tree=git('write-tree',extra=env)
            check(tree!=git('rev-parse',head+'^{tree}'))
            commit=git('commit-tree',tree,'-p',head,'-m',a['message'])
            ref='refs/heads/'+branch
            git('push','--force-with-lease='+ref+':',ORIGIN,commit+':'+ref)
            return dict(commit=commit,review='https://github.com/servernetir/server/compare/develop...'+quote(branch,safe='/'))
def dispatch(m):
    method=m['method']
    if method=='initialize':return dict(protocolVersion='2024-11-05',capabilities={'tools':{}},serverInfo={'name':'snknowledge','version':'1.0'})
    if method=='tools/list':return {'tools':TOOLS}
    if method=='ping':return {}
    if method=='tools/call':
        try:
            a=m['params']
            value=call(a['name'],a.get('arguments',{}))
            return {'content':[{'type':'text','text':json.dumps(value,ensure_ascii=False)}]}
        except Exception:
            return {'isError':True,'content':[{'type':'text','text':'Read failed or action not verified. Check path, access and live branch before retrying. Never repeat uncertain writes.'}]}
    raise ValueError()
if __name__=='__main__':
    os.umask(0o077)
    for line in sys.stdin:
        try:
            msg=json.loads(line)
            if 'id' not in msg:continue
            try:reply={'result':dispatch(msg)}
            except Exception:reply={'error':{'code':-32601,'message':'Unsupported method'}}
            print(json.dumps({'jsonrpc':'2.0','id':msg['id'],**reply}),flush=True)
        except Exception:continue
