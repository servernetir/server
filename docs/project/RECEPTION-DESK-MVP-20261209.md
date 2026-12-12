# Reception desk — MVP / release acceptance

The public entry at /reception/ redirects to /admin/reception/login. A successful desk PIN submission opens /admin/reception directly.
The desk uses a separate host-only session cookie and checks the PIN version for every protected request. Signing into the desk does not establish a staff account. The separate staff console keeps its existing authentication and role checks. A shared desk note may have no individual staff editor.

## Telephony contract and privacy

Reuse CloudPhoneWebhookController → CallIngestor → PhoneCall and CustomerMatcher. The current repository proves incoming started/ended events for the original company line. The separate remote-secretary line displayed in the operator portal was 02171058496; this is not evidence that its events reach production or use the same CalleeExtension. The original webhook fixtures used 71057757. Before enabling the desk, test each intended call route and record only the verified CalleeExtension (without city prefix) in RECEPTION_PHONE_EXTENSIONS, comma-separated if more than one line is explicitly authorized. Blank/invalid config is fail-closed. Do not change the existing cloud-phone outbound extension or webhook secret.

Four-second authenticated polling; immediate detail fetch on new call. A matched phone is not authentication. Show the minimum account card only for a current exact unique match on an authorized line. Ambiguous, incomplete or unknown numbers show no customer data. No arbitrary phone search, raw event payloads, identity documents, email, addresses, tokens, credentials, or account mutations. The wallet uses IRT ledger balance and availableOf (holds deducted); unavailable is not zero. The receptionist should not disclose account details over an unverified call. Notes are encrypted using the existing application key, stored independently by stable CallReferenceId, and guarded by optimistic versioning. The 30-day recent-history limit constrains the desk; older notes remain stored under the company's retention rules. Before release, the owner should confirm retention and permitted outsourcing access; do not export the database.

Incoming duration in the current aggregate can include ringing/IVR/waiting. Label it total recorded call duration, not verified talk seconds. The provider has not supplied a reliable answered timestamp for all calls; do not claim exact conversation duration until its CDR or an appropriate answer event is verified. Dates are formatted in Tehran time with the Persian calendar in the UI. No automatic transfer or outbound calling. The phone assistant and its data sources are described below.

## Production gate (not performed by this source change)

1. Review the PR, run the focused feature tests and security regression, verify migration with the production database version, and use the approved release workflow.
2. Apply the additive reception_call_notes migration; avoid destructive rollback after notes are recorded.
3. Confirm the office-phone webhook is enabled for the actual secretary line and delivers real inbound start and end events. Configure only the observed allowed extension(s), refresh configuration.
4. Verify the desk credential with the owner. Check that the isolated session can reach only reception functionality. Test logout, PIN rotation and revocation of earlier sessions.
5. Call once from a test customer and once from an unknown test number. Verify the screen updates while ringing, scoped matching, service list, wallet, unknown name field, notes surviving end-event rebuild, correct local dates, and no access to admin pages. Test duplicate/reordered/missing events and a second incoming call while a draft is open. Verify logout and access revocation.
6. Verify true talk-time separately from total elapsed call duration before advertising it. Add Araz later only with deliberate, minimal, audited data access.

Tests: website/tests/Feature/ReceptionDeskTest.php; existing CloudPhoneWebhookTest, AdminRoleBoundaryTest and SupportRoleTest. Synthetic fixture values only. This document and a merged PR are not proof of a production deployment, configured line, or live telephony acceptance.


The PIN is rate-limited and changeable from the desk. A POST to /admin/reception/logout ends the desk session. Staff console sessions are independent.

## راهنمای فروش منشی

برای تماس شرکتی، منشی ابتدا امکان همکاری حقوقی و صدور فاکتور به نام شرکت را تأیید می‌کند. در صورت سؤال مشتری، سه پاسخ جدا برای ارسال صورتحساب‌ها به سامانهٔ مؤدیان، مشخصات ثبتی در [دربارهٔ ما](https://servernet.cloud/about) و مجوز نظام صنفی و اینماد در دسترس است. اطلاعات صورتحساب و مجوزها طبق اعلام مدیریت سرورنت در ۲۱ آذر ۱۴۰۵ نوشته شده است. متن‌های مشترک راهنما و پاسخ فوری آراز در `ReceptionAraz` قرار دارند.

پاسخ‌های GPU ساعتی و خرید کارت فیزیکی و پرسش‌های هر ۱۴ دستهٔ قطعات در «راهنمای پاسخ‌گویی» قرار دارند. جست‌وجوی سؤال محلی است. «یافتن مدل در فروشگاه قطعات» از همان جست‌وجوی عمومی فروشگاه روی قطعات فعال استفاده می‌کند و لینک هر مدل را در میز نشان می‌دهد. استعلام قیمت، موجودی و سازگاری از مسیر فروش انجام می‌شود.

در اعتراض به پاسخ خودکار، منشی توضیح می‌دهد که سرورنت از هوش مصنوعی برای تسریع رسیدگی استفاده می‌کند و مشتری می‌تواند در همان تیکت درخواست بررسی انسانی کند. متن یکسان از جست‌وجوی راهنما و داخل پاسخ‌هایی که به تیکت ارجاع می‌دهند در دسترس است.

## Araz during a call

The desk offers reviewed spoken answers locally and posts free questions through its authenticated, PIN-gated, rate-limited endpoint. Araz uses its support model route with a four-second provider budget, the current desk guide, reviewed public runbooks and general lessons from recently answered ticket topics. A topic hit is historical guidance only. The model receives no account record, ticket text or privileged tool. The answer stays in the desk. New calls clear the previous draft. Browser acceptance covers both local and server paths at phone and desktop widths.

## Dedicated phone workspace

The desk uses the available viewport. On a wide screen the call record and guide scroll independently while Araz stays at the bottom. Smaller screens use ordinary page scrolling. The header offers the browser's native fullscreen toggle where supported and the desk account controls. The receptionist route allowlist remains in force. Known and unknown calls share the scoped note form for the stated name, request and guidance. Motion follows the device preference.

## نام تماس‌گیرنده در فرم ثبت درخواست

در تطبیق دقیق و یکتای شماره، کادر نام همان نام ثبت‌شده در کارت مشتری را با علامت قفل نشان می‌دهد. منشی فقط شرح درخواست و راهنمایی را وارد می‌کند. اگر نامی در حساب نباشد یا تطبیق قطعی نباشد، منشی می‌تواند نام را دستی وارد کند. هنگام باز کردن هر پرونده، نام و وضعیت قفل از پاسخ تازهٔ همان تماس تعیین می‌شوند.

نام خودکار در پیش‌نویس یا یادداشت کپی نمی‌شود. به این ترتیب، اگر شماره دیگر به آن حساب تعلق نداشته باشد، نام حساب از یادداشت قبلی برنمی‌گردد. ویرایش شرح تماس، نامی را که منشی قبلاً برای آن تماس ثبت کرده تغییر نمی‌دهد.

## Ring alerts and recorded calls

An open authenticated desk polls every four seconds and on return to the tab. The first call opens its case with an inline status. Concurrent calls appear in a selector inside the case, preserving the selected active conversation. Call IDs keep drafts and chosen honorifics separate even for identical phone numbers. A pending note stays accessible after the call ends. A user gesture enables the chime and, with browser permission, a system notification while the tab is in the background. Browser suspension or a closed tab stops polling.

The ring toggle remembers an explicit on or off choice in this browser on the console origin. The only persisted value is one bit of preference. No caller or note is stored with it. A new browser starts muted. New tabs, reloads and restored pages honor the choice without a test chime or another permission prompt. Older versions never persisted the switch, so existing users need to turn it on once after updating. A blocked storage write leaves the control usable for the current page and shows a warning.

Audio readiness and notification permission are independent of the switch. When the browser suspends audio, the desk shows a hint and retries on a click or key press. Only a still-ringing call can trigger a deferred incoming chime. Muting closes the notification and cancels that pending sound. If browser notifications are denied, audio remains available.

An authenticated Chrome reload confirmed the switch persisted, but sound could start suspended even in a visible tab. Until sound is ready, a fresh incoming ring can use the existing notification permission in the foreground as well. A visible tab with working sound reverts to the chime alone. Notifications contain no caller data and respect the device's sound settings. Each rollout changes only the desk script and has its own previous version for rollback.

The desk verifies a completed call on the authorised line and within history retention before serving audio. On demand it looks up the provider's incoming CDR with CustomerCallSearch, binds the exact recordName to the local webhook reference or a known leg on the same line, and uses RecordUrlList for the matched recording UUID. Only the server uses the temporary CDN URL. The player supports range requests and remains mounted across polls. Transient errors are retryable. Missing or ambiguous recordings never resolve by caller number alone.

## Recovering a missing hangup on the desk

The webhook remains authoritative. Saving a note never ends a call. After 30 seconds without an event the authenticated desk can request a read-only call report after returning its HTTP response. Two matching terminal observations at least 20 seconds apart are required. The report must have one matching inbound root on the authorized line, the same normalized caller, and a UTC start within two seconds. The provider may report the end of the IVR in endTime. The clock uses totalCallTime and rejects an end that fails to cover the last observed leg or falls in the future.

Only the confirmed seconds and disposition are cached under a digest of the call and its event version. The desk projects the result onto a copy for polling, history, detail and recording authorization. No webhook rows, call aggregates or notes are rewritten. A new leg changes the key, a real hangup takes precedence, and loss of the cache triggers fresh verification on the next visits. Missing or conflicting evidence retains the existing unconfirmed state after two hours. Rechecks use the shared cache and slow down for old calls. A closed desk does not run a background poll.

Release scope covers the recovery service, recording report reader and desk controller. Roll back the exact operator transaction to remove this projection. Its private cache entries expire without any database rollback.

## Summary report, ticket titles and idle desk

Both report shortcuts open `/admin/reception#summaries` in the same authenticated desk. Filter values travel in a CSRF-protected POST body. The report uses the existing rolling 30-day inbound-line scope and the call's Tehran start time. The inclusive Persian date range becomes UTC day boundaries. Number, displayed name and summary filters combine across pages. Encrypted notes stay in their original table. The report decrypts only in memory. An exact current match can supply a name. Otherwise only the manually recorded name is used.

Opening an edit reads the latest note version. A write uses the existing scoped endpoint and optimistic concurrency guard. The editor keeps profile names read-only and never copies a registered name into a manual note. The profile view and main desk show ticket subjects and registration times after fresh exact matching, six per page. They expose no conversations, attachments, staff comments or admin navigation. A missing ticket response and an empty list have different states.

With no active call, the desk clears the selected case a minute after hangup. A manual review or new input grants a minute to finish. Unsaved drafts remain in the current tab only, with anonymous recall controls while idle. The recent list does not reselect an expired call on every refresh. The next incoming call opens normally. Each history card contains its own status or play button. One shared audio element stays mounted during polling and pauses on a new ring.

Release plan covers just the desk controller, role allowlist, reception routes, template and two versioned assets. There are no schema changes. Roll back the fixed release transaction as a unit.
