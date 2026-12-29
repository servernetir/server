<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'Buy WordPress Hosting | NVMe & LiteSpeed Plans',
        'description' => 'Compare WordPress hosting plans from 5 to 200 GB NVMe on LiteSpeed, with automatic installs and updates, plus staging and Redis cache on higher plans.',
    ],
    'woocommerce' => [
        'title' => 'WooCommerce Hosting | Store Plans with Redis',
        'description' => 'WooCommerce hosting from 10 to 250 GB NVMe with unlimited products. Compare the vCPU, RAM, Redis cache and CDN of each plan and choose one for your store.',
    ],
    'download' => [
        'title' => 'Download Hosting | Direct Links, Unmetered Traffic',
        'description' => 'File download hosting from 25 GB to 1 TB SSD with direct links, unmetered traffic, FTP and SFTP access and your own domain. Compare plans and prices.',
    ],
    'email' => [
        'title' => 'Business Email Hosting on Your Own Domain',
        'description' => 'Business email on your own domain with 20 or more mailboxes, webmail, anti-spam and DKIM, SPF and DMARC support. Compare 10 to 100 GB email hosting plans.',
    ],
    'backup' => [
        'title' => 'Backup Storage | 100 GB to 10 TB over SFTP & rsync',
        'description' => 'Off-site backup storage in Germany from 100 GB to 10 TB for servers, sites and NAS. SFTP and rsync access, client-side Borg or Restic encryption, snapshots.',
    ],
    'reseller-wordpress' => [
        'title' => 'WordPress Reseller Hosting | WHM & White Label',
        'description' => 'WordPress reseller hosting with 25 to 250 accounts, NVMe storage, a WHM panel, private nameservers and white-label billing. Compare plans for your agency.',
    ],
    'reseller-linux' => [
        'title' => 'cPanel Reseller Hosting | WHM & White Label',
        'description' => 'cPanel reseller hosting with 25 to 250 accounts and WHM access. Create packages, separate client accounts and sell with private nameservers and your brand.',
    ],
    'reseller-directadmin' => [
        'title' => 'DirectAdmin Reseller Hosting | From 10 Accounts',
        'description' => 'DirectAdmin reseller hosting with 10 to 100 accounts, NVMe storage, private nameservers and white-label billing. Compare plans to start selling hosting.',
    ],
    'reseller-windows' => [
        'title' => 'Windows Reseller Hosting | Plesk & MSSQL',
        'description' => 'Windows reseller hosting with Plesk, an MSSQL database per account and 25 to 250 accounts. Compare NVMe storage, prices and white-label billing by plan.',
    ],
];
