"""Publish exactly four independently verified, immutable first-party release files.

The private input is pre-staged from the public servernetir/remote-servernet
release tags. No network, archive extraction, execution, in-place update or
replacement of existing directories. Rollback retains all files privately.
"""
from pathlib import Path
import argparse
import hashlib
import os
import stat
import shutil
import tempfile

PACKAGE = 'servernet-remote-1.4.9'
FILES = {
    "servernet-remote-1.4.9-windows-x64.zip": [
        "windows-latest",
        32918528,
        "17cd361f63b60c603f0d567818c37eeed6a75da827fabbb65debbd3aa5a38ee4"
    ],
    "servernet-remote-1.4.9-arm64.apk": [
        "android-latest",
        27064817,
        "b2185a12b6bf4bec019d2f92e729805abb35cd4d95fe1888c608f4d87825b8da"
    ],
    "servernet-remote-1.4.9-macos-arm64.dmg": [
        "macos-latest",
        26038401,
        "0f82cdb1438b132b4d5c52210bb215194e4535faa21d63e80315c2207ab11b21"
    ],
    "servernet-remote-1.4.9-ios-unsigned.ipa": [
        "ios-latest",
        24860854,
        "0d5952816e5ca6eb4042679abeb63eb5fabdd30649646c1dfc5585a5f44da3f2"
    ]
}
HOME = Path('/home/servernetcloud')
BASE = HOME/'deploy-backups'/'tool-insights-20261229'
ROOT = HOME/'public_html'/'downloads'
TARGET = ROOT/PACKAGE


def require(value):
    if not value:
        raise RuntimeError('unexpected artifact, account or path')


def verify(folder):
    require(folder.resolve() == folder and folder.is_dir() and folder.stat().st_uid == os.getuid())
    require({p.name for p in folder.iterdir()} == set(FILES))
    for name, (_, size, digest) in FILES.items():
        path = folder/name
        info = path.lstat()
        require(stat.S_ISREG(info.st_mode) and info.st_nlink == 1 and info.st_uid == os.getuid())
        require(info.st_size == size and hashlib.sha256(path.read_bytes()).hexdigest() == digest)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['verify', 'install', 'withdraw'])
    choice = parser.parse_args().action
    os.umask(0o077)
    require(os.getuid() != 0 and Path.home() == HOME)
    for p in (ROOT, BASE):
        require(p.resolve() == p and p.is_dir() and p.stat().st_uid == os.getuid())
        require(not (p.stat().st_mode & 0o022))
    require(ROOT.stat().st_dev == BASE.stat().st_dev)
    source = BASE/'remote-1.4.9'
    if choice == 'withdraw':
        verify(TARGET)
        retreat = BASE/'withdrawn-servernet-remote-1.4.9'
        require(not os.path.lexists(retreat))
        TARGET.rename(retreat)
        verify(retreat)
        print('withdrawn, private rollback retained')
        return
    verify(source)
    require(not os.path.lexists(TARGET))
    print('private backup verified, public destination absent')
    if choice == 'verify':
        return
    tmp = Path(tempfile.mkdtemp(dir=BASE, prefix='publish-remote-'))
    for name in FILES:
        shutil.copyfile(source/name, tmp/name)
        (tmp/name).chmod(0o644)
    tmp.chmod(0o755)
    verify(tmp)
    require(not os.path.lexists(TARGET))
    tmp.rename(TARGET)
    verify(TARGET)
    print('verified four versioned first-party files, no overwrites')


if __name__ == '__main__':
    main()
