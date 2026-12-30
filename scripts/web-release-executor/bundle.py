"""The enrolled release payload is data, never a provider of executables or commands."""

from __future__ import annotations

import hashlib
import json
import re
from pathlib import Path

from araz_admin_scope import (
    ARAZ_ADMIN_RELEASE, expected_profile as araz_admin_profile,
    expected_rows as araz_admin_rows, expected_overlays as araz_admin_overlays,
)

from transaction import ReleaseError, read_relative
from seo_discovery_release_scope import (
    SEO_DISCOVERY_RELEASE, expected_profile as seo_discovery_profile,
    expected_rows as seo_discovery_rows,
)
from seo_discovery_scope import SEO_DISCOVERY_OVERLAY_COUNTS
from crypto_hosting_core_scope import (
    CRYPTO_HOSTING_CORE_RELEASE, CRYPTO_HOSTING_CORE_OVERLAY_COUNTS,
    expected_profile as crypto_hosting_core_profile, expected_rows as crypto_hosting_core_rows,
)
from dedicated_gpu_public_prices_scope import (
    GPU_PUBLIC_PRICES_RELEASE, GPU_PUBLIC_PRICES_OVERLAY_COUNTS,
    expected_profile as gpu_public_prices_profile, expected_rows as gpu_public_prices_rows,
)
from gpu_storage_faq_scope import (
    GPU_STORAGE_FAQ_RELEASE, expected_profile as gpu_storage_faq_profile,
    expected_rows as gpu_storage_faq_rows,
)
from gpu_followup_scope import (
    GPU_FAQ_MORE_RELEASE, GPU_IDLE_RETENTION_RELEASE, GPU_DISCLOSURE_FINAL_RELEASE, GPU_FOLLOWUP_RELEASES,
    OVERLAY_COUNTS as GPU_IDLE_OVERLAY_COUNTS,
    FINAL_OVERLAY_COUNTS as GPU_DISCLOSURE_FINAL_OVERLAY_COUNTS,
    expected_profile as gpu_followup_profile, expected_rows as gpu_followup_rows,
)
from dedicated_gpu_preview_followup_scope import (
    GPU_PREVIEW_FOLLOWUP_RELEASE, OVERLAY_COUNTS as GPU_PREVIEW_OVERLAY_COUNTS,
    expected_profile as gpu_preview_followup_profile, expected_rows as gpu_preview_followup_rows,
)
from dedicated_gpu_compact_scope import (
    GPU_COMPACT_RELEASE, expected_profile as gpu_compact_profile, expected_rows as gpu_compact_rows,
)
from parts_product_page_scope import (
    PARTS_PAGE_RELEASE, PARTS_PAGE_RELEASES, profile_for as parts_page_profile, rows_for as parts_page_rows,
    profile_name as parts_page_profile_name,
)
from cloud_store_live_scope import (
    CLOUD_STORE_LIVE_RELEASES, profile_for as cloud_store_live_profile, rows_for as cloud_store_live_rows,
    overlays_ok as valid_cloud_store_live_overlays, profile_name as cloud_store_live_profile_name,
)
from snapppay_certification_scope import (
    SNAPPPAY_RELEASES, profile_for as snapppay_profile, rows_for as snapppay_rows,
    overlays_ok as valid_snapppay_overlays, profile_name as snapppay_profile_name,
)
from hourly_vps_page_scope import (
    HOURLY_VPS_RELEASES, profile_for as hourly_vps_profile, rows_for as hourly_vps_rows,
    overlays_ok as valid_hourly_vps_overlays, profile_name as hourly_vps_profile_name,
)
from refund_history_scope import (
    REFUND_HISTORY_RELEASE, expected_profile as refund_history_profile, expected_rows as refund_history_rows,
    valid_overlays as valid_refund_history_overlays,
)
from refund_credit_netting_scope import (
    REFUND_CREDIT_NETTING_RELEASE, expected_profile as refund_credit_netting_profile, expected_rows as refund_credit_netting_rows,
    valid_overlays as valid_refund_credit_netting_overlays,
)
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
from community_backend_scope import (RELEASE as COMMUNITY_BACKEND, RELEASES as COMMUNITY_BACKEND_RELEASES, expected_profile as community_backend_profile,
                                     expected_rows as community_backend_rows)
from cloud_queue_regional_scope import (
    CLOUD_QUEUE_RELEASE, expected_profile as cloud_queue_profile, expected_rows as cloud_queue_rows,
)
from jalali_converter_scope import (
    JALALI_CONVERTER_RELEASE, OVERLAY_COUNTS as JALALI_CONVERTER_OVERLAY_COUNTS,
    expected_profile as jalali_converter_profile, expected_rows as jalali_converter_rows,
)

from seo_mail_scope import (SEO_MAIL_RELEASE, expected_profile as seo_mail_profile,
                            expected_rows as seo_mail_rows)
from seo_commercial_scope import (
    SEO_COMMERCIAL_RELEASE, SEO_COMMERCIAL_RELEASES, COMMUNITY_PUBLIC_RELEASE, COMMUNITY_SEO_RELEASE, COMMUNITY_UX_RELEASE, COMMUNITY_PLAN_LINK_RELEASE, SEARCH_DISCOVERY_RELEASE, GPU_QUERIES_RELEASE, HOURLY_GROWTH_RELEASE, GROWTH_CYCLE_RELEASE,
    overlay_counts as commercial_overlay_counts,
    expected_profile as seo_commercial_profile, expected_rows as seo_commercial_rows,
)
from iran_catalog_compat_scope import (
    IRAN_CATALOG_RELEASE, expected_profile as iran_catalog_profile,
    expected_rows as iran_catalog_rows,
)
from seo_kb_scope import (SEO_KB_RELEASE, SITE_SOURCE as SEO_KB_SITE_SOURCE,
                          expected_profile as seo_kb_profile, expected_rows as seo_kb_rows)
from localization_dictionary_completion_scope import (
    RELEASES as DICTIONARY_RELEASES, PROFILE_NAMES as DICTIONARY_PROFILE_NAMES,
    OVERLAY_COUNTS as DICTIONARY_OVERLAY_COUNTS,
    expected_profile as dictionary_profile, expected_rows as dictionary_rows,
)
from localization_public_followup_scope import (
    PUBLIC_FOLLOWUP_RELEASE, OVERLAY_COUNTS as PUBLIC_FOLLOWUP_OVERLAY_COUNTS,
    expected_profile as public_followup_profile, expected_rows as public_followup_rows,
)
from localization_shared_home_scope import (
    ENROLLED_RELEASES as SHARED_HOME_RELEASES, PROFILE_NAMES as SHARED_HOME_PROFILE_NAMES,
    OVERLAY_COUNTS as SHARED_HOME_OVERLAY_COUNTS,
    expected_profile as shared_home_profile, expected_rows as shared_home_rows,
)

from analytics_wallet_scope import (
    ANALYTICS_WALLET_RELEASE, expected_profile as analytics_wallet_profile,
    expected_rows as analytics_wallet_rows,
)
from closed_gpu_audit_scope import (
    RELEASE as CLOSED_GPU_AUDIT, expected_profile as closed_gpu_profile, expected_rows as closed_gpu_rows,
)

from domain_registrant_scope import (
    RELEASE as DOMAIN_REGISTRANT_RELEASE, RELEASES as DOMAIN_CHECKOUT_RELEASES, WALLET_FLOOR_RELEASE,
    expected_profile as domain_registrant_profile,
    expected_rows as domain_registrant_rows,
)

HERE = Path(__file__).resolve().parent
RELEASE = 'international-market-pilot-20261128'
RELAY_RELEASE = 'relay-checkpoint-20261128'
INTEGRATION_RELEASE = 'international-market-shared-site-20261128'
LOCALIZATION_RU_AZ_RELEASE = 'localization-ru-az-stage-20261129'
LOCALIZATION_FR_AR_RELEASE = 'localization-fr-ar-stage-20261129'
BROWSER_PUSH_SOURCE_A = 'browser-push-source-a-20261129'
BROWSER_PUSH_SOURCE_B = 'browser-push-source-b-20261129'
BRAIN_AUDIT_RELEASE = 'brain-audit-source-20261129'
PROFILE_NAMES = {
    mcp_integrations.RELEASE: mcp_integrations.RELEASE + '-profile.json',
    parts_store.RELEASE: parts_store.RELEASE + '-profile.json',
    parts_speed.RELEASE: parts_speed.RELEASE + '-profile.json',
    order_checks.RELEASE: order_checks.RELEASE + '-profile.json',
    studio_resources.RELEASE: studio_resources.RELEASE + '-profile.json',
    arvan_resume.RELEASE: arvan_resume.RELEASE + '-profile.json',
    arvan_continuity.RELEASE: arvan_continuity.RELEASE + '-profile.json',
    supplier_proof.RELEASE: supplier_proof.RELEASE + '-profile.json',
    supplier_grace.RELEASE: supplier_grace.RELEASE + '-profile.json',
    supplier_clock.RELEASE: supplier_clock.RELEASE + '-profile.json',
    managed_retention.RELEASE: managed_retention.RELEASE + '-profile.json',
    robot_inventory.RELEASE: robot_inventory.RELEASE + '-profile.json',
    renewal_coverage.RELEASE: renewal_coverage.RELEASE + '-profile.json',
    store_cpu.RELEASE: store_cpu.RELEASE + '-profile.json',
    rc_directory.RELEASE: rc_directory.RELEASE + '-profile.json',
    license_studio.RELEASE: license_studio.RELEASE + '-profile.json',
    license_connect.RELEASE: license_connect.RELEASE + '-profile.json',
    crawl_budget.RELEASE: crawl_budget.RELEASE + '-profile.json',
    **dict.fromkeys(search_growth.ROUNDS, search_growth.PROFILES),
    license_panel.RELEASE: license_panel.RELEASE + '-profile.json',
    license_sales.RELEASE: license_sales.RELEASE + '-profile.json',
    health_recovery.RELEASE: health_recovery.RELEASE + '-profile.json',
    guide_return_links.RELEASE: guide_return_links.RELEASE + '-profile.json',
    discord_guide.RELEASE: discord_guide.RELEASE + '-profile.json',
    ai_showcase.RELEASE: ai_showcase.RELEASE + '-profile.json',
    ai_locales.RELEASE: ai_locales.RELEASE + '-profile.json',
    birthday_card.RELEASE: birthday_card.RELEASE + '-profile.json',
    calendar_fit.RELEASE: calendar_fit.RELEASE + '-profile.json',
    tool_journeys.RELEASE: tool_journeys.RELEASE + '-profile.json',
    studio_publication.RELEASE: studio_publication.RELEASE + '-profile.json',
    studio_work.RELEASE: studio_work.RELEASE + '-profile.json',
    studio_assistant.RELEASE: studio_assistant.RELEASE + '-profile.json',
    bale_expense.RELEASE: bale_expense.RELEASE + '-profile.json',
    bale_resume.RELEASE: bale_resume.RELEASE + '-profile.json',
    studio_builder.RELEASE: studio_builder.RELEASE + '-profile.json',
    bale_frame.RELEASE: bale_frame.RELEASE + '-profile.json',
    bale_origin.RELEASE: bale_origin.RELEASE + '-profile.json',
    bale_hosts.RELEASE: bale_hosts.RELEASE + '-profile.json',
    bale_inline.RELEASE: bale_inline.RELEASE + '-profile.json',
    bale_studio.RELEASE: bale_studio.RELEASE + '-profile.json',
    studio_budget.RELEASE: studio_budget.RELEASE + '-profile.json',
    studio_expand.RELEASE: studio_expand.RELEASE + '-profile.json',
    studio_ops.RELEASE: studio_ops.RELEASE + '-profile.json',
    studio_laravel.RELEASE: studio_laravel.RELEASE + '-profile.json',
    hosting_quotes.RELEASE: hosting_quotes.RELEASE + '-profile.json',
    hosting_store.RELEASE: hosting_store.RELEASE + '-profile.json',
    compute_guides.RELEASE: compute_guides.RELEASE + '-profile.json',
    vps_identity.RELEASE: vps_identity.RELEASE + '-profile.json',
    intl_crypto_vps.RELEASE: intl_crypto_vps.RELEASE + '-profile.json',
    vps_comparison.RELEASE: vps_comparison.RELEASE + '-profile.json',
    gpu_comfy_full.RELEASE: gpu_comfy_full.RELEASE + '-profile.json',
    mcp_consent.RELEASE: mcp_consent.RELEASE + '-profile.json',
    admin_radar.RELEASE: admin_radar.RELEASE + '-profile.json',
    storage_box_access.RELEASE: storage_box_access.RELEASE + '-profile.json',
    storage_box_preview.RELEASE: storage_box_preview.RELEASE + '-profile.json',
    gpu_workspace.RELEASE: gpu_workspace.RELEASE + '-profile.json',
    customer_panel.RELEASE: customer_panel.RELEASE + '-profile.json',
    DOMAIN_REGISTRANT_RELEASE: 'domain-registrant-20261211-profile.json',
    WALLET_FLOOR_RELEASE: 'domain-wallet-floor-20261211-profile.json',
    reception.RELEASE: reception.RELEASE + '-profile.json',
    reception_web.RELEASE: reception_web.RELEASE + '-profile.json',
    reception_guide.RELEASE: reception_guide.RELEASE + '-profile.json',
    reception_sales.RELEASE: reception_sales.RELEASE + '-profile.json',
    reception_ticket.RELEASE: reception_ticket.RELEASE + '-profile.json',
    contact_menu.RELEASE: contact_menu.RELEASE + '-profile.json',
    contact_menu_fixed.RELEASE: contact_menu_fixed.RELEASE + '-profile.json',
    python_hosting_menu.RELEASE: python_hosting_menu.RELEASE + '-profile.json',
    python_hosting_catalog.RELEASE: python_hosting_catalog.RELEASE + '-profile.json',
    python_fit_localization.RELEASE: python_fit_localization.RELEASE + '-profile.json',
    python_domain_links.RELEASE: python_domain_links.RELEASE + '-profile.json',
    careers_menu_languages.RELEASE: careers_menu_languages.RELEASE + '-profile.json',
    careers_role_sync.RELEASE: careers_role_sync.RELEASE + '-profile.json',
    web_design_menu_languages.RELEASE: web_design_menu_languages.RELEASE + '-profile.json',
    seo_services_menu_languages.RELEASE: seo_services_menu_languages.RELEASE + '-profile.json',
    header_drawer_parity.RELEASE: header_drawer_parity.RELEASE + '-profile.json',
    community_intro_languages.RELEASE: community_intro_languages.RELEASE + '-profile.json',
    community_download_languages.RELEASE: community_download_languages.RELEASE + '-profile.json',
    community_page_languages.RELEASE: community_page_languages.RELEASE + '-profile.json',
    blog_seven_languages.RELEASE: blog_seven_languages.RELEASE + '-profile.json',
    community_specs_languages.RELEASE: community_specs_languages.RELEASE + '-profile.json',
    compute_discovery_stock.RELEASE: compute_discovery_stock.RELEASE + '-profile.json',
    hourly_fonts_locale.RELEASE: hourly_fonts_locale.RELEASE + '-profile.json',
    retired_download_links.RELEASE: retired_download_links.RELEASE + '-profile.json',
    menu_terms.RELEASE: menu_terms.RELEASE + '-profile.json',
    hosting_cards.RELEASE: hosting_cards.RELEASE + '-profile.json',
    platform_docs.RELEASE: platform_docs.RELEASE + '-profile.json',
    compute_discovery.RELEASE: compute_discovery.RELEASE + '-profile.json',
    search_cta.RELEASE: search_cta.RELEASE + '-profile.json',
    search_cta_links.RELEASE: search_cta_links.RELEASE + '-profile.json',
    growth_consent.RELEASE: growth_consent.RELEASE + '-profile.json',
    editorial_seven.RELEASE: editorial_seven.RELEASE + '-profile.json',
    blog_covers.RELEASE: blog_covers.RELEASE + '-profile.json',
    blog_mobile.RELEASE: blog_mobile.RELEASE + '-profile.json',
    blog_hero.RELEASE: blog_hero.RELEASE + '-profile.json',
    network_order.RELEASE: network_order.RELEASE + '-profile.json',
    network_horizon.RELEASE: network_horizon.RELEASE + '-profile.json',
    network_world.RELEASE: network_world.RELEASE + '-profile.json',
    ping_brand.RELEASE: ping_brand.RELEASE + '-profile.json',
    global_ping.RELEASE: global_ping.RELEASE + '-profile.json',
    about_menu_languages.RELEASE: about_menu_languages.RELEASE + '-profile.json',
    python_domain_mobile.RELEASE: python_domain_mobile.RELEASE + '-profile.json',
    menu_cpu_labels.RELEASE: menu_cpu_labels.RELEASE + '-profile.json',
    menu_server_catalog.RELEASE: menu_server_catalog.RELEASE + '-profile.json',
    localized_details.RELEASE: localized_details.RELEASE + '-profile.json',
    incident_reliability.RELEASE: incident_reliability.RELEASE + '-profile.json',
    cloud_prevention.RELEASE: cloud_prevention.RELEASE + '-profile.json',
    fleet_editorial.RELEASE: fleet_editorial.RELEASE + '-profile.json',
    vpstc_live_rate.RELEASE: vpstc_live_rate.RELEASE + '-profile.json',
    supplier_watch.RELEASE: supplier_watch.RELEASE + '-profile.json',
    vpstc_reconcile.RELEASE: vpstc_reconcile.RELEASE + '-profile.json',
    cloud_cost_watch.RELEASE: cloud_cost_watch.RELEASE + '-profile.json',
    aeza_paid_renewal.RELEASE: aeza_paid_renewal.RELEASE + '-profile.json',
    account_languages.RELEASE: account_languages.RELEASE + '-profile.json',
    account_dictionaries.RELEASE: account_dictionaries.RELEASE + '-profile.json',
    panel_menu.RELEASE: panel_menu.RELEASE + '-profile.json',
    auth_language.RELEASE: auth_language.RELEASE + '-profile.json',
    checkout_language.RELEASE: checkout_language.RELEASE + '-profile.json',
    store_language.RELEASE: store_language.RELEASE + '-profile.json',
    iran_catalog_switch.RELEASE: iran_catalog_switch.RELEASE + '-profile.json',
    arvan_guest_telemetry.RELEASE: arvan_guest_telemetry.RELEASE + '-profile.json',
    aeza_renewal_watch.RELEASE: aeza_renewal_watch.RELEASE + '-profile.json',
    translated_reading_index.RELEASE: translated_reading_index.RELEASE + '-profile.json',
    editorial_localization.RELEASE: editorial_localization.RELEASE + '-profile.json',
    menu_hardware_transfer.RELEASE: menu_hardware_transfer.RELEASE + '-profile.json',
    menu_tools_solutions.RELEASE: menu_tools_solutions.RELEASE + '-profile.json',
    menu_products.RELEASE: menu_products.RELEASE + '-profile.json',
    menu_country_storage.RELEASE: menu_country_storage.RELEASE + '-profile.json',
    reception_araz.RELEASE: reception_araz.RELEASE + '-profile.json',
    reception_fullscreen.RELEASE: reception_fullscreen.RELEASE + '-profile.json',
    reception_recordings.RELEASE: reception_recordings.RELEASE + '-profile.json',
    reception_greeting.RELEASE: reception_greeting.RELEASE + '-profile.json',
    reception_playback.RELEASE: reception_playback.RELEASE + '-profile.json',
    reception_cdr.RELEASE: reception_cdr.RELEASE + '-profile.json',
    reception_summary_report.RELEASE: reception_summary_report.RELEASE + '-profile.json',
    reception_ring_fallback.RELEASE: reception_ring_fallback.RELEASE + '-profile.json',
    reception_ring_preference.RELEASE: reception_ring_preference.RELEASE + '-profile.json',
    finance_center.RELEASE: finance_center.RELEASE + '-profile.json',
    workspace_motion.RELEASE: workspace_motion.RELEASE + '-profile.json',
    service_workspaces.RELEASE: service_workspaces.RELEASE + '-profile.json',
    domain_console.RELEASE: domain_console.RELEASE + '-profile.json',
    domain_premium.RELEASE: domain_premium.RELEASE + '-profile.json',
    finance_tax_review.RELEASE: finance_tax_review.RELEASE + '-profile.json',
    finance_sidebar.RELEASE: finance_sidebar.RELEASE + '-profile.json',
    otp_bale.RELEASE: otp_bale.RELEASE + '-profile.json',
    flow_route.RELEASE: flow_route.RELEASE + '-profile.json',
    tool_labels.RELEASE: tool_labels.RELEASE + '-profile.json',
    tool_suite.RELEASE: tool_suite.RELEASE + '-profile.json',
    speedtest_transfer.RELEASE: speedtest_transfer.RELEASE + '-profile.json',
    remote_pagespeed.RELEASE: remote_pagespeed.RELEASE + '-profile.json',
    tool_accuracy.RELEASE: tool_accuracy.RELEASE + '-profile.json',
    tool_insights.RELEASE: tool_insights.RELEASE + '-profile.json',
    trading_vps.RELEASE: trading_vps.RELEASE + '-profile.json',
    gpu_access.RELEASE: gpu_access.RELEASE + '-profile.json',
    language_parity.RELEASE: language_parity.RELEASE + '-profile.json',
    robot_auction.RELEASE: robot_auction.RELEASE + '-profile.json',
    checkout_direct.RELEASE: checkout_direct.RELEASE + '-profile.json',
    region_direct.RELEASE: region_direct.RELEASE + '-profile.json',
    gex_direct.RELEASE: gex_direct.RELEASE + '-profile.json',
    gex_lifecycle.RELEASE: gex_lifecycle.RELEASE + '-profile.json',
    gex_store.RELEASE: gex_store.RELEASE + '-profile.json',
    robot_login.RELEASE: robot_login.RELEASE + '-profile.json',
    sales_guide.RELEASE: sales_guide.RELEASE + '-profile.json',
    parts_rental.RELEASE: parts_rental.RELEASE + '-profile.json',
    storage_login.RELEASE: storage_login.RELEASE + '-profile.json',
    vps_pair.RELEASE: vps_pair.RELEASE + '-profile.json',
    hourly_cards.RELEASE: hourly_cards.RELEASE + '-profile.json',
    vps_picker.RELEASE: vps_picker.RELEASE + '-profile.json',
    hosting_login.RELEASE: hosting_login.RELEASE + '-profile.json',
    flow_health.RELEASE: flow_health.RELEASE + '-profile.json',
    birthday_live.RELEASE: birthday_live.RELEASE + '-profile.json',
    urmia_otp.RELEASE: urmia_otp.RELEASE + '-profile.json',
    iran_storage.RELEASE: iran_storage.RELEASE + '-profile.json',
    iran_edge.RELEASE: iran_edge.RELEASE + '-profile.json',
    iran_hub.RELEASE: iran_hub.RELEASE + '-profile.json',
    iran_offers.RELEASE: iran_offers.RELEASE + '-profile.json',
    araz_triage.RELEASE: araz_triage.RELEASE + '-profile.json',
    araz_cases.RELEASE: araz_cases.RELEASE + '-profile.json',
    araz_queuebrief.RELEASE: araz_queuebrief.RELEASE + '-profile.json',
    araz_supervision.RELEASE: araz_supervision.RELEASE + '-profile.json',
    araz_gateway.RELEASE: araz_gateway.RELEASE + '-profile.json',
    araz_studio.RELEASE: araz_studio.RELEASE + '-profile.json',
    araz_route.RELEASE: araz_route.RELEASE + '-profile.json',
    araz_flow.RELEASE: araz_flow.RELEASE + '-profile.json',
    araz_chat.RELEASE: araz_chat.RELEASE + '-profile.json',
    araz_marketing.RELEASE: araz_marketing.RELEASE + '-profile.json',
    araz_insight.RELEASE: araz_insight.RELEASE + '-profile.json',
    araz_quality.RELEASE: araz_quality.RELEASE + '-profile.json',
    araz_metrics.RELEASE: araz_metrics.RELEASE + '-profile.json',
    araz_coach.RELEASE: araz_coach.RELEASE + '-profile.json',
    araz_org.RELEASE: araz_org.RELEASE + '-profile.json',
    araz_infra.RELEASE: araz_infra.RELEASE + '-profile.json',
    aeza_sales.RELEASE: aeza_sales.RELEASE + '-profile.json',
    customer_crm.RELEASE: customer_crm.RELEASE + '-profile.json',
    managed_cloud_ledger.RELEASE: managed_cloud_ledger.RELEASE + '-profile.json',
    visitor_language.RELEASE: visitor_language.RELEASE + '-profile.json',
    growth_history.RELEASE: growth_history.RELEASE + '-profile.json',
    admin_email_mobile.RELEASE: admin_email_mobile.RELEASE + '-profile.json',
    purchase_review.RELEASE: purchase_review.RELEASE + '-profile.json',
    admin_desk_polish.RELEASE: admin_desk_polish.RELEASE + '-profile.json',
    admin_desk.RELEASE: admin_desk.RELEASE + '-profile.json',
    market_desk.RELEASE: market_desk.RELEASE + '-profile.json',
    hosting_renewal.RELEASE: hosting_renewal.RELEASE + '-profile.json',
    renewal_cost.RELEASE: renewal_cost.RELEASE + '-profile.json',
    renewal_card.RELEASE: renewal_card.RELEASE + '-profile.json',
    domain_lookup_exact.RELEASE: domain_lookup_exact.RELEASE + '-profile.json',
    finance_mobile.RELEASE: finance_mobile.RELEASE + '-profile.json',
    domain_lookup.RELEASE: domain_lookup.RELEASE + '-profile.json',
    aeza_suspension.RELEASE: aeza_suspension.RELEASE + '-profile.json',
    reception_caller_name.RELEASE: reception_caller_name.RELEASE + '-profile.json',
    reception_corporate.RELEASE: reception_corporate.RELEASE + '-profile.json',
    reception_gpu_capacity.RELEASE: reception_gpu_capacity.RELEASE + '-profile.json',
    reception_active_calls.RELEASE: reception_active_calls.RELEASE + '-profile.json',
    reception_desk_login.RELEASE: reception_desk_login.RELEASE + '-profile.json',
    reception_pin_session.RELEASE: reception_pin_session.RELEASE + '-profile.json',
    CLOSED_GPU_AUDIT: 'closed-gpu-audit-profile.json',
    ANALYTICS_WALLET_RELEASE: 'analytics-wallet-separation-profile.json',
    **SHARED_HOME_PROFILE_NAMES,
    ARAZ_ADMIN_RELEASE: 'araz-admin-entry-profile.json',
    PUBLIC_FOLLOWUP_RELEASE: 'localization-customer-public-followup-profile.json',
    **DICTIONARY_PROFILE_NAMES,
    SEO_MAIL_RELEASE: 'seo-mail-canonical-profile.json',
    SEO_KB_RELEASE: 'seo-kb-content-discovery-profile.json',
    SEO_COMMERCIAL_RELEASE: 'seo-commercial-discovery-profile.json',
    COMMUNITY_PUBLIC_RELEASE: COMMUNITY_PUBLIC_RELEASE + '-profile.json',
    COMMUNITY_SEO_RELEASE: COMMUNITY_SEO_RELEASE + '-profile.json',
    COMMUNITY_UX_RELEASE: COMMUNITY_UX_RELEASE + '-profile.json',
    COMMUNITY_PLAN_LINK_RELEASE: COMMUNITY_PLAN_LINK_RELEASE + '-profile.json',
    SEARCH_DISCOVERY_RELEASE: SEARCH_DISCOVERY_RELEASE + '-profile.json',
    GPU_QUERIES_RELEASE: GPU_QUERIES_RELEASE + '-profile.json',
    HOURLY_GROWTH_RELEASE: HOURLY_GROWTH_RELEASE + '-profile.json',
    GROWTH_CYCLE_RELEASE: GROWTH_CYCLE_RELEASE + '-profile.json',
    IRAN_CATALOG_RELEASE: 'iran-vps-catalog-compat-profile.json',
    RELEASE: 'pilot-profile.json',
    RELAY_RELEASE: 'relay-checkpoint-profile.json',
    INTEGRATION_RELEASE: 'international-market-shared-site-profile.json',
    LOCALIZATION_RU_AZ_RELEASE: 'localization-ru-az-stage-profile.json',
    LOCALIZATION_FR_AR_RELEASE: 'localization-fr-ar-stage-profile.json',
    BROWSER_PUSH_SOURCE_A: 'browser-push-source-a-profile.json',
    BROWSER_PUSH_SOURCE_B: 'browser-push-source-b-profile.json',
    BRAIN_AUDIT_RELEASE: 'brain-audit-source-profile.json',
    SEO_DISCOVERY_RELEASE: 'seo-discovery-source-profile.json',
    GPU_PUBLIC_PRICES_RELEASE: 'dedicated-gpu-public-prices-profile.json',
    GPU_STORAGE_FAQ_RELEASE: 'gpu-storage-faq-source-profile.json',
    CRYPTO_HOSTING_CORE_RELEASE: 'crypto-hosting-core-profile.json',
    GPU_FAQ_MORE_RELEASE: 'gpu-storage-faq-more-locales-profile.json',
    GPU_IDLE_RETENTION_RELEASE: 'gpu-idle-retention-source-profile.json',
    GPU_DISCLOSURE_FINAL_RELEASE: 'gpu-disclosure-final-source-profile.json',
    GPU_PREVIEW_FOLLOWUP_RELEASE: 'dedicated-gpu-preview-followup-profile.json',
    GPU_COMPACT_RELEASE: 'dedicated-gpu-compact-ui-profile.json',
    **{release: parts_page_profile_name(release) for release in PARTS_PAGE_RELEASES},
    REFUND_HISTORY_RELEASE: 'refund-delivery-history-20261203-profile.json',
    **{release: cloud_store_live_profile_name(release) for release in CLOUD_STORE_LIVE_RELEASES},
    **{release: snapppay_profile_name(release) for release in SNAPPPAY_RELEASES},
    **{release: hourly_vps_profile_name(release) for release in HOURLY_VPS_RELEASES},
    REFUND_CREDIT_NETTING_RELEASE: 'refund-delivery-credit-netting-20261203-profile.json',
    **{release: release + '-profile.json' for release in COMMUNITY_BACKEND_RELEASES},
    CLOUD_QUEUE_RELEASE: 'cloud-queue-regional-isolation-20261202-profile.json',
    JALALI_CONVERTER_RELEASE: 'jalali-converter-quality-profile.json',
}
RELAY_PATHS = (
    'app/Services/Cloud/HetznerInternalCheckpointClient.php',
    'app/Services/Cloud/InternalColdCheckpoint.php',
    'config/internal_checkpoint.php',
    'app/Console/Commands/InternalColdCheckpointCommand.php',
)
INTEGRATION_PATHS = (
    ('resources/views/partials/language-switcher.blade.php', 'add'),
    ('resources/views/partials/public-market-header.blade.php', 'add'),
    ('resources/views/partials/public-market-footer.blade.php', 'add'),
    ('public/assets/css/international-market-shared.css', 'add'),
    ('app/Support/InternationalMarket.php', 'replace'),
    ('config/pagecache.php', 'replace'),
    ('resources/views/partials/header.blade.php', 'overlay'),
    ('resources/views/layouts/site.blade.php', 'overlay'),
    ('routes/international-market.php', 'replace'),
    ('resources/views/pages/international-market.blade.php', 'replace'),
)
# The two exact, independently approved scopes are hard-coded. A manifest,
# profile or capsule cannot choose extra dictionaries, locales or operations.
LOCALIZATION_GROUPS = (
    'auth_notice', 'cloud-order', 'cloud_store_guest', 'domain-discovery',
    'gpu', 'home_discovery', 'home_slides', 'hosting-seo', 'n8n', 'pagination',
    'server-menu', 'studio_carousel', 'studio_landing', 'vps-catalog',
)
LOCALIZATION_PATHS = {
    LOCALIZATION_RU_AZ_RELEASE: tuple(
        (f'lang/{locale}/{group}.php', 'add')
        for locale in ('ru', 'az') for group in LOCALIZATION_GROUPS
    ) + (
        ('app/Support/InternationalMarket.php', 'replace'),
        ('resources/views/partials/header.blade.php', 'overlay'),
        ('resources/views/partials/public-market-header.blade.php', 'replace'),
    ),
    LOCALIZATION_FR_AR_RELEASE: tuple(
        (f'lang/{locale}/{group}.php', 'add')
        for locale in ('fr', 'ar') for group in LOCALIZATION_GROUPS
    ),
}
# Browser push uses two fixed, independently signed source-only transactions.
# This scope does not include Composer, the migration or runtime settings.
BROWSER_PUSH_PATHS = {
    BROWSER_PUSH_SOURCE_A: (
        ('app/Console/Commands/ProcessBrowserPush.php', 'add'),
        ('app/Http/Controllers/Account/BrowserPushController.php', 'add'),
        ('app/Models/BrowserPushDelivery.php', 'add'),
        ('app/Models/BrowserPushSubscription.php', 'add'),
        ('app/Providers/BrowserPushServiceProvider.php', 'add'),
        ('app/Services/Notify/BrowserPush/BrowserPushConfig.php', 'add'),
        ('app/Services/Notify/BrowserPush/BrowserPushOutbox.php', 'add'),
        ('app/Services/Notify/BrowserPush/BrowserPushSubscriptions.php', 'add'),
        ('app/Services/Notify/BrowserPush/BrowserPushTransport.php', 'add'),
        ('app/Services/Notify/BrowserPush/BrowserPushWorker.php', 'add'),
        ('app/Services/Notify/BrowserPush/StandardWebPushTransport.php', 'add'),
        ('app/Services/Notify/BrowserPush/WebPushEndpoint.php', 'add'),
        ('config/browser-push.php', 'add'),
        ('lang/ar/browser-push.php', 'add'),
        ('lang/az/browser-push.php', 'add'),
        ('lang/en/browser-push.php', 'add'),
        ('lang/fa/browser-push.php', 'add'),
        ('lang/fr/browser-push.php', 'add'),
        ('lang/ru/browser-push.php', 'add'),
        ('lang/tr/browser-push.php', 'add'),
        ('public/assets/css/browser-push.css', 'add'),
        ('public/assets/img/servernet-push-192.png', 'add'),
        ('public/assets/img/servernet-push-512.png', 'add'),
        ('public/assets/js/browser-push.js', 'add'),
        ('public/assets/js/ticket-live.js', 'add'),
        ('public/console.webmanifest', 'add'),
        ('public/servernet-push-sw.js', 'add'),
        ('resources/views/account/notifications.blade.php', 'add'),
        ('resources/views/account/partials/browser-push.blade.php', 'add'),
        ('resources/views/account/partials/ticket-messages.blade.php', 'add'),
        ('routes/browser-push-account.php', 'add'),
    ),
    BROWSER_PUSH_SOURCE_B: (
        ('bootstrap/providers.php', 'replace'),
        ('app/Http/Controllers/Account/TicketController.php', 'replace'),
        ('app/Http/Middleware/ConsoleHost.php', 'replace'),
        ('app/Services/Ticket/TicketReplyService.php', 'replace'),
        ('resources/views/account/partials/profile-heading.blade.php', 'replace'),
        ('resources/views/account/ticket.blade.php', 'replace'),
        ('resources/views/panel/layout.blade.php', 'overlay'),
        ('routes/console.php', 'overlay'),
        ('routes/web.php', 'overlay'),
    ),
}
BROWSER_PUSH_OVERLAY_COUNTS = {
    'website/resources/views/panel/layout.blade.php': 1,
    'website/routes/console.php': 1,
    'website/routes/web.php': 2,
}
BRAIN_AUDIT_PATHS = (
    ("integrations/brain-audit/console/app/Http/Controllers/Mcp/BrainAuditController.php", "servernet_app/app/Http/Controllers/Mcp/BrainAuditController.php", "add"),
    ("integrations/brain-audit/console/config/servernet_brain_audit.php", "servernet_app/config/servernet_brain_audit.php", "add"),
    ("website/routes/mcp-admin.php", "servernet_app/routes/mcp-admin.php", "overlay"),
)
BRAIN_AUDIT_ANCHOR = "Route::middleware([McpTokenAuthentication::class, McpAdminAccess::class, 'throttle:mcp-tools'])->group(function () {\n    Mcp::web('/api/mcp/admin', AdminInfrastructureServer::class)\n        ->withoutMiddleware(\\Laravel\\Mcp\\Server\\Middleware\\AddWwwAuthenticateHeader::class);\n});\n"
BRAIN_AUDIT_APPEND = "\n\\Illuminate\\Support\\Facades\\Route::get('/api/servernet-brain/v1/audit', \\App\\Http\\Controllers\\Mcp\\BrainAuditController::class)\n    ->middleware('throttle:15,1,servernet-brain-audit')->name('servernet-brain.audit');\n"
REGULAR_SOURCE_RELEASES = frozenset((*search_growth.ROUNDS, mcp_integrations.RELEASE, parts_store.RELEASE, parts_speed.RELEASE, order_checks.RELEASE, hosting_quotes.RELEASE, hosting_store.RELEASE, compute_guides.RELEASE, arvan_resume.RELEASE, arvan_continuity.RELEASE, supplier_proof.RELEASE, supplier_grace.RELEASE, supplier_clock.RELEASE, managed_retention.RELEASE, robot_inventory.RELEASE, renewal_coverage.RELEASE, store_cpu.RELEASE, health_recovery.RELEASE, crawl_budget.RELEASE, license_panel.RELEASE, license_sales.RELEASE, license_connect.RELEASE, license_studio.RELEASE, rc_directory.RELEASE, studio_laravel.RELEASE, guide_return_links.RELEASE, discord_guide.RELEASE, ai_showcase.RELEASE, ai_locales.RELEASE, birthday_card.RELEASE, calendar_fit.RELEASE, tool_journeys.RELEASE, studio_publication.RELEASE, studio_work.RELEASE, studio_assistant.RELEASE, bale_expense.RELEASE, bale_resume.RELEASE, studio_builder.RELEASE, bale_frame.RELEASE, bale_origin.RELEASE, bale_hosts.RELEASE, bale_inline.RELEASE, bale_studio.RELEASE, studio_budget.RELEASE, studio_expand.RELEASE, studio_ops.RELEASE, studio_resources.RELEASE, vps_identity.RELEASE, intl_crypto_vps.RELEASE, vps_comparison.RELEASE, gpu_comfy_full.RELEASE, mcp_consent.RELEASE, admin_radar.RELEASE, storage_box_access.RELEASE, storage_box_preview.RELEASE, gpu_workspace.RELEASE, customer_panel.RELEASE,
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
                                     community_page_languages.RELEASE,
                                     blog_seven_languages.RELEASE,
                                     community_specs_languages.RELEASE,
                                     compute_discovery_stock.RELEASE,
                                     hourly_fonts_locale.RELEASE,
                                     retired_download_links.RELEASE,
                                     menu_terms.RELEASE,
                                     hosting_cards.RELEASE,
                                     platform_docs.RELEASE,
                                     compute_discovery.RELEASE,
                                     search_cta.RELEASE,
                                     search_cta_links.RELEASE,
                                     growth_consent.RELEASE,
                                     editorial_seven.RELEASE,
                                     blog_covers.RELEASE,
                                     blog_mobile.RELEASE,
                                     blog_hero.RELEASE,
                                     network_order.RELEASE,
                                     network_horizon.RELEASE,
                                     network_world.RELEASE,
                                     ping_brand.RELEASE,
                                     global_ping.RELEASE,
                                     *DOMAIN_CHECKOUT_RELEASES, reception_pin_session.RELEASE, reception_desk_login.RELEASE, reception_active_calls.RELEASE, reception_corporate.RELEASE, reception_gpu_capacity.RELEASE, reception_playback.RELEASE, reception_greeting.RELEASE, reception_recordings.RELEASE, reception_fullscreen.RELEASE, reception_araz.RELEASE, reception_ticket.RELEASE, contact_menu.RELEASE, contact_menu_fixed.RELEASE, python_hosting_menu.RELEASE, python_hosting_catalog.RELEASE, python_fit_localization.RELEASE, python_domain_links.RELEASE, careers_menu_languages.RELEASE, careers_role_sync.RELEASE, about_menu_languages.RELEASE, python_domain_mobile.RELEASE, menu_cpu_labels.RELEASE, menu_server_catalog.RELEASE, localized_details.RELEASE, incident_reliability.RELEASE, cloud_prevention.RELEASE, fleet_editorial.RELEASE, vpstc_live_rate.RELEASE, supplier_watch.RELEASE, vpstc_reconcile.RELEASE, cloud_cost_watch.RELEASE, aeza_paid_renewal.RELEASE, iran_catalog_switch.RELEASE, store_language.RELEASE, checkout_language.RELEASE, auth_language.RELEASE, panel_menu.RELEASE, account_dictionaries.RELEASE, account_languages.RELEASE, arvan_guest_telemetry.RELEASE, aeza_renewal_watch.RELEASE, translated_reading_index.RELEASE, editorial_localization.RELEASE, menu_hardware_transfer.RELEASE, menu_tools_solutions.RELEASE, menu_products.RELEASE, menu_country_storage.RELEASE, reception_sales.RELEASE, reception_guide.RELEASE, reception_web.RELEASE, reception.RELEASE, CLOSED_GPU_AUDIT, ANALYTICS_WALLET_RELEASE, ARAZ_ADMIN_RELEASE, INTEGRATION_RELEASE, *LOCALIZATION_PATHS, *BROWSER_PUSH_PATHS,
                                     BRAIN_AUDIT_RELEASE, SEO_DISCOVERY_RELEASE, GPU_PUBLIC_PRICES_RELEASE,
                                     GPU_STORAGE_FAQ_RELEASE, CRYPTO_HOSTING_CORE_RELEASE,
                                     *GPU_FOLLOWUP_RELEASES, GPU_PREVIEW_FOLLOWUP_RELEASE, GPU_COMPACT_RELEASE, *PARTS_PAGE_RELEASES,
                                     REFUND_CREDIT_NETTING_RELEASE, REFUND_HISTORY_RELEASE, *COMMUNITY_BACKEND_RELEASES, CLOUD_QUEUE_RELEASE, *CLOUD_STORE_LIVE_RELEASES, *SNAPPPAY_RELEASES, *HOURLY_VPS_RELEASES,
                                     JALALI_CONVERTER_RELEASE, SEO_MAIL_RELEASE, SEO_KB_RELEASE, *SEO_COMMERCIAL_RELEASES, IRAN_CATALOG_RELEASE, *DICTIONARY_RELEASES,
                                     PUBLIC_FOLLOWUP_RELEASE, *SHARED_HOME_RELEASES))
MAX_BLOB = 2 * 1024 * 1024
MAX_JSON = 32768


def require(value, reason):
    if not value:
        raise ReleaseError(reason)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def canonical(value):
    return json.dumps(value, ensure_ascii=False, separators=(',', ':'), allow_nan=False).encode() + b'\n'


def unique_object(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, 'duplicate_json_key')
        result[key] = value
    return result


def parse(raw):
    try:
        return json.loads(raw, object_pairs_hook=unique_object)
    except (UnicodeError, ValueError, RecursionError) as error:
        raise ReleaseError('invalid_json') from error


def profile(release=RELEASE):
    # Distributed beside, and reviewed with, the operator's trusted executor.
    # A bundle cannot enroll or modify a profile.
    require(release in PROFILE_NAMES, 'unknown_release')
    enrolled = parse((HERE / PROFILE_NAMES[release]).read_bytes())
    if release in search_growth.ROUNDS:
        enrolled = enrolled.get(release, {})
        require(search_growth.matches(enrolled, search_growth.ROUNDS[release].profile), 'invalid_search_growth_profile')
    require(enrolled['release'] == release, 'profile_release_mismatch')
    if release == header_drawer_parity.RELEASE:
        require(header_drawer_parity.matches(enrolled, header_drawer_parity.PROFILE_DIGEST), 'invalid_header_drawer_parity_profile')
    if release == community_intro_languages.RELEASE:
        require(community_intro_languages.matches(enrolled, community_intro_languages.PROFILE_DIGEST), 'invalid_community_intro_languages_profile')
    if release == community_download_languages.RELEASE:
        require(community_download_languages.matches(enrolled, community_download_languages.PROFILE_DIGEST), 'invalid_community_download_languages_profile')
    if release == community_page_languages.RELEASE:
        require(community_page_languages.matches(enrolled, community_page_languages.PROFILE_DIGEST), 'invalid_community_page_languages_profile')
    if release == blog_seven_languages.RELEASE:
        require(blog_seven_languages.matches(enrolled, blog_seven_languages.PROFILE_DIGEST), 'invalid_blog_seven_languages_profile')
    if release == community_specs_languages.RELEASE:
        require(community_specs_languages.matches(enrolled, community_specs_languages.PROFILE_DIGEST), 'invalid_community_specs_languages_profile')
    if release == compute_discovery_stock.RELEASE:
        require(compute_discovery_stock.matches(enrolled, compute_discovery_stock.PROFILE_DIGEST), 'invalid_compute_discovery_stock_profile')
    if release == hourly_fonts_locale.RELEASE:
        require(hourly_fonts_locale.matches(enrolled, hourly_fonts_locale.PROFILE_DIGEST), 'invalid_hourly_fonts_locale_profile')
    if release == retired_download_links.RELEASE:
        require(retired_download_links.matches(enrolled, retired_download_links.PROFILE_DIGEST), 'invalid_retired_download_links_profile')
    if release == menu_terms.RELEASE:
        require(menu_terms.matches(enrolled, menu_terms.PROFILE_DIGEST), 'invalid_menu_terms_profile')
    if release == hosting_cards.RELEASE:
        require(hosting_cards.matches(enrolled, hosting_cards.PROFILE_DIGEST), 'invalid_hosting_cards_profile')
    if release == platform_docs.RELEASE:
        require(platform_docs.matches(enrolled, platform_docs.PROFILE_DIGEST), 'invalid_platform_docs_profile')
    if release == growth_consent.RELEASE:
        require(growth_consent.matches(enrolled, growth_consent.PROFILE_DIGEST), 'invalid_growth_consent_profile')
    if release == editorial_seven.RELEASE:
        require(editorial_seven.matches(enrolled, editorial_seven.PROFILE_DIGEST), 'invalid_editorial_seven_profile')
    if release == blog_covers.RELEASE:
        require(blog_covers.matches(enrolled, blog_covers.PROFILE_DIGEST), 'invalid_blog_covers_profile')
    if release == blog_mobile.RELEASE:
        require(blog_mobile.matches(enrolled, blog_mobile.PROFILE_DIGEST), 'invalid_blog_mobile_profile')
    if release == blog_hero.RELEASE:
        require(blog_hero.matches(enrolled, blog_hero.PROFILE_DIGEST), 'invalid_blog_hero_profile')
    if release == network_order.RELEASE:
        require(network_order.matches(enrolled, network_order.PROFILE_DIGEST), 'invalid_network_order_profile')
    if release == network_horizon.RELEASE:
        require(network_horizon.matches(enrolled, network_horizon.PROFILE_DIGEST), 'invalid_network_horizon_profile')
    if release == network_world.RELEASE:
        require(network_world.matches(enrolled, network_world.PROFILE_DIGEST), 'invalid_network_world_profile')
    if release == ping_brand.RELEASE:
        require(ping_brand.matches(enrolled, ping_brand.PROFILE_DIGEST), 'invalid_ping_brand_profile')
    if release == global_ping.RELEASE:
        require(global_ping.matches(enrolled, global_ping.PROFILE_DIGEST), 'invalid_global_ping_profile')
    if release == search_cta_links.RELEASE:
        require(search_cta_links.matches(enrolled, search_cta_links.PROFILE_DIGEST), 'invalid_search_cta_links_profile')
    if release == search_cta.RELEASE:
        require(search_cta.matches(enrolled, search_cta.PROFILE_DIGEST), 'invalid_search_cta_profile')
    if release == compute_discovery.RELEASE:
        require(compute_discovery.matches(enrolled, compute_discovery.PROFILE_DIGEST), 'invalid_compute_discovery_profile')
    if release == mcp_integrations.RELEASE:
        require(mcp_integrations.matches(enrolled, mcp_integrations.PROFILE_DIGEST), 'invalid_mcp_integrations_profile')
    if release == parts_store.RELEASE:
        require(parts_store.matches(enrolled, parts_store.PROFILE_DIGEST), 'invalid_parts_store_profile')
    if release == parts_speed.RELEASE:
        require(parts_speed.matches(enrolled, parts_speed.PROFILE_DIGEST), 'invalid_parts_speed_profile')
    if release == order_checks.RELEASE:
        require(order_checks.matches(enrolled, order_checks.PROFILE_DIGEST), 'invalid_order_checks_profile')
    if release == studio_resources.RELEASE:
        require(studio_resources.matches(enrolled, studio_resources.PROFILE_DIGEST), 'invalid_studio_resources_profile')
    if release == arvan_resume.RELEASE:
        require(arvan_resume.matches(enrolled, arvan_resume.PROFILE_DIGEST), 'invalid_arvan_resume_profile')
    if release == arvan_continuity.RELEASE:
        require(arvan_continuity.matches(enrolled, arvan_continuity.PROFILE_DIGEST), 'invalid_arvan_continuity_profile')
    if release == supplier_proof.RELEASE:
        require(supplier_proof.matches(enrolled, supplier_proof.PROFILE_DIGEST), 'invalid_supplier_proof_profile')
    if release == supplier_grace.RELEASE:
        require(supplier_grace.matches(enrolled, supplier_grace.PROFILE_DIGEST), 'invalid_supplier_grace_profile')
    if release == supplier_clock.RELEASE:
        require(supplier_clock.matches(enrolled, supplier_clock.PROFILE_DIGEST), 'invalid_supplier_clock_profile')
    if release == managed_retention.RELEASE:
        require(managed_retention.matches(enrolled, managed_retention.PROFILE_DIGEST), 'invalid_managed_retention_profile')
    if release == robot_inventory.RELEASE:
        require(robot_inventory.matches(enrolled, robot_inventory.PROFILE_DIGEST), 'invalid_robot_inventory_profile')
    if release == renewal_coverage.RELEASE:
        require(renewal_coverage.matches(enrolled, renewal_coverage.PROFILE_DIGEST), 'invalid_renewal_coverage_profile')
    if release == store_cpu.RELEASE:
        require(store_cpu.matches(enrolled, store_cpu.PROFILE_DIGEST), 'invalid_store_cpu_profile')
    if release == rc_directory.RELEASE:
        require(rc_directory.matches(enrolled, rc_directory.PROFILE_DIGEST), 'invalid_rc_directory_profile')
    if release == license_studio.RELEASE:
        require(license_studio.matches(enrolled, license_studio.PROFILE_DIGEST), 'invalid_license_studio_profile')
    if release == license_connect.RELEASE:
        require(license_connect.matches(enrolled, license_connect.PROFILE_DIGEST), 'invalid_license_connect_profile')
    if release == crawl_budget.RELEASE:
        require(crawl_budget.matches(enrolled, crawl_budget.PROFILE_DIGEST), 'invalid_crawl_budget_profile')
    if release == license_panel.RELEASE:
        require(license_panel.matches(enrolled, license_panel.PROFILE_DIGEST), 'invalid_license_panel_profile')
    if release == license_sales.RELEASE:
        require(license_sales.matches(enrolled, license_sales.PROFILE_DIGEST), 'invalid_license_sales_profile')
    if release == health_recovery.RELEASE:
        require(health_recovery.matches(enrolled, health_recovery.PROFILE_DIGEST), 'invalid_health_recovery_profile')
    if release == guide_return_links.RELEASE:
        require(guide_return_links.matches(enrolled, guide_return_links.PROFILE_DIGEST), 'invalid_guide_return_links_profile')
    if release == discord_guide.RELEASE:
        require(discord_guide.matches(enrolled, discord_guide.PROFILE_DIGEST), 'invalid_discord_guide_profile')
    if release == ai_showcase.RELEASE:
        require(ai_showcase.matches(enrolled, ai_showcase.PROFILE_DIGEST), 'invalid_ai_showcase_profile')
    if release == ai_locales.RELEASE:
        require(ai_locales.matches(enrolled, ai_locales.PROFILE_DIGEST), 'invalid_ai_locales_profile')
    if release == birthday_card.RELEASE:
        require(birthday_card.matches(enrolled, birthday_card.PROFILE_DIGEST), 'invalid_birthday_card_profile')
    if release == calendar_fit.RELEASE:
        require(calendar_fit.matches(enrolled, calendar_fit.PROFILE_DIGEST), 'invalid_calendar_fit_profile')
    if release == tool_journeys.RELEASE:
        require(tool_journeys.matches(enrolled, tool_journeys.PROFILE_DIGEST), 'invalid_tool_journeys_profile')
    if release == studio_publication.RELEASE:
        require(studio_publication.matches(enrolled, studio_publication.PROFILE_DIGEST), 'invalid_studio_publication_profile')
    if release == studio_work.RELEASE:
        require(studio_work.matches(enrolled, studio_work.PROFILE_DIGEST), 'invalid_studio_work_profile')
    if release == studio_assistant.RELEASE:
        require(studio_assistant.matches(enrolled, studio_assistant.PROFILE_DIGEST), 'invalid_studio_assistant_profile')
    if release == bale_expense.RELEASE:
        require(bale_expense.matches(enrolled, bale_expense.PROFILE_DIGEST), 'invalid_bale_expense_profile')
    if release == bale_resume.RELEASE:
        require(bale_resume.matches(enrolled, bale_resume.PROFILE_DIGEST), 'invalid_bale_resume_profile')
    if release == studio_builder.RELEASE:
        require(studio_builder.matches(enrolled, studio_builder.PROFILE_DIGEST), 'invalid_studio_builder_profile')
    if release == bale_frame.RELEASE:
        require(bale_frame.matches(enrolled, bale_frame.PROFILE_DIGEST), 'invalid_bale_frame_profile')
    if release == bale_origin.RELEASE:
        require(bale_origin.matches(enrolled, bale_origin.PROFILE_DIGEST), 'invalid_bale_origin_profile')
    if release == bale_hosts.RELEASE:
        require(bale_hosts.matches(enrolled, bale_hosts.PROFILE_DIGEST), 'invalid_bale_hosts_profile')
    if release == bale_inline.RELEASE:
        require(bale_inline.matches(enrolled, bale_inline.PROFILE_DIGEST), 'invalid_bale_inline_profile')
    if release == bale_studio.RELEASE:
        require(bale_studio.matches(enrolled, bale_studio.PROFILE_DIGEST), 'invalid_bale_studio_profile')
    if release == studio_budget.RELEASE:
        require(studio_budget.matches(enrolled, studio_budget.PROFILE_DIGEST), 'invalid_studio_budget_profile')
    if release == studio_expand.RELEASE:
        require(studio_expand.matches(enrolled, studio_expand.PROFILE_DIGEST), 'invalid_studio_expand_profile')
    if release == studio_ops.RELEASE:
        require(studio_ops.matches(enrolled, studio_ops.PROFILE_DIGEST), 'invalid_studio_ops_profile')
    if release == studio_laravel.RELEASE:
        require(studio_laravel.matches(enrolled, studio_laravel.PROFILE_DIGEST), 'invalid_studio_laravel_profile')
    if release == hosting_quotes.RELEASE:
        require(hosting_quotes.matches(enrolled, hosting_quotes.PROFILE_DIGEST), 'invalid_hosting_quotes_profile')
    if release == hosting_store.RELEASE:
        require(hosting_store.matches(enrolled, hosting_store.PROFILE_DIGEST), 'invalid_hosting_store_profile')
    if release == compute_guides.RELEASE:
        require(compute_guides.matches(enrolled, compute_guides.PROFILE_DIGEST), 'invalid_compute_guides_profile')
    if release == vps_identity.RELEASE:
        require(vps_identity.matches(enrolled, vps_identity.PROFILE_DIGEST), 'invalid_vps_identity_profile')
    if release == intl_crypto_vps.RELEASE:
        require(intl_crypto_vps.matches(enrolled, intl_crypto_vps.PROFILE_DIGEST), 'invalid_intl_crypto_vps_profile')
    if release == vps_comparison.RELEASE:
        require(vps_comparison.matches(enrolled, vps_comparison.PROFILE_DIGEST), 'invalid_vps_comparison_profile')
    if release == gpu_comfy_full.RELEASE:
        require(gpu_comfy_full.matches(enrolled, gpu_comfy_full.PROFILE_DIGEST), 'invalid_gpu_comfy_full_profile')
    if release == mcp_consent.RELEASE:
        require(mcp_consent.matches(enrolled, mcp_consent.PROFILE_DIGEST), 'invalid_mcp_consent_profile')
    if release == admin_radar.RELEASE:
        require(admin_radar.matches(enrolled, admin_radar.PROFILE_DIGEST), 'invalid_admin_radar_profile')
    if release == storage_box_access.RELEASE:
        require(storage_box_access.matches(enrolled, storage_box_access.PROFILE_DIGEST), 'invalid_storage_box_access_profile')
    if release == storage_box_preview.RELEASE:
        require(storage_box_preview.matches(enrolled, storage_box_preview.PROFILE_DIGEST), 'invalid_storage_box_preview_profile')
    if release == gpu_workspace.RELEASE:
        require(gpu_workspace.matches(enrolled, gpu_workspace.PROFILE_DIGEST), 'invalid_gpu_workspace_profile')
    if release == customer_panel.RELEASE:
        require(customer_panel.matches(enrolled, customer_panel.PROFILE_DIGEST), 'invalid_customer_panel_profile')
    if release in DOMAIN_CHECKOUT_RELEASES:
        require(enrolled == domain_registrant_profile(release), 'invalid_domain_checkout_profile')
    if release == reception_guide.RELEASE:
        require(reception_guide.matches(enrolled, reception_guide.PROFILE_DIGEST), 'invalid_reception_guide_profile')
    if release == reception_sales.RELEASE:
        require(reception_sales.matches(enrolled, reception_sales.PROFILE_DIGEST), 'invalid_reception_sales_profile')
    if release == reception_pin_session.RELEASE:
        require(reception_pin_session.matches(enrolled, reception_pin_session.PROFILE_DIGEST), 'invalid_reception_pin_session_profile')
    if release == reception_desk_login.RELEASE:
        require(reception_desk_login.matches(enrolled, reception_desk_login.PROFILE_DIGEST), 'invalid_reception_desk_login_profile')
    if release == reception_active_calls.RELEASE:
        require(reception_active_calls.matches(enrolled, reception_active_calls.PROFILE_DIGEST), 'invalid_reception_active_calls_profile')
    if release == reception_cdr.RELEASE:
        require(reception_cdr.matches(enrolled, reception_cdr.PROFILE_DIGEST), 'invalid_reception_cdr_profile')
    if release == reception_summary_report.RELEASE:
        require(reception_summary_report.matches(enrolled, reception_summary_report.PROFILE_DIGEST), 'invalid_reception_summary_report_profile')
    if release == reception_ring_fallback.RELEASE:
        require(reception_ring_fallback.matches(enrolled, reception_ring_fallback.PROFILE_DIGEST), 'invalid_reception_ring_fallback_profile')
    if release == reception_ring_preference.RELEASE:
        require(reception_ring_preference.matches(enrolled, reception_ring_preference.PROFILE_DIGEST), 'invalid_reception_ring_preference_profile')
    if release == finance_center.RELEASE:
        require(finance_center.matches(enrolled, finance_center.PROFILE_DIGEST), 'invalid_finance_center_profile')
    if release == workspace_motion.RELEASE:
        require(workspace_motion.matches(enrolled, workspace_motion.PROFILE_DIGEST), 'invalid_workspace_motion_profile')
    if release == service_workspaces.RELEASE:
        require(service_workspaces.matches(enrolled, service_workspaces.PROFILE_DIGEST), 'invalid_service_workspaces_profile')
    if release == domain_console.RELEASE:
        require(domain_console.matches(enrolled, domain_console.PROFILE_DIGEST), 'invalid_domain_console_profile')
    if release == domain_premium.RELEASE:
        require(domain_premium.matches(enrolled, domain_premium.PROFILE_DIGEST), 'invalid_domain_premium_profile')
    if release == finance_tax_review.RELEASE:
        require(finance_tax_review.matches(enrolled, finance_tax_review.PROFILE_DIGEST), 'invalid_finance_tax_review_profile')
    if release == finance_sidebar.RELEASE:
        require(finance_sidebar.matches(enrolled, finance_sidebar.PROFILE_DIGEST), 'invalid_finance_sidebar_profile')
    if release == otp_bale.RELEASE:
        require(otp_bale.matches(enrolled, otp_bale.PROFILE_DIGEST), 'invalid_otp_bale_profile')
    if release == flow_route.RELEASE:
        require(flow_route.matches(enrolled, flow_route.PROFILE_DIGEST), 'invalid_flow_route_profile')
    if release == tool_labels.RELEASE:
        require(tool_labels.matches(enrolled, tool_labels.PROFILE_DIGEST), 'invalid_tool_labels_profile')
    if release == tool_suite.RELEASE:
        require(tool_suite.matches(enrolled, tool_suite.PROFILE_DIGEST), 'invalid_tool_suite_profile')
    if release == speedtest_transfer.RELEASE:
        require(speedtest_transfer.matches(enrolled, speedtest_transfer.PROFILE_DIGEST), 'invalid_speedtest_transfer_profile')
    if release == remote_pagespeed.RELEASE:
        require(remote_pagespeed.matches(enrolled, remote_pagespeed.PROFILE_DIGEST), 'invalid_remote_pagespeed_profile')
    if release == tool_accuracy.RELEASE:
        require(tool_accuracy.matches(enrolled, tool_accuracy.PROFILE_DIGEST), 'invalid_tool_accuracy_profile')
    if release == tool_insights.RELEASE:
        require(tool_insights.matches(enrolled, tool_insights.PROFILE_DIGEST), 'invalid_tool_insights_profile')
    if release == trading_vps.RELEASE:
        require(trading_vps.matches(enrolled, trading_vps.PROFILE_DIGEST), 'invalid_trading_vps_profile')
    if release == gpu_access.RELEASE:
        require(gpu_access.matches(enrolled, gpu_access.PROFILE_DIGEST), 'invalid_gpu_access_profile')
    if release == language_parity.RELEASE:
        require(language_parity.matches(enrolled, language_parity.PROFILE_DIGEST), 'invalid_language_parity_profile')
    if release == robot_auction.RELEASE:
        require(robot_auction.matches(enrolled, robot_auction.PROFILE_DIGEST), 'invalid_robot_auction_profile')
    if release == checkout_direct.RELEASE:
        require(checkout_direct.matches(enrolled, checkout_direct.PROFILE_DIGEST), 'invalid_checkout_direct_profile')
    if release == region_direct.RELEASE:
        require(region_direct.matches(enrolled, region_direct.PROFILE_DIGEST), 'invalid_region_direct_profile')
    if release == gex_direct.RELEASE:
        require(gex_direct.matches(enrolled, gex_direct.PROFILE_DIGEST), 'invalid_gex_direct_profile')
    if release == gex_lifecycle.RELEASE:
        require(gex_lifecycle.matches(enrolled, gex_lifecycle.PROFILE_DIGEST), 'invalid_gex_lifecycle_profile')
    if release == gex_store.RELEASE:
        require(gex_store.matches(enrolled, gex_store.PROFILE_DIGEST), 'invalid_gex_store_profile')
    if release == robot_login.RELEASE:
        require(robot_login.matches(enrolled, robot_login.PROFILE_DIGEST), 'invalid_robot_login_profile')
    if release == sales_guide.RELEASE:
        require(sales_guide.matches(enrolled, sales_guide.PROFILE_DIGEST), 'invalid_sales_guide_profile')
    if release == parts_rental.RELEASE:
        require(parts_rental.matches(enrolled, parts_rental.PROFILE_DIGEST), 'invalid_parts_rental_profile')
    if release == storage_login.RELEASE:
        require(storage_login.matches(enrolled, storage_login.PROFILE_DIGEST), 'invalid_storage_login_profile')
    if release == vps_pair.RELEASE:
        require(vps_pair.matches(enrolled, vps_pair.PROFILE_DIGEST), 'invalid_vps_pair_profile')
    if release == hourly_cards.RELEASE:
        require(hourly_cards.matches(enrolled, hourly_cards.PROFILE_DIGEST), 'invalid_hourly_cards_profile')
    if release == vps_picker.RELEASE:
        require(vps_picker.matches(enrolled, vps_picker.PROFILE_DIGEST), 'invalid_vps_picker_profile')
    if release == hosting_login.RELEASE:
        require(hosting_login.matches(enrolled, hosting_login.PROFILE_DIGEST), 'invalid_hosting_login_profile')
    if release == flow_health.RELEASE:
        require(flow_health.matches(enrolled, flow_health.PROFILE_DIGEST), 'invalid_flow_health_profile')
    if release == birthday_live.RELEASE:
        require(birthday_live.matches(enrolled, birthday_live.PROFILE_DIGEST), 'invalid_birthday_live_profile')
    if release == urmia_otp.RELEASE:
        require(urmia_otp.matches(enrolled, urmia_otp.PROFILE_DIGEST), 'invalid_urmia_otp_profile')
    if release == iran_storage.RELEASE:
        require(iran_storage.matches(enrolled, iran_storage.PROFILE_DIGEST), 'invalid_iran_storage_profile')
    if release == iran_edge.RELEASE:
        require(iran_edge.matches(enrolled, iran_edge.PROFILE_DIGEST), 'invalid_iran_edge_profile')
    if release == iran_hub.RELEASE:
        require(iran_hub.matches(enrolled, iran_hub.PROFILE_DIGEST), 'invalid_iran_hub_profile')
    if release == iran_offers.RELEASE:
        require(iran_offers.matches(enrolled, iran_offers.PROFILE_DIGEST), 'invalid_iran_offers_profile')
    if release == araz_triage.RELEASE:
        require(araz_triage.matches(enrolled, araz_triage.PROFILE_DIGEST), 'invalid_araz_triage_profile')
    if release == araz_cases.RELEASE:
        require(araz_cases.matches(enrolled, araz_cases.PROFILE_DIGEST), 'invalid_araz_cases_profile')
    if release == araz_queuebrief.RELEASE:
        require(araz_queuebrief.matches(enrolled, araz_queuebrief.PROFILE_DIGEST), 'invalid_araz_queuebrief_profile')
    if release == araz_supervision.RELEASE:
        require(araz_supervision.matches(enrolled, araz_supervision.PROFILE_DIGEST), 'invalid_araz_supervision_profile')
    if release == araz_gateway.RELEASE:
        require(araz_gateway.matches(enrolled, araz_gateway.PROFILE_DIGEST), 'invalid_araz_gateway_profile')
    if release == araz_studio.RELEASE:
        require(araz_studio.matches(enrolled, araz_studio.PROFILE_DIGEST), 'invalid_araz_studio_profile')
    if release == araz_route.RELEASE:
        require(araz_route.matches(enrolled, araz_route.PROFILE_DIGEST), 'invalid_araz_route_profile')
    if release == araz_flow.RELEASE:
        require(araz_flow.matches(enrolled, araz_flow.PROFILE_DIGEST), 'invalid_araz_flow_profile')
    if release == araz_chat.RELEASE:
        require(araz_chat.matches(enrolled, araz_chat.PROFILE_DIGEST), 'invalid_araz_chat_profile')
    if release == araz_marketing.RELEASE:
        require(araz_marketing.matches(enrolled, araz_marketing.PROFILE_DIGEST), 'invalid_araz_marketing_profile')
    if release == araz_insight.RELEASE:
        require(araz_insight.matches(enrolled, araz_insight.PROFILE_DIGEST), 'invalid_araz_insight_profile')
    if release == araz_quality.RELEASE:
        require(araz_quality.matches(enrolled, araz_quality.PROFILE_DIGEST), 'invalid_araz_quality_profile')
    if release == araz_metrics.RELEASE:
        require(araz_metrics.matches(enrolled, araz_metrics.PROFILE_DIGEST), 'invalid_araz_metrics_profile')
    if release == araz_coach.RELEASE:
        require(araz_coach.matches(enrolled, araz_coach.PROFILE_DIGEST), 'invalid_araz_coach_profile')
    if release == araz_org.RELEASE:
        require(araz_org.matches(enrolled, araz_org.PROFILE_DIGEST), 'invalid_araz_org_profile')
    if release == araz_infra.RELEASE:
        require(araz_infra.matches(enrolled, araz_infra.PROFILE_DIGEST), 'invalid_araz_infra_profile')
    if release == aeza_sales.RELEASE:
        require(aeza_sales.matches(enrolled, aeza_sales.PROFILE_DIGEST), 'invalid_aeza_sales_profile')
    if release == customer_crm.RELEASE:
        require(customer_crm.matches(enrolled, customer_crm.PROFILE_DIGEST), 'invalid_customer_crm_profile')
    if release == managed_cloud_ledger.RELEASE:
        require(managed_cloud_ledger.matches(enrolled, managed_cloud_ledger.PROFILE_DIGEST), 'invalid_managed_cloud_ledger_profile')
    if release == visitor_language.RELEASE:
        require(visitor_language.matches(enrolled, visitor_language.PROFILE_DIGEST), 'invalid_visitor_language_profile')
    if release == growth_history.RELEASE:
        require(growth_history.matches(enrolled, growth_history.PROFILE_DIGEST), 'invalid_growth_history_profile')
    if release == admin_email_mobile.RELEASE:
        require(admin_email_mobile.matches(enrolled, admin_email_mobile.PROFILE_DIGEST), 'invalid_admin_email_mobile_profile')
    if release == purchase_review.RELEASE:
        require(purchase_review.matches(enrolled, purchase_review.PROFILE_DIGEST), 'invalid_purchase_review_profile')
    if release == admin_desk_polish.RELEASE:
        require(admin_desk_polish.matches(enrolled, admin_desk_polish.PROFILE_DIGEST), 'invalid_admin_desk_polish_profile')
    if release == admin_desk.RELEASE:
        require(admin_desk.matches(enrolled, admin_desk.PROFILE_DIGEST), 'invalid_admin_desk_profile')
    if release == market_desk.RELEASE:
        require(market_desk.matches(enrolled, market_desk.PROFILE_DIGEST), 'invalid_market_desk_profile')
    if release == hosting_renewal.RELEASE:
        require(hosting_renewal.matches(enrolled, hosting_renewal.PROFILE_DIGEST), 'invalid_hosting_renewal_profile')
    if release == renewal_cost.RELEASE:
        require(renewal_cost.matches(enrolled, renewal_cost.PROFILE_DIGEST), 'invalid_renewal_cost_profile')
    if release == renewal_card.RELEASE:
        require(renewal_card.matches(enrolled, renewal_card.PROFILE_DIGEST), 'invalid_renewal_card_profile')
    if release == domain_lookup_exact.RELEASE:
        require(domain_lookup_exact.matches(enrolled, domain_lookup_exact.PROFILE_DIGEST), 'invalid_domain_lookup_exact_profile')
    if release == finance_mobile.RELEASE:
        require(finance_mobile.matches(enrolled, finance_mobile.PROFILE_DIGEST), 'invalid_finance_mobile_profile')
    if release == domain_lookup.RELEASE:
        require(domain_lookup.matches(enrolled, domain_lookup.PROFILE_DIGEST), 'invalid_domain_lookup_profile')
    if release == aeza_suspension.RELEASE:
        require(aeza_suspension.matches(enrolled, aeza_suspension.PROFILE_DIGEST), 'invalid_aeza_suspension_profile')
    if release == reception_caller_name.RELEASE:
        require(reception_caller_name.matches(enrolled, reception_caller_name.PROFILE_DIGEST), 'invalid_reception_caller_name_profile')
    if release == reception_corporate.RELEASE:
        require(reception_corporate.matches(enrolled, reception_corporate.PROFILE_DIGEST), 'invalid_reception_corporate_profile')
    if release == reception_gpu_capacity.RELEASE:
        require(reception_gpu_capacity.matches(enrolled, reception_gpu_capacity.PROFILE_DIGEST), 'invalid_reception_gpu_capacity_profile')
    if release == reception_playback.RELEASE:
        require(reception_playback.matches(enrolled, reception_playback.PROFILE_DIGEST), 'invalid_reception_playback_profile')
    if release == reception_greeting.RELEASE:
        require(reception_greeting.matches(enrolled, reception_greeting.PROFILE_DIGEST), 'invalid_reception_greeting_profile')
    if release == reception_recordings.RELEASE:
        require(reception_recordings.matches(enrolled, reception_recordings.PROFILE_DIGEST), 'invalid_reception_recordings_profile')
    if release == reception_fullscreen.RELEASE:
        require(reception_fullscreen.matches(enrolled, reception_fullscreen.PROFILE_DIGEST), 'invalid_reception_fullscreen_profile')
    if release == reception_araz.RELEASE:
        require(reception_araz.matches(enrolled, reception_araz.PROFILE_DIGEST), 'invalid_reception_araz_profile')
    if release == contact_menu.RELEASE:
        require(contact_menu.matches(enrolled, contact_menu.PROFILE_DIGEST), 'invalid_contact_menu_profile')
    if release == contact_menu_fixed.RELEASE:
        require(contact_menu_fixed.matches(enrolled, contact_menu_fixed.PROFILE_DIGEST), 'invalid_contact_menu_fixed_profile')
    if release == python_hosting_menu.RELEASE:
        require(python_hosting_menu.matches(enrolled, python_hosting_menu.PROFILE_DIGEST), 'invalid_python_hosting_menu_profile')
    if release == python_hosting_catalog.RELEASE:
        require(python_hosting_catalog.matches(enrolled, python_hosting_catalog.PROFILE_DIGEST), 'invalid_python_hosting_catalog_profile')
    if release == python_fit_localization.RELEASE:
        require(python_fit_localization.matches(enrolled, python_fit_localization.PROFILE_DIGEST), 'invalid_python_fit_localization_profile')
    if release == python_domain_links.RELEASE:
        require(python_domain_links.matches(enrolled, python_domain_links.PROFILE_DIGEST), 'invalid_python_domain_links_profile')
    if release == careers_menu_languages.RELEASE:
        require(careers_menu_languages.matches(enrolled, careers_menu_languages.PROFILE_DIGEST), 'invalid_careers_menu_languages_profile')
    if release == careers_role_sync.RELEASE:
        require(careers_role_sync.matches(enrolled, careers_role_sync.PROFILE_DIGEST), 'invalid_careers_role_sync_profile')
    if release == about_menu_languages.RELEASE:
        require(about_menu_languages.matches(enrolled, about_menu_languages.PROFILE_DIGEST), 'invalid_about_menu_languages_profile')
    if release == python_domain_mobile.RELEASE:
        require(python_domain_mobile.matches(enrolled, python_domain_mobile.PROFILE_DIGEST), 'invalid_python_domain_mobile_profile')
    if release == menu_cpu_labels.RELEASE:
        require(menu_cpu_labels.matches(enrolled, menu_cpu_labels.PROFILE_DIGEST), 'invalid_menu_cpu_labels_profile')
    if release == menu_server_catalog.RELEASE:
        require(menu_server_catalog.matches(enrolled, menu_server_catalog.PROFILE_DIGEST), 'invalid_menu_server_catalog_profile')
    if release == localized_details.RELEASE:
        require(localized_details.matches(enrolled, localized_details.PROFILE_DIGEST), 'invalid_localized_details_profile')
    if release == incident_reliability.RELEASE:
        require(incident_reliability.matches(enrolled, incident_reliability.PROFILE_DIGEST), 'invalid_incident_reliability_profile')
    if release == cloud_prevention.RELEASE:
        require(cloud_prevention.matches(enrolled, cloud_prevention.PROFILE_DIGEST), 'invalid_cloud_prevention_profile')
    if release == fleet_editorial.RELEASE:
        require(fleet_editorial.matches(enrolled, fleet_editorial.PROFILE_DIGEST), 'invalid_fleet_editorial_profile')
    if release == vpstc_live_rate.RELEASE:
        require(vpstc_live_rate.matches(enrolled, vpstc_live_rate.PROFILE_DIGEST), 'invalid_vpstc_live_rate_profile')
    if release == supplier_watch.RELEASE:
        require(supplier_watch.matches(enrolled, supplier_watch.PROFILE_DIGEST), 'invalid_supplier_watch_profile')
    if release == vpstc_reconcile.RELEASE:
        require(vpstc_reconcile.matches(enrolled, vpstc_reconcile.PROFILE_DIGEST), 'invalid_vpstc_reconcile_profile')
    if release == cloud_cost_watch.RELEASE:
        require(cloud_cost_watch.matches(enrolled, cloud_cost_watch.PROFILE_DIGEST), 'invalid_cloud_cost_watch_profile')
    if release == aeza_paid_renewal.RELEASE:
        require(aeza_paid_renewal.matches(enrolled, aeza_paid_renewal.PROFILE_DIGEST), 'invalid_aeza_paid_renewal_profile')
    if release == account_languages.RELEASE:
        require(account_languages.matches(enrolled, account_languages.PROFILE_DIGEST), 'invalid_account_languages_profile')
    if release == account_dictionaries.RELEASE:
        require(account_dictionaries.matches(enrolled, account_dictionaries.PROFILE_DIGEST), 'invalid_account_dictionaries_profile')
    if release == panel_menu.RELEASE:
        require(panel_menu.matches(enrolled, panel_menu.PROFILE_DIGEST), 'invalid_panel_menu_profile')
    if release == auth_language.RELEASE:
        require(auth_language.matches(enrolled, auth_language.PROFILE_DIGEST), 'invalid_auth_language_profile')
    if release == checkout_language.RELEASE:
        require(checkout_language.matches(enrolled, checkout_language.PROFILE_DIGEST), 'invalid_checkout_language_profile')
    if release == store_language.RELEASE:
        require(store_language.matches(enrolled, store_language.PROFILE_DIGEST), 'invalid_store_language_profile')
    if release == iran_catalog_switch.RELEASE:
        require(iran_catalog_switch.matches(enrolled, iran_catalog_switch.PROFILE_DIGEST), 'invalid_iran_catalog_switch_profile')
    if release == arvan_guest_telemetry.RELEASE:
        require(arvan_guest_telemetry.matches(enrolled, arvan_guest_telemetry.PROFILE_DIGEST), 'invalid_arvan_guest_telemetry_profile')
    if release == aeza_renewal_watch.RELEASE:
        require(aeza_renewal_watch.matches(enrolled, aeza_renewal_watch.PROFILE_DIGEST), 'invalid_aeza_renewal_watch_profile')
    if release == translated_reading_index.RELEASE:
        require(translated_reading_index.matches(enrolled, translated_reading_index.PROFILE_DIGEST), 'invalid_translated_reading_index_profile')
    if release == editorial_localization.RELEASE:
        require(editorial_localization.matches(enrolled, editorial_localization.PROFILE_DIGEST), 'invalid_editorial_localization_profile')
    if release == menu_hardware_transfer.RELEASE:
        require(menu_hardware_transfer.matches(enrolled, menu_hardware_transfer.PROFILE_DIGEST), 'invalid_menu_hardware_transfer_profile')
    if release == menu_tools_solutions.RELEASE:
        require(menu_tools_solutions.matches(enrolled, menu_tools_solutions.PROFILE_DIGEST), 'invalid_menu_tools_solutions_profile')
    if release == menu_products.RELEASE:
        require(menu_products.matches(enrolled, menu_products.PROFILE_DIGEST), 'invalid_menu_products_profile')
    if release == menu_country_storage.RELEASE:
        require(menu_country_storage.matches(enrolled, menu_country_storage.PROFILE_DIGEST), 'invalid_menu_country_storage_profile')
    if release == reception_ticket.RELEASE:
        require(reception_ticket.matches(enrolled, reception_ticket.PROFILE_DIGEST), 'invalid_reception_ticket_profile')
    if release == reception_web.RELEASE:
        require(reception_web.matches(enrolled, reception_web.PROFILE_DIGEST), 'invalid_reception_runtime_profile')
    if release == reception.RELEASE:
        require(reception.matches(enrolled, reception.PROFILE_DIGEST), 'invalid_reception_profile')
    if release == ARAZ_ADMIN_RELEASE:
        validate_araz_admin_profile(enrolled)
    if release == PUBLIC_FOLLOWUP_RELEASE:
        validate_public_followup_profile(enrolled)
    if release in SHARED_HOME_RELEASES:
        validate_shared_home_profile(enrolled)
    if release in DICTIONARY_RELEASES:
        validate_dictionary_profile(enrolled)
    if release == SEO_MAIL_RELEASE:
        validate_seo_mail_profile(enrolled)
    if release == SEO_KB_RELEASE:
        validate_seo_kb_profile(enrolled)
    if release in SEO_COMMERCIAL_RELEASES:
        validate_seo_commercial_profile(enrolled)
    if release == IRAN_CATALOG_RELEASE:
        validate_iran_catalog_profile(enrolled)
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
    elif release in PARTS_PAGE_RELEASES:
        validate_parts_page_profile(enrolled)
    elif release == REFUND_HISTORY_RELEASE:
        validate_refund_history_profile(enrolled)
    elif release in CLOUD_STORE_LIVE_RELEASES:
        validate_cloud_store_live_profile(enrolled)
    elif release in SNAPPPAY_RELEASES:
        validate_snapppay_profile(enrolled)
    elif release in HOURLY_VPS_RELEASES:
        validate_hourly_vps_profile(enrolled)
    elif release == REFUND_CREDIT_NETTING_RELEASE:
        validate_refund_credit_netting_profile(enrolled)
    elif release in COMMUNITY_BACKEND_RELEASES:
        require(enrolled == community_backend_profile(enrolled['release']), 'invalid_community_backend_profile')
    elif release == CLOUD_QUEUE_RELEASE:
        validate_cloud_queue_profile(enrolled)
    elif release == JALALI_CONVERTER_RELEASE:
        validate_jalali_converter_profile(enrolled)
    if release == ANALYTICS_WALLET_RELEASE:
        validate_analytics_wallet_profile(enrolled)
    if release == CLOSED_GPU_AUDIT:
        validate_closed_gpu_audit_profile(enrolled)
    return enrolled


def integration_destination(path):
    # The public CSS is served by cPanel, not by Laravel's private app tree.
    if path == 'public/assets/css/international-market-shared.css':
        return 'public_html/'+path.removeprefix('public/')
    return 'servernet_app/'+path


def validate_integration_profile(enrolled):
    require(isinstance(enrolled, dict)
            and set(enrolled) == {'release', 'repository', 'manifest_commit', 'git_source_commit',
                                  'manifest_sha256', 'overlay_sha256', 'git_blobs'}
            and enrolled['release'] == INTEGRATION_RELEASE
            and enrolled['repository'] == 'servernetir/server', 'invalid_integration_profile')
    for key, size in (('manifest_commit', 40), ('git_source_commit', 40),
                      ('manifest_sha256', 64), ('overlay_sha256', 64)):
        require(isinstance(enrolled[key], str)
                and re.fullmatch('[0-9a-f]{'+str(size)+'}', enrolled[key]), 'invalid_integration_pin')
    pins = enrolled['git_blobs']
    require(isinstance(pins, list) and len(pins) == len(INTEGRATION_PATHS), 'unexpected_integration_scope')
    for pinned, (path, _) in zip(pins, INTEGRATION_PATHS, strict=True):
        require(isinstance(pinned, dict) and set(pinned) == {'source', 'destination', 'sha256'}
                and pinned['source'] == 'website/'+path
                and pinned['destination'] == integration_destination(path)
                and isinstance(pinned['sha256'], str) and re.fullmatch('[0-9a-f]{64}', pinned['sha256']),
                'unexpected_integration_pin')


def validate_localization_profile(enrolled):
    require(isinstance(enrolled, dict)
            and set(enrolled) == {'release', 'repository', 'manifest_commit', 'git_source_commit',
                                  'manifest_sha256', 'overlay_sha256', 'git_blobs'}
            and enrolled['release'] in LOCALIZATION_PATHS
            and enrolled['repository'] == 'servernetir/server', 'invalid_localization_profile')
    for key, size in (('manifest_commit', 40), ('git_source_commit', 40),
                      ('manifest_sha256', 64), ('overlay_sha256', 64)):
        require(isinstance(enrolled[key], str)
                and re.fullmatch('[0-9a-f]{'+str(size)+'}', enrolled[key]), 'invalid_localization_pin')
    paths = LOCALIZATION_PATHS[enrolled['release']]
    pins = enrolled['git_blobs']
    require(isinstance(pins, list) and len(pins) == len(paths), 'unexpected_localization_scope')
    for pinned, (path, _) in zip(pins, paths, strict=True):
        require(isinstance(pinned, dict) and set(pinned) == {'source', 'destination', 'sha256'}
                and pinned['source'] == 'website/'+path
                and pinned['destination'] == 'servernet_app/'+path
                and isinstance(pinned['sha256'], str) and re.fullmatch('[0-9a-f]{64}', pinned['sha256']),
                'unexpected_localization_pin')


def browser_push_destination(path):
    if path.startswith('public/'):
        return 'public_html/'+path.removeprefix('public/')
    return 'servernet_app/'+path


def validate_browser_push_profile(enrolled):
    require(isinstance(enrolled, dict)
            and set(enrolled) == {'release', 'repository', 'manifest_commit', 'git_source_commit',
                                  'manifest_sha256', 'overlay_sha256', 'git_blobs'}
            and enrolled['release'] in BROWSER_PUSH_PATHS
            and enrolled['repository'] == 'servernetir/server', 'invalid_browser_push_profile')
    for key, size in (('manifest_commit', 40), ('git_source_commit', 40),
                      ('manifest_sha256', 64), ('overlay_sha256', 64)):
        require(isinstance(enrolled[key], str)
                and re.fullmatch('[0-9a-f]{'+str(size)+'}', enrolled[key]), 'invalid_browser_push_pin')
    paths = BROWSER_PUSH_PATHS[enrolled['release']]
    pins = enrolled['git_blobs']
    require(isinstance(pins, list) and len(pins) == len(paths), 'unexpected_browser_push_scope')
    for pinned, (path, _) in zip(pins, paths, strict=True):
        require(isinstance(pinned, dict) and set(pinned) == {'source', 'destination', 'sha256'}
                and pinned['source'] == 'website/'+path
                and pinned['destination'] == browser_push_destination(path)
                and isinstance(pinned['sha256'], str) and re.fullmatch('[0-9a-f]{64}', pinned['sha256']),
                'unexpected_browser_push_pin')


def validate_brain_audit_profile(enrolled):
    require(isinstance(enrolled, dict)
            and set(enrolled) == {'release', 'repository', 'manifest_commit', 'git_source_commit',
                                  'manifest_sha256', 'overlay_sha256', 'git_blobs'}
            and enrolled['release'] == BRAIN_AUDIT_RELEASE
            and enrolled['repository'] == 'servernetir/server', 'invalid_brain_audit_profile')
    for name, size in (('manifest_commit', 40), ('git_source_commit', 40),
                       ('manifest_sha256', 64), ('overlay_sha256', 64)):
        require(isinstance(enrolled[name], str)
                and re.fullmatch('[0-9a-f]{'+str(size)+'}', enrolled[name]), 'invalid_brain_audit_pin')
    pins = enrolled['git_blobs']
    require(isinstance(pins, list) and len(pins) == len(BRAIN_AUDIT_PATHS), 'unexpected_brain_audit_scope')
    for pin, (source, destination, _) in zip(pins, BRAIN_AUDIT_PATHS, strict=True):
        require(isinstance(pin, dict) and set(pin) == {'source', 'destination', 'sha256'}
                and pin['source'] == source and pin['destination'] == destination
                and isinstance(pin['sha256'], str) and re.fullmatch('[0-9a-f]{64}', pin['sha256']),
                'unexpected_brain_audit_pin')


def validate_seo_discovery_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == seo_discovery_profile(),
            'unexpected_seo_discovery_profile')


def validate_gpu_public_prices_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == gpu_public_prices_profile(),
            'unexpected_gpu_public_prices_profile')


def validate_gpu_storage_faq_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == gpu_storage_faq_profile(),
            'unexpected_gpu_storage_faq_profile')


def validate_crypto_hosting_core_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == crypto_hosting_core_profile(),
            'unexpected_crypto_hosting_core_profile')


def validate_gpu_followup_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in GPU_FOLLOWUP_RELEASES
            and enrolled == gpu_followup_profile(enrolled['release']),
            'unexpected_gpu_followup_profile')


def validate_seo_mail_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == seo_mail_profile(), 'unexpected_seo_mail_profile')


def validate_seo_kb_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == seo_kb_profile(), 'unexpected_seo_kb_profile')


def validate_seo_commercial_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in SEO_COMMERCIAL_RELEASES
            and enrolled == seo_commercial_profile(enrolled['release']),
            'unexpected_seo_commercial_profile')


def validate_iran_catalog_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == iran_catalog_profile(),
            'unexpected_iran_catalog_profile')


def validate_dictionary_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in DICTIONARY_RELEASES
            and enrolled == dictionary_profile(enrolled['release']),
            'unexpected_dictionary_completion_profile')


def validate_public_followup_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == public_followup_profile(),
            'unexpected_public_followup_profile')


def validate_shared_home_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in SHARED_HOME_RELEASES
            and enrolled == shared_home_profile(enrolled['release']),
            'unexpected_shared_home_profile')


def validate_gpu_preview_followup_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == gpu_preview_followup_profile(),
            'unexpected_gpu_preview_followup_profile')


def validate_gpu_compact_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == gpu_compact_profile(),
            'unexpected_gpu_compact_profile')


def validate_parts_page_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in PARTS_PAGE_RELEASES
            and enrolled == parts_page_profile(enrolled['release']),
            'unexpected_parts_page_profile')


def validate_cloud_store_live_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in CLOUD_STORE_LIVE_RELEASES
            and enrolled == cloud_store_live_profile(enrolled['release']),
            'unexpected_cloud_store_live_profile')


def validate_snapppay_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in SNAPPPAY_RELEASES
            and enrolled == snapppay_profile(enrolled['release']),
            'unexpected_snapppay_profile')


def validate_hourly_vps_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled.get('release') in HOURLY_VPS_RELEASES
            and enrolled == hourly_vps_profile(enrolled['release']),
            'unexpected_hourly_vps_profile')


def validate_refund_history_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == refund_history_profile(),
            'unexpected_refund_history_profile')


def validate_refund_credit_netting_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == refund_credit_netting_profile(),
            'unexpected_refund_credit_netting_profile')


def validate_cloud_queue_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == cloud_queue_profile(),
            'unexpected_cloud_queue_profile')


def validate_araz_admin_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == araz_admin_profile(),
            'unexpected_araz_admin_profile')


def validate_analytics_wallet_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == analytics_wallet_profile(),
            'unexpected_analytics_wallet_profile')


def validate_closed_gpu_audit_profile(enrolled):
    require(enrolled == closed_gpu_profile(), 'unexpected_closed_gpu_audit_profile')


def validate_jalali_converter_profile(enrolled):
    require(isinstance(enrolled, dict) and enrolled == jalali_converter_profile(),
            'unexpected_jalali_converter_profile')


def validate_scope(rows, enrolled):
    release = enrolled['release']
    require(isinstance(rows, list) and release in PROFILE_NAMES, 'unexpected_scope')
    if release in search_growth.ROUNDS:
        require(search_growth.matches(enrolled, search_growth.ROUNDS[release].profile)
                and search_growth.matches(rows, search_growth.ROUNDS[release].rows), 'invalid_search_growth_scope')
        return
    if release == mcp_integrations.RELEASE:
        require(mcp_integrations.matches(enrolled, mcp_integrations.PROFILE_DIGEST)
                and mcp_integrations.matches(rows, mcp_integrations.ROWS_DIGEST), 'invalid_mcp_integrations_scope')
        return
    if release == parts_store.RELEASE:
        require(parts_store.matches(enrolled, parts_store.PROFILE_DIGEST)
                and parts_store.matches(rows, parts_store.ROWS_DIGEST), 'invalid_parts_store_scope')
        return
    if release == parts_speed.RELEASE:
        require(parts_speed.matches(enrolled, parts_speed.PROFILE_DIGEST)
                and parts_speed.matches(rows, parts_speed.ROWS_DIGEST), 'invalid_parts_speed_scope')
        return
    if release == order_checks.RELEASE:
        require(order_checks.matches(enrolled, order_checks.PROFILE_DIGEST)
                and order_checks.matches(rows, order_checks.ROWS_DIGEST), 'invalid_order_checks_scope')
        return
    if release == studio_resources.RELEASE:
        require(studio_resources.matches(enrolled, studio_resources.PROFILE_DIGEST)
                and studio_resources.matches(rows, studio_resources.ROWS_DIGEST), 'invalid_studio_resources_scope')
        return
    if release == arvan_resume.RELEASE:
        require(arvan_resume.matches(enrolled, arvan_resume.PROFILE_DIGEST)
                and arvan_resume.matches(rows, arvan_resume.ROWS_DIGEST), 'invalid_arvan_resume_scope')
        return
    if release == arvan_continuity.RELEASE:
        require(arvan_continuity.matches(enrolled, arvan_continuity.PROFILE_DIGEST)
                and arvan_continuity.matches(rows, arvan_continuity.ROWS_DIGEST), 'invalid_arvan_continuity_scope')
        return
    if release == supplier_proof.RELEASE:
        require(supplier_proof.matches(enrolled, supplier_proof.PROFILE_DIGEST)
                and supplier_proof.matches(rows, supplier_proof.ROWS_DIGEST), 'invalid_supplier_proof_scope')
        return
    if release == supplier_grace.RELEASE:
        require(supplier_grace.matches(enrolled, supplier_grace.PROFILE_DIGEST)
                and supplier_grace.matches(rows, supplier_grace.ROWS_DIGEST), 'invalid_supplier_grace_scope')
        return
    if release == supplier_clock.RELEASE:
        require(supplier_clock.matches(enrolled, supplier_clock.PROFILE_DIGEST)
                and supplier_clock.matches(rows, supplier_clock.ROWS_DIGEST), 'invalid_supplier_clock_scope')
        return
    if release == managed_retention.RELEASE:
        require(managed_retention.matches(enrolled, managed_retention.PROFILE_DIGEST)
                and managed_retention.matches(rows, managed_retention.ROWS_DIGEST), 'invalid_managed_retention_scope')
        return
    if release == robot_inventory.RELEASE:
        require(robot_inventory.matches(enrolled, robot_inventory.PROFILE_DIGEST)
                and robot_inventory.matches(rows, robot_inventory.ROWS_DIGEST), 'invalid_robot_inventory_scope')
        return
    if release == renewal_coverage.RELEASE:
        require(renewal_coverage.matches(enrolled, renewal_coverage.PROFILE_DIGEST)
                and renewal_coverage.matches(rows, renewal_coverage.ROWS_DIGEST), 'invalid_renewal_coverage_scope')
        return
    if release == store_cpu.RELEASE:
        require(store_cpu.matches(enrolled, store_cpu.PROFILE_DIGEST)
                and store_cpu.matches(rows, store_cpu.ROWS_DIGEST), 'invalid_store_cpu_scope')
        return
    if release == rc_directory.RELEASE:
        require(rc_directory.matches(enrolled, rc_directory.PROFILE_DIGEST)
                and rc_directory.matches(rows, rc_directory.ROWS_DIGEST), 'invalid_rc_directory_scope')
        return
    if release == license_studio.RELEASE:
        require(license_studio.matches(enrolled, license_studio.PROFILE_DIGEST)
                and license_studio.matches(rows, license_studio.ROWS_DIGEST), 'invalid_license_studio_scope')
        return
    if release == license_connect.RELEASE:
        require(license_connect.matches(enrolled, license_connect.PROFILE_DIGEST)
                and license_connect.matches(rows, license_connect.ROWS_DIGEST), 'invalid_license_connect_scope')
        return
    if release == crawl_budget.RELEASE:
        require(crawl_budget.matches(enrolled, crawl_budget.PROFILE_DIGEST)
                and crawl_budget.matches(rows, crawl_budget.ROWS_DIGEST), 'invalid_crawl_budget_scope')
        return
    if release == license_panel.RELEASE:
        require(license_panel.matches(enrolled, license_panel.PROFILE_DIGEST)
                and license_panel.matches(rows, license_panel.ROWS_DIGEST), 'invalid_license_panel_scope')
        return
    if release == license_sales.RELEASE:
        require(license_sales.matches(enrolled, license_sales.PROFILE_DIGEST)
                and license_sales.matches(rows, license_sales.ROWS_DIGEST), 'invalid_license_sales_scope')
        return
    if release == health_recovery.RELEASE:
        require(health_recovery.matches(enrolled, health_recovery.PROFILE_DIGEST)
                and health_recovery.matches(rows, health_recovery.ROWS_DIGEST), 'invalid_health_recovery_scope')
        return
    if release == guide_return_links.RELEASE:
        require(guide_return_links.matches(enrolled, guide_return_links.PROFILE_DIGEST)
                and guide_return_links.matches(rows, guide_return_links.ROWS_DIGEST), 'invalid_guide_return_links_scope')
        return
    if release == discord_guide.RELEASE:
        require(discord_guide.matches(enrolled, discord_guide.PROFILE_DIGEST)
                and discord_guide.matches(rows, discord_guide.ROWS_DIGEST), 'invalid_discord_guide_scope')
        return
    if release == ai_showcase.RELEASE:
        require(ai_showcase.matches(enrolled, ai_showcase.PROFILE_DIGEST)
                and ai_showcase.matches(rows, ai_showcase.ROWS_DIGEST), 'invalid_ai_showcase_scope')
        return
    if release == ai_locales.RELEASE:
        require(ai_locales.matches(enrolled, ai_locales.PROFILE_DIGEST)
                and ai_locales.matches(rows, ai_locales.ROWS_DIGEST), 'invalid_ai_locales_scope')
        return
    if release == birthday_card.RELEASE:
        require(birthday_card.matches(enrolled, birthday_card.PROFILE_DIGEST)
                and birthday_card.matches(rows, birthday_card.ROWS_DIGEST), 'invalid_birthday_card_scope')
        return
    if release == calendar_fit.RELEASE:
        require(calendar_fit.matches(enrolled, calendar_fit.PROFILE_DIGEST)
                and calendar_fit.matches(rows, calendar_fit.ROWS_DIGEST), 'invalid_calendar_fit_scope')
        return
    if release == tool_journeys.RELEASE:
        require(tool_journeys.matches(enrolled, tool_journeys.PROFILE_DIGEST)
                and tool_journeys.matches(rows, tool_journeys.ROWS_DIGEST), 'invalid_tool_journeys_scope')
        return
    if release == studio_publication.RELEASE:
        require(studio_publication.matches(enrolled, studio_publication.PROFILE_DIGEST)
                and studio_publication.matches(rows, studio_publication.ROWS_DIGEST), 'invalid_studio_publication_scope')
        return
    if release == studio_work.RELEASE:
        require(studio_work.matches(enrolled, studio_work.PROFILE_DIGEST)
                and studio_work.matches(rows, studio_work.ROWS_DIGEST), 'invalid_studio_work_scope')
        return
    if release == studio_assistant.RELEASE:
        require(studio_assistant.matches(enrolled, studio_assistant.PROFILE_DIGEST)
                and studio_assistant.matches(rows, studio_assistant.ROWS_DIGEST), 'invalid_studio_assistant_scope')
        return
    if release == bale_expense.RELEASE:
        require(bale_expense.matches(enrolled, bale_expense.PROFILE_DIGEST)
                and bale_expense.matches(rows, bale_expense.ROWS_DIGEST), 'invalid_bale_expense_scope')
        return
    if release == bale_resume.RELEASE:
        require(bale_resume.matches(enrolled, bale_resume.PROFILE_DIGEST)
                and bale_resume.matches(rows, bale_resume.ROWS_DIGEST), 'invalid_bale_resume_scope')
        return
    if release == studio_builder.RELEASE:
        require(studio_builder.matches(enrolled, studio_builder.PROFILE_DIGEST)
                and studio_builder.matches(rows, studio_builder.ROWS_DIGEST), 'invalid_studio_builder_scope')
        return
    if release == bale_frame.RELEASE:
        require(bale_frame.matches(enrolled, bale_frame.PROFILE_DIGEST)
                and bale_frame.matches(rows, bale_frame.ROWS_DIGEST), 'invalid_bale_frame_scope')
        return
    if release == bale_origin.RELEASE:
        require(bale_origin.matches(enrolled, bale_origin.PROFILE_DIGEST)
                and bale_origin.matches(rows, bale_origin.ROWS_DIGEST), 'invalid_bale_origin_scope')
        return
    if release == bale_hosts.RELEASE:
        require(bale_hosts.matches(enrolled, bale_hosts.PROFILE_DIGEST)
                and bale_hosts.matches(rows, bale_hosts.ROWS_DIGEST), 'invalid_bale_hosts_scope')
        return
    if release == bale_inline.RELEASE:
        require(bale_inline.matches(enrolled, bale_inline.PROFILE_DIGEST)
                and bale_inline.matches(rows, bale_inline.ROWS_DIGEST), 'invalid_bale_inline_scope')
        return
    if release == bale_studio.RELEASE:
        require(bale_studio.matches(enrolled, bale_studio.PROFILE_DIGEST)
                and bale_studio.matches(rows, bale_studio.ROWS_DIGEST), 'invalid_bale_studio_scope')
        return
    if release == studio_budget.RELEASE:
        require(studio_budget.matches(enrolled, studio_budget.PROFILE_DIGEST)
                and studio_budget.matches(rows, studio_budget.ROWS_DIGEST), 'invalid_studio_budget_scope')
        return
    if release == studio_expand.RELEASE:
        require(studio_expand.matches(enrolled, studio_expand.PROFILE_DIGEST)
                and studio_expand.matches(rows, studio_expand.ROWS_DIGEST), 'invalid_studio_expand_scope')
        return
    if release == studio_ops.RELEASE:
        require(studio_ops.matches(enrolled, studio_ops.PROFILE_DIGEST)
                and studio_ops.matches(rows, studio_ops.ROWS_DIGEST), 'invalid_studio_ops_scope')
        return
    if release == studio_laravel.RELEASE:
        require(studio_laravel.matches(enrolled, studio_laravel.PROFILE_DIGEST)
                and studio_laravel.matches(rows, studio_laravel.ROWS_DIGEST), 'invalid_studio_laravel_scope')
        return
    if release == hosting_quotes.RELEASE:
        require(hosting_quotes.matches(enrolled, hosting_quotes.PROFILE_DIGEST)
                and hosting_quotes.matches(rows, hosting_quotes.ROWS_DIGEST), 'invalid_hosting_quotes_scope')
        return
    if release == hosting_store.RELEASE:
        require(hosting_store.matches(enrolled, hosting_store.PROFILE_DIGEST)
                and hosting_store.matches(rows, hosting_store.ROWS_DIGEST), 'invalid_hosting_store_scope')
        return
    if release == compute_guides.RELEASE:
        require(compute_guides.matches(enrolled, compute_guides.PROFILE_DIGEST)
                and compute_guides.matches(rows, compute_guides.ROWS_DIGEST), 'invalid_compute_guides_scope')
        return
    if release == vps_identity.RELEASE:
        require(vps_identity.matches(enrolled, vps_identity.PROFILE_DIGEST)
                and vps_identity.matches(rows, vps_identity.ROWS_DIGEST), 'invalid_vps_identity_scope')
        return
    if release == intl_crypto_vps.RELEASE:
        require(intl_crypto_vps.matches(enrolled, intl_crypto_vps.PROFILE_DIGEST)
                and intl_crypto_vps.matches(rows, intl_crypto_vps.ROWS_DIGEST), 'invalid_intl_crypto_vps_scope')
        return
    if release == vps_comparison.RELEASE:
        require(vps_comparison.matches(enrolled, vps_comparison.PROFILE_DIGEST)
                and vps_comparison.matches(rows, vps_comparison.ROWS_DIGEST), 'invalid_vps_comparison_scope')
        return
    if release == gpu_comfy_full.RELEASE:
        require(gpu_comfy_full.matches(enrolled, gpu_comfy_full.PROFILE_DIGEST)
                and gpu_comfy_full.matches(rows, gpu_comfy_full.ROWS_DIGEST), 'invalid_gpu_comfy_full_scope')
        return
    if release == mcp_consent.RELEASE:
        require(mcp_consent.matches(enrolled, mcp_consent.PROFILE_DIGEST)
                and mcp_consent.matches(rows, mcp_consent.ROWS_DIGEST), 'invalid_mcp_consent_scope')
        return
    if release == admin_radar.RELEASE:
        require(admin_radar.matches(enrolled, admin_radar.PROFILE_DIGEST)
                and admin_radar.matches(rows, admin_radar.ROWS_DIGEST), 'invalid_admin_radar_scope')
        return
    if release == storage_box_access.RELEASE:
        require(storage_box_access.matches(enrolled, storage_box_access.PROFILE_DIGEST)
                and storage_box_access.matches(rows, storage_box_access.ROWS_DIGEST), 'invalid_storage_box_access_scope')
        return
    if release == storage_box_preview.RELEASE:
        require(storage_box_preview.matches(enrolled, storage_box_preview.PROFILE_DIGEST)
                and storage_box_preview.matches(rows, storage_box_preview.ROWS_DIGEST), 'invalid_storage_box_preview_scope')
        return
    if release == gpu_workspace.RELEASE:
        require(gpu_workspace.matches(enrolled, gpu_workspace.PROFILE_DIGEST)
                and gpu_workspace.matches(rows, gpu_workspace.ROWS_DIGEST), 'invalid_gpu_workspace_scope')
        return
    if release == customer_panel.RELEASE:
        require(customer_panel.matches(enrolled, customer_panel.PROFILE_DIGEST)
                and customer_panel.matches(rows, customer_panel.ROWS_DIGEST), 'invalid_customer_panel_scope')
        return
    if release in DOMAIN_CHECKOUT_RELEASES:
        require(enrolled == domain_registrant_profile(release) and rows == domain_registrant_rows(release),
                'invalid_domain_checkout_scope')
        return
    if release == reception_guide.RELEASE:
        require(reception_guide.matches(enrolled, reception_guide.PROFILE_DIGEST) and reception_guide.matches(rows, reception_guide.ROWS_DIGEST),
                'invalid_reception_guide_scope')
        return
    if release == reception_sales.RELEASE:
        require(reception_sales.matches(enrolled, reception_sales.PROFILE_DIGEST) and reception_sales.matches(rows, reception_sales.ROWS_DIGEST),
                'invalid_reception_sales_scope')
        return
    if release == reception_pin_session.RELEASE:
        require(reception_pin_session.matches(enrolled, reception_pin_session.PROFILE_DIGEST) and reception_pin_session.matches(rows, reception_pin_session.ROWS_DIGEST),
                'invalid_reception_pin_session_scope')
        return
    if release == reception_desk_login.RELEASE:
        require(reception_desk_login.matches(enrolled, reception_desk_login.PROFILE_DIGEST) and reception_desk_login.matches(rows, reception_desk_login.ROWS_DIGEST),
                'invalid_reception_desk_login_scope')
        return
    if release == reception_active_calls.RELEASE:
        require(reception_active_calls.matches(enrolled, reception_active_calls.PROFILE_DIGEST) and reception_active_calls.matches(rows, reception_active_calls.ROWS_DIGEST),
                'invalid_reception_active_calls_scope')
        return
    if release == reception_cdr.RELEASE:
        require(reception_cdr.matches(enrolled, reception_cdr.PROFILE_DIGEST) and reception_cdr.matches(rows, reception_cdr.ROWS_DIGEST),
                'invalid_reception_cdr_scope')
        return
    if release == reception_summary_report.RELEASE:
        require(reception_summary_report.matches(enrolled, reception_summary_report.PROFILE_DIGEST) and reception_summary_report.matches(rows, reception_summary_report.ROWS_DIGEST),
                'invalid_reception_summary_report_scope')
        return
    if release == reception_ring_fallback.RELEASE:
        require(reception_ring_fallback.matches(enrolled, reception_ring_fallback.PROFILE_DIGEST) and reception_ring_fallback.matches(rows, reception_ring_fallback.ROWS_DIGEST),
                'invalid_reception_ring_fallback_scope')
        return
    if release == reception_ring_preference.RELEASE:
        require(reception_ring_preference.matches(enrolled, reception_ring_preference.PROFILE_DIGEST) and reception_ring_preference.matches(rows, reception_ring_preference.ROWS_DIGEST),
                'invalid_reception_ring_preference_scope')
        return
    if release == finance_center.RELEASE:
        require(finance_center.matches(enrolled, finance_center.PROFILE_DIGEST) and finance_center.matches(rows, finance_center.ROWS_DIGEST),
                'invalid_finance_center_scope')
        return
    if release == workspace_motion.RELEASE:
        require(workspace_motion.matches(enrolled, workspace_motion.PROFILE_DIGEST) and workspace_motion.matches(rows, workspace_motion.ROWS_DIGEST),
                'invalid_workspace_motion_scope')
        return
    if release == service_workspaces.RELEASE:
        require(service_workspaces.matches(enrolled, service_workspaces.PROFILE_DIGEST) and service_workspaces.matches(rows, service_workspaces.ROWS_DIGEST),
                'invalid_service_workspaces_scope')
        return
    if release == domain_console.RELEASE:
        require(domain_console.matches(enrolled, domain_console.PROFILE_DIGEST) and domain_console.matches(rows, domain_console.ROWS_DIGEST),
                'invalid_domain_console_scope')
        return
    if release == domain_premium.RELEASE:
        require(domain_premium.matches(enrolled, domain_premium.PROFILE_DIGEST) and domain_premium.matches(rows, domain_premium.ROWS_DIGEST),
                'invalid_domain_premium_scope')
        return
    if release == finance_tax_review.RELEASE:
        require(finance_tax_review.matches(enrolled, finance_tax_review.PROFILE_DIGEST) and finance_tax_review.matches(rows, finance_tax_review.ROWS_DIGEST),
                'invalid_finance_tax_review_scope')
        return
    if release == finance_sidebar.RELEASE:
        require(finance_sidebar.matches(enrolled, finance_sidebar.PROFILE_DIGEST) and finance_sidebar.matches(rows, finance_sidebar.ROWS_DIGEST),
                'invalid_finance_sidebar_scope')
        return
    if release == otp_bale.RELEASE:
        require(otp_bale.matches(enrolled, otp_bale.PROFILE_DIGEST) and otp_bale.matches(rows, otp_bale.ROWS_DIGEST),
                'invalid_otp_bale_scope')
        return
    if release == flow_route.RELEASE:
        require(flow_route.matches(enrolled, flow_route.PROFILE_DIGEST) and flow_route.matches(rows, flow_route.ROWS_DIGEST),
                'invalid_flow_route_scope')
        return
    if release == tool_labels.RELEASE:
        require(tool_labels.matches(enrolled, tool_labels.PROFILE_DIGEST) and tool_labels.matches(rows, tool_labels.ROWS_DIGEST),
                'invalid_tool_labels_scope')
        return
    if release == tool_suite.RELEASE:
        require(tool_suite.matches(enrolled, tool_suite.PROFILE_DIGEST) and tool_suite.matches(rows, tool_suite.ROWS_DIGEST),
                'invalid_tool_suite_scope')
        return
    if release == speedtest_transfer.RELEASE:
        require(speedtest_transfer.matches(enrolled, speedtest_transfer.PROFILE_DIGEST) and speedtest_transfer.matches(rows, speedtest_transfer.ROWS_DIGEST),
                'invalid_speedtest_transfer_scope')
        return
    if release == remote_pagespeed.RELEASE:
        require(remote_pagespeed.matches(enrolled, remote_pagespeed.PROFILE_DIGEST) and remote_pagespeed.matches(rows, remote_pagespeed.ROWS_DIGEST),
                'invalid_remote_pagespeed_scope')
        return
    if release == tool_accuracy.RELEASE:
        require(tool_accuracy.matches(enrolled, tool_accuracy.PROFILE_DIGEST) and tool_accuracy.matches(rows, tool_accuracy.ROWS_DIGEST),
                'invalid_tool_accuracy_scope')
        return
    if release == tool_insights.RELEASE:
        require(tool_insights.matches(enrolled, tool_insights.PROFILE_DIGEST) and tool_insights.matches(rows, tool_insights.ROWS_DIGEST),
                'invalid_tool_insights_scope')
        return
    if release == trading_vps.RELEASE:
        require(trading_vps.matches(enrolled, trading_vps.PROFILE_DIGEST) and trading_vps.matches(rows, trading_vps.ROWS_DIGEST),
                'invalid_trading_vps_scope')
        return
    if release == gpu_access.RELEASE:
        require(gpu_access.matches(enrolled, gpu_access.PROFILE_DIGEST) and gpu_access.matches(rows, gpu_access.ROWS_DIGEST),
                'invalid_gpu_access_scope')
        return
    if release == language_parity.RELEASE:
        require(language_parity.matches(enrolled, language_parity.PROFILE_DIGEST) and language_parity.matches(rows, language_parity.ROWS_DIGEST),
                'invalid_language_parity_scope')
        return
    if release == robot_auction.RELEASE:
        require(robot_auction.matches(enrolled, robot_auction.PROFILE_DIGEST) and robot_auction.matches(rows, robot_auction.ROWS_DIGEST),
                'invalid_robot_auction_scope')
        return
    if release == checkout_direct.RELEASE:
        require(checkout_direct.matches(enrolled, checkout_direct.PROFILE_DIGEST) and checkout_direct.matches(rows, checkout_direct.ROWS_DIGEST),
                'invalid_checkout_direct_scope')
        return
    if release == region_direct.RELEASE:
        require(region_direct.matches(enrolled, region_direct.PROFILE_DIGEST) and region_direct.matches(rows, region_direct.ROWS_DIGEST),
                'invalid_region_direct_scope')
        return
    if release == gex_direct.RELEASE:
        require(gex_direct.matches(enrolled, gex_direct.PROFILE_DIGEST) and gex_direct.matches(rows, gex_direct.ROWS_DIGEST),
                'invalid_gex_direct_scope')
        return
    if release == gex_lifecycle.RELEASE:
        require(gex_lifecycle.matches(enrolled, gex_lifecycle.PROFILE_DIGEST) and gex_lifecycle.matches(rows, gex_lifecycle.ROWS_DIGEST),
                'invalid_gex_lifecycle_scope')
        return
    if release == gex_store.RELEASE:
        require(gex_store.matches(enrolled, gex_store.PROFILE_DIGEST) and gex_store.matches(rows, gex_store.ROWS_DIGEST),
                'invalid_gex_store_scope')
        return
    if release == robot_login.RELEASE:
        require(robot_login.matches(enrolled, robot_login.PROFILE_DIGEST) and robot_login.matches(rows, robot_login.ROWS_DIGEST),
                'invalid_robot_login_scope')
        return
    if release == sales_guide.RELEASE:
        require(sales_guide.matches(enrolled, sales_guide.PROFILE_DIGEST) and sales_guide.matches(rows, sales_guide.ROWS_DIGEST),
                'invalid_sales_guide_scope')
        return
    if release == parts_rental.RELEASE:
        require(parts_rental.matches(enrolled, parts_rental.PROFILE_DIGEST) and parts_rental.matches(rows, parts_rental.ROWS_DIGEST),
                'invalid_parts_rental_scope')
        return
    if release == storage_login.RELEASE:
        require(storage_login.matches(enrolled, storage_login.PROFILE_DIGEST) and storage_login.matches(rows, storage_login.ROWS_DIGEST),
                'invalid_storage_login_scope')
        return
    if release == vps_pair.RELEASE:
        require(vps_pair.matches(enrolled, vps_pair.PROFILE_DIGEST) and vps_pair.matches(rows, vps_pair.ROWS_DIGEST),
                'invalid_vps_pair_scope')
        return
    if release == hourly_cards.RELEASE:
        require(hourly_cards.matches(enrolled, hourly_cards.PROFILE_DIGEST) and hourly_cards.matches(rows, hourly_cards.ROWS_DIGEST),
                'invalid_hourly_cards_scope')
        return
    if release == vps_picker.RELEASE:
        require(vps_picker.matches(enrolled, vps_picker.PROFILE_DIGEST) and vps_picker.matches(rows, vps_picker.ROWS_DIGEST),
                'invalid_vps_picker_scope')
        return
    if release == hosting_login.RELEASE:
        require(hosting_login.matches(enrolled, hosting_login.PROFILE_DIGEST) and hosting_login.matches(rows, hosting_login.ROWS_DIGEST),
                'invalid_hosting_login_scope')
        return
    if release == flow_health.RELEASE:
        require(flow_health.matches(enrolled, flow_health.PROFILE_DIGEST) and flow_health.matches(rows, flow_health.ROWS_DIGEST),
                'invalid_flow_health_scope')
        return
    if release == birthday_live.RELEASE:
        require(birthday_live.matches(enrolled, birthday_live.PROFILE_DIGEST) and birthday_live.matches(rows, birthday_live.ROWS_DIGEST),
                'invalid_birthday_live_scope')
        return
    if release == urmia_otp.RELEASE:
        require(urmia_otp.matches(enrolled, urmia_otp.PROFILE_DIGEST) and urmia_otp.matches(rows, urmia_otp.ROWS_DIGEST),
                'invalid_urmia_otp_scope')
        return
    if release == iran_storage.RELEASE:
        require(iran_storage.matches(enrolled, iran_storage.PROFILE_DIGEST) and iran_storage.matches(rows, iran_storage.ROWS_DIGEST),
                'invalid_iran_storage_scope')
        return
    if release == iran_edge.RELEASE:
        require(iran_edge.matches(enrolled, iran_edge.PROFILE_DIGEST) and iran_edge.matches(rows, iran_edge.ROWS_DIGEST),
                'invalid_iran_edge_scope')
        return
    if release == iran_hub.RELEASE:
        require(iran_hub.matches(enrolled, iran_hub.PROFILE_DIGEST) and iran_hub.matches(rows, iran_hub.ROWS_DIGEST),
                'invalid_iran_hub_scope')
        return
    if release == iran_offers.RELEASE:
        require(iran_offers.matches(enrolled, iran_offers.PROFILE_DIGEST) and iran_offers.matches(rows, iran_offers.ROWS_DIGEST),
                'invalid_iran_offers_scope')
        return
    if release == araz_triage.RELEASE:
        require(araz_triage.matches(enrolled, araz_triage.PROFILE_DIGEST) and araz_triage.matches(rows, araz_triage.ROWS_DIGEST),
                'invalid_araz_triage_scope')
        return
    if release == araz_cases.RELEASE:
        require(araz_cases.matches(enrolled, araz_cases.PROFILE_DIGEST) and araz_cases.matches(rows, araz_cases.ROWS_DIGEST),
                'invalid_araz_cases_scope')
        return
    if release == araz_queuebrief.RELEASE:
        require(araz_queuebrief.matches(enrolled, araz_queuebrief.PROFILE_DIGEST) and araz_queuebrief.matches(rows, araz_queuebrief.ROWS_DIGEST),
                'invalid_araz_queuebrief_scope')
        return
    if release == araz_supervision.RELEASE:
        require(araz_supervision.matches(enrolled, araz_supervision.PROFILE_DIGEST) and araz_supervision.matches(rows, araz_supervision.ROWS_DIGEST),
                'invalid_araz_supervision_scope')
        return
    if release == araz_gateway.RELEASE:
        require(araz_gateway.matches(enrolled, araz_gateway.PROFILE_DIGEST) and araz_gateway.matches(rows, araz_gateway.ROWS_DIGEST),
                'invalid_araz_gateway_scope')
        return
    if release == araz_studio.RELEASE:
        require(araz_studio.matches(enrolled, araz_studio.PROFILE_DIGEST) and araz_studio.matches(rows, araz_studio.ROWS_DIGEST),
                'invalid_araz_studio_scope')
        return
    if release == araz_route.RELEASE:
        require(araz_route.matches(enrolled, araz_route.PROFILE_DIGEST) and araz_route.matches(rows, araz_route.ROWS_DIGEST),
                'invalid_araz_route_scope')
        return
    if release == araz_flow.RELEASE:
        require(araz_flow.matches(enrolled, araz_flow.PROFILE_DIGEST) and araz_flow.matches(rows, araz_flow.ROWS_DIGEST),
                'invalid_araz_flow_scope')
        return
    if release == araz_chat.RELEASE:
        require(araz_chat.matches(enrolled, araz_chat.PROFILE_DIGEST) and araz_chat.matches(rows, araz_chat.ROWS_DIGEST),
                'invalid_araz_chat_scope')
        return
    if release == araz_marketing.RELEASE:
        require(araz_marketing.matches(enrolled, araz_marketing.PROFILE_DIGEST) and araz_marketing.matches(rows, araz_marketing.ROWS_DIGEST),
                'invalid_araz_marketing_scope')
        return
    if release == araz_insight.RELEASE:
        require(araz_insight.matches(enrolled, araz_insight.PROFILE_DIGEST) and araz_insight.matches(rows, araz_insight.ROWS_DIGEST),
                'invalid_araz_insight_scope')
        return
    if release == araz_quality.RELEASE:
        require(araz_quality.matches(enrolled, araz_quality.PROFILE_DIGEST) and araz_quality.matches(rows, araz_quality.ROWS_DIGEST),
                'invalid_araz_quality_scope')
        return
    if release == araz_metrics.RELEASE:
        require(araz_metrics.matches(enrolled, araz_metrics.PROFILE_DIGEST) and araz_metrics.matches(rows, araz_metrics.ROWS_DIGEST),
                'invalid_araz_metrics_scope')
        return
    if release == araz_coach.RELEASE:
        require(araz_coach.matches(enrolled, araz_coach.PROFILE_DIGEST) and araz_coach.matches(rows, araz_coach.ROWS_DIGEST),
                'invalid_araz_coach_scope')
        return
    if release == araz_org.RELEASE:
        require(araz_org.matches(enrolled, araz_org.PROFILE_DIGEST) and araz_org.matches(rows, araz_org.ROWS_DIGEST),
                'invalid_araz_org_scope')
        return
    if release == araz_infra.RELEASE:
        require(araz_infra.matches(enrolled, araz_infra.PROFILE_DIGEST) and araz_infra.matches(rows, araz_infra.ROWS_DIGEST),
                'invalid_araz_infra_scope')
        return
    if release == aeza_sales.RELEASE:
        require(aeza_sales.matches(enrolled, aeza_sales.PROFILE_DIGEST) and aeza_sales.matches(rows, aeza_sales.ROWS_DIGEST),
                'invalid_aeza_sales_scope')
        return
    if release == customer_crm.RELEASE:
        require(customer_crm.matches(enrolled, customer_crm.PROFILE_DIGEST) and customer_crm.matches(rows, customer_crm.ROWS_DIGEST),
                'invalid_customer_crm_scope')
        return
    if release == managed_cloud_ledger.RELEASE:
        require(managed_cloud_ledger.matches(enrolled, managed_cloud_ledger.PROFILE_DIGEST) and managed_cloud_ledger.matches(rows, managed_cloud_ledger.ROWS_DIGEST),
                'invalid_managed_cloud_ledger_scope')
        return
    if release == visitor_language.RELEASE:
        require(visitor_language.matches(enrolled, visitor_language.PROFILE_DIGEST) and visitor_language.matches(rows, visitor_language.ROWS_DIGEST),
                'invalid_visitor_language_scope')
        return
    if release == growth_history.RELEASE:
        require(growth_history.matches(enrolled, growth_history.PROFILE_DIGEST) and growth_history.matches(rows, growth_history.ROWS_DIGEST),
                'invalid_growth_history_scope')
        return
    if release == admin_email_mobile.RELEASE:
        require(admin_email_mobile.matches(enrolled, admin_email_mobile.PROFILE_DIGEST) and admin_email_mobile.matches(rows, admin_email_mobile.ROWS_DIGEST),
                'invalid_admin_email_mobile_scope')
        return
    if release == purchase_review.RELEASE:
        require(purchase_review.matches(enrolled, purchase_review.PROFILE_DIGEST) and purchase_review.matches(rows, purchase_review.ROWS_DIGEST),
                'invalid_purchase_review_scope')
        return
    if release == admin_desk_polish.RELEASE:
        require(admin_desk_polish.matches(enrolled, admin_desk_polish.PROFILE_DIGEST) and admin_desk_polish.matches(rows, admin_desk_polish.ROWS_DIGEST),
                'invalid_admin_desk_polish_scope')
        return
    if release == admin_desk.RELEASE:
        require(admin_desk.matches(enrolled, admin_desk.PROFILE_DIGEST) and admin_desk.matches(rows, admin_desk.ROWS_DIGEST),
                'invalid_admin_desk_scope')
        return
    if release == market_desk.RELEASE:
        require(market_desk.matches(enrolled, market_desk.PROFILE_DIGEST) and market_desk.matches(rows, market_desk.ROWS_DIGEST),
                'invalid_market_desk_scope')
        return
    if release == hosting_renewal.RELEASE:
        require(hosting_renewal.matches(enrolled, hosting_renewal.PROFILE_DIGEST) and hosting_renewal.matches(rows, hosting_renewal.ROWS_DIGEST),
                'invalid_hosting_renewal_scope')
        return
    if release == renewal_cost.RELEASE:
        require(renewal_cost.matches(enrolled, renewal_cost.PROFILE_DIGEST) and renewal_cost.matches(rows, renewal_cost.ROWS_DIGEST),
                'invalid_renewal_cost_scope')
        return
    if release == renewal_card.RELEASE:
        require(renewal_card.matches(enrolled, renewal_card.PROFILE_DIGEST) and renewal_card.matches(rows, renewal_card.ROWS_DIGEST),
                'invalid_renewal_card_scope')
        return
    if release == domain_lookup_exact.RELEASE:
        require(domain_lookup_exact.matches(enrolled, domain_lookup_exact.PROFILE_DIGEST) and domain_lookup_exact.matches(rows, domain_lookup_exact.ROWS_DIGEST),
                'invalid_domain_lookup_exact_scope')
        return
    if release == finance_mobile.RELEASE:
        require(finance_mobile.matches(enrolled, finance_mobile.PROFILE_DIGEST) and finance_mobile.matches(rows, finance_mobile.ROWS_DIGEST),
                'invalid_finance_mobile_scope')
        return
    if release == domain_lookup.RELEASE:
        require(domain_lookup.matches(enrolled, domain_lookup.PROFILE_DIGEST) and domain_lookup.matches(rows, domain_lookup.ROWS_DIGEST),
                'invalid_domain_lookup_scope')
        return
    if release == aeza_suspension.RELEASE:
        require(aeza_suspension.matches(enrolled, aeza_suspension.PROFILE_DIGEST) and aeza_suspension.matches(rows, aeza_suspension.ROWS_DIGEST),
                'invalid_aeza_suspension_scope')
        return
    if release == reception_caller_name.RELEASE:
        require(reception_caller_name.matches(enrolled, reception_caller_name.PROFILE_DIGEST) and reception_caller_name.matches(rows, reception_caller_name.ROWS_DIGEST),
                'invalid_reception_caller_name_scope')
        return
    if release == reception_corporate.RELEASE:
        require(reception_corporate.matches(enrolled, reception_corporate.PROFILE_DIGEST) and reception_corporate.matches(rows, reception_corporate.ROWS_DIGEST),
                'invalid_reception_corporate_scope')
        return
    if release == reception_gpu_capacity.RELEASE:
        require(reception_gpu_capacity.matches(enrolled, reception_gpu_capacity.PROFILE_DIGEST) and reception_gpu_capacity.matches(rows, reception_gpu_capacity.ROWS_DIGEST),
                'invalid_reception_gpu_capacity_scope')
        return
    if release == reception_playback.RELEASE:
        require(reception_playback.matches(enrolled, reception_playback.PROFILE_DIGEST) and reception_playback.matches(rows, reception_playback.ROWS_DIGEST),
                'invalid_reception_playback_scope')
        return
    if release == reception_greeting.RELEASE:
        require(reception_greeting.matches(enrolled, reception_greeting.PROFILE_DIGEST) and reception_greeting.matches(rows, reception_greeting.ROWS_DIGEST),
                'invalid_reception_greeting_scope')
        return
    if release == reception_recordings.RELEASE:
        require(reception_recordings.matches(enrolled, reception_recordings.PROFILE_DIGEST) and reception_recordings.matches(rows, reception_recordings.ROWS_DIGEST),
                'invalid_reception_recordings_scope')
        return
    if release == reception_fullscreen.RELEASE:
        require(reception_fullscreen.matches(enrolled, reception_fullscreen.PROFILE_DIGEST) and reception_fullscreen.matches(rows, reception_fullscreen.ROWS_DIGEST),
                'invalid_reception_fullscreen_scope')
        return
    if release == reception_araz.RELEASE:
        require(reception_araz.matches(enrolled, reception_araz.PROFILE_DIGEST) and reception_araz.matches(rows, reception_araz.ROWS_DIGEST),
                'invalid_reception_araz_scope')
        return
    if release == contact_menu.RELEASE:
        require(contact_menu.matches(enrolled, contact_menu.PROFILE_DIGEST) and contact_menu.matches(rows, contact_menu.ROWS_DIGEST),
                'invalid_contact_menu_scope')
        return
    if release == contact_menu_fixed.RELEASE:
        require(contact_menu_fixed.matches(enrolled, contact_menu_fixed.PROFILE_DIGEST) and contact_menu_fixed.matches(rows, contact_menu_fixed.ROWS_DIGEST),
                'invalid_contact_menu_fixed_scope')
        return
    if release == python_hosting_menu.RELEASE:
        require(python_hosting_menu.matches(enrolled, python_hosting_menu.PROFILE_DIGEST) and python_hosting_menu.matches(rows, python_hosting_menu.ROWS_DIGEST),
                'invalid_python_hosting_menu_scope')
        return
    if release == python_hosting_catalog.RELEASE:
        require(python_hosting_catalog.matches(enrolled, python_hosting_catalog.PROFILE_DIGEST) and python_hosting_catalog.matches(rows, python_hosting_catalog.ROWS_DIGEST),
                'invalid_python_hosting_catalog_scope')
        return
    if release == python_fit_localization.RELEASE:
        require(python_fit_localization.matches(enrolled, python_fit_localization.PROFILE_DIGEST) and python_fit_localization.matches(rows, python_fit_localization.ROWS_DIGEST),
                'invalid_python_fit_localization_scope')
        return
    if release == python_domain_links.RELEASE:
        require(python_domain_links.matches(enrolled, python_domain_links.PROFILE_DIGEST) and python_domain_links.matches(rows, python_domain_links.ROWS_DIGEST),
                'invalid_python_domain_links_scope')
        return
    if release == careers_menu_languages.RELEASE:
        require(careers_menu_languages.matches(enrolled, careers_menu_languages.PROFILE_DIGEST) and careers_menu_languages.matches(rows, careers_menu_languages.ROWS_DIGEST),
                'invalid_careers_menu_languages_scope')
        return
    if release == careers_role_sync.RELEASE:
        require(careers_role_sync.matches(enrolled, careers_role_sync.PROFILE_DIGEST) and careers_role_sync.matches(rows, careers_role_sync.ROWS_DIGEST),
                'invalid_careers_role_sync_scope')
        return
    if release == web_design_menu_languages.RELEASE:
        require(web_design_menu_languages.matches(enrolled, web_design_menu_languages.PROFILE_DIGEST) and web_design_menu_languages.matches(rows, web_design_menu_languages.ROWS_DIGEST),
                'invalid_web_design_menu_languages_scope')
        return
    if release == seo_services_menu_languages.RELEASE:
        require(seo_services_menu_languages.matches(enrolled, seo_services_menu_languages.PROFILE_DIGEST) and seo_services_menu_languages.matches(rows, seo_services_menu_languages.ROWS_DIGEST),
                'invalid_seo_services_menu_languages_scope')
        return
    if release == header_drawer_parity.RELEASE:
        require(header_drawer_parity.matches(enrolled, header_drawer_parity.PROFILE_DIGEST) and header_drawer_parity.matches(rows, header_drawer_parity.ROWS_DIGEST),
                'invalid_header_drawer_parity_scope')
        return
    if release == community_intro_languages.RELEASE:
        require(community_intro_languages.matches(enrolled, community_intro_languages.PROFILE_DIGEST) and community_intro_languages.matches(rows, community_intro_languages.ROWS_DIGEST),
                'invalid_community_intro_languages_scope')
        return
    if release == community_download_languages.RELEASE:
        require(community_download_languages.matches(enrolled, community_download_languages.PROFILE_DIGEST) and community_download_languages.matches(rows, community_download_languages.ROWS_DIGEST),
                'invalid_community_download_languages_scope')
        return
    if release == community_page_languages.RELEASE:
        require(community_page_languages.matches(enrolled, community_page_languages.PROFILE_DIGEST) and community_page_languages.matches(rows, community_page_languages.ROWS_DIGEST),
                'invalid_community_page_languages_scope')
        return
    if release == blog_seven_languages.RELEASE:
        require(blog_seven_languages.matches(enrolled, blog_seven_languages.PROFILE_DIGEST) and blog_seven_languages.matches(rows, blog_seven_languages.ROWS_DIGEST),
                'invalid_blog_seven_languages_scope')
        return
    if release == community_specs_languages.RELEASE:
        require(community_specs_languages.matches(enrolled, community_specs_languages.PROFILE_DIGEST) and community_specs_languages.matches(rows, community_specs_languages.ROWS_DIGEST),
                'invalid_community_specs_languages_scope')
        return
    if release == compute_discovery_stock.RELEASE:
        require(compute_discovery_stock.matches(enrolled, compute_discovery_stock.PROFILE_DIGEST) and compute_discovery_stock.matches(rows, compute_discovery_stock.ROWS_DIGEST),
                'invalid_compute_discovery_stock_scope')
        return
    if release == hourly_fonts_locale.RELEASE:
        require(hourly_fonts_locale.matches(enrolled, hourly_fonts_locale.PROFILE_DIGEST) and hourly_fonts_locale.matches(rows, hourly_fonts_locale.ROWS_DIGEST),
                'invalid_hourly_fonts_locale_scope')
        return
    if release == retired_download_links.RELEASE:
        require(retired_download_links.matches(enrolled, retired_download_links.PROFILE_DIGEST) and retired_download_links.matches(rows, retired_download_links.ROWS_DIGEST),
                'invalid_retired_download_links_scope')
        return
    if release == menu_terms.RELEASE:
        require(menu_terms.matches(enrolled, menu_terms.PROFILE_DIGEST) and menu_terms.matches(rows, menu_terms.ROWS_DIGEST),
                'invalid_menu_terms_scope')
        return
    if release == hosting_cards.RELEASE:
        require(hosting_cards.matches(enrolled, hosting_cards.PROFILE_DIGEST) and hosting_cards.matches(rows, hosting_cards.ROWS_DIGEST),
                'invalid_hosting_cards_scope')
        return
    if release == platform_docs.RELEASE:
        require(platform_docs.matches(enrolled, platform_docs.PROFILE_DIGEST) and platform_docs.matches(rows, platform_docs.ROWS_DIGEST),
                'invalid_platform_docs_scope')
        return
    if release == growth_consent.RELEASE:
        require(growth_consent.matches(enrolled, growth_consent.PROFILE_DIGEST) and growth_consent.matches(rows, growth_consent.ROWS_DIGEST), 'invalid_growth_consent_scope')
        return
    if release == editorial_seven.RELEASE:
        require(editorial_seven.matches(enrolled, editorial_seven.PROFILE_DIGEST) and editorial_seven.matches(rows, editorial_seven.ROWS_DIGEST), 'invalid_editorial_seven_scope')
        return
    if release == blog_covers.RELEASE:
        require(blog_covers.matches(enrolled, blog_covers.PROFILE_DIGEST) and blog_covers.matches(rows, blog_covers.ROWS_DIGEST), 'invalid_blog_covers_scope')
        return
    if release == blog_mobile.RELEASE:
        require(blog_mobile.matches(enrolled, blog_mobile.PROFILE_DIGEST) and blog_mobile.matches(rows, blog_mobile.ROWS_DIGEST), 'invalid_blog_mobile_scope')
        return
    if release == blog_hero.RELEASE:
        require(blog_hero.matches(enrolled, blog_hero.PROFILE_DIGEST) and blog_hero.matches(rows, blog_hero.ROWS_DIGEST), 'invalid_blog_hero_scope')
        return
    if release == network_order.RELEASE:
        require(network_order.matches(enrolled, network_order.PROFILE_DIGEST) and network_order.matches(rows, network_order.ROWS_DIGEST), 'invalid_network_order_scope')
        return
    if release == network_horizon.RELEASE:
        require(network_horizon.matches(enrolled, network_horizon.PROFILE_DIGEST) and network_horizon.matches(rows, network_horizon.ROWS_DIGEST), 'invalid_network_horizon_scope')
        return
    if release == network_world.RELEASE:
        require(network_world.matches(enrolled, network_world.PROFILE_DIGEST) and network_world.matches(rows, network_world.ROWS_DIGEST), 'invalid_network_world_scope')
        return
    if release == ping_brand.RELEASE:
        require(ping_brand.matches(enrolled, ping_brand.PROFILE_DIGEST) and ping_brand.matches(rows, ping_brand.ROWS_DIGEST), 'invalid_ping_brand_scope')
        return
    if release == global_ping.RELEASE:
        require(global_ping.matches(enrolled, global_ping.PROFILE_DIGEST) and global_ping.matches(rows, global_ping.ROWS_DIGEST), 'invalid_global_ping_scope')
        return
    if release == search_cta_links.RELEASE:
        require(search_cta_links.matches(enrolled, search_cta_links.PROFILE_DIGEST) and search_cta_links.matches(rows, search_cta_links.ROWS_DIGEST), 'invalid_search_cta_links_scope')
        return
    if release == search_cta.RELEASE:
        require(search_cta.matches(enrolled, search_cta.PROFILE_DIGEST) and search_cta.matches(rows, search_cta.ROWS_DIGEST), 'invalid_search_cta_scope')
        return
    if release == compute_discovery.RELEASE:
        require(compute_discovery.matches(enrolled, compute_discovery.PROFILE_DIGEST) and compute_discovery.matches(rows, compute_discovery.ROWS_DIGEST),
                'invalid_compute_discovery_scope')
        return
    if release == about_menu_languages.RELEASE:
        require(about_menu_languages.matches(enrolled, about_menu_languages.PROFILE_DIGEST) and about_menu_languages.matches(rows, about_menu_languages.ROWS_DIGEST),
                'invalid_about_menu_languages_scope')
        return
    if release == python_domain_mobile.RELEASE:
        require(python_domain_mobile.matches(enrolled, python_domain_mobile.PROFILE_DIGEST) and python_domain_mobile.matches(rows, python_domain_mobile.ROWS_DIGEST),
                'invalid_python_domain_mobile_scope')
        return
    if release == menu_cpu_labels.RELEASE:
        require(menu_cpu_labels.matches(enrolled, menu_cpu_labels.PROFILE_DIGEST) and menu_cpu_labels.matches(rows, menu_cpu_labels.ROWS_DIGEST),
                'invalid_menu_cpu_labels_scope')
        return
    if release == menu_server_catalog.RELEASE:
        require(menu_server_catalog.matches(enrolled, menu_server_catalog.PROFILE_DIGEST) and menu_server_catalog.matches(rows, menu_server_catalog.ROWS_DIGEST),
                'invalid_menu_server_catalog_scope')
        return
    if release == localized_details.RELEASE:
        require(localized_details.matches(enrolled, localized_details.PROFILE_DIGEST) and localized_details.matches(rows, localized_details.ROWS_DIGEST),
                'invalid_localized_details_scope')
        return
    if release == incident_reliability.RELEASE:
        require(incident_reliability.matches(enrolled, incident_reliability.PROFILE_DIGEST) and incident_reliability.matches(rows, incident_reliability.ROWS_DIGEST),
                'invalid_incident_reliability_scope')
        return
    if release == cloud_prevention.RELEASE:
        require(cloud_prevention.matches(enrolled, cloud_prevention.PROFILE_DIGEST) and cloud_prevention.matches(rows, cloud_prevention.ROWS_DIGEST),
                'invalid_cloud_prevention_scope')
        return
    if release == fleet_editorial.RELEASE:
        require(fleet_editorial.matches(enrolled, fleet_editorial.PROFILE_DIGEST) and fleet_editorial.matches(rows, fleet_editorial.ROWS_DIGEST),
                'invalid_fleet_editorial_scope')
        return
    if release == vpstc_live_rate.RELEASE:
        require(vpstc_live_rate.matches(enrolled, vpstc_live_rate.PROFILE_DIGEST) and vpstc_live_rate.matches(rows, vpstc_live_rate.ROWS_DIGEST),
                'invalid_vpstc_live_rate_scope')
        return
    if release == supplier_watch.RELEASE:
        require(supplier_watch.matches(enrolled, supplier_watch.PROFILE_DIGEST) and supplier_watch.matches(rows, supplier_watch.ROWS_DIGEST),
                'invalid_supplier_watch_scope')
        return
    if release == vpstc_reconcile.RELEASE:
        require(vpstc_reconcile.matches(enrolled, vpstc_reconcile.PROFILE_DIGEST) and vpstc_reconcile.matches(rows, vpstc_reconcile.ROWS_DIGEST),
                'invalid_vpstc_reconcile_scope')
        return
    if release == cloud_cost_watch.RELEASE:
        require(cloud_cost_watch.matches(enrolled, cloud_cost_watch.PROFILE_DIGEST) and cloud_cost_watch.matches(rows, cloud_cost_watch.ROWS_DIGEST),
                'invalid_cloud_cost_watch_scope')
        return
    if release == aeza_paid_renewal.RELEASE:
        require(aeza_paid_renewal.matches(enrolled, aeza_paid_renewal.PROFILE_DIGEST) and aeza_paid_renewal.matches(rows, aeza_paid_renewal.ROWS_DIGEST),
                'invalid_aeza_paid_renewal_scope')
        return
    if release == account_languages.RELEASE:
        require(account_languages.matches(enrolled, account_languages.PROFILE_DIGEST) and account_languages.matches(rows, account_languages.ROWS_DIGEST),
                'invalid_account_languages_scope')
        return
    if release == account_dictionaries.RELEASE:
        require(account_dictionaries.matches(enrolled, account_dictionaries.PROFILE_DIGEST) and account_dictionaries.matches(rows, account_dictionaries.ROWS_DIGEST),
                'invalid_account_dictionaries_scope')
        return
    if release == panel_menu.RELEASE:
        require(panel_menu.matches(enrolled, panel_menu.PROFILE_DIGEST) and panel_menu.matches(rows, panel_menu.ROWS_DIGEST),
                'invalid_panel_menu_scope')
        return
    if release == auth_language.RELEASE:
        require(auth_language.matches(enrolled, auth_language.PROFILE_DIGEST) and auth_language.matches(rows, auth_language.ROWS_DIGEST),
                'invalid_auth_language_scope')
        return
    if release == checkout_language.RELEASE:
        require(checkout_language.matches(enrolled, checkout_language.PROFILE_DIGEST) and checkout_language.matches(rows, checkout_language.ROWS_DIGEST),
                'invalid_checkout_language_scope')
        return
    if release == store_language.RELEASE:
        require(store_language.matches(enrolled, store_language.PROFILE_DIGEST) and store_language.matches(rows, store_language.ROWS_DIGEST),
                'invalid_store_language_scope')
        return
    if release == iran_catalog_switch.RELEASE:
        require(iran_catalog_switch.matches(enrolled, iran_catalog_switch.PROFILE_DIGEST) and iran_catalog_switch.matches(rows, iran_catalog_switch.ROWS_DIGEST),
                'invalid_iran_catalog_switch_scope')
        return
    if release == arvan_guest_telemetry.RELEASE:
        require(arvan_guest_telemetry.matches(enrolled, arvan_guest_telemetry.PROFILE_DIGEST) and arvan_guest_telemetry.matches(rows, arvan_guest_telemetry.ROWS_DIGEST),
                'invalid_arvan_guest_telemetry_scope')
        return
    if release == aeza_renewal_watch.RELEASE:
        require(aeza_renewal_watch.matches(enrolled, aeza_renewal_watch.PROFILE_DIGEST) and aeza_renewal_watch.matches(rows, aeza_renewal_watch.ROWS_DIGEST),
                'invalid_aeza_renewal_watch_scope')
        return
    if release == translated_reading_index.RELEASE:
        require(translated_reading_index.matches(enrolled, translated_reading_index.PROFILE_DIGEST) and translated_reading_index.matches(rows, translated_reading_index.ROWS_DIGEST),
                'invalid_translated_reading_index_scope')
        return
    if release == editorial_localization.RELEASE:
        require(editorial_localization.matches(enrolled, editorial_localization.PROFILE_DIGEST) and editorial_localization.matches(rows, editorial_localization.ROWS_DIGEST),
                'invalid_editorial_localization_scope')
        return
    if release == menu_hardware_transfer.RELEASE:
        require(menu_hardware_transfer.matches(enrolled, menu_hardware_transfer.PROFILE_DIGEST) and menu_hardware_transfer.matches(rows, menu_hardware_transfer.ROWS_DIGEST),
                'invalid_menu_hardware_transfer_scope')
        return
    if release == menu_tools_solutions.RELEASE:
        require(menu_tools_solutions.matches(enrolled, menu_tools_solutions.PROFILE_DIGEST) and menu_tools_solutions.matches(rows, menu_tools_solutions.ROWS_DIGEST),
                'invalid_menu_tools_solutions_scope')
        return
    if release == menu_products.RELEASE:
        require(menu_products.matches(enrolled, menu_products.PROFILE_DIGEST) and menu_products.matches(rows, menu_products.ROWS_DIGEST),
                'invalid_menu_products_scope')
        return
    if release == menu_country_storage.RELEASE:
        require(menu_country_storage.matches(enrolled, menu_country_storage.PROFILE_DIGEST) and menu_country_storage.matches(rows, menu_country_storage.ROWS_DIGEST),
                'invalid_menu_country_storage_scope')
        return
    if release == reception_ticket.RELEASE:
        require(reception_ticket.matches(enrolled, reception_ticket.PROFILE_DIGEST) and reception_ticket.matches(rows, reception_ticket.ROWS_DIGEST),
                'invalid_reception_ticket_scope')
        return
    if release == reception_web.RELEASE:
        require(reception_web.matches(enrolled, reception_web.PROFILE_DIGEST) and reception_web.matches(rows, reception_web.ROWS_DIGEST),
                'invalid_reception_runtime_scope')
        return
    if release == reception.RELEASE:
        require(reception.matches(enrolled, reception.PROFILE_DIGEST) and reception.matches(rows, reception.ROWS_DIGEST),
                'invalid_reception_scope')
        return
    if release in SHARED_HOME_RELEASES:
        validate_shared_home_profile(enrolled)
        require(rows == shared_home_rows(release), 'unexpected_shared_home_scope')
        return
    if release == ARAZ_ADMIN_RELEASE:
        validate_araz_admin_profile(enrolled)
        require(rows == araz_admin_rows(), 'unexpected_araz_admin_scope')
        return
    if release == PUBLIC_FOLLOWUP_RELEASE:
        validate_public_followup_profile(enrolled)
        require(rows == public_followup_rows(), 'unexpected_public_followup_scope')
        return
    if release in DICTIONARY_RELEASES:
        validate_dictionary_profile(enrolled)
        require(rows == dictionary_rows(release), 'unexpected_dictionary_completion_scope')
        return
    if release == SEO_MAIL_RELEASE:
        validate_seo_mail_profile(enrolled)
        require(rows == seo_mail_rows(), 'unexpected_seo_mail_scope')
        return
    if release == SEO_KB_RELEASE:
        validate_seo_kb_profile(enrolled)
        require(rows == seo_kb_rows(), 'unexpected_seo_kb_scope')
        return
    if release in SEO_COMMERCIAL_RELEASES:
        validate_seo_commercial_profile(enrolled)
        require(rows == seo_commercial_rows(release), 'unexpected_seo_commercial_scope')
        return
    if release == IRAN_CATALOG_RELEASE:
        validate_iran_catalog_profile(enrolled)
        require(rows == iran_catalog_rows(), 'unexpected_iran_catalog_scope')
        return
    if release == SEO_DISCOVERY_RELEASE:
        validate_seo_discovery_profile(enrolled)
        require(rows == seo_discovery_rows(), 'unexpected_seo_discovery_scope')
        return
    if release == GPU_PUBLIC_PRICES_RELEASE:
        validate_gpu_public_prices_profile(enrolled)
        require(rows == gpu_public_prices_rows(), 'unexpected_gpu_public_prices_scope')
        return
    if release == GPU_STORAGE_FAQ_RELEASE:
        validate_gpu_storage_faq_profile(enrolled)
        require(rows == gpu_storage_faq_rows(), 'unexpected_gpu_storage_faq_scope')
        return
    if release == CRYPTO_HOSTING_CORE_RELEASE:
        validate_crypto_hosting_core_profile(enrolled)
        require(rows == crypto_hosting_core_rows(), 'unexpected_crypto_hosting_core_scope')
        return
    if release in GPU_FOLLOWUP_RELEASES:
        validate_gpu_followup_profile(enrolled)
        require(rows == gpu_followup_rows(release), 'unexpected_gpu_followup_scope')
        return
    if release == GPU_PREVIEW_FOLLOWUP_RELEASE:
        validate_gpu_preview_followup_profile(enrolled)
        require(rows == gpu_preview_followup_rows(), 'unexpected_gpu_preview_followup_scope')
        return
    if release == GPU_COMPACT_RELEASE:
        validate_gpu_compact_profile(enrolled)
        require(rows == gpu_compact_rows(), 'unexpected_gpu_compact_scope')
        return
    if release in PARTS_PAGE_RELEASES:
        validate_parts_page_profile(enrolled)
        require(enrolled['release'] == release and rows == parts_page_rows(release), 'unexpected_parts_page_scope')
        return
    if release == REFUND_HISTORY_RELEASE:
        validate_refund_history_profile(enrolled)
        require(rows == refund_history_rows(), 'unexpected_refund_history_scope')
        return
    if release in CLOUD_STORE_LIVE_RELEASES:
        validate_cloud_store_live_profile(enrolled)
        require(enrolled['release'] == release and rows == cloud_store_live_rows(release), 'unexpected_cloud_store_live_scope')
        return
    if release in SNAPPPAY_RELEASES:
        validate_snapppay_profile(enrolled)
        require(enrolled['release'] == release and rows == snapppay_rows(release), 'unexpected_snapppay_scope')
        return
    if release in HOURLY_VPS_RELEASES:
        validate_hourly_vps_profile(enrolled)
        require(enrolled['release'] == release and rows == hourly_vps_rows(release), 'unexpected_hourly_vps_scope')
        return
    if release == REFUND_CREDIT_NETTING_RELEASE:
        validate_refund_credit_netting_profile(enrolled)
        require(rows == refund_credit_netting_rows(), 'unexpected_refund_credit_netting_scope')
        return
    if release in COMMUNITY_BACKEND_RELEASES:
        require(enrolled == community_backend_profile(enrolled['release']) and rows == community_backend_rows(release), 'invalid_community_backend_scope')
        return
    if release == CLOUD_QUEUE_RELEASE:
        validate_cloud_queue_profile(enrolled)
        require(rows == cloud_queue_rows(), 'unexpected_cloud_queue_scope')
        return
    if release == ANALYTICS_WALLET_RELEASE:
        validate_analytics_wallet_profile(enrolled)
        require(rows == analytics_wallet_rows(), 'unexpected_analytics_wallet_scope')
        return
    if release == CLOSED_GPU_AUDIT:
        validate_closed_gpu_audit_profile(enrolled)
        require(rows == closed_gpu_rows(), 'unexpected_closed_gpu_audit_scope')
        return
    if release == JALALI_CONVERTER_RELEASE:
        validate_jalali_converter_profile(enrolled)
        require(rows == jalali_converter_rows(), 'unexpected_jalali_converter_scope')
        return
    if release == INTEGRATION_RELEASE:
        validate_integration_profile(enrolled)
        require(len(rows) == len(INTEGRATION_PATHS), 'unexpected_integration_scope')
        for row, (path, operation) in zip(rows, INTEGRATION_PATHS, strict=True):
            require(isinstance(row, dict) and row.get('source') == 'website/'+path
                    and row.get('destination') == integration_destination(path)
                    and row.get('operation') == operation, 'unexpected_integration_scope')
        return
    if release in LOCALIZATION_PATHS:
        validate_localization_profile(enrolled)
        paths = LOCALIZATION_PATHS[release]
        require(len(rows) == len(paths), 'unexpected_localization_scope')
        for row, (path, operation) in zip(rows, paths, strict=True):
            require(isinstance(row, dict) and row.get('source') == 'website/'+path
                    and row.get('destination') == 'servernet_app/'+path
                    and row.get('operation') == operation, 'unexpected_localization_scope')
        return
    if release in BROWSER_PUSH_PATHS:
        validate_browser_push_profile(enrolled)
        paths = BROWSER_PUSH_PATHS[release]
        require(len(rows) == len(paths), 'unexpected_browser_push_scope')
        for row, (path, operation) in zip(rows, paths, strict=True):
            require(isinstance(row, dict) and row.get('source') == 'website/'+path
                    and row.get('destination') == browser_push_destination(path)
                    and row.get('operation') == operation, 'unexpected_browser_push_scope')
        return
    if release == BRAIN_AUDIT_RELEASE:
        validate_brain_audit_profile(enrolled)
        require(len(rows) == len(BRAIN_AUDIT_PATHS), 'unexpected_brain_audit_scope')
        for row, (source, destination, operation) in zip(rows, BRAIN_AUDIT_PATHS, strict=True):
            require(isinstance(row, dict) and row.get('source') == source
                    and row.get('destination') == destination
                    and row.get('operation') == operation, 'unexpected_brain_audit_scope')
        return
    expected_count = 14 if release == RELEASE else len(RELAY_PATHS)
    require(len(rows) == len(enrolled['git_blobs']) == expected_count, 'unexpected_scope')
    require(all(isinstance(row, dict) for row in rows), 'unexpected_row')
    if release == RELAY_RELEASE:
        for row, path in zip(rows, RELAY_PATHS, strict=True):
            require(row.get('source') == 'website/'+path and row.get('destination') == 'servernet_app/'+path
                    and row.get('operation') == 'add' and 'before' in row and row['before'] is None,
                    'unexpected_relay_scope')


def validate_metadata(manifest_raw, overlays_raw, enrolled):
    if enrolled['release'] == DOMAIN_REGISTRANT_RELEASE:
        require(overlays_raw == canonical({}), 'domain_registrant_overlays_not_allowed')
    if enrolled['release'] in SHARED_HOME_RELEASES:
        validate_shared_home_profile(enrolled)
    if enrolled['release'] == PUBLIC_FOLLOWUP_RELEASE:
        validate_public_followup_profile(enrolled)
    if enrolled['release'] in DICTIONARY_RELEASES:
        validate_dictionary_profile(enrolled)
    if enrolled['release'] == SEO_MAIL_RELEASE:
        validate_seo_mail_profile(enrolled)
        require(overlays_raw == canonical({}), 'seo_mail_overlays_not_allowed')
    if enrolled['release'] == SEO_KB_RELEASE:
        validate_seo_kb_profile(enrolled)
    if enrolled['release'] in SEO_COMMERCIAL_RELEASES:
        validate_seo_commercial_profile(enrolled)
    if enrolled['release'] == IRAN_CATALOG_RELEASE:
        validate_iran_catalog_profile(enrolled)
        require(overlays_raw == canonical({}), 'iran_catalog_overlays_not_allowed')
    if enrolled['release'] == SEO_DISCOVERY_RELEASE:
        validate_seo_discovery_profile(enrolled)
    if enrolled['release'] == GPU_PUBLIC_PRICES_RELEASE:
        validate_gpu_public_prices_profile(enrolled)
    if enrolled['release'] == GPU_STORAGE_FAQ_RELEASE:
        validate_gpu_storage_faq_profile(enrolled)
    if enrolled['release'] == CRYPTO_HOSTING_CORE_RELEASE:
        validate_crypto_hosting_core_profile(enrolled)
    if enrolled['release'] in GPU_FOLLOWUP_RELEASES:
        validate_gpu_followup_profile(enrolled)
    if enrolled['release'] == GPU_PREVIEW_FOLLOWUP_RELEASE:
        validate_gpu_preview_followup_profile(enrolled)
    if enrolled['release'] == GPU_COMPACT_RELEASE:
        validate_gpu_compact_profile(enrolled)
    if enrolled['release'] in PARTS_PAGE_RELEASES:
        validate_parts_page_profile(enrolled)
    if enrolled['release'] == REFUND_HISTORY_RELEASE:
        validate_refund_history_profile(enrolled)
    if enrolled['release'] in CLOUD_STORE_LIVE_RELEASES:
        validate_cloud_store_live_profile(enrolled)
    if enrolled['release'] in SNAPPPAY_RELEASES:
        validate_snapppay_profile(enrolled)
    if enrolled['release'] in HOURLY_VPS_RELEASES:
        validate_hourly_vps_profile(enrolled)
    if enrolled['release'] == REFUND_CREDIT_NETTING_RELEASE:
        validate_refund_credit_netting_profile(enrolled)
    if enrolled['release'] in COMMUNITY_BACKEND_RELEASES:
        require(enrolled == community_backend_profile(enrolled['release']), 'invalid_community_backend_profile')
    if enrolled['release'] == CLOUD_QUEUE_RELEASE:
        validate_cloud_queue_profile(enrolled)
    if enrolled['release'] == JALALI_CONVERTER_RELEASE:
        validate_jalali_converter_profile(enrolled)
    if enrolled['release'] == ANALYTICS_WALLET_RELEASE:
        validate_analytics_wallet_profile(enrolled)
    if enrolled['release'] == CLOSED_GPU_AUDIT:
        validate_closed_gpu_audit_profile(enrolled)
    require(len(manifest_raw) <= MAX_JSON and len(overlays_raw) <= MAX_JSON, 'metadata_too_large')
    require(sha(manifest_raw) == enrolled['manifest_sha256'], 'manifest_digest_mismatch')
    require(sha(overlays_raw) == enrolled['overlay_sha256'], 'overlay_digest_mismatch')
    manifest, overlays = parse(manifest_raw), parse(overlays_raw)
    if enrolled['release'] == admin_desk.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays)
                and set(overlays) == {'website/resources/views/admin/customer.blade.php'},
                'invalid_admin_desk_overlays')
    if enrolled['release'] == purchase_review.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_purchase_review_overlays')
    if enrolled['release'] == admin_desk_polish.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_admin_desk_polish_overlays')
    if enrolled['release'] == otp_bale.RELEASE:
        require(otp_bale.matches(overlays, otp_bale.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_otp_bale_overlays')
    if enrolled['release'] == flow_route.RELEASE:
        require(flow_route.matches(overlays, flow_route.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_flow_route_overlays')
    if enrolled['release'] == tool_labels.RELEASE:
        require(tool_labels.matches(overlays, tool_labels.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_tool_labels_overlays')
    if enrolled['release'] == tool_suite.RELEASE:
        require(tool_suite.matches(overlays, tool_suite.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_tool_suite_overlays')
    if enrolled['release'] == speedtest_transfer.RELEASE:
        require(speedtest_transfer.matches(overlays, speedtest_transfer.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_speedtest_transfer_overlays')
    if enrolled['release'] == remote_pagespeed.RELEASE:
        require(remote_pagespeed.matches(overlays, remote_pagespeed.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_remote_pagespeed_overlays')
    if enrolled['release'] == tool_accuracy.RELEASE:
        require(tool_accuracy.matches(overlays, tool_accuracy.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_tool_accuracy_overlays')
    if enrolled['release'] == tool_insights.RELEASE:
        require(tool_insights.matches(overlays, tool_insights.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_tool_insights_overlays')
    if enrolled['release'] == trading_vps.RELEASE:
        require(trading_vps.matches(overlays, trading_vps.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_trading_vps_overlays')
    if enrolled['release'] == gpu_access.RELEASE:
        require(gpu_access.matches(overlays, gpu_access.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_gpu_access_overlays')
    if enrolled['release'] == language_parity.RELEASE:
        require(language_parity.matches(overlays, language_parity.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_language_parity_overlays')
    if enrolled['release'] == robot_auction.RELEASE:
        require(robot_auction.matches(overlays, robot_auction.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_robot_auction_overlays')
    if enrolled['release'] == checkout_direct.RELEASE:
        require(checkout_direct.matches(overlays, checkout_direct.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_checkout_direct_overlays')
    if enrolled['release'] == region_direct.RELEASE:
        require(region_direct.matches(overlays, region_direct.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_region_direct_overlays')
    if enrolled['release'] == gex_direct.RELEASE:
        require(gex_direct.matches(overlays, gex_direct.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_gex_direct_overlays')
    if enrolled['release'] == gex_lifecycle.RELEASE:
        require(gex_lifecycle.matches(overlays, gex_lifecycle.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_gex_lifecycle_overlays')
    if enrolled['release'] == gex_store.RELEASE:
        require(gex_store.matches(overlays, gex_store.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_gex_store_overlays')
    if enrolled['release'] == robot_login.RELEASE:
        require(robot_login.matches(overlays, robot_login.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_robot_login_overlays')
    if enrolled['release'] == sales_guide.RELEASE:
        require(sales_guide.matches(overlays, sales_guide.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_sales_guide_overlays')
    if enrolled['release'] == parts_rental.RELEASE:
        require(parts_rental.matches(overlays, parts_rental.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_parts_rental_overlays')
    if enrolled['release'] == storage_login.RELEASE:
        require(storage_login.matches(overlays, storage_login.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_storage_login_overlays')
    if enrolled['release'] == vps_pair.RELEASE:
        require(vps_pair.matches(overlays, vps_pair.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_vps_pair_overlays')
    if enrolled['release'] == hourly_cards.RELEASE:
        require(hourly_cards.matches(overlays, hourly_cards.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_hourly_cards_overlays')
    if enrolled['release'] == vps_picker.RELEASE:
        require(vps_picker.matches(overlays, vps_picker.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_vps_picker_overlays')
    if enrolled['release'] == hosting_login.RELEASE:
        require(hosting_login.matches(overlays, hosting_login.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_hosting_login_overlays')
    if enrolled['release'] == flow_health.RELEASE:
        require(flow_health.matches(overlays, flow_health.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_flow_health_overlays')
    if enrolled['release'] == birthday_live.RELEASE:
        require(birthday_live.matches(overlays, birthday_live.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_birthday_live_overlays')
    if enrolled['release'] == urmia_otp.RELEASE:
        require(urmia_otp.matches(overlays, urmia_otp.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_urmia_otp_overlays')
    if enrolled['release'] == iran_storage.RELEASE:
        require(iran_storage.matches(overlays, iran_storage.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_iran_storage_overlays')
    if enrolled['release'] == iran_edge.RELEASE:
        require(iran_edge.matches(overlays, iran_edge.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_iran_edge_overlays')
    if enrolled['release'] == iran_hub.RELEASE:
        require(iran_hub.matches(overlays, iran_hub.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_iran_hub_overlays')
    if enrolled['release'] == iran_offers.RELEASE:
        require(iran_offers.matches(overlays, iran_offers.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_iran_offers_overlays')
    if enrolled['release'] == araz_triage.RELEASE:
        require(araz_triage.matches(overlays, araz_triage.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_triage_overlays')
    if enrolled['release'] == araz_cases.RELEASE:
        require(araz_cases.matches(overlays, araz_cases.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_cases_overlays')
    if enrolled['release'] == araz_queuebrief.RELEASE:
        require(araz_queuebrief.matches(overlays, araz_queuebrief.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_queuebrief_overlays')
    if enrolled['release'] == araz_supervision.RELEASE:
        require(araz_supervision.matches(overlays, araz_supervision.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_supervision_overlays')
    if enrolled['release'] == araz_gateway.RELEASE:
        require(araz_gateway.matches(overlays, araz_gateway.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_gateway_overlays')
    if enrolled['release'] == araz_studio.RELEASE:
        require(araz_studio.matches(overlays, araz_studio.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_studio_overlays')
    if enrolled['release'] == araz_route.RELEASE:
        require(araz_route.matches(overlays, araz_route.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_route_overlays')
    if enrolled['release'] == araz_flow.RELEASE:
        require(araz_flow.matches(overlays, araz_flow.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_flow_overlays')
    if enrolled['release'] == araz_chat.RELEASE:
        require(araz_chat.matches(overlays, araz_chat.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_chat_overlays')
    if enrolled['release'] == araz_marketing.RELEASE:
        require(araz_marketing.matches(overlays, araz_marketing.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_marketing_overlays')
    if enrolled['release'] == araz_insight.RELEASE:
        require(araz_insight.matches(overlays, araz_insight.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_insight_overlays')
    if enrolled['release'] == araz_quality.RELEASE:
        require(araz_quality.matches(overlays, araz_quality.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_quality_overlays')
    if enrolled['release'] == araz_metrics.RELEASE:
        require(araz_metrics.matches(overlays, araz_metrics.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_metrics_overlays')
    if enrolled['release'] == araz_coach.RELEASE:
        require(araz_coach.matches(overlays, araz_coach.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_coach_overlays')
    if enrolled['release'] == araz_org.RELEASE:
        require(araz_org.matches(overlays, araz_org.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_org_overlays')
    if enrolled['release'] == araz_infra.RELEASE:
        require(araz_infra.matches(overlays, araz_infra.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_araz_infra_overlays')
    if enrolled['release'] == aeza_sales.RELEASE:
        require(aeza_sales.matches(overlays, aeza_sales.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_aeza_sales_overlays')
    if enrolled['release'] == customer_crm.RELEASE:
        require(customer_crm.matches(overlays, customer_crm.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_customer_crm_overlays')
    if enrolled['release'] == managed_cloud_ledger.RELEASE:
        require(managed_cloud_ledger.matches(overlays, managed_cloud_ledger.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_managed_cloud_ledger_overlays')
    if enrolled['release'] == visitor_language.RELEASE:
        require(visitor_language.matches(overlays, visitor_language.OVERLAYS_DIGEST)
                and overlays_raw == canonical(overlays), 'invalid_visitor_language_overlays')
    if enrolled['release'] == growth_history.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_growth_history_overlays')
    if enrolled['release'] == admin_email_mobile.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_admin_email_mobile_overlays')
    if enrolled['release'] == mcp_integrations.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_mcp_integrations_overlays')
    if enrolled['release'] == parts_store.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_parts_store_overlays')
    if enrolled['release'] == parts_speed.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_parts_speed_overlays')
    if enrolled['release'] == order_checks.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_order_checks_overlays')
    if enrolled['release'] == studio_resources.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_resources_overlays')
    if enrolled['release'] == arvan_resume.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_arvan_resume_overlays')
    if enrolled['release'] == arvan_continuity.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_arvan_continuity_overlays')
    if enrolled['release'] == supplier_proof.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_supplier_proof_overlays')
    if enrolled['release'] == supplier_grace.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_supplier_grace_overlays')
    if enrolled['release'] == supplier_clock.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][1]['source'], enrolled['git_blobs'][5]['source']}
                and overlays_raw == canonical(overlays) and supplier_clock.matches(overlays, enrolled['overlay_sha256']),
                'invalid_supplier_clock_overlays')
    if enrolled['release'] == managed_retention.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][2]['source']}
                and overlays_raw == canonical(overlays) and managed_retention.matches(overlays, enrolled['overlay_sha256']),
                'invalid_managed_retention_overlays')
    if enrolled['release'] == robot_inventory.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in [3]}
                and overlays_raw == canonical(overlays) and robot_inventory.matches(overlays, enrolled['overlay_sha256']),
                'invalid_robot_inventory_overlays')
    if enrolled['release'] == renewal_coverage.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in []}
                and overlays_raw == canonical(overlays) and renewal_coverage.matches(overlays, enrolled['overlay_sha256']),
                'invalid_renewal_coverage_overlays')
    if enrolled['release'] == store_cpu.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in [0,1]}
                and overlays_raw == canonical(overlays) and store_cpu.matches(overlays, enrolled['overlay_sha256']),
                'invalid_store_cpu_overlays')
    if enrolled['release'] == rc_directory.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in [0,2]}
                and overlays_raw == canonical(overlays) and rc_directory.matches(overlays, enrolled['overlay_sha256']),
                'invalid_rc_directory_overlays')
    if enrolled['release'] == license_studio.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == set()
                and overlays_raw == canonical(overlays) and license_studio.matches(overlays, enrolled['overlay_sha256']),
                'invalid_license_studio_overlays')
    if enrolled['release'] == license_connect.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == set()
                and overlays_raw == canonical(overlays) and license_connect.matches(overlays, enrolled['overlay_sha256']),
                'invalid_license_connect_overlays')
    if enrolled['release'] in search_growth.ROUNDS:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays)
                and search_growth.valid_overlays(overlays), 'invalid_search_growth_overlays')
    if enrolled['release'] == crawl_budget.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_crawl_budget_overlays')
    if enrolled['release'] == license_panel.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_license_panel_overlays')
    if enrolled['release'] == license_sales.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in [0,1,4,10,11,21,24]}
                and overlays_raw == canonical(overlays) and license_sales.matches(overlays, enrolled['overlay_sha256']),
                'invalid_license_sales_overlays')
    if enrolled['release'] == health_recovery.RELEASE:
        require(isinstance(overlays, dict) and set(overlays) == {enrolled['git_blobs'][i]['source'] for i in [2,4,5,6]}
                and overlays_raw == canonical(overlays) and health_recovery.matches(overlays, enrolled['overlay_sha256']),
                'invalid_health_recovery_overlays')
    if enrolled['release'] == guide_return_links.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_guide_return_links_overlays')
    if enrolled['release'] == discord_guide.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_discord_guide_overlays')
    if enrolled['release'] == ai_showcase.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_ai_showcase_overlays')
    if enrolled['release'] == ai_locales.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_ai_locales_overlays')
    if enrolled['release'] == birthday_card.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_birthday_card_overlays')
    if enrolled['release'] == calendar_fit.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_calendar_fit_overlays')
    if enrolled['release'] == tool_journeys.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_tool_journeys_overlays')
    if enrolled['release'] == studio_publication.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_publication_overlays')
    if enrolled['release'] == studio_work.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_work_overlays')
    if enrolled['release'] == studio_assistant.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_assistant_overlays')
    if enrolled['release'] == bale_expense.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_expense_overlays')
    if enrolled['release'] == bale_resume.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_resume_overlays')
    if enrolled['release'] == studio_builder.RELEASE:
        require(sha(overlays_raw) == studio_builder.OVERLAY_DIGEST and overlays_raw == canonical(overlays),
                'invalid_studio_builder_overlays')
    if enrolled['release'] == bale_frame.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_frame_overlays')
    if enrolled['release'] == bale_origin.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_origin_overlays')
    if enrolled['release'] == bale_hosts.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_hosts_overlays')
    if enrolled['release'] == bale_inline.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_inline_overlays')
    if enrolled['release'] == bale_studio.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_bale_studio_overlays')
    if enrolled['release'] == studio_budget.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_budget_overlays')
    if enrolled['release'] == studio_expand.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_expand_overlays')
    if enrolled['release'] == studio_ops.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_ops_overlays')
    if enrolled['release'] == studio_laravel.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_studio_laravel_overlays')
    if enrolled['release'] == hosting_quotes.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_hosting_quotes_overlays')
    if enrolled['release'] == hosting_store.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_hosting_store_overlays')
    if enrolled['release'] == compute_guides.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_compute_guides_overlays')
    if enrolled['release'] == vps_identity.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_vps_identity_overlays')
    if enrolled['release'] == intl_crypto_vps.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_intl_crypto_vps_overlays')
    if enrolled['release'] == vps_comparison.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_vps_comparison_overlays')
    if enrolled['release'] == gpu_comfy_full.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_gpu_comfy_full_overlays')
    if enrolled['release'] == mcp_consent.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_mcp_consent_overlays')
    if enrolled['release'] == admin_radar.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_admin_radar_overlays')
    if enrolled['release'] == storage_box_access.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_storage_box_access_overlays')
    if enrolled['release'] == market_desk.RELEASE:
        require(market_desk.matches(overlays, enrolled['overlay_sha256']) and overlays_raw == canonical(overlays), 'invalid_market_desk_overlays')
    if enrolled['release'] == hosting_renewal.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_hosting_renewal_overlays')
    if enrolled['release'] == renewal_cost.RELEASE:
        require(renewal_cost.matches(overlays, enrolled['overlay_sha256']) and overlays_raw == canonical(overlays), 'invalid_renewal_cost_overlays')
    if enrolled['release'] == renewal_card.RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'invalid_renewal_card_overlays')
    if enrolled['release'] == storage_box_preview.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_storage_box_preview_overlays')
    if enrolled['release'] == aeza_suspension.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_aeza_suspension_overlays')
    if enrolled['release'] == gpu_workspace.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_gpu_workspace_overlays')
    if enrolled['release'] == customer_panel.RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_customer_panel_overlays')
    if enrolled['release'] == ARAZ_ADMIN_RELEASE:
        validate_araz_admin_profile(enrolled)
        require(overlays == araz_admin_overlays() and overlays_raw == canonical(overlays),
                'unexpected_araz_admin_overlay')
    require(manifest_raw == canonical(manifest), 'manifest_encoding_mismatch')
    require(isinstance(manifest, dict)
            and set(manifest) == {'schema', 'release', 'git_source_commit', 'deployment_authorized', 'files'}
            and manifest['schema'] == 'servernet-web-release/v1'
            and manifest['release'] == enrolled['release']
            and manifest['git_source_commit'] == enrolled['git_source_commit']
            and manifest['deployment_authorized'] is False, 'manifest_identity_mismatch')
    rows = manifest['files']
    validate_scope(rows, enrolled)
    if enrolled['release'] == WALLET_FLOOR_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays)
                and set(overlays) == {rows[0]['source']}, 'invalid_wallet_floor_overlay')
        overlay = overlays[rows[0]['source']]
        require(isinstance(overlay, dict) and set(overlay) == {'source_sha256', 'proposed_sha256', 'edits'}
                and isinstance(overlay['edits'], list) and len(overlay['edits']) == 1, 'invalid_wallet_floor_overlay')
        edit = overlay['edits'][0]
        require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                and isinstance(edit['old'], str) and edit['old']
                and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                and type(edit['count']) is int and edit['count'] == 1, 'invalid_wallet_floor_edit')
    if enrolled['release'] in SHARED_HOME_RELEASES:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_shared_home_overlays')
    if enrolled['release'] == PUBLIC_FOLLOWUP_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_public_followup_overlays')
    if enrolled['release'] in DICTIONARY_RELEASES:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_dictionary_completion_overlays')
    if enrolled['release'] == RELAY_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'relay_overlays_not_allowed')
    if enrolled['release'] in (INTEGRATION_RELEASE, LOCALIZATION_RU_AZ_RELEASE):
        require(isinstance(overlays, dict), 'invalid_integration_overlay')
    if enrolled['release'] == LOCALIZATION_FR_AR_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'fr_ar_overlays_not_allowed')
    if enrolled['release'] in BROWSER_PUSH_PATHS:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_browser_push_overlays')
    if enrolled['release'] == BRAIN_AUDIT_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays), 'invalid_brain_audit_overlays')
    if enrolled['release'] == SEO_DISCOVERY_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_seo_discovery_overlays')
    if enrolled['release'] == SEO_KB_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays)
                and set(overlays) == {SEO_KB_SITE_SOURCE}, 'invalid_seo_kb_overlays')
    if enrolled['release'] in SEO_COMMERCIAL_RELEASES:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays)
                and set(overlays) == set(commercial_overlay_counts(enrolled['release'])),
                'invalid_seo_commercial_overlays')
    if enrolled['release'] == GPU_PUBLIC_PRICES_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_gpu_public_prices_overlays')
    if enrolled['release'] == GPU_STORAGE_FAQ_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'gpu_storage_faq_overlays_not_allowed')
    if enrolled['release'] == CRYPTO_HOSTING_CORE_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_crypto_hosting_core_overlays')
    if enrolled['release'] == GPU_FAQ_MORE_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'gpu_faq_more_overlays_not_allowed')
    if enrolled['release'] == GPU_IDLE_RETENTION_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_gpu_idle_retention_overlays')
    if enrolled['release'] == GPU_DISCLOSURE_FINAL_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_gpu_disclosure_final_overlays')
    if enrolled['release'] == JALALI_CONVERTER_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_jalali_converter_overlays')
    require(len({row['destination'].casefold() for row in rows}) == len(rows), 'duplicate_destination')
    if enrolled['release'] == GPU_PREVIEW_FOLLOWUP_RELEASE:
        require(isinstance(overlays, dict) and overlays_raw == canonical(overlays),
                'invalid_gpu_preview_followup_overlays')
    if enrolled['release'] == GPU_COMPACT_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'gpu_compact_overlays_not_allowed')
    if enrolled['release'] in PARTS_PAGE_RELEASES:
        require(overlays == {} and overlays_raw == canonical({}), 'parts_page_overlays_not_allowed')
    if enrolled['release'] == REFUND_HISTORY_RELEASE:
        require(valid_refund_history_overlays(overlays) and overlays_raw == canonical(overlays),
                'invalid_refund_history_overlays')
    if enrolled['release'] in CLOUD_STORE_LIVE_RELEASES:
        require(valid_cloud_store_live_overlays(enrolled['release'], overlays) and overlays_raw == canonical(overlays),
                'invalid_cloud_store_live_overlays')
    if enrolled['release'] in SNAPPPAY_RELEASES:
        require(valid_snapppay_overlays(enrolled['release'], overlays) and overlays_raw == canonical(overlays),
                'invalid_snapppay_overlays')
    if enrolled['release'] in HOURLY_VPS_RELEASES:
        require(valid_hourly_vps_overlays(enrolled['release'], overlays) and overlays_raw == canonical(overlays),
                'invalid_hourly_vps_overlays')
    if enrolled['release'] == REFUND_CREDIT_NETTING_RELEASE:
        require(valid_refund_credit_netting_overlays(overlays) and overlays_raw == canonical(overlays),
                'invalid_refund_credit_netting_overlays')
    if enrolled['release'] == CLOUD_QUEUE_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'cloud_queue_overlays_not_allowed')
    if enrolled['release'] == ANALYTICS_WALLET_RELEASE:
        require(overlays == {} and overlays_raw == canonical({}), 'analytics_wallet_overlays_not_allowed')
    if enrolled['release'] == CLOSED_GPU_AUDIT:
        require(overlays == {} and overlays_raw == canonical({}), 'closed_gpu_audit_overlays_not_allowed')
    require({row['source'] for row in rows if row['operation'] == 'overlay'} == set(overlays), 'unexpected_overlays')
    for row, pinned in zip(rows, enrolled['git_blobs']):
        require(set(row) == {'source', 'destination', 'operation', 'before', 'after'}
                and row['source'] == pinned['source'] and row['destination'] == pinned['destination']
                and isinstance(row['after'], str) and re.fullmatch('[0-9a-f]{64}', row['after'])
                and row['after'] != row['before'], 'unexpected_row')
        op = row['operation']
        require(op in ('add', 'replace', 'overlay') and ((op == 'add' and row['before'] is None)
                or (op != 'add' and isinstance(row['before'], str) and re.fullmatch('[0-9a-f]{64}', row['before']))), 'unexpected_operation')
        if op == 'overlay':
            entry = overlays[row['source']]
            if enrolled['release'] == admin_desk.RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list) and len(entry['edits']) == 3
                        and all(isinstance(e, dict) and set(e) == {'old', 'new', 'count'}
                                and all(isinstance(e[k], str) and e[k] for k in ('old', 'new'))
                                and type(e['count']) is int and e['count'] == 1 for e in entry['edits']),
                        'invalid_admin_desk_edits')
            if enrolled['release'] == aeza_suspension.RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == aeza_suspension.OVERLAY_COUNTS.get(row['source'])
                        and all(isinstance(e, dict) and set(e) == {'old', 'new', 'count'}
                                and all(isinstance(e[k], str) and e[k] for k in ('old', 'new'))
                                and type(e['count']) is int and e['count'] == 1 for e in entry['edits']),
                        'invalid_aeza_suspension_edits')
            if enrolled['release'] in COMMUNITY_BACKEND_RELEASES:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list) and 1 <= len(entry['edits']) <= 24
                        and all(isinstance(e, dict) and set(e) == {'old', 'new', 'count'}
                                and all(isinstance(e[k], str) and e[k] for k in ('old', 'new'))
                                and type(e['count']) is int and e['count'] == 1 for e in entry['edits']),
                        'invalid_community_backend_edits')
            if enrolled['release'] in SHARED_HOME_RELEASES:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == SHARED_HOME_OVERLAY_COUNTS[enrolled['release']][row['source']],
                        'invalid_shared_home_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_shared_home_edit')
            if enrolled['release'] == PUBLIC_FOLLOWUP_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == PUBLIC_FOLLOWUP_OVERLAY_COUNTS[row['source']],
                        'invalid_public_followup_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_public_followup_edit')
            if enrolled['release'] in DICTIONARY_RELEASES:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == DICTIONARY_OVERLAY_COUNTS[row['source']],
                        'invalid_dictionary_completion_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_dictionary_completion_edit')
            if enrolled['release'] in (INTEGRATION_RELEASE, LOCALIZATION_RU_AZ_RELEASE):
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list) and 1 <= len(entry['edits']) <= 64,
                        'invalid_integration_overlay')
                if enrolled['release'] == LOCALIZATION_RU_AZ_RELEASE:
                    require(len(entry['edits']) == 1, 'unexpected_localization_overlay_count')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_integration_overlay')
            if enrolled['release'] == BROWSER_PUSH_SOURCE_B:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == BROWSER_PUSH_OVERLAY_COUNTS[row['source']],
                        'invalid_browser_push_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_browser_push_overlay')
            if enrolled['release'] == BRAIN_AUDIT_RELEASE:
                fixed = {'old': BRAIN_AUDIT_ANCHOR, 'new': BRAIN_AUDIT_ANCHOR+BRAIN_AUDIT_APPEND, 'count': 1}
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and entry['edits'] == [fixed] and type(entry['edits'][0]['count']) is int
                        and entry['source_sha256'] == pinned['sha256'],
                        'unexpected_brain_audit_overlay')
            if enrolled['release'] == SEO_KB_RELEASE:
                require(row['source'] == SEO_KB_SITE_SOURCE and isinstance(entry, dict)
                        and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list) and len(entry['edits']) == 1,
                        'invalid_seo_kb_overlay')
                edit = entry['edits'][0]
                require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                        and isinstance(edit['old'], str) and edit['old']
                        and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                        and type(edit['count']) is int and edit['count'] == 1, 'invalid_seo_kb_edit')
            if enrolled['release'] in SEO_COMMERCIAL_RELEASES:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == commercial_overlay_counts(enrolled['release'])[row['source']],
                        'invalid_seo_commercial_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_seo_commercial_edit')
            if enrolled['release'] == SEO_DISCOVERY_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == SEO_DISCOVERY_OVERLAY_COUNTS[row['source']],
                        'invalid_seo_discovery_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_seo_discovery_edit')
            if enrolled['release'] == GPU_PUBLIC_PRICES_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == GPU_PUBLIC_PRICES_OVERLAY_COUNTS[row['source']],
                        'invalid_gpu_public_prices_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_gpu_public_prices_edit')
            if enrolled['release'] == CRYPTO_HOSTING_CORE_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == CRYPTO_HOSTING_CORE_OVERLAY_COUNTS[row['source']],
                        'invalid_crypto_hosting_core_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_crypto_hosting_core_edit')
            if enrolled['release'] == GPU_IDLE_RETENTION_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == GPU_IDLE_OVERLAY_COUNTS[row['source']],
                        'invalid_gpu_idle_retention_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_gpu_idle_retention_edit')
            if enrolled['release'] == GPU_DISCLOSURE_FINAL_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == GPU_DISCLOSURE_FINAL_OVERLAY_COUNTS[row['source']],
                        'invalid_gpu_disclosure_final_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_gpu_disclosure_final_edit')
            if enrolled['release'] == GPU_PREVIEW_FOLLOWUP_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == GPU_PREVIEW_OVERLAY_COUNTS[row['source']],
                        'invalid_gpu_preview_followup_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_gpu_preview_followup_edit')
            if enrolled['release'] == JALALI_CONVERTER_RELEASE:
                require(isinstance(entry, dict) and set(entry) == {'source_sha256', 'proposed_sha256', 'edits'}
                        and isinstance(entry['edits'], list)
                        and len(entry['edits']) == JALALI_CONVERTER_OVERLAY_COUNTS[row['source']],
                        'invalid_jalali_converter_overlay')
                for edit in entry['edits']:
                    require(isinstance(edit, dict) and set(edit) == {'old', 'new', 'count'}
                            and isinstance(edit['old'], str) and edit['old']
                            and isinstance(edit['new'], str) and edit['new'] and edit['old'] != edit['new']
                            and type(edit['count']) is int and edit['count'] == 1, 'invalid_jalali_converter_edit')
            require(entry['source_sha256'] == row['before'] and entry['proposed_sha256'] == row['after'], 'overlay_identity_mismatch')
        else:
            require(row['after'] == pinned['sha256'], 'git_blob_not_candidate')
    return rows, overlays


def reproduce(before, entry):
    require(sha(before) == entry['source_sha256'], 'overlay_preimage_mismatch')
    result = before
    for edit in entry['edits']:
        old, new = edit['old'].encode(), edit['new'].encode()
        require(old != new and old and new and result.count(old) == edit['count'] == 1, 'overlay_anchor_mismatch')
        result = result.replace(old, new, 1)
    require(sha(result) == entry['proposed_sha256'], 'overlay_result_mismatch')
    restored = result
    for edit in reversed(entry['edits']):
        old, new = edit['old'].encode(), edit['new'].encode()
        require(restored.count(new) == 1, 'overlay_reverse_anchor_mismatch')
        restored = restored.replace(new, old, 1)
    require(restored == before, 'overlay_reverse_proof_failed')
    return result


def checked_candidates(home, rows, overlays, sources):
    result = []
    for row, source in zip(rows, sources, strict=True):
        observed = read_relative(home, row['destination'], missing=True)
        before = observed[0] if observed is not None else None
        require((sha(before) if before is not None else None) == row['before'], 'live_drift:'+row['destination'])
        merged = reproduce(before, overlays[row['source']]) if row['operation'] == 'overlay' else source
        require(len(merged) <= MAX_BLOB and sha(merged) == row['after'], 'candidate_mismatch:'+row['destination'])
        result.append(merged)
    return result


def load_bundle(directory, enrolled):
    manifest = read_relative(directory, 'manifest.json', MAX_JSON)[0]
    overlays_raw = read_relative(directory, 'reconciliation-overlays.json', MAX_JSON)[0]
    rows, overlays = validate_metadata(manifest, overlays_raw, enrolled)
    blobs = []
    for index, pinned in enumerate(enrolled['git_blobs']):
        source = read_relative(directory, f'sources/{index:02d}', MAX_BLOB)[0]
        require(sha(source) == pinned['sha256'], 'git_blob_digest_mismatch:'+pinned['source'])
        blobs.append(source)
    return manifest, rows, overlays, blobs
