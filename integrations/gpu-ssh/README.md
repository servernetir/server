# Managed GPU SSH gateway

The SSH transport runs on one already accepted TCP connection using systemd socket activation. This directory contains no credentials, active endpoint or automatic enrollment. The example socket is loopback-only. Both units require a readiness marker. Keep it absent until a private test is authorized. The web pilot is independently disabled by default.

## Authority and data flow

1. The owner of a running, delivered notebook on the explicit pilot allowlist opts in with an Ed25519 public key fingerprint. The web app stores only the SHA256 fingerprint in its cache, bound to the exact service, owner, allocation, provider host fingerprint and configured broker identity for up to one hour. This ephemeral grant leaves saved VPS keys and the portal untouched. To change it, revoke the existing grant first.
2. The gateway verifies a customer's SSH signature before it sends a signed challenge to the console. The lease endpoint verifies a dedicated Ed25519 signature, expiry, an atomic single-use nonce, owner, active service and the actual running allocation. It rejects ambiguous instances and changes during authorization. Ownership and provider readiness are checked again before each upstream connection. Deploy with a shared cache that implements atomic add and correct clocks on both machines.
3. The gateway authenticates the console over verified HTTPS, rejects redirects, checks the nonce and binds the response to the initiating alias and proven key. It pins the provider host key before upstream authentication. It checks the grant every ten seconds and closes on errors, revocation or a changed grant. A lease is valid for at most 35 seconds. Only an interactive shell and SFTP are permitted. Agent, TCP, reverse and X11 forwarding, exec and arbitrary subsystems are blocked. A shell alone does not restrict outgoing traffic from the customer's own container.

## Private preparation

Use a dedicated isolated host with an operating system firewall. Build from the reviewed, tested release with Go 1.26 and verified module checksums. Run `go test -mod=readonly -race -count=2 ./...` and `CGO_ENABLED=0 go build -mod=readonly -trimpath -o servernet-gpu-ssh ./cmd/broker`. Install the binary and the two example units only inside the isolated guest. Neither unit has to run during staging. The binary never listens on its own.

Generate three distinct Ed25519 identities locally on the gateway. Use root-only OpenSSH files at the LoadCredential paths. Never export private keys. The stable gateway host key identifies the customer endpoint. The provider public key belongs only to a dedicated, approved operational identity with a confirmed empty key slot. Never overwrite a portal key. The third key signs lease requests. Provide only its 32-byte public part encoded as standard Base64 to the console. No secret needs to be shared with the web server.

Set OPERATOR_CIDRS to the comma-separated operator and management IPv4 networks in the private limits file. Use network isolation in addition to the application's reserved network checks. Do not route other tenants or administrative services through the guest. The example socket caps sessions, connection bursts and connections per source. Account for the web application's provider API limits before increasing capacity.

## Acceptance

The console configuration uses GPU_SSH_PILOT_SERVICES (comma-separated IDs), GPU_SSH_HOST (one branded label), GPU_SSH_PORT, GPU_SSH_HOST_PIN (OpenSSH SHA256) and GPU_SSH_VERIFY_KEY. The allowlist must stay empty until the host is ready. Test local units, signing, actual revocation, key rotation, file transfer and isolation with two authorized disposable services before enrolling customers. Use a DNS-only record and expose a restricted ingress only after verification. Never store shell transcripts, file contents or request credentials. Roll back by clearing the allowlist, stopping the socket and active service instances, and withdrawing only the pilot mapping.

Tests use loopback socket pairs, ephemeral identities, a synthetic shell, SFTP version negotiation and a fake HTTP transport. TestLocalSFTPTransfer additionally uses the local OpenSSH client and SFTP subsystem to send and retrieve a disposable multi-packet file. Verify that the test ran and did not skip when accepting a release. No test connects to the provider or opens a public port. Failed per-connection instances are collected after exit. Use the system journal to diagnose the process exit status without storing client commands.
