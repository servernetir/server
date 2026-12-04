# Laravel numeric validation security prerequisite — 4 December 2026

The existing MCP security workflow correctly stopped at Composer audit on the
unchanged develop lockfile. GHSA-c25c-x5r7-2v5m / CVE-2026-142610 affects the
locked Laravel v13.43.0. The official patched version is v13.44.1.

Update only laravel/framework in composer.lock with Composer's minimal-changes
solver. No package is added or removed, and no audit exception, platform bypass,
workflow skip, application configuration or production dependency is changed.
The new bounded regression fixture checks rejection of extreme exponents and
preservation of ordinary amount comparisons. It uses no production request or data.

Sources:
- https://github.com/advisories/GHSA-c25c-x5r7-2v5m
- https://github.com/laravel/framework/pull/62590

This is a source/CI prerequisite. Installing a production vendor artifact requires
an independently reviewed, exact manifest, compatible runtime checks, private
backup, shared locks, scoped activation and production acceptance. No production
patch or security remediation is claimed by this document alone.
