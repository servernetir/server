# Customer Laravel publishing in Studio

The signed-in chat composer offers **Laravel** in Persian, English and Turkish. Asking the model to build a site also selects this mode with a removable chip. For example, «یک سایت لاراول برای کارگاه سفال بساز، با سه محصول، بخش معرفی و فرم تماس». Any chat model can be selected. A malformed design fails closed. Drafting uses the selected model's ordinary usage accounting.

Studio source [6bf07d503831](https://github.com/servernetir/servernet-studio/tree/6bf07d503831b06f0be86b35dea52063e0e1db4d/servernet). The panel change is #1252. The release scope is four runtime files. There is no panel database migration or production dependency update.

## Customer flow

1. Read the inert preview and revise it through chat. The model supplies bounded text, a palette and layout choices. No model code runs. No hosting account details are needed to create a draft.
2. Select the active cPanel hosting service by primary domain. If exactly one eligible service exists it is preselected. There is no need to enter the cPanel password. Older sessions without service access need one fresh Studio sign-in.
3. Review the exact host and the homepage filenames. Confirm within two minutes. No actual deployment happens on a chat turn. The panel checks the account, active service, billing owner, current homepage hashes and the exact operation again.
4. After publication the card links to the site and its inbox. The customer can reveal that version's inbox code, kept out of model context, normal message history, export and browser storage. Save it before deleting the conversation. The generated site stores form submissions in a private SQLite database shared by revisions on the same service.
5. The separate restore action verifies the current homepage and private backups. It restores the prior indexes or takes down the new index if the target previously had none. Restore from newest to oldest. It never restores the old database over customer messages. A later manual edit blocks restore.

## Scope and compatibility

This is a responsive single-page Laravel 13 application with a brand, hero, offerings, optional pricing, FAQ, contact form, CSRF, rate limiting, and authenticated inbox. It supports website copy in fa, en, tr, az, ar, ru and fr. No arbitrary PHP, model shell, SSH, checkout, custom migrations, third-party uploads, WordPress replacement, DNS change or general VPS deployment is available from this action. Existing signed file editing and power controls are separate.

Primary cPanel service only. Requires verified WHM TLS, active unsuspended account, public IPv4, working HTTPS on the primary domain without redirects, standard public_html, PHP 8.3+ with Laravel extensions, ZIP, PDO SQLite and sufficient free storage. Existing index.php, index.html and index.htm must be readable regular files under 256 KiB. Known CMS roots, symlinks, unsupported index names or failed probes stop the switch. No .htaccess, PHP version, nameserver or unrelated file changes.

## Technical and recovery notes

The panel's existing signed resources route checks the user token, restricted Studio project, service scope, fresh HMAC, nonce and ownership. Only the Studio backend may request a plan. The exact plan is bound to the session, draft and service version. Publication consumes it before I/O. A service lock serializes changes. Never replay a transport timeout. Check the actual domain and files before recovery.

Use the Composer lock under servernet/laravel in the Studio repository. Install production dependencies in a clean private staging directory with plugins and scripts disabled, audit, run pack.py and smoke.py. Only the two reviewed digests in StudioPublisher are accepted. Runtime and launcher live in the private sibling Studio releases directory outside the web distribution. Deploying a new build needs new pinned digests reviewed alongside those files.

The customer home contains a private .sn-site-<instance> directory with app-<digest> and messages.sqlite. Each version has a private .sn-<operation>.json manifest. Homepage backups are .sn-<operation>-previous-<filename>.bak. Never attach these or the database to support replies. Staging uses a random temporary PHP entrypoint containing only trusted code and opaque identifiers. The application verifies the archive and manifest before starting. The panel checks the staging URL and then the primary root over TLS with a pinned public IPv4 address, no redirects and a release-specific header. Failed root checks trigger guarded restoration. Provider outages can leave a state requiring inspection. Preserve all backup paths until reconciled.

## Verification

The PHP feature suite uses signed requests with an isolated WHM fixture. Coverage includes ownership transfer, stale content, wrong domains, links, staging failure, failed live probes, replay, successful switch and edit-aware restore. The Laravel smoke test uses a loopback PHP server and a disposable private home. The UI tests use mock model and panel transports, two viewport widths and all three Studio languages. No live customer website, inbox, wallet or DNS record is used for testing.

## December 25 acceptance update

The previous package was prepared but never applied. Do not apply that superseded plan. A native cPanel check reproduced the missing hidden-file metadata flag. #1263 explicitly requests the metadata and reads back the private manifest before switching any homepage. If private reads are disabled the existing files stay in place. The regression test checks this behavior.

The corrected release is studio-publication-20261225 with panel source 0127e7e857ea0c99d7c63a087759b658c002b097 and manifest dd6004dd7a5ce4ce49c864eb591a7478ecb5f84d. The Studio digest and launcher are unchanged. The native cPanel fixture verified UTF-8 bytes, movement to a private backup, retrieval of the backup and restoration. The combined renderer and Laravel smoke covered the Persian form, CSRF, revision and protected inbox on loopback with synthetic data. No customer site was used.

The installed catalogue and the develop catalogue have separate immutable preimages. The second parent f64f106e330d84352b705b75dd67c4b64c366820 extends exactly the installed catalogue at 2e14ac2cce272a79239bbdf2941781c32112fb19 with this one profile. Its five files are pinned by enroll_installed.py. The main tree keeps all current registrations including Arvan. Use enroll_profile.py on the matching develop catalogue only. Both variants require identical manifest, source and row hashes. Each enrollment checks all prior profiles under shared locks and leaves the owner policy untouched. Do not enroll unrelated pending work.
