<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'WordPress Hosting Satın Al | NVMe ve LiteSpeed',
        'description' => '5 ile 200 GB NVMe arası WordPress hosting paketlerini karşılaştırın: LiteSpeed, otomatik kurulum ve güncelleme, üst paketlerde staging ve Redis önbellek.',
    ],
    'woocommerce' => [
        'title' => 'WooCommerce Hosting | Redis Önbellekli Paketler',
        'description' => 'Sınırsız ürünlü, 10 ile 250 GB NVMe arası WooCommerce hosting. Paketlerin vCPU, RAM, Redis önbellek ve CDN özelliklerini karşılaştırıp mağazanıza uygun olanı seçin.',
    ],
    'download' => [
        'title' => 'İndirme Hosting | Direkt Link, Sınırsız Trafik',
        'description' => '25 GB ile 1 TB SSD arası dosya indirme hosting: direkt link, sınırsız trafik, FTP ve SFTP erişimi ve kendi alan adınız. Paketleri ve fiyatları karşılaştırın.',
    ],
    'email' => [
        'title' => 'Kurumsal E-posta Hosting | Kendi Alan Adınızla',
        'description' => 'Kendi alan adınızda 20 ve üzeri posta kutusu, webmail, anti-spam ve DKIM, SPF, DMARC desteği. 10 ile 100 GB arası e-posta hosting paketlerini karşılaştırın.',
    ],
    'backup' => [
        'title' => 'Yedekleme Alanı | 100 GB – 10 TB, SFTP ve rsync',
        'description' => 'Sunucu, site ve NAS için Almanya\'da 100 GB ile 10 TB arası yedekleme alanı. SFTP ve rsync erişimi, Borg veya Restic ile istemci tarafı şifreleme, anlık görüntü.',
    ],
    'reseller-wordpress' => [
        'title' => 'WordPress Bayi Hosting | WHM ve White Label',
        'description' => '25 ile 250 hesap arası WordPress bayi hosting: NVMe disk, WHM paneli, özel nameserver ve kendi markanızla faturalama. Ajansınız için paketleri karşılaştırın.',
    ],
    'reseller-linux' => [
        'title' => 'cPanel Bayi Hosting | WHM ve White Label',
        'description' => 'WHM erişimli, 25 ile 250 hesap arası cPanel bayi hosting. Paket oluşturun, müşteri hesaplarını ayırın, özel nameserver ve kendi markanızla satış yapın.',
    ],
    'reseller-directadmin' => [
        'title' => 'DirectAdmin Bayi Hosting | 10 Hesaptan Başlar',
        'description' => '10 ile 100 hesap arası DirectAdmin bayi hosting: NVMe disk, özel nameserver ve white-label faturalama. Hosting satışına başlamak için paketleri karşılaştırın.',
    ],
    'reseller-windows' => [
        'title' => 'Windows Bayi Hosting | Plesk ve MSSQL',
        'description' => 'Plesk panelli Windows bayi hosting: hesap başına MSSQL veritabanı ve 25 ile 250 hesap. Paketlerin NVMe alanını, fiyatını ve white-label faturalamasını karşılaştırın.',
    ],
];
