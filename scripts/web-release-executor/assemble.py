#!/usr/bin/env python3
"""On a trusted development checkout, export pinned Git objects as private data."""

import argparse
import os
import subprocess
from pathlib import Path

from bundle import (BRAIN_AUDIT_RELEASE, BROWSER_PUSH_PATHS, HERE, INTEGRATION_RELEASE, LOCALIZATION_PATHS, MAX_BLOB, MAX_JSON, PROFILE_NAMES,
                    REGULAR_SOURCE_RELEASES, RELEASE, RELAY_RELEASE, canonical, profile, require, sha,
                    validate_browser_push_profile, validate_integration_profile, validate_localization_profile,
                    validate_brain_audit_profile, validate_metadata,
                    SEO_DISCOVERY_RELEASE, validate_seo_discovery_profile,
                    GPU_PUBLIC_PRICES_RELEASE, validate_gpu_public_prices_profile,
                    GPU_STORAGE_FAQ_RELEASE, validate_gpu_storage_faq_profile,
                    CRYPTO_HOSTING_CORE_RELEASE, validate_crypto_hosting_core_profile,
                    GPU_FOLLOWUP_RELEASES, validate_gpu_followup_profile,
                    GPU_PREVIEW_FOLLOWUP_RELEASE, validate_gpu_preview_followup_profile,
                    GPU_COMPACT_RELEASE, validate_gpu_compact_profile,
                    JALALI_CONVERTER_RELEASE, validate_jalali_converter_profile)


from seo_mail_scope import SEO_MAIL_RELEASE
from bundle import validate_seo_mail_profile
from localization_dictionary_completion_scope import RELEASES as DICTIONARY_RELEASES
from bundle import validate_dictionary_profile
from bundle import ARAZ_ADMIN_RELEASE, validate_araz_admin_profile
from localization_public_followup_scope import PUBLIC_FOLLOWUP_RELEASE
from bundle import validate_public_followup_profile
from localization_shared_home_scope import ENROLLED_RELEASES as SHARED_HOME_RELEASES
from bundle import validate_shared_home_profile
from studio_ads_scope import (STUDIO_ADS_RELEASE, SOURCE_COMMIT as STUDIO_ADS_COMMIT,
                              expected_profile as studio_ads_profile, manifest as studio_ads_manifest)
from transaction import read_relative


def git(repo, *args):
    return subprocess.run(['git', '--no-replace-objects', '-C', str(repo), *args],
                          check=True, stdin=subprocess.DEVNULL, stdout=subprocess.PIPE,
                          stderr=subprocess.DEVNULL, timeout=15).stdout


def blob(repo, commit, path, limit):
    ref = f'{commit}:{path}'
    require(git(repo, 'cat-file', '-t', ref) == b'blob\n', 'not_a_git_blob')
    size = int(git(repo, 'cat-file', '-s', ref))
    require(0 < size <= limit, 'unexpected_git_blob_size')
    data = git(repo, 'cat-file', 'blob', ref)
    require(len(data) == size, 'unexpected_git_blob_read')
    return data


def integration_blob(repo, commit, path, limit):
    # A Git symlink also has type "blob". Take only regular, non-executable
    # enrolled objects for this source-only package.
    listing = git(repo, 'ls-tree', '-z', commit, '--', path)
    mode, _, name = listing.partition(b'\t')
    require(mode.startswith(b'100644 blob ') and name == path.encode()+b'\0', 'not_a_regular_git_file')
    return blob(repo, commit, path, limit)


def put(path, value):
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as handle:
        handle.write(value)


def stage(output, manifest, overlays, blobs):
    # Entire immutable input is verified before creating a capsule.
    require(output.parent.is_dir() and output.parent.resolve() == output.parent, 'invalid_output_parent')
    output.mkdir(mode=0o700)
    (output/'sources').mkdir(mode=0o700)
    put(output/'manifest.json', manifest)
    put(output/'reconciliation-overlays.json', overlays)
    for index, data in enumerate(blobs):
        put(output/'sources'/f'{index:02d}', data)
    return len(blobs)


def assemble_studio_ads(studio_tree, output, enrolled):
    require(enrolled == studio_ads_profile(), 'unexpected_studio_ads_profile')
    require(git(studio_tree, 'rev-parse', 'HEAD').decode().strip() == STUDIO_ADS_COMMIT, 'unexpected_studio_checkout')
    require(not git(studio_tree, 'status', '--porcelain', '--untracked-files=no'), 'dirty_studio_checkout')
    manifest, overlays = studio_ads_manifest(), canonical({})
    validate_metadata(manifest, overlays, enrolled)
    blobs = []
    for pin in enrolled['git_blobs']:
        path = pin['source']
        data = (integration_blob(studio_tree, STUDIO_ADS_COMMIT, path, MAX_BLOB) if path.endswith('.py')
                else read_relative(studio_tree, path, MAX_BLOB)[0])
        require(sha(data) == pin['sha256'], 'studio_release_blob_mismatch:'+path)
        blobs.append(data)
    return stage(output, manifest, overlays, blobs)


def assemble(repo, output, enrolled):
    release = enrolled['release']
    if release == STUDIO_ADS_RELEASE:
        return assemble_studio_ads(repo, output, enrolled)
    if release in SHARED_HOME_RELEASES:
        validate_shared_home_profile(enrolled)
    if release == PUBLIC_FOLLOWUP_RELEASE:
        validate_public_followup_profile(enrolled)
    if release in DICTIONARY_RELEASES:
        validate_dictionary_profile(enrolled)
    if release == SEO_MAIL_RELEASE:
        validate_seo_mail_profile(enrolled)
    if release == INTEGRATION_RELEASE:
        validate_integration_profile(enrolled)
    elif release in LOCALIZATION_PATHS:
        validate_localization_profile(enrolled)
    elif release in BROWSER_PUSH_PATHS:
        validate_browser_push_profile(enrolled)
    elif release == BRAIN_AUDIT_RELEASE:
        validate_brain_audit_profile(enrolled)
    elif release == SEO_DISCOVERY_RELEASE:
        validate_seo_discovery_profile(enrolled)
    elif release == GPU_PUBLIC_PRICES_RELEASE:
        validate_gpu_public_prices_profile(enrolled)
    elif release == GPU_STORAGE_FAQ_RELEASE:
        validate_gpu_storage_faq_profile(enrolled)
    elif release == CRYPTO_HOSTING_CORE_RELEASE:
        validate_crypto_hosting_core_profile(enrolled)
    elif release in GPU_FOLLOWUP_RELEASES:
        validate_gpu_followup_profile(enrolled)
    elif release == GPU_PREVIEW_FOLLOWUP_RELEASE:
        validate_gpu_preview_followup_profile(enrolled)
    elif release == GPU_COMPACT_RELEASE:
        validate_gpu_compact_profile(enrolled)
    elif release == JALALI_CONVERTER_RELEASE:
        validate_jalali_converter_profile(enrolled)
    if release == ARAZ_ADMIN_RELEASE:
        validate_araz_admin_profile(enrolled)
    read_blob = integration_blob if release in REGULAR_SOURCE_RELEASES else blob
    for key in ('manifest_commit', 'git_source_commit'):
        git(repo, 'merge-base', '--is-ancestor', enrolled[key], 'refs/remotes/origin/develop')
    commit = enrolled['manifest_commit']
    manifest = read_blob(repo, commit, f'scripts/releases/{release}/manifest.json', MAX_JSON)
    if release == RELAY_RELEASE:
        overlays = canonical({})
    else:
        folder = f'scripts/releases/{release}' if release in REGULAR_SOURCE_RELEASES else f'scripts/{release}'
        overlays = read_blob(repo, commit, f'{folder}/reconciliation-overlays.json', MAX_JSON)
    validate_metadata(manifest, overlays, enrolled)
    blobs = []
    for pinned in enrolled['git_blobs']:
        data = read_blob(repo, enrolled['git_source_commit'], pinned['source'], MAX_BLOB)
        require(sha(data) == pinned['sha256'], 'git_blob_digest_mismatch')
        blobs.append(data)
    return stage(output, manifest, overlays, blobs)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('output', type=Path, help='New absolute destination in a private development workspace')
    parser.add_argument('--release', choices=PROFILE_NAMES, default=RELEASE)
    parser.add_argument('--studio-tree', type=Path, help='Exact Studio checkout with reviewed built assets; only for the Studio Ads capsule')
    args = parser.parse_args()
    require(args.output.is_absolute() and '..' not in args.output.parts, 'invalid_output_path')
    require((args.studio_tree is not None) == (args.release == STUDIO_ADS_RELEASE), 'unexpected_studio_tree_argument')
    count = assemble(args.studio_tree or HERE.parents[1], args.output, profile(args.release))
    label = 'verified pinned inputs' if args.release == STUDIO_ADS_RELEASE else 'verified Git blobs'
    print(f'capsule_complete: {count} {label}; no runtime deployment')
