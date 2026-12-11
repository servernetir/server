"""Create only the four missing public screenshot parent directories.

Run the reviewed pinned helper before prepare, under the same release locks.
No application file, policy, account data or existing directory is modified.
"""
import json
import os
from pathlib import Path
import stat
import sys

sys.dont_write_bytecode = True
HOME = Path('/home/servernetcloud')
OPERATOR = HOME / 'deploy-backups/web-release-executor/operator'
BASES = ('servernet_app/public/assets', 'public_html/assets')


def require(value):
    if not value:
        raise RuntimeError('unsafe_asset_directory')


def owned(fd):
    info = os.fstat(fd)
    require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.getuid() and not info.st_mode & 0o022)


def main():
    require(os.getuid() != 0 and Path.home() == HOME)
    sys.path.insert(0, str(OPERATOR))
    from transaction import shared_locks
    created = []
    flags = os.O_DIRECTORY | os.O_NOFOLLOW
    with shared_locks(HOME):
        for base in BASES:
            fds = []
            try:
                root = os.open(HOME, flags)
                fds.append(root)
                owned(root)
                for segment in base.split('/'):
                    root = os.open(segment, flags, dir_fd=root)
                    fds.append(root)
                    owned(root)
                for segment in ('images', 'community'):
                    try:
                        os.mkdir(segment, 0o755, dir_fd=root)
                        created.append(base + '/' + ('images' if segment == 'images' else 'images/community'))
                        os.fsync(root)
                    except FileExistsError:
                        pass
                    root = os.open(segment, flags, dir_fd=root)
                    fds.append(root)
                    owned(root)
            finally:
                for fd in reversed(fds):
                    os.close(fd)
    print(json.dumps({'status': 'exact_asset_parents_ready', 'created': created}))


if __name__ == '__main__':
    main()
