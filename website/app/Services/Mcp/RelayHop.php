<?php

namespace App\Services\Mcp;

/** A private, pinned alias for the active relay. Its SSH identity never leaves the gateway. */
final class RelayHop
{
    public const ID = 'relay-de';
    public const PARENT = 'proxmox-ir';

    public static function config(): ?array
    {
        $path = dirname(config('mcp_admin.ssh_registry')).'/relay-de.json';
        if (! is_file($path) || is_link($path) || (fileperms($path) & 0077) !== 0 || filesize($path) > 1024) {
            return null;
        }
        $r = json_decode(file_get_contents($path), true, 4);
        if (! is_int($r['container'] ?? null) || $r['container'] < 100 || $r['container'] > 999999999
            || ! filter_var($r['host'] ?? null, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || ! is_string($r['pin'] ?? null) || ! preg_match('/\A[0-9a-f]{64}\z/', $r['pin'])) {
            return null;
        }
        return $r;
    }

    public static function wrap(array $r, string $command): string
    {
        // The only dynamic argument to the remote shell is one quoted argument after the SSH destination.
        $script = <<<'SH'
. /etc/servernet/relay.conf
test "$RELAY_HOST" = "$1" && test "$RELAY_PORT" = 22 && test "$RELAY_USER" = root || exit 74
hosts=/root/.ssh/known_hosts
records=$(/bin/ssh-keygen -F "$1" -f "$hosts" | grep -v '^#')
test -n "$records" && test "$(printf '%s\n' "$records" | /bin/sha256sum | cut -d' ' -f1)" = "$2" || exit 75
exec /bin/ssh -F /dev/null -T -i "$RELAY_KEY" -p 22 -o BatchMode=yes -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o GlobalKnownHostsFile=/dev/null -o UserKnownHostsFile="$hosts" -o UpdateHostKeys=no -o ForwardAgent=no -o ClearAllForwardings=yes -o ConnectTimeout=5 "root@$1" "$3"
SH;
        return '/usr/sbin/pct exec '.(int) $r['container'].' -- /bin/sh -eu -c '.escapeshellarg($script)
            .' relay '.escapeshellarg($r['host']).' '.escapeshellarg($r['pin']).' '.escapeshellarg($command);
    }
}
