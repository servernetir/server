<?php

namespace App\Services\Cloud;

/** Never offer a credential to an unverified SSH host. */
class RobotGpuAccess
{
    public function verify(string $ip, array $keys, #[\SensitiveParameter] array $request): bool
    {
        if (! $keys || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }
        try {
            $ssh = new \phpseclib4\Net\SFTP($ip, 22, 8);
            $ssh->setTimeout(12);
            $public = $ssh->getServerPublicHostKey();
            $bytes = is_string($public) ? base64_decode(explode(' ', $public)[1] ?? '', true) : false;
            if (! is_string($bytes) || strlen($bytes) < 16) { return false; }
            $sha = 'SHA256:'.rtrim(base64_encode(hash('sha256', $bytes, true)), '=');
            $legacy = implode(':', str_split(md5($bytes), 2));
            $pinned = false;
            foreach ($keys as $row) {
                if (in_array($row['fingerprint'] ?? $row['key']['fingerprint'] ?? '', [$sha, $legacy, 'MD5:'.$legacy], true)) {
                    $pinned = true;
                    break;
                }
            }
            if (! $pinned) { return false; }
            if (isset($request['authorized_key'])) {
                // Receipt matching already checked the exact public key and OS.
                // The customer's private key must never be collected.
                return ! isset($request['password']) && count($request['authorized_key']) === 1;
            }
            if (empty($request['password']) || ! $ssh->login('root', $request['password'])) { return false; }
            if (! preg_match('/\A(ubuntu|debian)\s+(\d+)(?:\.(\d+))?/i', $request['dist'] ?? '', $m)) { return false; }
            $os = strtolower($m[1]);
            $version = $m[2].($os === 'ubuntu' ? '.'.($m[3] ?? '') : '');
            $result = $ssh->exec('test "$(hostname -s)" != rescue && . /etc/os-release && echo "$ID $VERSION_ID"');
            return is_string($result) && strtolower(trim($result)) === $os.' '.$version;
        } catch (\Throwable) {
            return false;
        }
    }
}
