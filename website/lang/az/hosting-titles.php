<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'WordPress hostinqi alın | NVMe və LiteSpeed',
        'description' => '5–200 GB NVMe WordPress hostinq planlarını müqayisə edin: LiteSpeed, avtomatik quraşdırma və yeniləmə, yuxarı planlarda sınaq mühiti və Redis keşi.',
    ],
    'woocommerce' => [
        'title' => 'WooCommerce hostinqi | Redis keşli mağaza planları',
        'description' => 'Limitsiz məhsullu 10–250 GB NVMe WooCommerce hostinqi. Hər planın vCPU, RAM, Redis keşi və CDN imkanlarını müqayisə edib mağazanıza uyğun olanı seçin.',
    ],
    'download' => [
        'title' => 'Yükləmə hostinqi | Birbaşa link, limitsiz trafik',
        'description' => 'Fayl yükləmələri üçün 25 GB-dan 1 TB SSD-yə qədər hostinq: birbaşa keçidlər, limitsiz trafik, FTP və SFTP girişi, öz domeniniz. Plan və qiymətləri müqayisə edin.',
    ],
    'email' => [
        'title' => 'Öz domeninizdə biznes e-poçt hostinqi',
        'description' => 'Öz domeninizdə 20 və daha çox poçt qutusu, veb-poçt, anti-spam, DKIM, SPF və DMARC dəstəyi. 10–100 GB e-poçt hostinqi planlarını və qiymətləri müqayisə edin.',
    ],
    'backup' => [
        'title' => 'Yedəkləmə yaddaşı | 100 GB – 10 TB, SFTP, rsync',
        'description' => 'Server, sayt və NAS üçün Almaniyada 100 GB-dan 10 TB-a qədər yedəkləmə yaddaşı: SFTP və rsync girişi, Borg və ya Restic ilə sizin tərəfdə şifrələmə, snapshot.',
    ],
    'reseller-wordpress' => [
        'title' => 'WordPress reseller hostinqi | WHM, White Label',
        'description' => '25–250 hesablı WordPress reseller hostinqi: NVMe disk, WHM paneli, şəxsi ad serverləri və öz brendinizlə hesablaşma. Agentliyiniz üçün planları müqayisə edin.',
    ],
    'reseller-linux' => [
        'title' => 'cPanel reseller hostinqi | WHM və White Label',
        'description' => 'WHM girişi olan 25–250 hesablı cPanel reseller hostinqi. Paketlər yaradın, müştəri hesablarını ayırın, şəxsi ad serverləri və öz brendinizlə satın.',
    ],
    'reseller-directadmin' => [
        'title' => 'DirectAdmin reseller hostinqi | 10 hesabdan',
        'description' => '10–100 hesablı DirectAdmin reseller hostinqi: NVMe disk, şəxsi ad serverləri və White Label hesablaşma. Hostinq satışına başlamaq üçün planları müqayisə edin.',
    ],
    'reseller-windows' => [
        'title' => 'Windows reseller hostinqi | Plesk və MSSQL',
        'description' => 'Plesk ilə Windows reseller hostinqi: hər hesab üçün MSSQL bazası və 25–250 hesab. Planların NVMe həcmini, qiymətini və White Label hesablaşmasını müqayisə edin.',
    ],
];
