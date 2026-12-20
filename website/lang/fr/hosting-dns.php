<?php

return [
    'title' => 'Connexion du domaine',
    'loading' => 'Vérification en cours…',
    'loading_note' => 'Comparaison des serveurs de noms du domaine avec ceux de cet hébergement.',
    'current' => 'Serveurs de noms actuels',
    'expected' => 'Serveurs de noms de cet hébergement',
    'checked' => 'Dernière vérification',
    'recheck' => 'Vérifier à nouveau',
    'whois' => 'Consulter le Whois du domaine',
    'preserved_note' => 'Vos enregistrements et votre service DNS ont été conservés. Pour transférer le site, vérifiez les réglages actuels et modifiez uniquement les enregistrements web nécessaires. Conservez ceux de la messagerie et des autres services. Même si les serveurs de noms correspondent, vérifiez que le site pointe vers le nouvel hébergement.',
    'preserved_web_ip' => 'Adresse IP publique du nouvel hébergement pour votre site',
    'states' => [
        'correct' => 'Serveurs de noms correctement configurés',
        'mismatch' => 'Les serveurs de noms diffèrent de ceux de cet hébergement',
        'missing' => 'Aucun serveur de noms public trouvé',
        'unknown' => 'Vérification momentanément indisponible',
        'unconfigured' => 'Le support doit vérifier la configuration de l’hébergement',
        'managed' => 'Sous-domaine géré par ServerNet',
    ],
    'notes' => [
        'correct' => 'Les serveurs de noms publics correspondent à cet hébergement. La disponibilité du site et le certificat SSL restent à vérifier.',
        'mismatch' => 'Pour une connexion directe, indiquez les serveurs de noms ci-dessous chez votre bureau d’enregistrement. Si vous utilisez Cloudflare ou un autre fournisseur DNS, faites pointer ses enregistrements vers votre hébergement. Des serveurs de noms différents ne signalent pas forcément une panne. La propagation peut prendre jusqu’à 48 heures.',
        'missing' => 'Vérifiez le nom et l’enregistrement du domaine, puis indiquez les serveurs de noms ci-dessous chez votre bureau d’enregistrement. La propagation DNS peut prendre jusqu’à 48 heures.',
        'unknown' => 'La recherche n’a donné aucun résultat valide. La configuration peut être correcte. Réessayez plus tard.',
        'unconfigured' => 'La configuration des serveurs de noms est incomplète. Contactez le support et évitez d’utiliser les serveurs de noms d’un autre hébergement.',
        'managed' => 'ServerNet gère le DNS de ce sous-domaine. Vous pouvez conserver les serveurs de noms du domaine parent.',
    ],
];
