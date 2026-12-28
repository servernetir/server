"""Verify the files of one growth round, compile the changed views and refresh only the two observed FPM pools."""
import argparse
import hashlib
import importlib.util
import json
import os
from pathlib import Path
import re
import socket
import struct
import sys
import time

ATTEMPT = re.compile(r'(search-growth-\d{8}(?:-[a-z0-9]{1,12})?)-[a-f0-9]{24}')
HOME = Path('/home/servernetcloud')
HERE = Path(__file__).resolve().parent


def load(name, path, digest):
    if path.is_symlink() or hashlib.sha256(path.read_bytes()).hexdigest() != digest:
        raise RuntimeError('reviewed_helper_changed')
    spec = importlib.util.spec_from_file_location(name, path)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('attempt')
    parser.add_argument('--phase', choices=['before', 'after'], default='after')
    args = parser.parse_args()
    attempt = ATTEMPT.fullmatch(args.attempt)
    if os.getuid() == 0 or Path.home() != HOME or attempt is None:
        raise RuntimeError('unexpected_account_or_attempt')
    release = attempt.group(1)
    helpers = HERE.parents[1] / 'mcp-auto-approval-20261122'
    activation = load('search_growth_activation', helpers/'activate.py', '9ed099500a7f3c274c1bd76f36d4215bd5f0dcd59724e00ab0c2f93947d41045')
    fcgi = load('search_growth_fcgi', helpers/'fcgi.py', '57b07c6c014104b2fb5c2e3e232defb8b5283a39df6bdf0ffdbc45f76b3e5b62')
    fcgi.RELEASE = release
    sys.path.insert(0, str(HOME/'deploy-backups/web-release-executor/operator'))
    from bundle import profile
    from transaction import shared_locks
    manifest = profile(release)['manifest_sha256']
    results = []
    with shared_locks(HOME), activation.temporary_primary(HERE) as (primary, script_name):
        for pool in activation.observe_pools():
            if not activation.owned_socket(pool, os.getuid()):
                raise RuntimeError('fpm_pool_changed')
            params = {'GATEWAY_INTERFACE':'CGI/1.1','SERVER_PROTOCOL':'HTTP/1.1','REQUEST_METHOD':'POST',
                'SCRIPT_FILENAME':str(primary),'SCRIPT_NAME':script_name,'REQUEST_URI':script_name,
                'DOCUMENT_ROOT':str(HOME/'public_html'),'SERVER_NAME':'servernet.cloud',
                'HTTP_HOST':'servernet.cloud','SERVER_PORT':'443','HTTPS':'on','REMOTE_ADDR':'127.0.0.1',
                'CONTENT_LENGTH':'0','SERVERNET_LOCAL_RELEASE':release,'SERVERNET_GROWTH_PHASE':args.phase,
                'SERVERNET_GROWTH_MANIFEST':manifest,
                'SERVERNET_GROWTH_PLAN':str(HOME/'deploy-backups/web-release-executor'/args.attempt/'plan.json')}
            with socket.socket(socket.AF_UNIX, socket.SOCK_STREAM) as connection:
                connection.settimeout(20)
                connection.connect(str(pool))
                connection.sendall(fcgi.record(1,struct.pack('!HB5s',1,0,b'\0'*5))
                    + fcgi.record(4,fcgi.encode_params(params)) + fcgi.record(4) + fcgi.record(5))
                result = fcgi.receive(connection, time.monotonic()+20)
            if result.get('status') != 'ok' or result.get('phase') != args.phase:
                raise RuntimeError('activation_contract_failed:' + str(result.get('reason', 'unknown')))
            results.append(result | {'pool':hashlib.sha256(str(pool).encode()).hexdigest()[:12]})
    print(json.dumps({'status':'activated_verified','attempt':args.attempt,'pools':results,'temporary_primary_removed':True}))


if __name__ == '__main__':
    main()
