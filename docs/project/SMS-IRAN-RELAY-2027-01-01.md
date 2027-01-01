# A second way for SMS to reach n8n (prepared, not installed)

Status: code for review. Nothing in this change is live. Installing it waits for the owner.

## What happened on 1 January 2027

The site (Germany) posts each signed SMS envelope to the n8n webhook (Iran). Since 00:15 UTC, 03:45 in Tehran, the site recorded 26 messages with `transport_failed` up to 08:28 UTC. Checks from the site's host at 08:45 to 08:52 UTC show TCP and TLS to flow.servernet.cloud succeed and then no HTTP answer arrives. Both reviewed Cloudflare edges behave the same. Inside the Iranian network n8n is healthy and answers 200.

`transport_failed` means the site got no confirmation. Whether a particular message arrived is not known, so none may be sent again automatically.

Failures were recorded from 00:15 to 01:50 and from 07:10 to 08:28 UTC. There is no record of successful SMS to say what happened between those times.

Sign-in kept working for the customers who tried: login and registration codes go out once through Bale when SMS fails, and administrator sign-in codes go by email. An Iranian customer without a Bale account gets no code during such an outage.

## The change

| File | Purpose |
|---|---|
| `relay/flow-relay.php` | One PHP file for our own web host in Iran. It passes the envelope to n8n over the domestic path |
| `FlowRoute::relayFor()` | Picks the relay only when the direct route and both edges are silent and the relay reports n8n ready |
| `N8nRelaySender` | Uses the chosen address for its single POST |
| `SMS_RELAY_N8N_FALLBACK_URL` | HTTPS address of the relay. Empty by default, which keeps today's behaviour exactly |

Rules it keeps:

- The route is chosen before the POST. An envelope goes to one address, once, whatever the answer is.
- Both destinations in the relay are constants. A request cannot choose where it goes.
- The relay holds no secret. n8n still checks the signature and the 180 second window.
- A lost answer is a failure (`no_answer`), never a success and never a retry. For login codes the Bale fallback then works as before.
- The direct route is preferred as soon as it is healthy. The relay's readiness is remembered for 30 seconds.
- If an edge was healthy in the last five minutes, the existing edge rule applies first and the relay is not used yet.

The longest wait grows by up to four seconds, for the relay's readiness check, and only while no route answers.

## Privacy

The envelope contains a mobile number and may contain a login code. It is signed, not encrypted. The relay stores and logs nothing, but the host must be ours, serve HTTPS itself, not sit behind a CDN, and not log request bodies.

## Installing it, after the owner's approval

1. Choose the host. `servernet.ir` now redirects every path to servernet.cloud, including the old `/sms-relay.php`, so it cannot be used unchanged. `ir.servernet.ir` answers HTTPS from Germany but also redirects. The file needs an address that is exempt from the redirect.
2. Put `relay/flow-relay.php` there. A GET from the site's host must return `{"status":"ok"}`. This is the first real proof that this host can reach n8n; it has not been tested. If it says `unavailable`, stop, because the relay would not help.
3. Release the three website files through the normal release process with the address still empty.
4. Set `SMS_RELAY_N8N_FALLBACK_URL` and test with a signed envelope that has an empty mobile field. Expect `ignored` with `invalid_mobile`. Do not test with a customer's number.

Roll back by emptying `SMS_RELAY_N8N_FALLBACK_URL`. Remove the relay file if it is no longer needed.

The old `relay/sms-relay.php` is different: it calls the SMS provider directly with the provider's key and bypasses n8n. It is not changed here.

## Tests

`FlowRelayTest` covers route choice, unsafe addresses, a single POST, a lost answer, and what the relay file accepts. `FlowRouteTest`, `N8nSmsRelayTest` and `BaleFallbackTest` pass unchanged.
