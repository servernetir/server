# SnappPay status polling backoff (9 December 2026)

Follow-up to `snapppay-certification-20261208`. SnappPay's edge answered HTTP 429
to every `payment/v1/status` call because `snapppay:reconcile` polled 13 stale
October test orders every five minutes (541 failed calls in three hours), which
also broke the admin "status" button. Four exact replaces of live files that
equal develop's preimages:

- `SnappPayReconcile.php`: pending orders polled for 48h only; orders older than
  one hour at most every 30 minutes; verified orders always followed.
- `SnappPayClient.php`: HTTP 429 reported as `rate-limited`.
- `SnappPayAdmin.php`, `SnappPayGateway.php`: a failed status keeps the last
  known `remote_status`; admin gets a clear 429 message.

No route, config, schema or data change. Rollback restores the exact preimages.
