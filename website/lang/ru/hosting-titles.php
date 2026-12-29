<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'Хостинг WordPress | Тарифы NVMe и LiteSpeed',
        'description' => 'Сравните тарифы хостинга WordPress от 5 до 200 ГБ NVMe: LiteSpeed, автоматическая установка и обновления, тестовая среда и кэш Redis на старших тарифах.',
    ],
    'woocommerce' => [
        'title' => 'Хостинг WooCommerce | Магазин с кэшем Redis',
        'description' => 'Хостинг WooCommerce от 10 до 250 ГБ NVMe без ограничения числа товаров. Сравните vCPU, RAM, кэш Redis и CDN каждого тарифа и выберите подходящий магазину.',
    ],
    'download' => [
        'title' => 'Хостинг для файлов | Прямые ссылки для скачивания',
        'description' => 'Хостинг для скачивания файлов от 25 ГБ до 1 ТБ SSD: прямые ссылки, безлимитный трафик, доступ по FTP и SFTP, собственный домен. Сравните тарифы и цены.',
    ],
    'email' => [
        'title' => 'Корпоративная почта на своём домене | Тарифы',
        'description' => 'Почта на вашем домене: от 20 ящиков, веб-почта, защита от спама, поддержка DKIM, SPF и DMARC. Сравните тарифы почтового хостинга от 10 до 100 ГБ.',
    ],
    'backup' => [
        'title' => 'Хранилище для бэкапов | 100 ГБ – 10 ТБ, SFTP',
        'description' => 'Хранилище резервных копий в Германии от 100 ГБ до 10 ТБ для серверов, сайтов и NAS: SFTP и rsync, шифрование на вашей стороне Borg или Restic, снимки.',
    ],
    'reseller-wordpress' => [
        'title' => 'Реселлинг хостинга WordPress | WHM, White Label',
        'description' => 'Реселлинг хостинга WordPress на 25–250 аккаунтов: диски NVMe, панель WHM, собственные серверы имён и биллинг под вашим брендом. Сравните тарифы для агентства.',
    ],
    'reseller-linux' => [
        'title' => 'Реселлинг хостинга cPanel | WHM и White Label',
        'description' => 'Реселлинг cPanel на 25–250 аккаунтов с доступом к WHM. Создавайте пакеты и отдельные аккаунты клиентов, продавайте хостинг под своим брендом и серверами имён.',
    ],
    'reseller-directadmin' => [
        'title' => 'Реселлинг DirectAdmin | От 10 аккаунтов',
        'description' => 'Реселлинг хостинга DirectAdmin на 10–100 аккаунтов: диски NVMe, собственные серверы имён и биллинг White Label. Сравните тарифы, чтобы начать продажи хостинга.',
    ],
    'reseller-windows' => [
        'title' => 'Реселлинг Windows-хостинга | Plesk и MSSQL',
        'description' => 'Реселлинг Windows-хостинга с Plesk: база MSSQL для каждого аккаунта, от 25 до 250 аккаунтов. Сравните объём NVMe, цены и биллинг White Label по тарифам.',
    ],
];
