"""Enroll the exact reviewed recovery profile. Requires the owner-authorized channel."""
from pathlib import Path as P
import hashlib, json, os, shutil, subprocess as sp, sys, stat, ctypes

here = P(__file__).resolve().parent
release = 'tracker-recovery-20261230'
home = P('/home/servernetcloud')
root = home/'deploy-backups/web-release-executor'
op = root/'operator'


def check(ok, why):
    if not ok:
        raise RuntimeError(why)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def files(directory):
    result = {}
    for p in directory.iterdir():
        if p.name == '__pycache__' and p.is_dir() and not p.is_symlink():
            continue
        st = p.lstat()
        check(stat.S_ISREG(st.st_mode) and st.st_uid == os.getuid() and stat.S_IMODE(st.st_mode) == 0o600, 'operator file')
        result[p.name] = sha(p.read_bytes())
    return result


def extend(s):
    # Reuse the installed digest checks exactly and add one separate scope.
    lines = s.splitlines(True)
    out = []
    i = 0
    while i < len(lines):
        txt = lines[i]
        i += 1
        if 'iran_edge' in txt:
            if txt.lstrip().startswith('if '):
                while i < len(lines) and lines[i].startswith('        '):
                    txt += lines[i]
                    i += 1
            else:
                check(txt.startswith('import ') or txt.strip().startswith(('iran_edge.RELEASE,', 'iran_edge.RELEASE:')), 'anchor')
            out.append(txt.replace('iran_edge', 'tracker_recovery'))
        out.append(txt)
    return ''.join(out)


def validate(path, capsule):
    code = """import bundle,transaction,json,sys,pathlib
for name in bundle.PROFILE_NAMES: bundle.profile(name)
if sys.argv[1]:
    p=bundle.profile('tracker-recovery-20261230')
    _,rows,overlays,sources=bundle.load_bundle(pathlib.Path(sys.argv[1]),p)
    transaction.validate_transaction_scope(rows,release=p['release'])
    bundle.checked_candidates(pathlib.Path.home(),rows,overlays,sources)
print(json.dumps(sorted(bundle.PROFILE_NAMES)))"""
    return set(json.loads(sp.check_output([sys.executable, '-B', '-c', code, capsule], cwd=path, timeout=30)))


def main():
    os.umask(0o077)
    check(P.home() == home and os.getuid() != 0 and sys.argv[1] in ('check', 'install'), 'mode')
    for p in (home, root.parent, root, op):
        st = p.lstat()
        check(stat.S_ISDIR(st.st_mode) and st.st_uid == os.getuid() and not st.st_mode & 0o022, 'operator directory')
    pins = json.loads((here/'registry.json').read_bytes())
    check(set(pins['base']) == {'bundle.py','transaction.py','release_operator.py'}, 'base scope')
    new = {release + '-profile.json', 'tracker_recovery_scope.py'}
    check(set(pins['reviewed']) == set(pins['base']) | new, 'new scope')
    capsule = str(P(sys.argv[2]).resolve(strict=True))
    sys.path.insert(0,str(op))
    from transaction import shared_locks
    with shared_locks(home):
        before = files(op)
        check(not set(before) & new and before | pins['base'] == before, 'operator drift')
        expected = before | pins['reviewed']
        old = validate(op, '')
        check(release not in old and old, 'old catalog')
        stage = root/('operator-'+release+'-'+sys.argv[1]+'-'+os.urandom(5).hex())
        shutil.copytree(op, stage, ignore=shutil.ignore_patterns('__pycache__'))
        for name, digest in pins['reviewed'].items():
            data = (here/name).read_bytes() if name in new else extend((op/name).read_text()).encode()
            check(sha(data) == digest, 'review mismatch')
            (stage/name).write_bytes(data)
            (stage/name).chmod(0o600)
        check(files(stage) == expected and validate(stage, capsule) == old | {release}, 'scope test')
        check(files(op) == before and files(stage) == expected, 'concurrent drift')
        if sys.argv[1] == 'install':
            # Atomic exchange keeps the complete previous operator available.
            libc = ctypes.CDLL(None, use_errno=True)
            if libc.renameat2(-100,os.fsencode(op),-100,os.fsencode(stage),2):
                raise OSError(ctypes.get_errno())
            check(files(op) == expected and files(stage) == before, 'verification')
        print(json.dumps(dict(mode=sys.argv[1], previous=len(old), reviewed=len(old)+1, directory=stage.name)))


if __name__ == '__main__':
    main()
