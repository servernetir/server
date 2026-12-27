# Public catalogue crawler pacing

The public marketing site shares a PHP-FPM host with other workloads. In the 27 December incident, public dynamic requests rose from around 180 to 433 per minute. Almost all of one crawler's URLs were distinct, including many contact links for different parts. Use a small aggregate token bucket for anonymous catalogue GET and HEAD requests, before session and route work. Never log a URL, IP or cookie in the bucket.

ShapBot, MirendilBot and SERankingBacklinksBot share three burst tokens and refill at 0.75 per second, or 0.33 at a one-minute load average of at least 4 on this four-vCPU host. PerplexityBot has six independent tokens and refills at 1.5 or 0.75 per second. User-driven fetches and other crawlers are unaffected. This is traffic shaping for cooperative crawlers. User agents are self-declared and provide no authentication. Review the thresholds if capacity changes.

The two budget files contain only a timestamp and balance in private framework storage. Lock contention returns a temporary 429 with Retry-After, without queueing a PHP worker. I/O failure leaves requests eligible for normal processing. Never cache this response. No network, DNS, shared cache, session, billing or job settings change.

Run `php -n website/tests/Performance/PublicCrawlBudgetCheck.php` on an isolated checkout. Compare route, language, authenticated bypass, per-lane budgets, time reversal and lock contention. Recheck live anonymous requests, console login and the two application file hashes. Compare dynamic request counts, 5xx, observed 429 clients, time to first byte and CPU usage over comparable windows. Do not attribute all shared-host load to this site.

The capsule installs the helper first and the provider second. Use the registered operator with the exact manifest and deployment preimage. If acceptance fails, roll back that attempt through the same operator and verify both pools and HTTP. No restart or global cache flush.
