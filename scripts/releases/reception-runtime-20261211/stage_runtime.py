"""Build the private, versioned reception PHP runtime without modifying the shared vendor."""
import hashlib
import io
import json
import os
from pathlib import Path, PurePosixPath
import stat
import tarfile
import tempfile
import urllib.request
from zipfile import ZipFile

HOME = Path('/home/servernetcloud')
LIVE = HOME / 'servernet_app'
VERSION = 'v-66041ad975f1'
ARCHIVE = '66041ad975f1b2b7a56981c9e0709ae5b750b2f547a2355e526ec5d1ba2a09aa'
TAR = 'c8ae151082f03aee4328f2dc9b02b85c5adb954a72070ae8325934a77a45197c'
FILES = '2d5d92ddc3449115d200dee959015924cf74fc265e41d827544d62153fc6ad41'
SOURCE = '82ef82278e93bae4d32847c87bf9da4cf60f2262'
RAW = 'https://raw.githubusercontent.com/servernetir/server/' + SOURCE + '/'
BOOT = 'ccb6c1aea2b7844c1dc91c4ac4671da3a08a4fdc7bd76ed9abf52232c62e6112'
PROVIDERS = 'fd000fa37fba0d3a51c31cd5907ee921835ff344a99957a58fefb485fd22651b'

def require(condition, reason):
    if not condition:
        raise RuntimeError(reason)

def verified(data, digest):
    require(hashlib.sha256(data).hexdigest() == digest, 'artifact integrity')
    return data

def fetch(url, digest, limit):
    with urllib.request.urlopen(url,timeout=45) as response:
        data = response.read(limit+1)
    require(len(data) <= limit, 'source size')
    return verified(data, digest)

def private_dir(path):
    info = path.lstat()
    require(stat.S_ISDIR(info.st_mode) and not path.is_symlink() and info.st_uid == os.getuid() and not info.st_mode & 0o022, 'directory ownership')

def build():
    require(Path.home() == HOME and os.getuid() != 0, 'account')
    os.umask(0o077)
    for path in (HOME, LIVE):
        private_dir(path)
    parent = LIVE / 'reception-runtime'
    parent.mkdir(exist_ok=True, mode=0o700)
    private_dir(parent)
    final = parent / VERSION
    archive = fetch('https://nightly.link/servernetir/server/actions/artifacts/16500428876.zip', ARCHIVE, 8000000)
    with ZipFile(io.BytesIO(archive)) as bundle:
        require(set(bundle.namelist()) == {'runtime.tar.gz','runtime-files.json'}, 'archive members')
        payload = verified(bundle.read('runtime.tar.gz'), TAR)
        inventory = json.loads(verified(bundle.read('runtime-files.json'), FILES))
    if final.exists():
        private_dir(final)
        for p, h in inventory.items():
            verified((final / p).read_bytes(), h)
        require({p.relative_to(final).as_posix() for p in (final/'vendor').rglob('*') if p.is_file()} == set(inventory), 'existing file list changed')
        print('existing private runtime verified')
        return
    stage = Path(tempfile.mkdtemp(prefix='.reception-stage-', dir=parent))
    with tarfile.open(fileobj=io.BytesIO(payload), mode='r:gz') as tar:
        seen = set()
        for member in tar:
            name = member.name
            parts = PurePosixPath(name).parts
            require(name in inventory and name not in seen and member.isfile() and parts[0]=='vendor' and '..' not in parts and member.size <= 12000000, 'tar member')
            data = verified(tar.extractfile(member).read(), inventory[name])
            target = stage / name
            target.parent.mkdir(parents=True,exist_ok=True)
            with target.open('xb') as handle:
                handle.write(data)
            seen.add(name)
        require(seen == set(inventory), 'tar incomplete')
    for name in ('app','config','database','lang','resources','routes','storage','public'):
        private_dir(LIVE / name)
        (stage / name).symlink_to(LIVE / name, target_is_directory=True)
    (stage/'bootstrap/cache').mkdir(parents=True)
    (stage/'bootstrap/app.php').write_bytes(fetch(RAW+'website/bootstrap/app.php',BOOT,100000))
    (stage/'bootstrap/providers.php').write_bytes(verified((LIVE/'bootstrap/providers.php').read_bytes(),PROVIDERS))
    for name, digest in [('composer.json','a36194f33f674e2c91170a7b1fc46ee0cd0a4518adfb0c85121a0b6f1adf8d34'),('composer.lock','654f7de8b1fef87d2c492da31f83e530e8d37453b18e1a2d0c0afbdee166161d')]:
        (stage/name).write_bytes(fetch(RAW+'scripts/releases/reception-runtime-20261211/'+name,digest,700000))
    require(not final.exists(), 'concurrent runtime')
    stage.rename(final)
    print('private reception runtime prepared', len(inventory), 'files')

if __name__ == '__main__':
    build()
