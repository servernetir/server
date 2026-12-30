"""Offload immutable evidence only. No DB, meter runs, payment or provider I/O."""
import argparse, ctypes, datetime as dt, fcntl, hashlib, json, os, re, shutil, stat, time, zipfile
from pathlib import Path

DAY = 86400
NAME = re.compile(r'[0-9]{8}_[0-9]{6}-[a-f0-9]{8}\.json')
BUNDLE = re.compile(r'evidence-[0-9]{16,21}\.zip')
UID = os.getuid()
HOME = Path.home()
SOURCE = HOME / 'servernet_app/storage/app/private/arvan-traffic-meter'
OPS = HOME / '.sn-storage-ops'
LOCAL = OPS / 'traffic-cold-v1'
PACKS = LOCAL / 'recovery'
os.umask(0o077)


def need(ok, msg):
    if not ok:
        raise ValueError(msg)


def private(folder, create=False):
    if create and not os.path.lexists(folder):
        folder.mkdir(mode=0o700)
    st = folder.lstat()
    need(folder.resolve() == folder and stat.S_ISDIR(st.st_mode)
         and st.st_uid == UID and stat.S_IMODE(st.st_mode) == 0o700, 'private directory required')


def medium():
    descriptor = json.loads(read_private(LOCAL / 'volume.json')[0])
    mount = Path(descriptor['mount'])
    device = Path(descriptor['device'])
    need(mount.is_absolute() and mount == mount.resolve() and mount.is_mount()
         and device.parent == Path('/dev/disk/by-id') and stat.S_ISBLK(device.stat().st_mode)
         and mount.stat().st_dev == device.stat().st_rdev != SOURCE.stat().st_dev, 'wrong disk')
    base = mount / HOME.name
    private(base)
    vault = base / 'traffic-cold-v1'
    private(vault, True)
    need(vault.stat().st_dev == mount.stat().st_dev, 'wrong vault')
    return vault


def fingerprint(st):
    return st.st_dev, st.st_ino, st.st_size, st.st_mtime_ns, st.st_ctime_ns, st.st_mode, st.st_uid, st.st_gid, st.st_nlink


def regular(st):
    need(stat.S_ISREG(st.st_mode) and st.st_uid == UID and st.st_nlink == 1
         and stat.S_IMODE(st.st_mode) == 0o600 and 0 < st.st_size <= 4 * 1024**2, 'file attributes')


def read_private(path):
    before = path.lstat()
    regular(before)
    with os.fdopen(os.open(path, os.O_RDONLY | os.O_NOFOLLOW), 'rb') as f:
        need(fingerprint(os.fstat(f.fileno())) == fingerprint(before), 'reader race')
        data = f.read(before.st_size + 1)
        need(len(data) == before.st_size and fingerprint(os.fstat(f.fileno())) == fingerprint(before), 'read changed')
    return data, before


def digest(data):
    return hashlib.sha256(data).hexdigest()


def sync_dir(folder):
    fd = os.open(folder, os.O_DIRECTORY | os.O_RDONLY | os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def write_file(path, data, ns):
    with path.open('xb') as f:
        f.write(data)
        f.flush()
        os.utime(f.fileno(), ns=(ns, ns))
        os.fsync(f.fileno())


def receipt(event, bundle, count, size):
    with (LOCAL / 'history.jsonl').open('a') as f:
        print(json.dumps(dict(at=int(time.time()), event=event, bundle=bundle.name, files=count, size=size)), file=f)
        f.flush()
        os.fsync(f.fileno())
    print(event, bundle.name, count, size, flush=True)


def candidates(cut):
    private(SOURCE)
    marker = json.loads(read_private(SOURCE / 'last-result.json')[0])['source_file']
    need(NAME.fullmatch(marker) and stat.S_ISREG((SOURCE / marker).lstat().st_mode), 'latest snapshot')
    rows = []
    for p in SOURCE.iterdir():
        if not NAME.fullmatch(p.name) or p.name == marker or p.is_symlink():
            continue
        st = p.lstat()
        if max(st.st_mtime, st.st_ctime) >= cut:
            continue
        regular(st)
        need(st.st_dev == SOURCE.stat().st_dev, 'different filesystem')
        rows.append((p.name, fingerprint(st)))
    return sorted(rows)


def original(name, fp, cut):
    need(NAME.fullmatch(name), 'scope')
    raw, st = read_private(SOURCE / name)
    need(fingerprint(st) == fp, 'modified source')
    doc = json.loads(raw)
    at = dt.datetime.fromisoformat(doc['observed_at'])
    need(at.tzinfo is not None and at.timestamp() < cut and doc['current_cycle']
         and isinstance(doc['reports'], list) and doc['reports'], 'unexpected evidence')
    return raw


def bundle_info(z):
    rows = json.loads(z.read('manifest.json'))
    need(0 < len(rows) <= 256 and len(z.namelist()) == len(rows) + 1
         and set(z.namelist()) == set(rows) | {'manifest.json'}, 'bundle names')
    for name, row in rows.items():
        need(NAME.fullmatch(name) and 0 < z.getinfo(name).file_size <= 4 * 1024**2
             and digest(z.read(name)) == row['sha256'], 'bundle verification')
    return rows


def commit_link(src, dst, fp):
    # Exchange retains the source inode until the new mapping has been verified.
    tmp = src.with_name('.swap-' + src.name)
    tmp.symlink_to(dst)
    def exchange():
        if ctypes.CDLL(None, use_errno=True).renameat2(-100, os.fsencode(src), -100, os.fsencode(tmp), 2):
            raise OSError(ctypes.get_errno(), 'exchange failure')
        sync_dir(src.parent)
    exchange()
    try:
        old, st = read_private(tmp)
        f = fingerprint(st)
        need(f[:4] + f[5:] == fp[:4] + fp[5:] and src.is_symlink() and os.readlink(src) == str(dst)
             and src.read_bytes() == old == read_private(dst)[0], 'exchange verification')
    except BaseException:
        exchange()
        raise
    tmp.unlink()


def archive(batch, cut, vault):
    need(medium() == vault, 'disk changed')
    size = sum(fp[2] for name, fp in batch)
    need(shutil.disk_usage(vault).free >= 25 * 1024**3 + size
         and shutil.disk_usage(PACKS).free >= 4 * 1024**3 + size, 'insufficient reserve')
    pack = PACKS / ('evidence-' + str(time.time_ns()) + '.zip')
    rows = {}
    with zipfile.ZipFile(pack, 'x', compression=zipfile.ZIP_DEFLATED, compresslevel=5) as z:
        for name, fp in batch:
            data = original(name, fp, cut)
            dest = vault / name
            if os.path.lexists(dest):
                need(read_private(dest)[0] == data, 'conflicting destination')
            else:
                write_file(dest, data, fp[3])
            rows[name] = dict(sha256=digest(data), mtime=fp[3])
            z.writestr(name, data)
        z.writestr('manifest.json', json.dumps(rows, sort_keys=True))
    with pack.open('rb') as f:
        os.fsync(f.fileno())
    sync_dir(vault)
    sync_dir(PACKS)
    with zipfile.ZipFile(pack) as z:
        need(bundle_info(z) == rows, 'invalid manifest')
        for name, fp in batch:
            data = z.read(name)
            need(read_private(vault / name)[0] == data == original(name, fp, cut), 'unverified copy')
    receipt('prepared', pack, len(batch), size)
    need(medium() == vault, 'volume changed')
    for name, fp in batch:
        need(digest(original(name, fp, cut)) == rows[name]['sha256'], 'source changed')
        commit_link(SOURCE / name, vault / name, fp)
    sync_dir(SOURCE)
    receipt('linked', pack, len(batch), size)
    return pack


def restore(pack):
    # Can run from the local recovery copy while the secondary disk is unavailable.
    need(BUNDLE.fullmatch(pack.name) and pack.parent == PACKS and pack.resolve() == pack, 'pack path')
    st = pack.lstat()
    need(stat.S_ISREG(st.st_mode) and st.st_uid == UID and stat.S_IMODE(st.st_mode) == 0o600, 'pack ownership')
    vault = Path(json.loads(read_private(LOCAL / 'volume.json')[0])['mount']) / HOME.name / 'traffic-cold-v1'
    n = 0
    size = 0
    with zipfile.ZipFile(pack) as z:
        rows = bundle_info(z)
        need(shutil.disk_usage(SOURCE).free > 2 * 1024**3 + sum(i.file_size for i in z.infolist()), 'restore reserve')
        for name, row in rows.items():
            src = SOURCE / name
            data = z.read(name)
            if not src.is_symlink():
                need(read_private(src)[0] == data, 'local conflict')
                continue
            need(os.readlink(src) == str(vault / name), 'link changed')
            tmp = SOURCE / ('.recover-' + name)
            write_file(tmp, data, row['mtime'])
            need(read_private(tmp)[0] == data and os.readlink(src) == str(vault / name), 'recovery conflict')
            os.replace(tmp, src)
            sync_dir(SOURCE)
            need(read_private(src)[0] == data, 'restore verification')
            size += len(data)
            n += 1
    receipt('restored', pack, n, size)


def verify(vault):
    count = 0
    seen = set()
    for pack in PACKS.glob('evidence-*.zip'):
        need(pack.resolve() == pack and BUNDLE.fullmatch(pack.name), 'bundle name')
        with zipfile.ZipFile(pack) as z:
            for name in bundle_info(z):
                src = SOURCE / name
                if src.is_symlink():
                    need(os.readlink(src) == str(vault / name)
                         and read_private(vault / name)[0] == z.read(name) == src.read_bytes(), 'invalid link')
                    seen.add(name)
                else:
                    need(read_private(src)[0] == z.read(name), 'different local evidence')
                count += 1
    linked = {p.name for p in SOURCE.iterdir() if NAME.fullmatch(p.name) and p.is_symlink()}
    need(linked == seen, 'missing local recovery')
    print('verified', count, 'linked', len(linked), flush=True)


def run():
    arg = argparse.ArgumentParser()
    arg.add_argument('action', choices=['plan','pilot','apply','verify','restore'])
    arg.add_argument('--bundle')
    arg.add_argument('--limit', type=int, default=512)
    opts = arg.parse_args()
    need(UID != 0 and 1 <= opts.limit <= 16000, 'execution scope')
    for folder in (SOURCE, OPS, LOCAL):
        private(folder)
    private(PACKS, True)
    need(PACKS.stat().st_dev == SOURCE.stat().st_dev, 'local pack storage')
    with (OPS / 'archive.lock').open('a') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        if opts.action == 'restore':
            need(opts.bundle and BUNDLE.fullmatch(opts.bundle), 'bundle')
            return restore(PACKS / opts.bundle)
        vault = medium()
        if opts.action == 'verify':
            return verify(vault)
        cut = time.time() - 7 * DAY
        files = candidates(cut)
        print('eligible', len(files), 'bytes', sum(fp[2] for name, fp in files), flush=True)
        if opts.action == 'plan' or not files:
            return
        if opts.action == 'pilot':
            pack = archive(files[:3], cut, vault)
            restore(pack)
            print('round trip passed', flush=True)
            return
        history = (LOCAL / 'history.jsonl').read_text().splitlines()
        need(any(json.loads(line)['event'] == 'restored' and json.loads(line)['files'] > 0 for line in history), 'pilot required')
        start = time.monotonic()
        limit = min(len(files), opts.limit)
        for i in range(0, limit, 256):
            while os.getloadavg()[0] > 10:
                if time.monotonic() - start > 2400:
                    raise RuntimeError('busy, deferred')
                time.sleep(5)
            if time.monotonic() - start > 2400:
                raise RuntimeError('time limit')
            archive(files[i:min(i+256, limit)], cut, vault)
        print('completed', limit, 'free', shutil.disk_usage(SOURCE).free, flush=True)


if __name__ == '__main__':
    run()
