# A second way for SMS to reach n8n (prepared, not installed)

Status: code for review. Nothing in this change is live. Installing it waits for the owner.

## What happened on 1 January 2027

The site (Germany) posts each signed SMS envelope to the n8n webhook (Iran). Since 00:15 UTC, 03:45 in Tehran, the site recorded 26 messages with `transport_failed` up to 08:28 UTC. Checks from the site's host at 08:45 to 08:52 UTC show TCP and TLS to flow.servernet.cloud succeed and then no HTTP answer arrives. Both reviewed Cloudflare edges behave the same. Inside the Iranian network n8n is healthy and answers 200.

`transport_failed` means the site got no confirmation. Whether a particular message arrived is not known, so none may be sent again automatically.

Failures were recorded from 00:15 to 01:50 and from 07:10 to 08:28 UTC. There is no record of successful SMS to say what happened between those times.

Sign-in kept working for the customers who tried: login and registration codes go out once through Bale when SMS fails, and administrator sign-in codes go by email. An Iranian customer without a Bale account gets no code during such an outage. By 16:45 UTC, 12 people had asked for a login or registration code since the failures began; 10 completed it and 2 did not (13:23 and 16:33 UTC).

## The website outage on the same day

From about 12:44 UTC until at least 14:33 UTC, HTTPS to the website was very slow or failed, with one short recovery near 13:19. At 16:44 UTC it was normal again. All 53 pages in the crawl returned 200. Apache had not been restarted, and nothing was changed by us.

What was measured:

- The application host was idle (load about 2 on 4 cores). Port 80 answered while port 443 hung, also when the host called its own public address.
- At 13:35 UTC, 132 of 177 open HTTPS connections came from our own Iranian network.
- At 16:44 UTC, connections from that network still showed lost replies: repeated retransmissions and a send window of one segment. SMS still failed.

Likely cause, not proven: replies from Germany to our Iranian network are lost, so requests from agents and services there stay open and use up Apache's connection slots. Small packets pass, which is why the TLS handshake with n8n succeeds and the answer never arrives. Several timers on the Iranian node call the website regularly. Which of them opened the 132 connections is not known.

This can return while the path is broken. Options for the owner:

1. Ask the Iranian data centre and the German provider about packet loss from Germany to our Iranian network. This is the root.
2. Free lost connections sooner on the German host. See the mechanism below.

### Recovery

At 20:45 UTC, n8n answered the German host normally again (200 in 0.3 seconds) and only 1 of 21 open HTTPS connections came from our Iranian network. The last recorded SMS failure was at 19:06 UTC, which makes 61 since 00:15 UTC. We changed nothing. The cause of the packet loss is not known, so it can happen again. The unconfirmed messages were not resent.

### Mechanism, seen on 2 January at 00:45 UTC

The loss was back on the path to our Iranian network, although n8n still answered and the website was fast. 117 of 132 open HTTPS connections came from that network. 102 of them had data that was never confirmed. In 91 connections exactly the TLS handshake (4096 bytes) had arrived and the reply after it was being sent again and again, some for up to nine minutes.

The callers seen on the Iranian node are regular agents: the country agent, the port forwarding agent and the studio guest worker. Each call is short. When the reply is lost the caller gives up, but Apache keeps the connection until its own timeout. New calls keep coming, so the slots fill up. That connects the packet loss to the website outage.

Large replies vanish just after a complete TLS handshake while the handshake itself passes. The data centre can use this to look for filtering or a faulty device on the route.

The same symptom also affects ArvanCloud's API, which is on a different Iranian network. At 12:46 UTC on 2 January, two of three requests completed TLS and then got no answer, while three other Iranian sites answered every time. The Arvan traffic meter recorded 178 failed readings on 1 and 2 January and inferred no charge for them. The fault is therefore more likely on the German server's route or address than only in our own data centre. This also weakens the case for the relay below: a host on another Iranian network is not certain to be reachable, so its readiness must be watched for several days first.

Prevention needs root on the German server, which our management connection does not have:

- Apache `TimeOut` in WHM, Apache Configuration, Global Configuration: a lower value such as 60 seconds frees lost connections sooner.
- A higher `Max Request Workers` gives more room, within the server's memory.

The current values could not be read from the application account.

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

1. Choose the host. It must be in Iran, on a **different network** from n8n. The broken part is the path from abroad into our own Iranian network, so a host in the same data centre would be cut off in the same way. `servernet.ir` and `ir.servernet.ir` redirect every path to servernet.cloud and answer through Cloudflare, so a good answer from them says nothing about a usable Iranian host.
2. Put `relay/flow-relay.php` there. A GET from the site's host must return `{"status":"ok"}`. This is the first real proof that this host can reach n8n; it has not been tested. If it says `unavailable`, stop, because the relay would not help.
3. Release the three website files through the normal release process with the address still empty.
4. Set `SMS_RELAY_N8N_FALLBACK_URL` and test with a signed envelope that has an empty mobile field. Expect `ignored` with `invalid_mobile`. Do not test with a customer's number.

Roll back by emptying `SMS_RELAY_N8N_FALLBACK_URL`. Remove the relay file if it is no longer needed.

The old `relay/sms-relay.php` is different: it calls the SMS provider directly with the provider's key and bypasses n8n. It is not changed here.

## Tests

`FlowRelayTest` covers route choice, unsafe addresses, a single POST, a lost answer, and what the relay file accepts. `FlowRouteTest`, `N8nSmsRelayTest` and `BaleFallbackTest` pass unchanged.
