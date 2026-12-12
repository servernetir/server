# Managed GPU SSH gateway prototype

This is a non-listening library. It has no production endpoint, credentials, DNS entry, open port or automatic enrollment. Tests run between two loopback pairs with disposable Ed25519 identities and a synthetic shell response and SFTP version exchange. No customer data or provider traffic is used.

## Authority

A customer proves possession of an Ed25519 key. Only after signature verification may the resolver look up the exact service alias and public key fingerprint. The resolver is part of the trust boundary. It must bind an active, paid service to its current owner and a key explicitly selected for that service from that owner's records. It must revoke access on suspension, cancellation, key removal, transfer, shutdown or allocation change. A portal key is never a customer key.

The trusted resolver must deliver a fresh grant with a lifetime under 60 seconds. Use the private SaladClient::resolveSshTarget result after checking service ownership. It validates the group name and gateway host, requires exactly one ready started instance, and pins its host fingerprint. Never expose this resolver as an unauthenticated URL. The broker checks again before the provider connection, revalidates every ten seconds and closes on errors. The isolated dialer must limit egress to verified public provider destinations and reject reserved, management and local addresses. Each SSH transport supports one shell or SFTP session. Port forwarding, agent forwarding, X11, arbitrary subsystems, exec and reverse channels are denied.

## Before any live rollout

Provide an isolated, rate-limited listener with a separate stable host signer, a dedicated operational identity approved for the organization, and a private authenticated grant resolver. Register the operational public key only after confirming the account scope and current key binding. Do not overwrite an existing personal key. Keep the provider signer outside the web app. Never store customer private keys or log terminal input, file contents or API tokens. Verify actual file transfer, revocation, capacity limits, network isolation and host key rotation with two disposable, authorized test services before offering SSH in the console. No real service has been enrolled.
