<?php

return [
    'windows' => [
        'title' => 'Hébergement Windows | ASP.NET, MSSQL et Plesk',
        'description' => 'Comparez les offres d\'hébergement Windows pour ASP.NET et MSSQL avec Plesk. Vérifiez les quotas de bases de données, le stockage et les exigences de déploiement avant de commander.',
        'guide_title' => 'Hébergement ASP.NET ou VPS Windows ?',
        'guide_intro' => 'Faites correspondre les besoins de votre application IIS et de MSSQL à l\'offre d\'hébergement. L\'hébergement mutualisé ne fournit pas l\'administration complète du système ni un bureau RDP.',
        'checks' => [
            'Identifiez la version de .NET et le mode de déploiement : dépendant du framework ou autonome. Vérifiez la compatibilité du runtime et les paramètres IIS requis avant de commander.',
            'Comparez le nombre de bases, le stockage autorisé et les exigences de connexion avec l\'offre. Une connexion via SSMS ne donne pas les droits administrateur Windows.',
            'Pour les logiciels système, Docker, les services persistants ou la maîtrise des ports, comparez les offres VPS et les systèmes disponibles à la commande.',
        ],
        'related_label' => 'Comparer les options d\'hébergement',
        'other' => 'Hébergement Linux pour PHP et WordPress',
        'other_slug' => 'linux',
        'vps' => 'Comparer les coûts horaires de VPS',
        'contact' => 'Vérifier la compatibilité de l\'application avec l\'assistance',
    ],
    'linux' => [
        'title' => 'Hébergement Linux | Offres PHP et WordPress',
        'description' => 'Comparez les offres d\'hébergement Linux pour PHP et WordPress. Vérifiez le stockage, les quotas de bases et les conditions du panneau de contrôle avant de commander.',
        'guide_title' => 'Choisir un hébergement Linux pour PHP, WordPress et les bases de données',
        'guide_intro' => 'Le système d\'exploitation de votre ordinateur ne détermine pas l\'hébergement nécessaire. Comparez le langage de l\'application, la base de données, les ressources utilisées et les accès de déploiement avec l\'offre.',
        'checks' => [
            'Vérifiez la version de PHP et les extensions nécessaires à votre thème, CMS ou framework. Le nom d\'un panneau de contrôle ne suffit pas à établir la compatibilité logicielle.',
            'Comparez les quotas de stockage de fichiers, de bases et d\'e-mail ainsi que les limites de ressources avec l\'usage réel. Conservez un plan de récupération indépendant.',
            'Comparez l\'hébergement Windows pour les dépendances IIS ou MSSQL. Les logiciels système et le contrôle complet des services nécessitent d\'évaluer un VPS.',
        ],
        'related_label' => 'Comparer les options d\'hébergement',
        'other' => 'Hébergement Windows pour ASP.NET et MSSQL',
        'other_slug' => 'windows',
        'vps' => 'Comparer les coûts horaires de VPS',
        'contact' => 'Obtenir de l\'aide pour choisir une offre',
    ],
];
