<?php

return [
    'admission' => 'Le premier démarrage nécessite un crédit disponible de 24 heures ; la facturation commence lorsque le service est prêt. Un redémarrage nécessite seulement une heure de crédit.',
    'hourly_policy' => 'L’arrêt complet d’un GPU facturé à l’heure efface ses fichiers locaux. Après confirmation de l’arrêt, seul le profil du service est conservé pendant 7 jours (168 heures). Une remise en service réussie annule le compte à rebours, qui reprend depuis le début au prochain arrêt. Sans remise en service, le profil est supprimé automatiquement à l’issue du délai et après confirmation finale.',
    'credit_out_subject' => 'Crédit GPU épuisé — :service',
    'credit_out_body' => 'Votre service GPU « :service » a épuisé son crédit et son arrêt est confirmé. Rechargez votre portefeuille pour continuer. L’échéance de conservation confirmée est affichée sur la page du service.',
    'title' => 'Durée de conservation du GPU',
    'policy' => 'L’arrêt complet d’un GPU facturé à l’heure supprime immédiatement les fichiers locaux. Le délai de 7 jours (168 heures) après l’arrêt confirmé conserve uniquement le profil du service, pas vos données ni une sauvegarde. Sans redémarrage, le profil est supprimé automatiquement après l’échéance et la vérification finale. Un redémarrage réussi annule le compte à rebours ; un nouvel arrêt le relance. L’exécution du GPU est facturée uniquement pendant son fonctionnement. Sauvegardez vos fichiers importants sur un stockage indépendant avant l’arrêt.',
    'preview_policy' => 'La politique de conservation de 7 jours après arrêt est en préparation. La suppression automatique conformément à cette politique n’est pas encore activée.',
    'running' => 'Le service fonctionne ; le compte à rebours d’inactivité est annulé.',
    'checking' => 'Vérification de l’arrêt et de l’échéance ; aucune suppression automatique sans confirmation valide.',
    'countdown' => 'Temps restant avant la fin de la conservation',
    'preview' => 'Temps restant selon la durée proposée (suppression automatique désactivée)',
    'due' => 'La durée de conservation est écoulée ; vérification finale du service en attente.',
    'remaining' => ':days j et :clock',
    'delete_at' => 'Échéance de conservation :',
    'confirm_off' => 'Arrêter le service ? L’arrêt complet supprime les fichiers locaux. Enregistrez-les d’abord sur un stockage indépendant. Seul le profil est conservé pendant 7 jours après l’arrêt confirmé ; sans redémarrage, il est supprimé automatiquement après l’échéance et la vérification finale.',
    'email_subject' => 'Échéance de conservation de votre GPU — :service',
    'email_body' => 'Votre service GPU « :service » est arrêté. Les fichiers locaux sont supprimés à l’arrêt complet ; le délai de conservation ne concerne que le profil et expire le :deadline. Pour conserver le service, redémarrez-le dans le panneau avant cette échéance. S’il reste arrêté, le profil est supprimé automatiquement après l’échéance et la vérification finale. L’exécution du GPU est facturée uniquement pendant son fonctionnement. Panneau : https://console.servernet.cloud',
    'terminated' => 'Service GPU résilié après la durée confirmée de 7 jours à l’arrêt.',
];
