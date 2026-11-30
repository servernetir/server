# USDT hosting core release proposal

This is a data-only proposal for the Persian, English and Turkish hub from
[PR #542](https://github.com/servernetir/server/pull/542). No production
executor profile accepts this proposal yet. Production authorization remains
false. The read-only observations are recorded in that PR.

The eleven destinations contain five additions, two replacements and four
literal reversible overlays. The replacements match the observed Git
baseline. Overlay candidate hashes were measured in memory against observed
production files and must be rechecked under the normal locks. The exact
edits also reproduce the reviewed attributable change on the Git baseline
and reverse byte for byte.

The shared ConsoleHost change must be prepared separately after reconciling
the signed browser-push source-B precondition. The GPU product template is
also deferred because the subsequent GPU retention release changed it on
develop and needs independent reconciliation. Russian and Azerbaijani pilot
installation from PR #545 is subsequent to acceptance of the English hub.
The additional dictionaries from PR #547 are outside both packages.

Review sequential installation and activation before enrolling this proposal.
Add dictionaries and templates before routes. Activate or rebuild the route
cache with the new route before exposing callers and discovery links, or use
an approved exclusive maintenance window. A stale route cache can otherwise
make the shared link templates fail to render. On rollback, revert callers
and discovery before removing the route and its templates.

Once an independently reviewed profile is installed, the site operator must
prepare the exact package under lock. The owner then signs the attempt's
approval file on their secure device. The site operator applies the signed
attempt, activates the relevant web pools and checks the three public routes,
reciprocal language links, sitemap and llms.txt. Follow the repository's
owner web release executor runbook for operation and rollback.

## Preparing this exact release

After review and installation of the trusted executor version containing
the crypto-hosting core profile, assemble the capsule on the development
checkout using a new private destination:

```sh
python3 -B scripts/web-release-executor/assemble.py --release crypto-hosting-core-20261130 /absolute/private/usdt-capsule
```

Transfer the capsule through the approved private operator channel. On the
production host, the site operator then invokes the installed executor:

```sh
python3 -B /absolute/private/executor/release_operator.py --release crypto-hosting-core-20261130 prepare /absolute/private/usdt-capsule
```

Record the attempt ID and prepare result before signing. The attempt's
apply authorization includes confirmation of the exclusive maintenance
window and web activation before reopening traffic. The normal route and
configuration cache guards remain enforced. The owner signs the generated
approval only after reviewing the exact plan and window.
