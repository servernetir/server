<?php

namespace App\Support;

use App\Models\Service;
use App\Services\Provisioning\HetznerStorageClient;
use App\Services\Provisioning\HetznerStorageProvisioner;

/** Independently of existing_storage_binding, which also governs billing restoration. */
final class StorageBoxConnection
{
    /** Local delivery facts only. Never decrypt a password or contact the provider on a page view. */
    public static function automatic(Service $service, ?int $owner): ?array
    {
        $meta = (array) $service->provision_meta;
        $id = $meta['hetzner_box_id'] ?? null;
        $user = $service->username;
        $type = $meta['box_type'] ?? null;
        $location = $meta['location'] ?? null;

        if (! $owner || ! $service->exists || (int) $service->customer_id !== $owner
            || $service->status !== 'active' || $service->provision_status !== 'done'
            || $service->suspended_at !== null || $service->cancelled_at !== null
            || $service->server?->type !== 'hetzner_storage' || ($meta['driver'] ?? null) !== 'hetzner_storage'
            || array_key_exists('existing_storage_binding', $meta) || isset($meta['manual_action'])
            || isset($meta['hetzner_pending_action']) || ($meta['hetzner_password_known'] ?? null) !== true
            || ! filled($service->getRawOriginal('password'))
            || ! (is_int($id) || is_string($id)) || ! preg_match('/\A[1-9][0-9]*\z/D', (string) $id)
            || ! is_string($user) || ! preg_match('/\Au[0-9]+\z/D', $user)
            || ($meta['host'] ?? null) !== $user.'.your-storagebox.de'
            || ! is_string($type) || $type === '' || ! is_string($location) || $location === '') {
            return null;
        }

        // A catalog order must still match its original project, size and region.
        if (array_key_exists('storage_box_offer', $meta)) {
            $offer = $meta['storage_box_offer'];
            if (! is_array($offer) || ($offer['type'] ?? null) !== $type || ($offer['location'] ?? null) !== $location
                || ! in_array($offer['server_id'] ?? null, [(int) $service->server_id, (string) $service->server_id], true)) {
                return null;
            }
        } elseif (! is_string($meta['hetzner_create_attempted_at'] ?? null) || blank($meta['hetzner_create_attempted_at'])) {
            return null;
        }

        return ['id' => (string) $id, 'host' => $meta['host'], 'username' => $user,
            'type' => $type, 'location' => $location, 'server_id' => $service->server_id];
    }

    /** One read of the exact box. Neither a name search nor a reset is a recovery path here. */
    public static function protocols(Service $service, int $owner): ?array
    {
        $expected = self::automatic($service, $owner);
        if (! $expected) {
            return null;
        }

        $response = (new HetznerStorageClient($service->server))->getBox($expected['id']);
        $box = $response['data']['storage_box'] ?? null;
        $id = $box['id'] ?? null;
        $access = $box['access_settings'] ?? null;
        if (! $response['ok'] || ! is_array($box) || ($box['status'] ?? null) !== 'active'
            || ! (is_int($id) || is_string($id)) || (string) $id !== $expected['id']
            || ($box['name'] ?? null) !== HetznerStorageProvisioner::boxName($service)
            || ($box['labels']['source'] ?? null) !== 'servernet'
            || ($box['labels']['service'] ?? null) !== (string) $service->id
            || ($box['server'] ?? null) !== $expected['host'] || ($box['username'] ?? null) !== $expected['username']
            || ($box['storage_box_type']['name'] ?? null) !== $expected['type']
            || ($box['location']['name'] ?? null) !== $expected['location']
            || ! is_array($access) || ($access['reachable_externally'] ?? null) !== true) {
            return null;
        }

        // Standard SFTP is always on. Extended SFTP and WebDAV are optional.
        return ['port' => ($access['ssh_enabled'] ?? null) === true ? 23 : 22,
            'webdav' => ($access['webdav_enabled'] ?? null) === true];
    }
}
