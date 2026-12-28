<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'Hébergement WordPress | Offres NVMe et LiteSpeed',
        'description' => 'Comparez les offres d’hébergement WordPress de 5 à 200 Go NVMe : LiteSpeed, installation et mises à jour automatiques, préproduction et Redis selon l’offre.',
    ],
    'woocommerce' => [
        'title' => 'Hébergement WooCommerce | Boutique avec Redis',
        'description' => 'Hébergement WooCommerce de 10 à 250 Go NVMe, produits illimités. Comparez vCPU, RAM, cache Redis et CDN de chaque offre et choisissez celle de votre boutique.',
    ],
    'download' => [
        'title' => 'Hébergement de fichiers | Liens de téléchargement',
        'description' => 'Hébergement de téléchargement de 25 Go à 1 To SSD : liens directs, trafic illimité, accès FTP et SFTP, votre propre domaine. Comparez les offres et les prix.',
    ],
    'email' => [
        'title' => 'E-mail professionnel sur votre propre domaine',
        'description' => 'E-mail professionnel sur votre domaine : 20 boîtes ou plus, webmail, antispam, prise en charge de DKIM, SPF et DMARC. Comparez les offres de 10 à 100 Go.',
    ],
    'backup' => [
        'title' => 'Stockage de sauvegarde | 100 Go à 10 To en SFTP',
        'description' => 'Stockage de sauvegarde en Allemagne de 100 Go à 10 To pour serveurs, sites et NAS : SFTP et rsync, chiffrement côté client avec Borg ou Restic, instantanés.',
    ],
    'reseller-wordpress' => [
        'title' => 'Revendeur WordPress | WHM et marque blanche',
        'description' => 'Hébergement revendeur WordPress de 25 à 250 comptes : stockage NVMe, panneau WHM, serveurs de noms privés et facturation à votre marque. Comparez les offres.',
    ],
    'reseller-linux' => [
        'title' => 'Revendeur cPanel | WHM et marque blanche',
        'description' => 'Hébergement revendeur cPanel de 25 à 250 comptes avec accès WHM. Créez vos offres, séparez les comptes clients et vendez sous votre marque et vos serveurs de noms.',
    ],
    'reseller-directadmin' => [
        'title' => 'Revendeur DirectAdmin | Dès 10 comptes',
        'description' => 'Hébergement revendeur DirectAdmin de 10 à 100 comptes : stockage NVMe, serveurs de noms privés et facturation en marque blanche. Comparez les offres pour débuter.',
    ],
    'reseller-windows' => [
        'title' => 'Revendeur Windows | Plesk et MSSQL',
        'description' => 'Hébergement revendeur Windows avec Plesk : une base MSSQL par compte, de 25 à 250 comptes. Comparez stockage NVMe, prix et facturation en marque blanche.',
    ],
];
