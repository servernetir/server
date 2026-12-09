#!/bin/bash
# Run only INSIDE a new, unused builder VM, never on a PVE node or an existing guest.
set -euo pipefail
cd "$(dirname -- "$0")"
source ./image.env
if [[ $# != 2 ]]; then echo "usage: $0 --unused-builder NPM_PRIVATE_IPV4" >&2; exit 1; fi
npm_ip=$(python3 -c 'import ipaddress,sys; p=ipaddress.IPv4Address(sys.argv[1]); assert any(p in ipaddress.ip_network(n) for n in ("10.0.0.0/8","172.16.0.0/12","192.168.0.0/16")); print(p)' "$2")
if [[ "${1:-}" != --unused-builder || "$(id -u)" != 0 || "$(systemd-detect-virt --vm)" != kvm || -e /etc/pve ]]; then
    echo "Expected --unused-builder in a dedicated KVM guest as root" >&2; exit 1
fi
for cmd in nginx docker cloud-init python3 systemctl; do command -v "$cmd" >/dev/null; done
systemctl cat qemu-guest-agent.service >/dev/null
# Use a signed, preloaded amd64 image. No pull or application start on this machine.
selected=$COMMUNITY_IMAGE
if ! docker image inspect "$selected" >/dev/null 2>&1; then selected=$COMMUNITY_AMD64_IMAGE_ID; fi
pin=$(docker image inspect -f '{{.Id}}' "$selected")
[[ "$pin" == "$COMMUNITY_AMD64_IMAGE_ID" || "$pin" == "${COMMUNITY_IMAGE##*@}" ]]
[[ "$(docker image inspect -f '{{.Os}}/{{.Architecture}}' "$selected")" == linux/amd64 ]]
[[ -z "$(docker ps -aq)" && -z "$(docker volume ls -q)" ]]
[[ ! -e /var/lib/servernet-community && ! -e /etc/nginx/conf.d/servernet-community.conf ]]
if find /etc/nginx/sites-enabled -mindepth 1 ! -name default -print -quit | grep -q .; then exit 1; fi
if find /etc/nginx/conf.d -name '*.conf' -print -quit | grep -q .; then exit 1; fi
install -d -m 0755 /etc/servernet-community /usr/share/servernet-community
install -m 0644 image.env /etc/servernet-community/image.env
printf '%s\n' "$selected" > /etc/servernet-community/image-reference
printf '%s\n' "$npm_ip" > /etc/servernet-community/npm-ip
install -m 0644 brand/branding.env /etc/servernet-community/branding.env
install -d -m 0755 /usr/share/servernet-community/brand
cp -R brand/public/. /usr/share/servernet-community/brand/
install -m 0644 origin.nginx /etc/servernet-community/origin.nginx
install -m 0755 initialize.py /usr/local/sbin/servernet-community-init
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable docker nginx
# qemu-guest-agent is socket/device activated on some distributions.
systemctl start qemu-guest-agent
systemctl is-active --quiet qemu-guest-agent
echo "Builder payload installed; seal this disposable VM offline as described in README."
