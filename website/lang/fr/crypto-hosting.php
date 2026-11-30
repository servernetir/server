<?php

return [
    'title' => 'Hébergement cloud avec paiement en USDT',
    'description' => 'Utilisez USDT pour régler une facture ServerNet admissible ou recharger votre portefeuille pour les serveurs cloud pris en charge, les charges de travail GPU et l’utilisation des API d’IA.',
    'link' => 'Comment payer en USDT',
    'breadcrumb' => 'Fil d’Ariane',
    'products' => 'Choisissez un service',
    'catalog' => 'Consultez le catalogue des services pour connaître les tarifs actuels, les emplacements, la disponibilité et les conditions de commande.',
    'payment' => 'Comment fonctionnent les paiements en USDT',
    'networks' => 'Réseaux USDT pris en charge, lorsqu’ils sont proposés sur votre facture :',
    'topup' => 'Recharger votre portefeuille ServerNet',
    'terms' => 'Conditions de service',
    'contact' => 'Contacter l’assistance',
    'cards' => [
        'cloud' => ['name' => 'VPS cloud', 'detail' => 'Choisissez un emplacement et une offre pour un site web, une application ou une charge de travail de longue durée.', 'cta' => 'Voir les offres cloud et leurs tarifs'],
        'hourly' => ['name' => 'VPS à l’heure', 'detail' => 'Utilisez le solde de votre portefeuille pour des projets de courte durée, des environnements de test et des charges variables. Vérifiez le solde initial requis avant de commander.', 'cta' => 'Consulter les offres horaires'],
        'gpu' => ['name' => 'Charges de travail GPU', 'detail' => 'Consultez les offres GPU à l’heure pour l’inférence et les travaux de calcul. La capacité et le crédit initial sont vérifiés lors de la commande.', 'cta' => 'Vérifier la disponibilité GPU'],
        'ai' => ['name' => 'Passerelle API pour l’IA', 'detail' => 'Rechargez votre portefeuille pour la facturation des API à l’usage et consultez le catalogue pour connaître les tarifs des modèles.', 'cta' => 'Voir les modèles d’IA et leurs tarifs'],
        'domains' => ['name' => 'Enregistrement de domaines', 'detail' => 'Vérifiez la disponibilité en temps réel et les prix d’enregistrement. Les conditions varient selon l’extension du domaine.', 'cta' => 'Rechercher un domaine'],
        'n8n' => ['name' => 'n8n géré', 'detail' => 'Comparez les offres dédiées à l’automatisation par emplacement et période de facturation, sous réserve de disponibilité régionale.', 'cta' => 'Voir les offres n8n'],
    ],
    'faq' => [
        ['question' => 'Quand régler une facture ou recharger mon portefeuille ?', 'answer' => 'Pour une facture impayée admissible, choisissez l’option USDT affichée lors du paiement. Pour un service facturé sur le solde du portefeuille, connectez-vous, créez une facture de recharge et sélectionnez USDT si cette option est proposée. Le montant crédité s’affiche dans la devise de votre compte.'],
        ['question' => 'Comment envoyer le paiement ?', 'answer' => 'Utilisez exactement le réseau, l’adresse de destination et le montant en USDT indiqués sur la demande de paiement active. Effectuez le transfert dans le délai indiqué et vérifiez sa confirmation sur la facture avant d’envoyer un autre transfert.'],
        ['question' => 'Ai-je besoin d’une carte internationale ou de justificatifs d’identité ?', 'answer' => 'Un transfert en USDT ne nécessite pas de carte de paiement internationale. La vérification du compte, l’admissibilité régionale et les conditions propres au service restent applicables. Consultez l’écran de commande et les conditions de votre service.'],
        ['question' => 'Quand mon service démarre-t-il ?', 'answer' => 'Consultez le statut de la commande dans votre compte après confirmation du paiement. La mise à disposition dépend du service, de la capacité confirmée et de la réalisation des vérifications requises.'],
    ],
];
