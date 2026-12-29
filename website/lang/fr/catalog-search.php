<?php

/** Search copy and price-table text for /domains, plus the /servers description. Contains no prices. */
return [
    'domains' => [
        'title' => 'Acheter un domaine | Prix et renouvellement — ServerNet',
        'description' => 'Cherchez un nom et comparez les prix actuels d’enregistrement et de renouvellement en .com, .net, .org et des centaines d’autres extensions.',
        'crumb' => 'Enregistrement de domaine',
        'prices_title' => 'Prix d’enregistrement et de renouvellement',
        'prices_text' => 'Ces prix viennent de la même grille que celle du paiement. Certaines extensions sont en promotion la première période : vérifiez aussi le prix du renouvellement.',
        'extension' => 'Extension',
        'register' => 'Enregistrement',
        'renew' => 'Renouvellement annuel (estimation)',
        'discount' => 'Remise première période',
        'one_year' => '1 an',
        'no_renewal' => 'Sur demande',
        'transfer_link' => 'Transférer un domaine vers ServerNet',
        'ir_link' => 'Conditions pour les domaines .ir',
        'faq_title' => 'Questions sur l’enregistrement de domaine',
        'faq' => [
            ['Le renouvellement coûte-t-il autant que la première année ?', 'Pas toujours. Chaque extension a son propre prix de renouvellement, parfois plus élevé que la première période. La colonne indique l’estimation du jour et le montant exact s’affiche au paiement.'],
            ['Pourquoi certaines extensions sont-elles si peu chères la première année ?', 'La remise du registre ne couvre que la première période. Si vous gardez le nom plusieurs années, comparez le total enregistrement et renouvellements plutôt que le prix de départ.'],
            ['Comment transférer un domaine depuis un autre prestataire ?', 'Demandez le code de transfert (EPP) à votre prestataire actuel, puis saisissez-le sur la page du domaine après le paiement. Le transfert prend en général 5 à 7 jours et comprend un an de renouvellement.'],
            ['Pourquoi un nom précis coûte-t-il plus cher que dans le tableau ?', 'Les registres vendent certains noms courts ou recherchés à un tarif premium. Le résultat de recherche affiche le prix exact de chaque nom.'],
            ['Que faut-il pour un domaine .ir ?', 'Un domaine .ir exige un identifiant IRNIC et son prix ne figure pas dans ce tableau. La page du domaine .ir explique les conditions.'],
        ],
    ],
    'servers' => [
        'description' => 'Comparez les serveurs HP, Dell et autres : châssis, évolution, gestion à distance et pièces compatibles. Demandez ensuite le prix et le délai.',
    ],
];
