#!/usr/bin/env python3
"""Trusted local web release with signed or standing owner authorization."""

from __future__ import annotations

import argparse
import json
import os
import pwd
import re
import secrets
import stat
import subprocess
import tempfile
import time
from pathlib import Path

from araz_admin_scope import ARAZ_ADMIN_RELEASE, ARAZ_ADMIN_ROLLOUT

import reception_desk_scope as reception
import reception_runtime_scope as reception_web
import reception_guide_scope as reception_guide
import reception_sales_scope as reception_sales
import reception_ticket_scope as reception_ticket
import contact_menu_scope as contact_menu
import contact_menu_fixed_scope as contact_menu_fixed
import python_hosting_menu_scope as python_hosting_menu
import python_hosting_catalog_scope as python_hosting_catalog
import python_fit_localization_scope as python_fit_localization
import python_domain_links_scope as python_domain_links
import careers_menu_languages_scope as careers_menu_languages
import careers_role_sync_scope as careers_role_sync
import web_design_menu_languages_scope as web_design_menu_languages
import seo_services_menu_languages_scope as seo_services_menu_languages
import header_drawer_parity_scope as header_drawer_parity
import community_intro_languages_scope as community_intro_languages
import community_download_languages_scope as community_download_languages
import community_page_languages_scope as community_page_languages
import blog_seven_languages_scope as blog_seven_languages
import community_specs_languages_scope as community_specs_languages
import compute_discovery_stock_scope as compute_discovery_stock
import hourly_fonts_locale_scope as hourly_fonts_locale
import retired_download_links_scope as retired_download_links
import menu_terms_scope as menu_terms
import hosting_cards_scope as hosting_cards
import platform_docs_scope as platform_docs
import compute_discovery_scope as compute_discovery
import search_cta_scope as search_cta
import search_cta_links_scope as search_cta_links
import growth_consent_scope as growth_consent
import editorial_seven_scope as editorial_seven
import blog_covers_scope as blog_covers
import blog_mobile_scope as blog_mobile
import blog_hero_scope as blog_hero
import network_order_scope as network_order
import network_horizon_scope as network_horizon
import network_world_scope as network_world
import ping_brand_scope as ping_brand
import global_ping_scope as global_ping
import about_menu_languages_scope as about_menu_languages
import python_domain_mobile_scope as python_domain_mobile
import menu_cpu_labels_scope as menu_cpu_labels
import menu_server_catalog_scope as menu_server_catalog
import localized_details_scope as localized_details
import incident_reliability_scope as incident_reliability
import cloud_prevention_scope as cloud_prevention
import fleet_editorial_scope as fleet_editorial
import vpstc_live_rate_scope as vpstc_live_rate
import supplier_watch_scope as supplier_watch
import vpstc_reconcile_scope as vpstc_reconcile
import cloud_cost_watch_scope as cloud_cost_watch
import aeza_paid_renewal_scope as aeza_paid_renewal
import account_languages_scope as account_languages
import account_dictionaries_scope as account_dictionaries
import panel_menu_scope as panel_menu
import auth_language_scope as auth_language
import checkout_language_scope as checkout_language
import store_language_scope as store_language
import iran_catalog_switch_scope as iran_catalog_switch
import arvan_guest_telemetry_scope as arvan_guest_telemetry
import aeza_renewal_watch_scope as aeza_renewal_watch
import translated_reading_index_scope as translated_reading_index
import editorial_localization_scope as editorial_localization
import menu_hardware_transfer_scope as menu_hardware_transfer
import menu_tools_solutions_scope as menu_tools_solutions
import menu_products_scope as menu_products
import menu_country_storage_scope as menu_country_storage
import reception_araz_scope as reception_araz
import reception_fullscreen_scope as reception_fullscreen
import reception_recordings_scope as reception_recordings
import reception_greeting_scope as reception_greeting
import reception_playback_scope as reception_playback
import reception_cdr_scope as reception_cdr
import reception_summary_report_scope as reception_summary_report
import reception_ring_fallback_scope as reception_ring_fallback
import reception_ring_preference_scope as reception_ring_preference
import finance_center_scope as finance_center
import workspace_motion_scope as workspace_motion
import service_workspaces_scope as service_workspaces
import domain_console_scope as domain_console
import domain_premium_scope as domain_premium
import finance_tax_review_scope as finance_tax_review
import finance_sidebar_scope as finance_sidebar
import otp_bale_scope as otp_bale
import flow_route_scope as flow_route
import tool_labels_scope as tool_labels
import tool_suite_scope as tool_suite
import speedtest_transfer_scope as speedtest_transfer
import remote_pagespeed_scope as remote_pagespeed
import tool_accuracy_scope as tool_accuracy
import tool_insights_scope as tool_insights
import trading_vps_scope as trading_vps
import gpu_access_scope as gpu_access
import language_parity_scope as language_parity
import robot_auction_scope as robot_auction
import checkout_direct_scope as checkout_direct
import region_direct_scope as region_direct
import gex_direct_scope as gex_direct
import gex_lifecycle_scope as gex_lifecycle
import gex_store_scope as gex_store
import robot_login_scope as robot_login
import sales_guide_scope as sales_guide
import parts_rental_scope as parts_rental
import storage_login_scope as storage_login
import vps_pair_scope as vps_pair
import hourly_cards_scope as hourly_cards
import vps_picker_scope as vps_picker
import hosting_login_scope as hosting_login
import flow_health_scope as flow_health
import birthday_live_scope as birthday_live
import urmia_otp_scope as urmia_otp
import iran_storage_scope as iran_storage
import iran_edge_scope as iran_edge
import iran_hub_scope as iran_hub
import iran_offers_scope as iran_offers
import araz_triage_scope as araz_triage
import araz_cases_scope as araz_cases
import araz_queuebrief_scope as araz_queuebrief
import araz_supervision_scope as araz_supervision
import araz_gateway_scope as araz_gateway
import araz_studio_scope as araz_studio
import araz_route_scope as araz_route
import araz_flow_scope as araz_flow
import araz_chat_scope as araz_chat
import araz_marketing_scope as araz_marketing
import araz_insight_scope as araz_insight
import araz_quality_scope as araz_quality
import araz_metrics_scope as araz_metrics
import araz_coach_scope as araz_coach
import araz_org_scope as araz_org
import araz_infra_scope as araz_infra
import aeza_sales_scope as aeza_sales
import customer_crm_scope as customer_crm
import managed_cloud_ledger_scope as managed_cloud_ledger
import visitor_language_scope as visitor_language
import growth_history_scope as growth_history
import admin_email_mobile_scope as admin_email_mobile
import purchase_review_scope as purchase_review
import admin_desk_polish_scope as admin_desk_polish
import admin_desk_scope as admin_desk
import market_desk_scope as market_desk
import hosting_renewal_scope as hosting_renewal
import renewal_cost_scope as renewal_cost
import renewal_card_scope as renewal_card
import domain_lookup_exact_scope as domain_lookup_exact
import finance_mobile_scope as finance_mobile
import domain_lookup_scope as domain_lookup
import aeza_suspension_scope as aeza_suspension
import reception_caller_name_scope as reception_caller_name
import reception_corporate_scope as reception_corporate
import reception_gpu_capacity_scope as reception_gpu_capacity
import reception_active_calls_scope as reception_active_calls
import reception_desk_login_scope as reception_desk_login
import reception_pin_session_scope as reception_pin_session
import mcp_integrations_scope as mcp_integrations
import parts_store_scope as parts_store
import parts_speed_scope as parts_speed
import order_checks_scope as order_checks
import studio_resources_scope as studio_resources
import arvan_resume_scope as arvan_resume
import arvan_continuity_scope as arvan_continuity
import supplier_proof_scope as supplier_proof
import supplier_grace_scope as supplier_grace
import supplier_clock_scope as supplier_clock
import managed_retention_scope as managed_retention
import robot_inventory_scope as robot_inventory
import renewal_coverage_scope as renewal_coverage
import store_cpu_scope as store_cpu
import rc_directory_scope as rc_directory
import license_studio_scope as license_studio
import license_connect_scope as license_connect
import crawl_budget_scope as crawl_budget
import search_growth_scope as search_growth
import license_panel_scope as license_panel
import license_sales_scope as license_sales
import health_recovery_scope as health_recovery
import guide_return_links_scope as guide_return_links
import discord_guide_scope as discord_guide
import ai_showcase_scope as ai_showcase
import ai_locales_scope as ai_locales
import birthday_card_scope as birthday_card
import calendar_fit_scope as calendar_fit
import tool_journeys_scope as tool_journeys
import studio_publication_scope as studio_publication
import studio_work_scope as studio_work
import studio_assistant_scope as studio_assistant
import bale_expense_scope as bale_expense
import bale_resume_scope as bale_resume
import studio_builder_scope as studio_builder
import bale_frame_scope as bale_frame
import bale_origin_scope as bale_origin
import bale_hosts_scope as bale_hosts
import bale_inline_scope as bale_inline
import bale_studio_scope as bale_studio
import studio_budget_scope as studio_budget
import studio_expand_scope as studio_expand
import studio_ops_scope as studio_ops
import studio_laravel_scope as studio_laravel
import hosting_quotes_scope as hosting_quotes
import hosting_store_scope as hosting_store
import compute_guides_scope as compute_guides
import vps_identity_scope as vps_identity
import intl_crypto_vps_scope as intl_crypto_vps
import vps_comparison_scope as vps_comparison
import gpu_comfy_full_scope as gpu_comfy_full
import mcp_consent_scope as mcp_consent
import admin_radar_scope as admin_radar
import storage_box_access_scope as storage_box_access
import storage_box_preview_scope as storage_box_preview
import gpu_workspace_scope as gpu_workspace
import customer_panel_scope as customer_panel
from bundle import (BRAIN_AUDIT_RELEASE, BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B, HERE, INTEGRATION_RELEASE,
                    LOCALIZATION_RU_AZ_RELEASE, LOCALIZATION_FR_AR_RELEASE, MAX_JSON, PROFILE_NAMES, RELEASE,
                    SEO_DISCOVERY_RELEASE, GPU_PUBLIC_PRICES_RELEASE, GPU_STORAGE_FAQ_RELEASE,
                    CRYPTO_HOSTING_CORE_RELEASE, canonical, checked_candidates, load_bundle, parse, profile,
                    require, sha, validate_scope)
from delegated_authorization import (MODE as DELEGATED, authorization as delegated_authorization,
                                     configure as configure_delegation, read_policy, verify as verify_delegation)
from gpu_followup_scope import (GPU_FOLLOWUP_RELEASES, GPU_FAQ_MORE_RELEASE, GPU_IDLE_RETENTION_RELEASE,
                                rollout as gpu_followup_rollout)
from dedicated_gpu_preview_followup_scope import (
    GPU_PREVIEW_FOLLOWUP_RELEASE, GPU_PREVIEW_FOLLOWUP_ROLLOUT,
    DEPENDENCIES as GPU_PREVIEW_DEPENDENCIES,
)
from dedicated_gpu_compact_scope import (
    GPU_COMPACT_RELEASE, GPU_COMPACT_ROLLOUT, DEPENDENCIES as GPU_COMPACT_DEPENDENCIES,
)
from parts_product_page_scope import (
    PARTS_PAGE_RELEASES, PARTS_PAGE_ROLLOUT, DEPENDENCIES as PARTS_PAGE_DEPENDENCIES,
)
from refund_history_scope import REFUND_HISTORY_RELEASE, REFUND_HISTORY_ROLLOUT
from cloud_store_live_scope import (
    CLOUD_STORE_LIVE_RELEASES, CLOUD_STORE_LIVE_ROLLOUT, DEPENDENCIES as CLOUD_STORE_LIVE_DEPENDENCIES,
)
from snapppay_certification_scope import (
    SNAPPPAY_RELEASES, SNAPPPAY_ROLLOUT, dependencies_for as snapppay_dependencies,
)
from hourly_vps_page_scope import (
    HOURLY_VPS_RELEASES, HOURLY_VPS_ROLLOUT, DEPENDENCIES as HOURLY_VPS_DEPENDENCIES,
)
from refund_credit_netting_scope import REFUND_CREDIT_NETTING_RELEASE, REFUND_CREDIT_NETTING_ROLLOUT
from community_backend_scope import RELEASE as COMMUNITY_BACKEND, RELEASES as COMMUNITY_BACKEND_RELEASES, ROLLOUT as COMMUNITY_BACKEND_ROLLOUT, CLOSED_CHECK
from cloud_queue_regional_scope import CLOUD_QUEUE_RELEASE, CLOUD_QUEUE_ROLLOUT
from jalali_converter_scope import JALALI_CONVERTER_RELEASE, JALALI_CONVERTER_ROLLOUT
from seo_discovery_scope import SEO_DISCOVERY_DEPENDENCY
from transaction import (ReleaseError, install, read_relative, rollback, shared_locks,
                         validate_transaction_scope)

from seo_mail_scope import SEO_MAIL_RELEASE, SEO_MAIL_ROLLOUT
from seo_kb_scope import SEO_KB_RELEASE, SEO_KB_ROLLOUT
from seo_commercial_scope import SEO_COMMERCIAL_RELEASES, SEO_COMMERCIAL_ROLLOUT
from iran_catalog_compat_scope import IRAN_CATALOG_RELEASE, IRAN_CATALOG_ROLLOUT, DEPENDENCIES as IRAN_CATALOG_DEPENDENCIES
from localization_dictionary_completion_scope import RELEASES as DICTIONARY_RELEASES, ROLLOUT as DICTIONARY_ROLLOUT
from localization_public_followup_scope import PUBLIC_FOLLOWUP_RELEASE, PUBLIC_FOLLOWUP_ROLLOUT
from localization_shared_home_scope import (
    ENROLLED_RELEASES as SHARED_HOME_RELEASES, DEPENDENCIES as SHARED_HOME_DEPENDENCIES,
    COPY_QA as SHARED_HOME_COPY_QA, HOME_ONLY as SHARED_HOME_ONLY,
    rollout as shared_home_rollout,
)

from analytics_wallet_scope import ANALYTICS_WALLET_RELEASE, ANALYTICS_WALLET_ROLLOUT
from closed_gpu_audit_scope import RELEASE as CLOSED_GPU_AUDIT, ROLLOUT as CLOSED_GPU_ROLLOUT

from domain_registrant_scope import RELEASES as DOMAIN_CHECKOUT_RELEASES, DEPENDENCIES as DOMAIN_REGISTRANT_DEPENDENCIES

HOME = Path('/home/servernetcloud')
TMP_BASE = 'deploy-backups/web-release-executor'
KEY = '.config/servernet/release/owner-ed25519.pub.pem'
PHP = '/opt/cpanel/ea-php84/root/usr/bin/php'
OPENSSL = '/usr/bin/openssl'
ENVIRONMENT = 'production:servernet.cloud'
MAX_WINDOW = 3600
BRAIN_AUDIT_INERT_ROLLOUT = 'brain_audit_sources_only_with_credentials_unconfigured/v1'
INTEGRATION_ROLLOUT = 'preserve_live_ru_az_urls_and_sequential_rollout/v1'
FR_AR_STAGING_ROLLOUT = 'stage_unpublished_fr_ar_dictionaries_only/v1'
# Stale v1 attempts were prepared without the final transaction allowlist.
# A corrected operator requires a fresh plan and its matching owner signature.
BROWSER_PUSH_INERT_ROLLOUT = 'stage_inert_browser_push_additions_with_both_flags_off/v2'
BROWSER_PUSH_WIRING_ROLLOUT = 'bind_browser_push_after_source_a_locked_vendor_and_schema_with_both_flags_off/v2'
SEO_DISCOVERY_ROLLOUT = 'preserve_live_sitemap_and_language_gates_defer_mail_middleware/v1'
GPU_PUBLIC_PRICES_ROLLOUT = 'dedicated_gpu_public_prices_paid_contract_closed/v1'
CRYPTO_HOSTING_CORE_ROLLOUT = 'exclusive_maintenance_and_web_activation_before_reopen/v1'
GPU_STORAGE_FAQ_ROLLOUT = 'gpu_storage_disclosure_dictionary_only_no_activation/v1'
TRANSACTION_SCOPE_PRECHECK_RELEASES = (*search_growth.ROUNDS, mcp_integrations.RELEASE, parts_store.RELEASE, parts_speed.RELEASE, order_checks.RELEASE, hosting_quotes.RELEASE, hosting_store.RELEASE, compute_guides.RELEASE, arvan_resume.RELEASE, arvan_continuity.RELEASE, supplier_proof.RELEASE, supplier_grace.RELEASE, supplier_clock.RELEASE, managed_retention.RELEASE, robot_inventory.RELEASE, renewal_coverage.RELEASE, store_cpu.RELEASE, health_recovery.RELEASE, crawl_budget.RELEASE, license_panel.RELEASE, license_sales.RELEASE, license_connect.RELEASE, license_studio.RELEASE, rc_directory.RELEASE, studio_laravel.RELEASE, guide_return_links.RELEASE, discord_guide.RELEASE, ai_showcase.RELEASE, ai_locales.RELEASE, birthday_card.RELEASE, calendar_fit.RELEASE, tool_journeys.RELEASE, studio_publication.RELEASE, studio_work.RELEASE, studio_assistant.RELEASE, bale_expense.RELEASE, bale_resume.RELEASE, studio_builder.RELEASE, bale_frame.RELEASE, bale_origin.RELEASE, bale_hosts.RELEASE, bale_inline.RELEASE, bale_studio.RELEASE, studio_budget.RELEASE, studio_expand.RELEASE, studio_ops.RELEASE, studio_resources.RELEASE, vps_identity.RELEASE, intl_crypto_vps.RELEASE, vps_comparison.RELEASE, gpu_comfy_full.RELEASE, mcp_consent.RELEASE, admin_radar.RELEASE, storage_box_access.RELEASE, storage_box_preview.RELEASE, gpu_workspace.RELEASE, customer_panel.RELEASE,
                                       reception_cdr.RELEASE,
                                       reception_summary_report.RELEASE,
                                       reception_ring_fallback.RELEASE,
                                       reception_ring_preference.RELEASE,
                                       finance_center.RELEASE,
                                       workspace_motion.RELEASE,
                                       service_workspaces.RELEASE,
                                       domain_console.RELEASE,
                                       domain_premium.RELEASE,
                                       finance_tax_review.RELEASE,
                                       finance_sidebar.RELEASE,
                                       otp_bale.RELEASE,
                                       flow_route.RELEASE,
                                       tool_labels.RELEASE,
                                       tool_suite.RELEASE,
                                       speedtest_transfer.RELEASE,
                                       remote_pagespeed.RELEASE,
                                       tool_accuracy.RELEASE,
                                       tool_insights.RELEASE,
                                       trading_vps.RELEASE,
                                       gpu_access.RELEASE,
                                       language_parity.RELEASE,
                                       robot_auction.RELEASE,
                                       checkout_direct.RELEASE,
                                       region_direct.RELEASE,
                                       gex_direct.RELEASE,
                                       gex_lifecycle.RELEASE,
                                       gex_store.RELEASE,
                                       robot_login.RELEASE,
                                       sales_guide.RELEASE,
                                       parts_rental.RELEASE,
                                       storage_login.RELEASE,
                                       vps_pair.RELEASE,
                                       hourly_cards.RELEASE,
                                       vps_picker.RELEASE,
                                       hosting_login.RELEASE,
                                       flow_health.RELEASE,
                                       birthday_live.RELEASE,
                                       urmia_otp.RELEASE,
                                       iran_storage.RELEASE,
                                       iran_edge.RELEASE,
                                       iran_hub.RELEASE,
                                       iran_offers.RELEASE,
                                       araz_triage.RELEASE,
                                       araz_cases.RELEASE,
                                       araz_queuebrief.RELEASE,
                                       araz_supervision.RELEASE,
                                       araz_gateway.RELEASE,
                                       araz_studio.RELEASE,
                                       araz_route.RELEASE,
                                       araz_flow.RELEASE,
                                       araz_chat.RELEASE,
                                       araz_marketing.RELEASE,
                                       araz_insight.RELEASE,
                                       araz_quality.RELEASE,
                                       araz_metrics.RELEASE,
                                       araz_coach.RELEASE,
                                       araz_org.RELEASE,
                                       araz_infra.RELEASE,
                                       aeza_sales.RELEASE,
                                       customer_crm.RELEASE,
                                       managed_cloud_ledger.RELEASE,
                                       visitor_language.RELEASE,
                                       growth_history.RELEASE,
                                       admin_email_mobile.RELEASE,
                                       purchase_review.RELEASE,
                                       admin_desk_polish.RELEASE,
                                       admin_desk.RELEASE,
                                       market_desk.RELEASE,
                                       hosting_renewal.RELEASE,
                                       renewal_cost.RELEASE,
                                       renewal_card.RELEASE,
                                       domain_lookup_exact.RELEASE,
                                       finance_mobile.RELEASE,
                                       domain_lookup.RELEASE,
                                       aeza_suspension.RELEASE,
                                       reception_caller_name.RELEASE,
                                       *DOMAIN_CHECKOUT_RELEASES, reception_pin_session.RELEASE, reception_desk_login.RELEASE, reception_active_calls.RELEASE, reception_corporate.RELEASE, reception_gpu_capacity.RELEASE, reception_playback.RELEASE, reception_greeting.RELEASE, reception_recordings.RELEASE, reception_fullscreen.RELEASE, reception_araz.RELEASE, reception_ticket.RELEASE, contact_menu.RELEASE, contact_menu_fixed.RELEASE, python_hosting_menu.RELEASE, python_hosting_catalog.RELEASE, python_fit_localization.RELEASE, python_domain_links.RELEASE, careers_menu_languages.RELEASE, careers_role_sync.RELEASE, web_design_menu_languages.RELEASE, seo_services_menu_languages.RELEASE, header_drawer_parity.RELEASE, community_intro_languages.RELEASE, community_download_languages.RELEASE, community_page_languages.RELEASE, blog_seven_languages.RELEASE, community_specs_languages.RELEASE, compute_discovery_stock.RELEASE, hourly_fonts_locale.RELEASE, retired_download_links.RELEASE, menu_terms.RELEASE, hosting_cards.RELEASE, platform_docs.RELEASE, compute_discovery.RELEASE, search_cta.RELEASE, search_cta_links.RELEASE, growth_consent.RELEASE, editorial_seven.RELEASE, blog_covers.RELEASE, blog_mobile.RELEASE, blog_hero.RELEASE, network_order.RELEASE, network_horizon.RELEASE, network_world.RELEASE, ping_brand.RELEASE, global_ping.RELEASE, about_menu_languages.RELEASE, python_domain_mobile.RELEASE, menu_cpu_labels.RELEASE, menu_server_catalog.RELEASE, localized_details.RELEASE, incident_reliability.RELEASE, cloud_prevention.RELEASE, fleet_editorial.RELEASE, vpstc_live_rate.RELEASE, supplier_watch.RELEASE, vpstc_reconcile.RELEASE, cloud_cost_watch.RELEASE, aeza_paid_renewal.RELEASE, iran_catalog_switch.RELEASE, store_language.RELEASE, checkout_language.RELEASE, auth_language.RELEASE, panel_menu.RELEASE, account_dictionaries.RELEASE, account_languages.RELEASE, arvan_guest_telemetry.RELEASE, aeza_renewal_watch.RELEASE, translated_reading_index.RELEASE, editorial_localization.RELEASE, menu_hardware_transfer.RELEASE, menu_tools_solutions.RELEASE, menu_products.RELEASE, menu_country_storage.RELEASE, reception_sales.RELEASE, reception_guide.RELEASE, reception_web.RELEASE, reception.RELEASE, CLOSED_GPU_AUDIT, ANALYTICS_WALLET_RELEASE, ARAZ_ADMIN_RELEASE, SEO_DISCOVERY_RELEASE, BROWSER_PUSH_SOURCE_A, BROWSER_PUSH_SOURCE_B,
                                       GPU_PUBLIC_PRICES_RELEASE, GPU_STORAGE_FAQ_RELEASE, CRYPTO_HOSTING_CORE_RELEASE,
                                       *GPU_FOLLOWUP_RELEASES, GPU_PREVIEW_FOLLOWUP_RELEASE, GPU_COMPACT_RELEASE, *PARTS_PAGE_RELEASES,
                                       REFUND_CREDIT_NETTING_RELEASE, REFUND_HISTORY_RELEASE, *COMMUNITY_BACKEND_RELEASES, CLOUD_QUEUE_RELEASE, *CLOUD_STORE_LIVE_RELEASES, *SNAPPPAY_RELEASES, *HOURLY_VPS_RELEASES,
                                       JALALI_CONVERTER_RELEASE, SEO_MAIL_RELEASE, SEO_KB_RELEASE, *SEO_COMMERCIAL_RELEASES, IRAN_CATALOG_RELEASE, *DICTIONARY_RELEASES,
                                       PUBLIC_FOLLOWUP_RELEASE, *SHARED_HOME_RELEASES)


def run_tool(argv, reason):
    try:
        outcome = subprocess.run(argv, stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                                 stderr=subprocess.DEVNULL, timeout=15, check=False)
    except (OSError, subprocess.TimeoutExpired) as error:
        raise ReleaseError(reason) from error
    require(outcome.returncode == 0, reason)


def private_dir(path):
    info = path.lstat()
    require(path.is_absolute() and path.resolve() == path and stat.S_ISDIR(info.st_mode)
            and info.st_uid == os.geteuid() and stat.S_IMODE(info.st_mode) == 0o700, 'invalid_private_directory')
    return path


def put(path, data):
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    with os.fdopen(fd, 'wb') as handle:
        handle.write(data)
        handle.flush()
        os.fsync(handle.fileno())
    dirfd = os.open(path.parent, os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        os.fsync(dirfd)
    finally:
        os.close(dirfd)


def private_read(root, relative, limit=MAX_JSON):
    data, mode = read_relative(root, relative, limit)
    require(mode == 0o600, 'private_file_mode_invalid')
    return data


def key_bytes(home):
    public, mode = read_relative(home, KEY, 4096)
    require(mode in (0o600, 0o644), 'invalid_signer_key_mode')
    # The trusted PEM must contain exactly one Ed25519 public SubjectPublicKeyInfo.
    require(re.fullmatch(rb'-----BEGIN PUBLIC KEY-----\nMCowBQYDK2VwAyEA[A-Za-z0-9+/]{43}=\n-----END PUBLIC KEY-----\n', public), 'invalid_signer_public_key')
    return public


def check_caches(home):
    cache = home/'servernet_app/bootstrap/cache'
    require(cache.is_dir() and cache.resolve() == cache, 'invalid_cache_directory')
    require(not any(path.name == 'config.php' or re.fullmatch('routes-.*\\.php', path.name)
                    for path in cache.iterdir()), 'release_requires_separate_cached_config_plan')


def check_seo_dependency(home, release):
    if release == SEO_DISCOVERY_RELEASE:
        destination, allowed = SEO_DISCOVERY_DEPENDENCY
        require(sha(read_relative(home, destination)[0]) in allowed, 'seo_market_dependency_drift')
    if release == IRAN_CATALOG_RELEASE:
        # Only known strict purchase-gate and accepted sitemap/eligibility
        # bytes may precede this independent display-only rollout.
        for destination, pin in IRAN_CATALOG_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == pin,
                    'iran_catalog_dependency_drift:'+destination)


def check_domain_registrant_dependencies(home, release):
    if release in DOMAIN_CHECKOUT_RELEASES:
        for destination, digest in DOMAIN_REGISTRANT_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'domain_registrant_dependency_drift:'+destination)


def check_gpu_preview_dependencies(home, release):
    if release == GPU_PREVIEW_FOLLOWUP_RELEASE:
        for destination, digest in GPU_PREVIEW_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'gpu_preview_closed_dependency_drift:'+destination)
    elif release == GPU_COMPACT_RELEASE:
        for destination, digest in GPU_COMPACT_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'gpu_compact_closed_dependency_drift:'+destination)
    elif release in PARTS_PAGE_RELEASES:
        for destination, digest in PARTS_PAGE_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'parts_page_dependency_drift:'+destination)
    elif release in CLOUD_STORE_LIVE_RELEASES:
        for destination, digest in CLOUD_STORE_LIVE_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'cloud_store_live_dependency_drift:'+destination)
    elif release in SNAPPPAY_RELEASES:
        for destination, digest in snapppay_dependencies(release):
            require(sha(read_relative(home, destination)[0]) == digest,
                    'snapppay_dependency_drift:'+destination)
    elif release in HOURLY_VPS_RELEASES:
        for destination, digest in HOURLY_VPS_DEPENDENCIES:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'hourly_vps_dependency_drift:'+destination)


def check_shared_home_dependencies(home, release):
    if release in SHARED_HOME_RELEASES:
        for destination, digest in SHARED_HOME_DEPENDENCIES[release]:
            require(sha(read_relative(home, destination)[0]) == digest,
                    'shared_home_dependency_drift:'+destination)


def target_dir(home):
    parent = private_dir(home/'deploy-backups')
    return private_dir(parent/'web-release-executor')


def state_for(home, attempt, release=RELEASE):
    require(release in PROFILE_NAMES and re.fullmatch(re.escape(release)+r'-[0-9a-f]{24}', attempt), 'invalid_attempt_id')
    return private_dir(target_dir(home)/attempt)


def identity(enrolled, state, manifest, key, rows, authorization=None):
    plan = {'schema': 'servernet-web-operator-plan/v1', 'environment': ENVIRONMENT,
            'attempt': state.name, 'release': enrolled['release'],
            'manifest_commit': enrolled['manifest_commit'], 'git_source_commit': enrolled['git_source_commit'],
            'manifest_sha256': sha(manifest), 'signer_sha256': sha(key) if key is not None else None,
            'files': rows, 'lint': 'php_and_compiled_blade', 'activation_included': False}
    if enrolled['release'] == SEO_MAIL_RELEASE:
        plan['rollout_contract'] = SEO_MAIL_ROLLOUT
    if enrolled['release'] == SEO_KB_RELEASE:
        plan['rollout_contract'] = SEO_KB_ROLLOUT
    if enrolled['release'] in SEO_COMMERCIAL_RELEASES:
        plan['rollout_contract'] = SEO_COMMERCIAL_ROLLOUT
    if enrolled['release'] == IRAN_CATALOG_RELEASE:
        plan['rollout_contract'] = IRAN_CATALOG_ROLLOUT
    if authorization is not None:
        require(key is None and authorization.get('mode') == DELEGATED, 'invalid_plan_authorization')
        plan['authorization'] = authorization
    if enrolled['release'] in (INTEGRATION_RELEASE, LOCALIZATION_RU_AZ_RELEASE):
        plan['rollout_contract'] = INTEGRATION_ROLLOUT
    elif enrolled['release'] == LOCALIZATION_FR_AR_RELEASE:
        plan['rollout_contract'] = FR_AR_STAGING_ROLLOUT
    elif enrolled['release'] == BROWSER_PUSH_SOURCE_A:
        plan['rollout_contract'] = BROWSER_PUSH_INERT_ROLLOUT
    elif enrolled['release'] == BROWSER_PUSH_SOURCE_B:
        plan['rollout_contract'] = BROWSER_PUSH_WIRING_ROLLOUT
    elif enrolled['release'] == BRAIN_AUDIT_RELEASE:
        plan['rollout_contract'] = BRAIN_AUDIT_INERT_ROLLOUT
    elif enrolled['release'] == SEO_DISCOVERY_RELEASE:
        plan['rollout_contract'] = SEO_DISCOVERY_ROLLOUT
    elif enrolled['release'] == GPU_PUBLIC_PRICES_RELEASE:
        plan['rollout_contract'] = GPU_PUBLIC_PRICES_ROLLOUT
    elif enrolled['release'] == GPU_STORAGE_FAQ_RELEASE:
        plan['rollout_contract'] = GPU_STORAGE_FAQ_ROLLOUT
    elif enrolled['release'] == CRYPTO_HOSTING_CORE_RELEASE:
        plan['rollout_contract'] = CRYPTO_HOSTING_CORE_ROLLOUT
    elif enrolled['release'] in GPU_FOLLOWUP_RELEASES:
        plan['rollout_contract'] = gpu_followup_rollout(enrolled['release'])
    elif enrolled['release'] == GPU_PREVIEW_FOLLOWUP_RELEASE:
        plan['rollout_contract'] = GPU_PREVIEW_FOLLOWUP_ROLLOUT
    elif enrolled['release'] == GPU_COMPACT_RELEASE:
        plan['rollout_contract'] = GPU_COMPACT_ROLLOUT
    elif enrolled['release'] in PARTS_PAGE_RELEASES:
        plan['rollout_contract'] = PARTS_PAGE_ROLLOUT
    elif enrolled['release'] == REFUND_HISTORY_RELEASE:
        plan['rollout_contract'] = REFUND_HISTORY_ROLLOUT
    elif enrolled['release'] in CLOUD_STORE_LIVE_RELEASES:
        plan['rollout_contract'] = CLOUD_STORE_LIVE_ROLLOUT
    elif enrolled['release'] in SNAPPPAY_RELEASES:
        plan['rollout_contract'] = SNAPPPAY_ROLLOUT
    elif enrolled['release'] in HOURLY_VPS_RELEASES:
        plan['rollout_contract'] = HOURLY_VPS_ROLLOUT
    elif enrolled['release'] == REFUND_CREDIT_NETTING_RELEASE:
        plan['rollout_contract'] = REFUND_CREDIT_NETTING_ROLLOUT
    elif enrolled['release'] in COMMUNITY_BACKEND_RELEASES:
        plan['rollout_contract'] = COMMUNITY_BACKEND_ROLLOUT
    elif enrolled['release'] == CLOUD_QUEUE_RELEASE:
        plan['rollout_contract'] = CLOUD_QUEUE_ROLLOUT
    elif enrolled['release'] == ANALYTICS_WALLET_RELEASE:
        plan['rollout_contract'] = ANALYTICS_WALLET_ROLLOUT
    elif enrolled['release'] == CLOSED_GPU_AUDIT:
        plan['rollout_contract'] = CLOSED_GPU_ROLLOUT
    elif enrolled['release'] == JALALI_CONVERTER_RELEASE:
        plan['rollout_contract'] = JALALI_CONVERTER_ROLLOUT
    elif enrolled['release'] == ARAZ_ADMIN_RELEASE:
        plan['rollout_contract'] = ARAZ_ADMIN_ROLLOUT
    elif enrolled['release'] in DICTIONARY_RELEASES:
        plan['rollout_contract'] = DICTIONARY_ROLLOUT
    elif enrolled['release'] == PUBLIC_FOLLOWUP_RELEASE:
        plan['rollout_contract'] = PUBLIC_FOLLOWUP_ROLLOUT
    elif enrolled['release'] in SHARED_HOME_RELEASES:
        plan['rollout_contract'] = shared_home_rollout(enrolled['release'])
    return plan


def approval_for(plan, action, window_seconds, now=None):
    now = int(time.time()) if now is None else now
    require(action in ('apply', 'rollback') and 60 <= window_seconds <= MAX_WINDOW, 'invalid_approval_window')
    window = {'schema': 'servernet-web-owner-approval/v1', 'action': action,
              'environment': plan['environment'], 'attempt': plan['attempt'], 'release': plan['release'],
              'manifest_commit': plan['manifest_commit'], 'git_source_commit': plan['git_source_commit'],
              'manifest_sha256': plan['manifest_sha256'], 'plan_sha256': sha(canonical(plan)),
              'signer_sha256': plan['signer_sha256'], 'not_before': now, 'expires_at': now+window_seconds,
              'exclusive_window_and_runtime_review_confirmed': True, 'activation_included': False}
    if action == 'apply':
        if plan['release'] == SEO_MAIL_RELEASE:
            require(plan.get('rollout_contract') == SEO_MAIL_ROLLOUT, 'invalid_seo_mail_rollout')
            window['public_mail_only_preserve_private_routes_confirmed_by_owner'] = True
        elif plan['release'] == SEO_KB_RELEASE:
            require(plan.get('rollout_contract') == SEO_KB_ROLLOUT, 'invalid_seo_kb_rollout')
            window['kb_real_translations_only_preserve_live_market_sitemap_confirmed_by_owner'] = True
        elif plan['release'] in SEO_COMMERCIAL_RELEASES:
            require(plan.get('rollout_contract') == SEO_COMMERCIAL_ROLLOUT, 'invalid_seo_commercial_rollout')
            window['commercial_public_only_preserve_purchase_and_locale_gates_confirmed_by_owner'] = True
        elif plan['release'] == IRAN_CATALOG_RELEASE:
            require(plan.get('rollout_contract') == IRAN_CATALOG_ROLLOUT, 'invalid_iran_catalog_rollout')
            window['persian_public_catalog_only_strict_purchase_gate_unchanged_confirmed_by_owner'] = True
        elif plan['release'] in (INTEGRATION_RELEASE, LOCALIZATION_RU_AZ_RELEASE):
            require(plan.get('rollout_contract') == INTEGRATION_ROLLOUT, 'invalid_integration_rollout_contract')
            window['live_ru_az_stable_urls_and_sequential_rollout_confirmed_by_owner'] = True
        elif plan['release'] == LOCALIZATION_FR_AR_RELEASE:
            require(plan.get('rollout_contract') == FR_AR_STAGING_ROLLOUT, 'invalid_fr_ar_staging_contract')
            window['fr_ar_stay_unpublished_and_dictionary_only_confirmed_by_owner'] = True
        elif plan['release'] == BROWSER_PUSH_SOURCE_A:
            require(plan.get('rollout_contract') == BROWSER_PUSH_INERT_ROLLOUT, 'invalid_browser_push_rollout')
            window['browser_push_source_a_inert_and_both_flags_off_confirmed_by_owner'] = True
        elif plan['release'] == BROWSER_PUSH_SOURCE_B:
            require(plan.get('rollout_contract') == BROWSER_PUSH_WIRING_ROLLOUT, 'invalid_browser_push_rollout')
            window['browser_push_source_a_vendor_schema_ready_and_both_flags_off_confirmed_by_owner'] = True
        elif plan['release'] == BRAIN_AUDIT_RELEASE:
            require(plan.get('rollout_contract') == BRAIN_AUDIT_INERT_ROLLOUT, 'invalid_brain_audit_rollout')
            window['brain_audit_credentials_unconfigured_and_worker_disabled_confirmed_by_owner'] = True
        elif plan['release'] == SEO_DISCOVERY_RELEASE:
            require(plan.get('rollout_contract') == SEO_DISCOVERY_ROLLOUT, 'invalid_seo_discovery_rollout')
            window['seo_scope_preserves_sitemap_language_gates_and_defers_mail_confirmed_by_owner'] = True
        elif plan['release'] == GPU_PUBLIC_PRICES_RELEASE:
            require(plan.get('rollout_contract') == GPU_PUBLIC_PRICES_ROLLOUT, 'invalid_gpu_public_prices_rollout')
            window['dedicated_gpu_public_prices_only_paid_contract_closed_confirmed_by_owner'] = True
        elif plan['release'] == GPU_STORAGE_FAQ_RELEASE:
            require(plan.get('rollout_contract') == GPU_STORAGE_FAQ_ROLLOUT, 'invalid_gpu_storage_faq_rollout')
            window['gpu_storage_faq_three_dictionaries_only_no_activation_confirmed_by_owner'] = True
        elif plan['release'] == CRYPTO_HOSTING_CORE_RELEASE:
            require(plan.get('rollout_contract') == CRYPTO_HOSTING_CORE_ROLLOUT, 'invalid_crypto_hosting_core_rollout')
            window['exclusive_maintenance_and_web_activation_before_reopen_confirmed_by_owner'] = True
        elif plan['release'] in GPU_FOLLOWUP_RELEASES:
            require(plan.get('rollout_contract') == gpu_followup_rollout(plan['release']),
                    'invalid_gpu_followup_rollout')
            if plan['release'] == GPU_FAQ_MORE_RELEASE:
                window['gpu_storage_four_more_dictionaries_without_locale_activation_confirmed_by_owner'] = True
            elif plan['release'] == GPU_IDLE_RETENTION_RELEASE:
                window['gpu_idle_both_flags_disabled_preview_before_enforcement_confirmed_by_owner'] = True
            else:
                window['gpu_final_wording_and_public_pilot_only_no_flag_changes_confirmed_by_owner'] = True
        elif plan['release'] == GPU_PREVIEW_FOLLOWUP_RELEASE:
            require(plan.get('rollout_contract') == GPU_PREVIEW_FOLLOWUP_ROLLOUT,
                    'invalid_gpu_preview_followup_rollout')
            window['dedicated_gpu_preview_paid_contract_closed_confirmed_by_owner'] = True
        elif plan['release'] == GPU_COMPACT_RELEASE:
            require(plan.get('rollout_contract') == GPU_COMPACT_ROLLOUT,
                    'invalid_gpu_compact_rollout')
            window['dedicated_gpu_compact_presentation_only_paid_contract_closed_confirmed_by_owner'] = True
        elif plan['release'] in PARTS_PAGE_RELEASES:
            require(plan.get('rollout_contract') == PARTS_PAGE_ROLLOUT, 'invalid_parts_page_rollout')
            window['parts_product_page_presentation_only_approved_by_owner'] = True
        elif plan['release'] in CLOUD_STORE_LIVE_RELEASES:
            require(plan.get('rollout_contract') == CLOUD_STORE_LIVE_ROLLOUT, 'invalid_cloud_store_live_rollout')
            window['cloud_store_live_city_presentation_only_requested_by_owner'] = True
        elif plan['release'] in SNAPPPAY_RELEASES:
            require(plan.get('rollout_contract') == SNAPPPAY_ROLLOUT, 'invalid_snapppay_rollout')
            window['snapppay_certification_payload_only_approved_by_owner'] = True
        elif plan['release'] in HOURLY_VPS_RELEASES:
            require(plan.get('rollout_contract') == HOURLY_VPS_ROLLOUT, 'invalid_hourly_vps_rollout')
            window['hourly_vps_store_page_presentation_only_approved_by_owner'] = True
        elif plan['release'] == REFUND_HISTORY_RELEASE:
            require(plan.get('rollout_contract') == REFUND_HISTORY_ROLLOUT, 'invalid_refund_history_rollout')
            window['delivery_history_source_only_no_account_transactions'] = True
        elif plan['release'] == REFUND_CREDIT_NETTING_RELEASE:
            require(plan.get('rollout_contract') == REFUND_CREDIT_NETTING_ROLLOUT, 'invalid_refund_credit_netting_rollout')
            window['delivery_credit_netting_source_only_no_account_transactions'] = True
        elif plan['release'] in COMMUNITY_BACKEND_RELEASES:
            require(plan.get('rollout_contract') == COMMUNITY_BACKEND_ROLLOUT, 'invalid_community_backend_rollout')
            window['website_sources_only_preserving_live_provider_and_billing_state'] = True
        elif plan['release'] == CLOUD_QUEUE_RELEASE:
            require(plan.get('rollout_contract') == CLOUD_QUEUE_ROLLOUT,
                    'invalid_cloud_queue_rollout')
            window['cloud_queue_regional_source_only_no_live_operations_confirmed_by_owner'] = True
        elif plan['release'] == ANALYTICS_WALLET_RELEASE:
            require(plan.get('rollout_contract') == ANALYTICS_WALLET_ROLLOUT, 'invalid_analytics_wallet_rollout')
            window['analytics_event_only_no_financial_operations_confirmed_by_owner'] = True
        elif plan['release'] == CLOSED_GPU_AUDIT:
            require(plan.get('rollout_contract') == CLOSED_GPU_ROLLOUT, 'invalid_closed_gpu_audit_rollout')
            window['closed_resource_audit_supplier_reads_only'] = True
        elif plan['release'] == JALALI_CONVERTER_RELEASE:
            require(plan.get('rollout_contract') == JALALI_CONVERTER_ROLLOUT, 'invalid_jalali_converter_rollout')
            window['jalali_converter_only_preserve_live_locale_gates_confirmed_by_owner'] = True
        elif plan['release'] == ARAZ_ADMIN_RELEASE:
            require(plan.get('rollout_contract') == ARAZ_ADMIN_ROLLOUT, 'invalid_araz_admin_rollout')
            window['owner_only_dashboard_link_preserve_live_layout_confirmed_by_owner'] = True
        elif plan['release'] in DICTIONARY_RELEASES:
            require(plan.get('rollout_contract') == DICTIONARY_ROLLOUT, 'invalid_dictionary_completion_rollout')
            window['dictionary_only_preserve_live_locale_gates_confirmed_by_owner'] = True
        elif plan['release'] == PUBLIC_FOLLOWUP_RELEASE:
            require(plan.get('rollout_contract') == PUBLIC_FOLLOWUP_ROLLOUT, 'invalid_public_followup_rollout')
            window['customer_public_copy_only_preserve_live_locale_gates_confirmed_by_owner'] = True
        elif plan['release'] in SHARED_HOME_RELEASES:
            require(plan.get('rollout_contract') == shared_home_rollout(plan['release']),
                    'invalid_shared_home_rollout')
            if plan['release'] == SHARED_HOME_COPY_QA:
                window['shared_home_copy_only_preserve_live_locale_gates_confirmed_by_owner'] = True
            elif plan['release'] == SHARED_HOME_ONLY:
                window['shared_home_fr_ar_home_only_preserve_service_and_account_locale_gates_confirmed_by_owner'] = True
            else:
                window['shared_home_staged_ru_az_only_preserve_public_and_account_locale_gates_confirmed_by_owner'] = True
        else:
            window['disabled_feature_and_activation_plan_confirmed_by_operator'] = True
    if plan.get('authorization', {}).get('mode') == DELEGATED:
        window['schema'] = 'servernet-web-delegated-approval/v1'
        window['authorization'] = plan['authorization']
        # Delegation changes who reviews runtime prerequisites; never record a
        # new personal attestation or pretend activation was already verified.
        for field in list(window):
            if field.endswith('_confirmed_by_owner') or field.endswith('_confirmed_by_operator'):
                del window[field]
        window.pop('exclusive_window_and_runtime_review_confirmed', None)
        window['runtime_review_responsibility'] = 'authorized_delegated_operator'
        if 'rollout_contract' in plan:
            window['rollout_contract'] = plan['rollout_contract']
    return window


def verify_approval(plan, raw, signature, public, scratch, action, now=None):
    now = int(time.time()) if now is None else now
    window = parse(raw)
    require(isinstance(window, dict), 'invalid_approval')
    begin, end = window.get('not_before'), window.get('expires_at')
    require(type(begin) is int and type(end) is int and 1 <= begin <= now < end
            and 60 <= end-begin <= MAX_WINDOW, 'approval_outside_window')
    expected = approval_for(plan, action, end-begin, begin)
    require(raw == canonical(expected) and window == expected, 'approval_identity_mismatch')
    require(len(signature) == 64 and sha(public) == plan['signer_sha256'], 'approval_signer_mismatch')
    with tempfile.TemporaryDirectory(dir=scratch, prefix='verify-owner-') as temporary:
        root = Path(temporary)
        for name, data in (('signed.json', raw), ('signature', signature), ('signer.pem', public)):
            put(root/name, data)
        run_tool([OPENSSL, 'pkeyutl', '-verify', '-pubin', '-inkey', str(root/'signer.pem'),
                  '-rawin', '-in', str(root/'signed.json'), '-sigfile', str(root/'signature')], 'invalid_owner_signature')


def lint(home, state, rows):
    for index, row in enumerate(rows):
        path = state/'candidate'/f'{index:02d}'
        if row['destination'].endswith('.blade.php'):
            compiled = state/'candidate'/f'{index:02d}.compiled.php'
            run_tool([PHP, str(HERE/'lint-blade.php'), str(home/'servernet_app'), str(path), str(compiled),
                      str(home/row['destination'])], 'blade_compile_failed:'+row['destination'])
            run_tool([PHP, '-l', str(compiled)], 'compiled_blade_lint_failed:'+row['destination'])
        elif row['destination'].endswith('.php'):
            run_tool([PHP, '-l', str(path)], 'php_lint_failed:'+row['destination'])


def prepare(home, capsule, enrolled, duration):
    require(60 <= duration <= MAX_WINDOW, 'invalid_approval_window')
    require(not capsule.is_relative_to(home/'public_html') and not capsule.is_relative_to(home/'servernet_app'),
            'capsule_must_be_outside_runtime')
    manifest, rows, overlays, blobs = load_bundle(private_dir(capsule), enrolled)
    if enrolled['release'] in TRANSACTION_SCOPE_PRECHECK_RELEASES:
        validate_transaction_scope(rows, release=enrolled['release'])
    with shared_locks(home):
        check_caches(home)
        if enrolled['release'] in COMMUNITY_BACKEND_RELEASES:
            run_tool([PHP, '-r', CLOSED_CHECK, '--', str(home / 'servernet_app')], 'community_sales_open_or_existing_service')
        check_seo_dependency(home, enrolled['release'])
        check_domain_registrant_dependencies(home, enrolled['release'])
        check_gpu_preview_dependencies(home, enrolled['release'])
        check_shared_home_dependencies(home, enrolled['release'])
        authorization = delegated_authorization(home, enrolled['release'])
        public = None if authorization is not None else key_bytes(home)
        candidates = checked_candidates(home, rows, overlays, blobs)
        state = target_dir(home)/(enrolled['release']+'-'+secrets.token_hex(12))
        state.mkdir(mode=0o700)
        (state/'candidate').mkdir(mode=0o700)
        for index, data in enumerate(candidates):
            put(state/'candidate'/f'{index:02d}', data)
        # Copy only bounded, enrolled metadata; never a production snapshot.
        put(state/'manifest.json', manifest)
        lint(home, state, rows)
        plan = identity(enrolled, state, manifest, public, rows, authorization)
        put(state/'plan.json', canonical(plan))
        put(state/'approval.apply.json', canonical(approval_for(plan, 'apply', duration)))
    return {'status': 'prepared_automatically_authorized' if authorization is not None else 'prepared_pending_owner_signature',
            'authorization_mode': DELEGATED if authorization is not None else 'owner_signature',
            'requires_owner_signature': authorization is None, 'attempt': state.name,
            'files': len(rows), 'manifest_commit': enrolled['manifest_commit'],
            'plan_sha256': sha(canonical(plan)), 'runtime_source_writes': 0}


def load_prepared(state, enrolled, public, authorization=None):
    raw = private_read(state, 'plan.json')
    plan = parse(raw)
    manifest = private_read(state, 'manifest.json')
    require(sha(manifest) == enrolled['manifest_sha256'], 'manifest_digest_mismatch')
    rows = parse(manifest)['files']
    validate_scope(rows, enrolled)
    if enrolled['release'] in TRANSACTION_SCOPE_PRECHECK_RELEASES:
        validate_transaction_scope(rows, release=enrolled['release'])
    require(state.name.startswith(enrolled['release']+'-'), 'attempt_release_mismatch')
    require(raw == canonical(identity(enrolled, state, manifest, public, rows, authorization)), 'plan_identity_mismatch')
    return plan, rows


def apply_or_restore(home, state, enrolled, action):
    with shared_locks(home):
        check_caches(home)
        if enrolled['release'] in COMMUNITY_BACKEND_RELEASES:
            run_tool([PHP, '-r', CLOSED_CHECK, '--', str(home / 'servernet_app')], 'community_sales_open_or_existing_service')
        plan_hint = parse(private_read(state, 'plan.json'))
        require(isinstance(plan_hint, dict), 'invalid_prepared_plan')
        if 'authorization' in plan_hint:
            # Never silently convert a legacy signed attempt, or downgrade a
            # revoked delegated attempt to another authorization mechanism.
            authorization = verify_delegation(home, plan_hint, action)
            plan, rows = load_prepared(state, enrolled, None, authorization)
            if action == 'apply':
                raw = private_read(state, 'approval.apply.json')
                window = parse(raw)
                require(isinstance(window, dict), 'invalid_delegated_approval')
                now = int(time.time())
                begin, end = window.get('not_before'), window.get('expires_at')
                require(type(begin) is int and type(end) is int and 1 <= begin <= now < end
                        and 60 <= end-begin <= MAX_WINDOW, 'approval_outside_window')
                require(raw == canonical(approval_for(plan, action, end-begin, begin)),
                        'approval_identity_mismatch')
            else:
                raw = canonical(approval_for(plan, action, 1800))
            put(state/f'delegated-{action}-{secrets.token_hex(12)}.json', raw)
        else:
            public = key_bytes(home)
            plan, rows = load_prepared(state, enrolled, public)
            verify_approval(plan, private_read(state, f'approval.{action}.json'),
                            private_read(state, f'approval.{action}.sig', 256), public, state, action)
        if action == 'rollback':
            result = rollback(home, state, rows, release=enrolled['release'])
        else:
            check_seo_dependency(home, enrolled['release'])
            check_domain_registrant_dependencies(home, enrolled['release'])
            check_gpu_preview_dependencies(home, enrolled['release'])
            check_shared_home_dependencies(home, enrolled['release'])
            candidates = [private_read(state, f'candidate/{index:02d}', 2097152) for index in range(len(rows))]
            result = install(home, state, rows, candidates, release=enrolled['release'])
    return result | {'attempt': state.name, 'authorization_mode': DELEGATED if 'authorization' in plan else 'owner_signature',
                     'activation_verified': False, 'production_http_verified': False}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--release', choices=PROFILE_NAMES, default=RELEASE)
    commands = parser.add_subparsers(dest='action', required=True)
    for action in ('automation-enable', 'automation-disable', 'automation-status'):
        commands.add_parser(action)
    stage = commands.add_parser('prepare')
    stage.add_argument('capsule', type=Path)
    stage.add_argument('--window-seconds', type=int, default=1800)
    for action in ('apply', 'rollback', 'draft-rollback-approval'):
        sub = commands.add_parser(action)
        sub.add_argument('attempt')
        if action.startswith('draft'):
            sub.add_argument('--window-seconds', type=int, default=1800)
    args = parser.parse_args()
    require(os.geteuid() != 0 and pwd.getpwuid(os.geteuid()).pw_name == 'servernetcloud'
            and Path.home() == HOME and HOME.resolve() == HOME, 'unexpected_account')
    if args.action.startswith('automation-'):
        with shared_locks(HOME):
            policy = (read_policy(HOME) if args.action == 'automation-status' else
                      configure_delegation(HOME, args.action == 'automation-enable'))
        print(json.dumps({'status': 'automation_policy', 'enabled': policy is not None and policy['enabled'],
                          'policy_id': policy['policy_id'] if policy else None,
                          'authorization_mode': DELEGATED if policy is not None and policy['enabled'] else 'owner_signature',
                          'requires_owner_signature': not (policy is not None and policy['enabled']),
                          'scope': 'trusted_installed_profiles', 'actions': ['apply', 'rollback']}, sort_keys=True))
        return
    enrolled = profile(args.release)
    if args.action == 'prepare':
        result = prepare(HOME, args.capsule, enrolled, args.window_seconds)
    else:
        state = state_for(HOME, args.attempt, args.release)
        if args.action == 'draft-rollback-approval':
            hint = parse(private_read(state, 'plan.json'))
            authorization = verify_delegation(HOME, hint, 'rollback') if 'authorization' in hint else None
            plan, _ = load_prepared(state, enrolled, None if authorization is not None else key_bytes(HOME), authorization)
            print(canonical(approval_for(plan, 'rollback', args.window_seconds)).decode(), end='')
            return
        result = apply_or_restore(HOME, state, enrolled, args.action)
    print(json.dumps(result, ensure_ascii=True, sort_keys=True))


if __name__ == '__main__':
    try:
        main()
    except (ReleaseError, OSError, ValueError, KeyError) as exc:
        reason = str(exc) if isinstance(exc, ReleaseError) else type(exc).__name__
        print(json.dumps({'status': 'stopped', 'reason': reason}))
        raise SystemExit(2)
