"""Install only the digest-pinned compile-only helper with the existing release locks."""
import json
import os
from pathlib import Path
import stat
import sys
import tempfile

sys.dont_write_bytecode = True

from enroll_profile import HOME, ROOT, RELEASE, digest, entries, profiles, put, require, verify

NAME = 'lint-blade.php'
OLD = '64e27c6ad4b4d32ff4238fba73e810c79a1c514192ce2ce12d2a3dc2c678e9f2'
NEW = '34e7c250814f2bc532b6a09f7a1be0d8be655c998bce8caf652216bda78299ab'


def sync_dir(path):
    fd = os.open(path, os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def main():
    current = ROOT / 'operator'
    require(os.getuid() != 0 and Path.home() == HOME, 'unexpected_operator')
    for folder in (HOME, HOME / 'deploy-backups', ROOT, current):
        info = folder.lstat()
        require(stat.S_ISDIR(info.st_mode) and not folder.is_symlink()
                and info.st_uid == os.getuid() and not info.st_mode & 0o022,
                'unsafe_operator_directory')
    source = Path(__file__).resolve().parents[2] / 'web-release-executor' / NAME
    require(source.is_file() and not source.is_symlink(), 'unsafe_compiler_source')
    sys.path.insert(0, str(current))
    from transaction import shared_locks
    with shared_locks(HOME):
        before = {p.name: digest(p) for p in entries(current)}
        require(before.get(NAME) == OLD, 'compiler_preimage_drift')
        registry = profiles(current)
        require(RELEASE in registry, 'profile_not_enrolled')
        private = Path(tempfile.mkdtemp(prefix='finance-compiler-', dir=ROOT))
        destination = current / NAME
        backup = private / 'before.php'
        staged = private / 'reviewed.php'
        put(backup, destination.read_bytes(), OLD)
        put(staged, source.read_bytes(), NEW)
        require(digest(backup) == OLD and digest(staged) == NEW, 'compiler_mismatch')
        sync_dir(private)
        sync_dir(ROOT)
        verify(current, before)
        os.replace(staged, destination)
        sync_dir(current)
        verify(current, before | {NAME: NEW})
        require(profiles(current) == registry, 'operator_registry_changed')
    print(json.dumps({'status': 'view_compiler_verified', 'backup': str(backup),
                      'profiles_preserved': len(registry), 'digest': NEW}))


if __name__ == '__main__':
    main()
