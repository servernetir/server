# Shared public home and navigation — exact release plan (2026-12-02)

Status: reviewed metadata; deployment is not yet asserted or authorized by these manifests.

## Source and intended rollout

- Immutable tested source `82517c4149581f4d44efc1f8992b194702c72763` (PR #628, merged #64fb2edc).
- Prior shared-home source #588, geography #626 and public navigation #628; all relevant CI workflows on the source completed successfully, including real Laravel/Chromium shared-home tests and existing sales/checkout/security checks.
- Seven dictionary sets are installed, but public page coverage remains distinct from dictionary completeness. The only new shared public homepage targets in this rollout are the already published Russian and Azerbaijani URLs. Keep French/Arabic as staged dictionaries and layout code; do not activate their routes. Preserve the existing six public pilot routes and their original content.
- Data phases 01–06 first: 59 display country names, 101 city/alias names, 109 static public navigation maps, dynamic country menu labels, existing GPU route and live-only Discord link/name, and the same reviewed home localization CSS at its two exact served destinations. Preserve pricing, route membership, region eligibility, and original three languages. The two operational WHMCS maps remain untouched.
- Support and views phases follow: one shared layout, slider, globe, home discovery and existing page sections, helpers, services and controllers; only exact reviewed overlays for live-divergent shared files. The existing per-request Iran visibility guard, ServerMenu eligibility, routes, pagecache and pilot view are dependency-pinned and are not overwritten.
- Last activate phase is one config overlay specifying shared home locales `ru`, `az` only. It must not be applied until all named dependencies and installed translation sources match, stage HTTP checks pass and actual published locale flags still contain only RU/AZ (no environment flag change). Test the canonical and alternate URLs, seven slides, native labels, LTR directions, health endpoints, and existing three-language and pilot pages. If the narrow activation fails, revert only its exact attempt through the enrolled operator.
- No migrations, payment, authentication, admin, database, environment flag, or service provisioning change. No new AI Gateway expenditure.

## Immutable release data

| Release | Exact destinations | Manifest SHA256 | Overlay SHA256 | Dependency hashes |
|---|---:|---|---|---:|
| localization-shared-home-20261202-data-01 | 5 | `da6245521fbd6dc28c482a6e48d2a0641533f16b1ceafe6b057fe9c168b0f177` | `14da137b8f55efc8f6499a7783f89d625cea54b5ef0fcf2a70f689bcb4cf3d30` | 1 |
| localization-shared-home-20261202-data-02 | 1 | `530068566b63a384675280bb0fb18be596fff8acb3b968b7c36443124d6d487d` | `426880f768dd90166d3ac86c1ec71119e57e68cd80b8daf4f6a77071c881ce1a` | 1 |
| localization-shared-home-20261202-data-03 | 1 | `e0b8e873dc3923302edb97e0818f113c75948e35674179bd5e0ea9d087d25603` | `c40b7edfde1ed21070b46c8984e8030627448ac9625af4adff46e63318c719d3` | 1 |
| localization-shared-home-20261202-data-04 | 1 | `224eeae34635a9e7143207ac5220c1662c21ee30553bb7c55a6e5ce86d5f9fd7` | `24534cea3a7821c734631131f65d5c3a81ff13c2134edbd7818cc48be67e1514` | 1 |
| localization-shared-home-20261202-data-05 | 1 | `0ca5709bde08fe591cc40ff7d3ed83659a8ecdd045a79f336674b19e170640b3` | `0e8f9da9982db18daafd4e0dd9cc8272fa7fb8e43d6789206d6a12c8b720e565` | 1 |
| localization-shared-home-20261202-data-06 | 1 | `1bc0cf55d18e5f8b5f02cb13d4989d90eb57615c80617fbfd2aa436bca2d3a07` | `0b61a6f114af94971badeac4ec35dc19dd2367f13c7c078dbbcebf77621e00da` | 1 |
| localization-shared-home-20261202-support | 6 | `45490035f02545267b6093a1fe2e96cf9e130e8739089aa20f5b02a436921fa3` | `ffb0711ee1f859b45d0f1a67f67a653d27e943040f90f1b027275044fc14d716` | 6 |
| localization-shared-home-20261202-views | 8 | `c69d1a8034ad48ff5d36a8d0e3c3ffa052095180c4765e487e73b4a259875b92` | `19381d9353f82d896ac7dfa4a03a48cc13e529976f3b229f4fad43d245c7773b` | 12 |
| localization-shared-home-20261202-activate | 1 | `3deec40017529a4084f62086ae4d8a05bedcc55cb935468adadc12bdbc2d12b1` | `12f5c6c15e6fbdd7ec319894ef78bb2d9219be1f893e912c71d35473caacb249` | 58 |

Six chained config preimages are intentionally distinct. Each overlay has exact unique anchors and pre/post SHA256, reverse-proven against the observed live bytes. This is 25 file operations, not 25 unique destinations. Source pins must be verified by the separately reviewed trusted operator scope. `deployment_authorized:false` is intentional; a separately enrolled exact trusted profile and the existing standing release authorization are required. No broad deployment scope is introduced.
