<?php

namespace App\Support;

/** Public, cache-safe navigation. Never grants an order or computes a tariff. */
final class SalesGuide
{
    private const LINKS = [
        'hour' => 'vps/hourly#hourly-calculator',
        'cloud' => 'cloud#plans',
        'metal' => 'dedicated/germany',
        'auction' => 'dedicated/auction',
        'gpu' => 'gpu#gpu-configure',
        'single' => 'gpu#gpu-dedicated',
        'flow' => 'cloud/n8n#configure',
        'chat' => 'cloud/community',
        'ai' => 'ai',
        'block' => 'cloud/block-storage',
        'obj' => 'cloud/object-storage',
        'box' => 'cloud/storage-box',
        'name' => 'domains#dm-form',
        'move' => 'domains/transfer',
        'web' => 'hosting/linux',
        'win' => 'hosting/windows',
        'wp' => 'hosting/wordpress',
        'shop' => 'hosting/woocommerce',
        'python' => 'hosting/python',
        'mail' => 'hosting/email',
        'build' => 'services/site-builder',
        'panel' => 'services/licenses',
        'resell' => 'hosting/reseller-linux',
        'control' => 'services/licenses/cpanel',
        'backup' => 'services/licenses/jetbackup',
        'secure' => 'services/licenses/imunify360',
        'team' => 'solutions/managed',
        'design' => 'solutions/web-design',
        'protection' => 'services/ssl',
    ];

    private const SETS = [
        'compute' => ['cloud', 'hour', 'metal'],
        'windows' => ['win', 'cloud', 'hour'],
        'dedicated' => ['metal', 'auction', 'cloud'],
        'gpu' => ['gpu', 'single', 'ai'],
        'flow' => ['flow', 'python', 'cloud'],
        'team' => ['chat', 'flow', 'mail'],
        'storage' => ['box', 'block', 'obj'],
        'domain' => ['name', 'move', 'web'],
        'agency' => ['resell', 'panel', 'cloud'],
        'web' => ['web', 'wp', 'build'],
        'shop' => ['wp', 'shop', 'cloud'],
        'app' => ['python', 'win', 'cloud'],
        'mail' => ['mail', 'name', 'flow'],
        'builder' => ['build', 'wp', 'design'],
        'license' => ['control', 'backup', 'secure'],
        'security' => ['protection', 'secure', 'box'],
        'services' => ['team', 'cloud', 'flow'],
        'automation' => ['flow', 'ai', 'gpu'],
    ];

    /** Only known public product paths. Country and hourly VPS pages have their own picker. */
    private const PAGES = [
        'compute' => 'cloud cloud/iaas cloud/kubernetes vps/cloud vps/international vps/turkiye vps/linux vps/crypto vps/no-kyc',
        'windows' => 'vps/windows vps/trading hosting/windows',
        'dedicated' => 'cloud/bmaas dedicated/auction dedicated/budget dedicated/canada dedicated/cloud dedicated/custom dedicated/ecommerce dedicated/finland dedicated/france dedicated/germany dedicated/hetzner dedicated/iran dedicated/iran-infrastructure dedicated/managed dedicated/ovh dedicated/usa',
        'gpu' => 'gpu cloud/ai-infrastructure',
        'flow' => 'cloud/n8n solutions/bpmn-designer solutions/bpmn-erp',
        'team' => 'cloud/community vps/discord solutions/cloud-phone solutions/remote',
        'storage' => 'cloud/block-storage cloud/object-storage cloud/storage-box hosting/backup hosting/download',
        'domain' => 'domains domains/transfer domain/backorder domain/ir domain/persian domain/popular-tlds domain/premium',
        'agency' => 'domain/reseller hosting/reseller-directadmin hosting/reseller-linux hosting/reseller-windows hosting/reseller-wordpress',
        'web' => 'hosting/linux',
        'shop' => 'hosting/wordpress hosting/woocommerce services/wordpress-care',
        'app' => 'hosting/python',
        'mail' => 'hosting/email transactional-email',
        'builder' => 'services/site-builder solutions/web-design solutions/seo-services',
        'license' => 'services/licenses',
        'security' => 'services/ssl services/security cloud/ddos-protection cloud/cdn',
        'services' => 'services/devops services/more services/premium-support solutions solutions/infrastructure solutions/managed',
        'automation' => 'ai ai/studio solutions/ai-agents',
    ];

    public static function page(string $path, string $locale): ?array
    {
        if (!in_array($locale, ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'], true)) {
            return null;
        }
        $prefix = $locale === 'fa' ? '/' : '/'.$locale.'/';
        if (!str_starts_with($path, $prefix)) {
            return null;
        }
        $slug = rtrim(substr($path, strlen($prefix)), '/');
        if ($locale === 'fa' && in_array($slug, ['vps/crypto', 'vps/no-kyc'], true)) {
            return null;
        }
        $group = null;
        if (str_starts_with($slug, 'services/licenses/') && isset(LicenseDirectory::ITEMS[substr($slug, strlen('services/licenses/'))])) {
            $group = 'license';
        } else {
            foreach (self::PAGES as $key => $names) {
                if (in_array($slug, explode(' ', $names), true)) {
                    $group = $key;
                    break;
                }
            }
        }
        if ($group === null) {
            return null;
        }
        $links = [];
        foreach (self::SETS[$group] as $choice) {
            $link = self::LINKS[$choice];
            $same = explode('#', $link)[0] === $slug;
            $links[$choice] = $same ? match ($choice) {
                'cloud' => '#plans',
                'gpu' => '#gpu-configure',
                'single' => '#gpu-dedicated',
                'flow' => '#configure',
                'name' => '#dm-form',
                'move' => '#dt-top',
                'block', 'box', 'obj' => '#storage-offers',
                'ai' => '#ai-platform',
                'build' => '#sb-start',
                default => '#main',
            } : $prefix.$link;
        }

        return ['group' => $group, 'slug' => $slug, 'links' => $links];
    }
}
