# Private Proxmox template for managed community servers

The delivery worker clones a clean cloud-init KVM template, installs the guest's unique allocation through `/usr/local/sbin/servernet-community-init` on standard input, then publishes its origin through NPM and verifies its public identity. There is one application volume per VM. No accounts, media routing rules, database, machine identities or customer credentials belong in the master.

## Reproduce the image cache

The release, immutable OCI index digest and amd64 image configuration ID are in `image.env`. The binaries use signed upstream Fluxer. The public notices are in `brand/public/software.html`. The private panel, wallet and Proxmox integration are maintained in ServerNet.

On an amd64 build machine with Docker and a trusted copy of cosign:

```bash
source ./image.env
cosign verify "$COMMUNITY_IMAGE" \
  --certificate-identity https://github.com/fluxerapp/fluxer/.github/workflows/release-image-set.yaml@refs/heads/main \
  --certificate-oidc-issuer https://token.actions.githubusercontent.com
docker pull --platform linux/amd64 "$COMMUNITY_IMAGE"
docker image inspect -f '{{.Id}} {{.Os}}/{{.Architecture}}' "$COMMUNITY_IMAGE"
```

For offline builders export and transport the verified amd64 image with `docker save` / `docker load`. Installation accepts the signed index (Docker containerd storage) or the pinned amd64 image configuration ID (classic storage). Production clones never download software or run an installer fetched from the internet.

## Build and seal

1. Check node inventory, template ID, free space and RAM. Full-clone the OS template to a new **stopped** builder. Mark it with its own name and description. In Iran the verified Ubuntu 24.04 source VMID was 9002. It had a 3.5-GiB disk, so enlarge the **new** disk before boot. Use two cores, 4 GiB RAM and a 32-GiB disk for the builder. Keep the builder on isolated user-mode networking with no inbound interface on the production bridges.
2. Install Docker Engine, nginx, Python 3, cloud-init and qemu-guest-agent in the disposable builder. Copy this directory into it and load the verified image. Inside the builder run `sudo bash prepare-template.sh --unused-builder NPM_PRIVATE_IPV4` with the actual origin address of the proxy. This copies the payload, verifies the image and keeps the application stopped. NPM must reach the customer VM directly from this address. There is no unauthenticated first-user claim endpoint during initialization.
3. Before testing any customer initialization, stop the fresh builder and snapshot it. Test on a new clone or this snapshot. Only after isolated acceptance on the exact payload, restore the pristine snapshot if testing used the builder. Verify Docker has no containers, no volumes and no service journal or ready marker.
4. On the pristine builder, remove disposable builder authorized keys, build work directories, DHCP lease cache, guest SSH host keys, SSH service instance keys, systemd random seed and machine-specific cloud-init data. Use `cloud-init clean --logs --seed --machine-id`; cloud-init must regenerate SSH host keys on each clone. Empty builder cloud-init password, SSH-key and custom user-data fields on the **stopped new VM**. Confirm no shared Docker identity or service secrets remain.
5. The Proxmox host must have the verified, version-aligned `servernet-community-media` snippet installed. Ensure its storage has `snippets` enabled. Configure the hook on the stopped **new** template builder once, set `qm set NEW_ID --ciupgrade 0`, mark its description `servernet-community-template=2026.1206.153645`, make it a template with `qm template NEW_ID`, and grant the existing application token the template-specific `PVETemplateUser` role (exactly `VM.Audit,VM.Clone`). Check the clone inherits `ciupgrade: 0` before boot. Proxmox otherwise generates package upgrades at first boot, delaying SSH availability and changing the verified image. Apply OS security updates in a new tested image release. The application clone token does not set hooks. Sales stay off until the admission variables and a live customer-scope acceptance pass.
6. Verify two disposable clones get different host/SSH keys, database keys, application sessions and owner credentials. An external test must check both a TCP and a UDP WebRTC media path on the assigned public IP and same port. A ready web endpoint alone does not establish voice reachability.

## Worker contract

Each request contains exactly `service_id`, `hostname`, `nonce`, `admin_password`, `private_ip`, `media_public_ip` and `media_port`. The worker writes JSON on stdin through its pinned management connection. It stores the password encrypted and supplies the same request on retries. The only administrator created is `owner`. The helper hands the password directly to the local API, verifies the returned account and its admin privileges, applies invite-only registration, logs out its short-lived session and publishes the marker. It never writes the admin password into the guest journal, CLI, nginx configuration or logs. Once a customer can log in, retrying setup preserves their password and account changes.

The private HTTP origin listens on the allocated guest IP at port 80. The only accepted upstream proxy is the configured NPM address. It proxies the whole origin including WebSocket upgrades and `/livekit` to the bundled application on loopback. DNS must resolve to NPM for HTTPS and the media ACL must authorize the separate direct TCP/UDP endpoints. Each clone advertises its assigned public media IP explicitly. Application traffic is independent of the public Fluxer service.

The marker at `/.well-known/servernet-community` carries only `service_id` and `nonce`. Before delivering the URL or credentials, compare it to the private allocation, check edge/API health and verify public discovery reports configured setup and the expected branding. Keep upstream `/LICENSE`, `/THIRD_PARTY_LICENSES.md` and the matching source available. Any future modifications to the covered source need a version-specific corresponding-source offer.

Sources: [self-hosted container](https://docs.fluxer.com/operator/docker/), [voice options](https://docs.fluxer.com/operator/voice-servers/), [upstream health probes](https://docs.fluxer.com/operator/monitoring/), [release signatures](https://docs.fluxer.com/operator/security/), and [pinned source](https://github.com/fluxerapp/fluxer/tree/820524968595c4feaff19ab5fe95b48c461d6d7f).
