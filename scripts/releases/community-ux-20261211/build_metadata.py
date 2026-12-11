"""Build the fixed community UI release data from two reviewed Git commits.

This development-only helper never connects to or writes a production host.
First run ``manifest --source-commit SHA`` and commit the resulting manifest.
Then run ``enroll --source-commit SHA --manifest-commit SHA``. Review the
generated operator changes and enroll them through the existing owner channel.
"""
import argparse
import hashlib
import json
from pathlib import Path
import pprint
import re
import subprocess

ROOT = Path(__file__).resolve().parents[3]
HERE = Path(__file__).resolve().parent
OPERATOR = ROOT / 'scripts/web-release-executor'
RELEASE = 'community-ux-20261211'
BASE = '84c8e1f676fc85c7db832cf939822003640b4757'
BEFORE = {
    'bundle.py': 'b354dc16b8b0614d7be8e457557d8809c2360f59a917c5b43a0e310e74c0bd10',
    'transaction.py': '2a5c95b7e09985c64987dca0db469617b6a55b410873043a11fc3792f97fddd8',
    'seo_commercial_scope.py': '27760f52c3ded565290602ea194aed441b804f545c2a3a7c460c54f2801fdcf5',
}
VIEWS = (
    ('resources/views/pages/community.blade.php',
     '100b7d5f34756467967a64106d43b242766b267baeb8bce1d3876bed98f181f8'),
    ('resources/views/account/community-store.blade.php',
     'a8ae623e784a4b43e51a06a91d8e43f90d5f8211da8c11d8c11b401c30091546'),
)
ASSETS = (
    'assets/css/community-product.css',
    'assets/js/community-gallery.js',
    'assets/images/community/community-chat.webp',
    'assets/images/community/community-channels.webp',
    'assets/images/community/community-roles.webp',
)
CLOUD_SOURCE = 'website/resources/views/account/cloud-server.blade.php'
CLOUD_BEFORE = '5391b1ff61ad47b72c6da815def8afe77fcff51f46c462ced5e4a2633b631b3e'
CLOUD_AFTER = '86db56f3bf4a03c02d138df5d7b245eb997c3cd6a0b2cf6c1db3660ebaf06c1d'
CLOUD_OLD = r'''      <p class="cb-lead">{!! __($gpuLine ? (\App\Services\Cloud\GpuCapacityOrders::unpaid($service) ? 'ui.gpu_building_unpaid' : 'ui.cs_building_gpu_p') : 'ui.cs_building_p') !!}</p>'''
CLOUD_NEW = r'''      @if(app()->getLocale() === 'fa' && \App\Services\Cloud\ManagedCommunityCatalog::handles($service))
        <p class="cb-lead">سرور اختصاصی شما در حال آماده‌سازی است. راه‌اندازی برنامه، تنظیم آدرس و HTTPS و بررسی دسترسی مدیر چند مرحله دارد. پس از تأیید آماده‌بودن سرویس، اطلاعات ورود در همین صفحه نمایش داده می‌شود.</p>
      @else
''' + CLOUD_OLD + '\n      @endif'


def overlays():
    # Production predates unrelated dedicated-GPU view changes in develop.
    # This one exact replacement retains its actual generic branch verbatim.
    return {CLOUD_SOURCE: {'source_sha256': CLOUD_BEFORE, 'proposed_sha256': CLOUD_AFTER,
                          'edits': [{'old': CLOUD_OLD, 'new': CLOUD_NEW, 'count': 1}]}}


def require(condition, reason):
    if not condition:
        raise RuntimeError(reason)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def canonical(value):
    return json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'


def git(*args):
    return subprocess.check_output(['git', '--no-replace-objects', '-C', str(ROOT), *args], timeout=30)


def blob(commit, path):
    require(re.fullmatch(r'[a-f0-9]{40}', commit), 'immutable_commit_required')
    entry = git('ls-tree', '-z', commit, '--', path)
    mode, _, name = entry.partition(b'\t')
    require(mode.startswith(b'100644 blob ') and name == path.encode() + b'\0', 'regular_source_required')
    data = git('show', commit + ':' + path)
    require(0 < len(data) <= 2 * 1024 * 1024, 'source_size_invalid')
    if path.endswith('.webp'):
        require(data[:4] == b'RIFF' and data[8:12] == b'WEBP', 'real_webp_required')
    return data


def manifest(source_commit):
    rows = []
    # Add both copies of every dependency before replacing either consumer.
    for asset in ASSETS:
        source = 'website/public/' + asset
        digest = sha(blob(source_commit, source))
        for root in ('servernet_app/public/', 'public_html/'):
            rows.append({'source': source, 'destination': root + asset,
                         'operation': 'add', 'before': None, 'after': digest})
    for view, before in VIEWS:
        source = 'website/' + view
        require(sha(blob(BASE, source)) == before, 'baseline_view_pin_changed')
        after = sha(blob(source_commit, source))
        require(before != after, 'unchanged_view_not_in_release')
        rows.append({'source': source, 'destination': 'servernet_app/' + view,
                     'operation': 'replace', 'before': before, 'after': after})
    source = blob(source_commit, CLOUD_SOURCE).decode()
    require(CLOUD_NEW.split('\n')[0] in source and CLOUD_NEW.split('\n')[1] in source,
            'reviewed_community_wait_copy_missing')
    rows.append({'source': CLOUD_SOURCE,
                 'destination': 'servernet_app/resources/views/account/cloud-server.blade.php',
                 'operation': 'overlay', 'before': CLOUD_BEFORE, 'after': CLOUD_AFTER})
    return {'schema': 'servernet-web-release/v1', 'release': RELEASE,
            'git_source_commit': source_commit, 'deployment_authorized': False,
            'files': rows}


def replace_once(text, old, new):
    require(text.count(old) == 1, 'operator_anchor_changed')
    return text.replace(old, new, 1)


def wire_operator():
    texts = {}
    for name, digest in BEFORE.items():
        original = blob(BASE, 'scripts/web-release-executor/' + name)
        require(sha(original) == digest, 'operator_baseline_pin_changed')
        # Re-running the generator is safe only when generated files have not
        # been edited independently. The operator baseline remains immutable.
        texts[name] = original.decode()
    scope = texts['seo_commercial_scope.py']
    scope = replace_once(scope, "SEO_COMMERCIAL_RELEASE = ",
        "from community_ux_scope import (RELEASE as COMMUNITY_UX_RELEASE, PINS as COMMUNITY_UX_PINS,\n"
        "                                PROFILE as COMMUNITY_UX_PROFILE,\n"
        "                                EXTRA_DESTINATIONS as COMMUNITY_UX_ASSET_DESTINATIONS)\n\n"
        "SEO_COMMERCIAL_RELEASE = ")
    scope = replace_once(scope,
        'SEO_COMMERCIAL_RELEASES = (SEO_COMMERCIAL_RELEASE, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE)',
        'SEO_COMMERCIAL_RELEASES = (SEO_COMMERCIAL_RELEASE, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE, COMMUNITY_UX_RELEASE)')
    scope = replace_once(scope, 'def overlay_counts(release):\n',
        'def overlay_counts(release):\n    if release == COMMUNITY_UX_RELEASE:\n'
        "        return {'website/resources/views/account/cloud-server.blade.php': 1}\n")
    scope = replace_once(scope, 'def expected_rows(release=SEO_COMMERCIAL_RELEASE):\n',
        "def expected_rows(release=SEO_COMMERCIAL_RELEASE):\n"
        "    if release == COMMUNITY_UX_RELEASE:\n"
        "        return [{'source': source, 'destination': destination, 'operation': operation,\n"
        "                 'before': before, 'after': after}\n"
        "                for source, destination, operation, before, after, _ in COMMUNITY_UX_PINS]\n")
    scope = replace_once(scope, 'def expected_profile(release=SEO_COMMERCIAL_RELEASE):\n',
        'def expected_profile(release=SEO_COMMERCIAL_RELEASE):\n    if release == COMMUNITY_UX_RELEASE:\n        return COMMUNITY_UX_PROFILE\n')
    texts['seo_commercial_scope.py'] = scope
    bundle = texts['bundle.py']
    bundle = replace_once(bundle,
        'SEO_COMMERCIAL_RELEASE, SEO_COMMERCIAL_RELEASES, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE,',
        'SEO_COMMERCIAL_RELEASE, SEO_COMMERCIAL_RELEASES, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE, COMMUNITY_UX_RELEASE,')
    bundle = replace_once(bundle,
        "    COMMUNITY_SEO_RELEASE: COMMUNITY_SEO_RELEASE + '-profile.json',",
        "    COMMUNITY_SEO_RELEASE: COMMUNITY_SEO_RELEASE + '-profile.json',\n"
        "    COMMUNITY_UX_RELEASE: COMMUNITY_UX_RELEASE + '-profile.json',")
    texts['bundle.py'] = bundle
    transaction = texts['transaction.py']
    transaction = replace_once(transaction,
        'from seo_commercial_scope import SEO_COMMERCIAL_RELEASES, expected_rows as seo_commercial_rows',
        'from seo_commercial_scope import (SEO_COMMERCIAL_RELEASES, COMMUNITY_UX_RELEASE,\n'
        '                                  COMMUNITY_UX_ASSET_DESTINATIONS, expected_rows as seo_commercial_rows)')
    transaction = replace_once(transaction,
        '        is_reception_exception = reception_exact and destination in reception.EXTRA_DESTINATIONS',
        '        # WebP and the application-public copies are admitted only when\n'
        '        # every row matches the complete independently enrolled release.\n'
        '        is_community_ux_exception = (release == COMMUNITY_UX_RELEASE\n'
        '                                     and destination in COMMUNITY_UX_ASSET_DESTINATIONS)\n'
        '        is_reception_exception = reception_exact and destination in reception.EXTRA_DESTINATIONS')
    transaction = replace_once(transaction,
        'or is_browser_push_exception or is_shared_home_exception)',
        'or is_browser_push_exception or is_shared_home_exception or is_community_ux_exception)')
    texts['transaction.py'] = transaction
    for name, generated in texts.items():
        current = (OPERATOR / name).read_bytes()
        require(current == blob(BASE, 'scripts/web-release-executor/' + name)
                or current == generated.encode(), 'unrelated_operator_change_detected:' + name)
        (OPERATOR / name).write_text(generated)


def enroll(source_commit, manifest_commit):
    doc = manifest(source_commit)
    raw = canonical(doc)
    require(blob(manifest_commit, 'scripts/releases/' + RELEASE + '/manifest.json') == raw,
            'manifest_commit_does_not_match_source')
    overlay_bytes = canonical(overlays())
    require(blob(manifest_commit, 'scripts/releases/' + RELEASE + '/reconciliation-overlays.json') == overlay_bytes,
            'unexpected_wait_copy_overlay')
    rows = doc['files']
    profile = {'release': RELEASE, 'repository': 'servernetir/server',
               'manifest_commit': manifest_commit, 'git_source_commit': source_commit,
               'manifest_sha256': sha(raw), 'overlay_sha256': sha(overlay_bytes),
               'git_blobs': [{'source': row['source'], 'destination': row['destination'],
                              'sha256': sha(blob(source_commit, row['source']))}
                             for row in rows]}
    pins = tuple((row['source'], row['destination'], row['operation'], row['before'], row['after'], pin['sha256'])
                 for row, pin in zip(rows, profile['git_blobs'], strict=True))
    extras = tuple(row['destination'] for row in rows if row['source'].startswith('website/public/'))
    scope = ('"""Exact public UI and screenshot asset pins; no general binary asset exception."""\n'
             + 'RELEASE = ' + repr(RELEASE) + '\n'
             + 'PINS = ' + pprint.pformat(pins, width=110, sort_dicts=False) + '\n'
             + 'EXTRA_DESTINATIONS = ' + pprint.pformat(extras, width=110) + '\n'
             + 'PROFILE = ' + pprint.pformat(profile, width=110, sort_dicts=False) + '\n')
    (OPERATOR / 'community_ux_scope.py').write_text(scope)
    (OPERATOR / (RELEASE + '-profile.json')).write_text(json.dumps(profile, indent=2) + '\n')
    wire_operator()
    template = (ROOT / 'scripts/releases/community-seo-20261209/enroll_profile.py').read_text()
    template = replace_once(template, 'the fixed two-view Persian community SEO release profile',
                            'the fixed Persian community UI and real screenshot release profile')
    template = template.replace('community-seo-20261209', RELEASE)
    template = template.replace('operator-community-seo-', 'operator-community-ux-')
    template = template.replace('operator-before-community-seo-', 'operator-before-community-ux-')
    start = template.index('NEW = ')
    end = template.index('\ndef require(', start)
    new = {RELEASE + '-profile.json', 'community_ux_scope.py'}
    changed = set(BEFORE)
    after = {name: sha((OPERATOR / name).read_bytes()) for name in sorted(new | changed)}
    set_repr = lambda values: '{' + ', '.join(repr(value) for value in sorted(values)) + '}'
    replacement = ('NEW = ' + set_repr(new) + '\nCHANGED = ' + set_repr(changed)
                   + '\nBEFORE = ' + pprint.pformat(BEFORE, sort_dicts=True)
                   + '\nAFTER = ' + pprint.pformat(after, sort_dicts=True) + '\n\n')
    template = template[:start] + replacement + template[end:]
    template = template.replace('Fetch only the three new/changed files', 'Fetch only the five new/changed files')
    (HERE / 'enroll_profile.py').write_text(template)
    (OPERATOR / 'test_community_ux_scope.py').write_text((HERE / 'test_scope.py.in').read_text())
    print(json.dumps({'status': 'review_required', 'release': RELEASE, 'destinations': len(rows),
                      'source_commit': source_commit, 'manifest_commit': manifest_commit,
                      'operator_before': BEFORE, 'operator_after': after}, indent=2))


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('stage', choices=['manifest', 'enroll'])
    parser.add_argument('--source-commit', required=True)
    parser.add_argument('--manifest-commit')
    args = parser.parse_args()
    if args.stage == 'manifest':
        require(args.manifest_commit is None, 'manifest_stage_needs_source_only')
        (HERE / 'manifest.json').write_bytes(canonical(manifest(args.source_commit)))
        (HERE / 'reconciliation-overlays.json').write_bytes(canonical(overlays()))
        print('Manifest data generated; commit it before preparing enrollment.')
    else:
        require(args.manifest_commit is not None, 'manifest_commit_required')
        enroll(args.source_commit, args.manifest_commit)
