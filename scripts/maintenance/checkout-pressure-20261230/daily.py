"""Run with the installed checkout-v1 modules under the archive lock."""
import json
import os
import re
import shutil
import subprocess as sp
import sys
import time
from pathlib import Path

from compact import compact
from guard import check, cmd, git, need, ops, root
from pack import pack

DAY = 86400
STANDARD = re.compile(r'accepted[0-9]*|code|src|source|repo|repository|baseline|base|qa|relgit|vat-check|release')
EXTRA = re.compile(r'checked|gmarket|gxsql|guestfix|gxdeploy|pcpu|ureg|review')
ORIGIN = {b'https://github.com/servernetir/server.git', b'https://github.com/servernetir/server'}


def age_days(usage):
    need(usage.total > 0 and 0 <= usage.free <= usage.total, 'invalid volume')
    if usage.free * 100 <= usage.total * 15:
        return 1
    if usage.free * 100 <= usage.total * 20:
        return 2
    return 7


def site_roots():
    result = json.loads(cmd(['/usr/local/cpanel/bin/uapi', '--output=json',
                            'DomainInfo', 'domains_data', 'format=list']))['result']
    need(result['status'] == 1 and result['data'], 'domain list unavailable')
    paths = []
    for row in result['data']:
        p = Path(row['documentroot'])
        need(p.is_absolute(), 'invalid site path')
        paths.append(p.resolve(strict=True))
    return paths


def eligible(p, sites):
    check(p)
    need(not any(p.is_relative_to(a) or a.is_relative_to(p) for a in sites), 'site')
    need(not any(os.path.lexists(p / name) for name in
                 ('.env', 'website/.env', 'website/vendor.restore.json', '.gitmodules')), 'private or archived')
    need(git(p, 'remote', 'get-url', 'origin').strip() in ORIGIN, 'different project')


def candidates(days):
    cutoff = time.time() - days * DAY
    items = []
    for top in root.iterdir():
        if not re.fullmatch(r'[A-Za-z0-9._-]{3,110}', top.name) or top.is_symlink() or not top.is_dir():
            continue
        if not re.search(r'(?:20\d{6}|-\d{4}\.)', top.name):
            continue
        for p in (top, *top.iterdir()):
            if p != top and not (STANDARD.fullmatch(p.name) or EXTRA.fullmatch(p.name)):
                continue
            if p.is_symlink() or not (p / '.git').exists() or not (p / 'website').is_dir():
                continue
            if p.stat().st_ctime >= cutoff:
                continue
            if (p / 'website/app').is_dir() and (p / 'website/artisan').is_file():
                items.append(p)
    return sorted(items, key=lambda p: p.stat().st_ctime)


def run():
    started = time.time()
    mode = sys.argv[1]
    need(mode in ['--check', '--apply', '--pack-reviewed'], 'invalid')
    if mode == '--pack-reviewed':
        candidates_list = []
        for line in (ops / 'checkout-receipts.jsonl').read_text().splitlines():
            rec = json.loads(line)
            if rec['action'] == 'sparse' and (Path(rec['path']) / 'website/vendor').is_dir():
                candidates_list.append(Path(rec['path']))
    else:
        sites = site_roots()
        days = age_days(shutil.disk_usage(root))
        candidates_list = candidates(days)
        print('minimum days', days, 'candidates', len(candidates_list), flush=True)
    n = 0
    for p in candidates_list:
        if time.time() - started > 2700 or n >= 24:
            break
        try:
            if mode != '--pack-reviewed':
                # Never expand eligibility mid-run. Honor a recovered free-space reserve.
                days = max(days, age_days(shutil.disk_usage(root)))
                cutoff = started - days * DAY
                standard_age = p.stat().st_ctime < started - 7 * DAY
                if standard_age:
                    cutoff = started - 7 * DAY
                if p.stat().st_ctime >= cutoff:
                    continue
                eligible(p, sites)
                result = compact(p, cutoff, mode == '--apply')
                print(p.relative_to(root), result, flush=True)
                n += 1
                # Preserve the original age and directory scope for Composer archives.
                if (mode == '--check' or not standard_age or
                        (p.parent != root and not STANDARD.fullmatch(p.name))):
                    continue
            else:
                n += 1
            if (p / 'website/vendor').is_dir():
                pack(p, True)
        except ValueError as exc:
            print(p.relative_to(root), 'retained', exc, flush=True)
        except sp.CalledProcessError as exc:
            print(p.relative_to(root), 'check failed', exc.returncode, flush=True)
        except (OSError, sp.TimeoutExpired) as exc:
            print(p.relative_to(root), 'retained', type(exc).__name__, flush=True)
    print('completed', n, 'free', shutil.disk_usage(root).free, flush=True)


if __name__ == '__main__':
    run()
