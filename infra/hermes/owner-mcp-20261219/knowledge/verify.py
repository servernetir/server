"""Local-only fixture. Does not use any GitHub account or network."""
from pathlib import Path
import tempfile,subprocess
import snknowledge as s
def denied(fn):
    try:
        fn()
    except (ValueError,subprocess.CalledProcessError):
        return
    raise AssertionError("unexpectedly accepted")
with tempfile.TemporaryDirectory() as td:
    s.ROOT=Path(td)
    s.ORIGIN=td+'/remote.git'
    s.run(['git','init','--bare',s.ORIGIN])
    s.run(['git','init','-b','develop','initial'])
    def init(*args):
        return s.run(['git','-C','initial',*args])
    (s.ROOT/'initial'/'AGENTS.md').write_text('Read me.\n')
    init('add','AGENTS.md')
    init('commit','-m','Initial')
    init('push',s.ORIGIN,'develop')
    head=s.call('repo_head',{})['develop']
    assert s.call('repo_read',{'path':'AGENTS.md'})['text']=='Read me.'
    edit={'base':head,'branch':'araz/example','path':'docs/guide.md','content':'Review draft','message':'Documentation'}
    for bad in [{'base':'0'*40},{'branch':'develop'},{'path':'../a.md'},{'path':'.github/workflows/test.md'},{'content':'password: sample'},{'path':'test.env'}]:
        denied(lambda:s.call('repo_branch',{**edit,**bad}))
    result=s.call('repo_branch',edit)
    assert init('ls-remote',s.ORIGIN,'refs/heads/araz/example').split()[0]==result['commit']
    denied(lambda:s.call('repo_branch',{**edit,'content':'second version'}))
    assert s.call('repo_head',{})['develop']==head
    denied(lambda:s.call('brain_read',{'path':'../private.md'}))
    print("isolated git and path checks passed")
