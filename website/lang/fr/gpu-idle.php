<?php

return [
    'admission' => 'Le premier démarrage nécessite un crédit disponible de 24 heures ; la facturation commence lorsque le service est prêt. Un redémarrage nécessite seulement une heure de crédit.',
    'hourly_policy' => 'Pour les GPU facturés à l’heure, la durée de conservation après un arrêt confirmé est de 7 jours. Le redémarrage annule le compte à rebours précédent. Si l’arrêt est toujours confirmé à l’échéance, le service et ses données sont supprimés.',
    'credit_out_subject' => 'Crédit GPU épuisé — :service',
    'credit_out_body' => 'Votre service GPU « :service » a épuisé son crédit et son arrêt est confirmé. Rechargez votre portefeuille pour continuer. L’échéance de conservation confirmée est affichée sur la page du service.',
    'title' => 'Durée de conservation du GPU',
    'policy' => 'Après confirmation de l’arrêt, le profil du service reste disponible pendant 7 jours (168 heures). Si le service n’est pas redémarré avec succès avant l’échéance, il sera automatiquement supprimé et les données restantes pourront être définitivement perdues. Chaque démarrage réussi annule le compte à rebours précédent. La facturation horaire ne s’applique que pendant le fonctionnement. La conservation du profil ne garantit ni le stockage ni la sauvegarde des données ; sauvegardez les données importantes.',
    'preview_policy' => 'La politique de conservation de 7 jours après arrêt est en préparation. La suppression automatique conformément à cette politique n’est pas encore activée.',
    'running' => 'Le service fonctionne ; le compte à rebours d’inactivité est annulé.',
    'checking' => 'Vérification de l’arrêt et de l’échéance ; aucune suppression automatique sans confirmation valide.',
    'countdown' => 'Temps restant avant la fin de la conservation',
    'preview' => 'Temps restant selon la durée proposée (suppression automatique désactivée)',
    'due' => 'La durée de conservation est écoulée ; vérification finale du service en attente.',
    'remaining' => ':days j et :clock',
    'delete_at' => 'Échéance de conservation :',
    'confirm_off' => 'Arrêter ce service ? Vous disposez de 7 jours après la confirmation de l’arrêt pour le redémarrer. Au-delà, le service et ses données peuvent être définitivement supprimés.',
    'email_subject' => 'Échéance de conservation de votre GPU — :service',
    'email_body' => 'Votre service GPU « :service » est arrêté. L’échéance de cette période de conservation est fixée au :deadline. Pour conserver le service, redémarrez-le depuis votre panneau avant cette date et sauvegardez les données importantes. S’il reste arrêté à l’échéance et que les contrôles finaux le confirment, le service et ses données seront automatiquement supprimés. Le GPU est facturé uniquement lorsqu’il fonctionne. ' . "\n" . 'Panneau de contrôle : https://console.servernet.cloud',
    'terminated' => 'Service GPU résilié après la durée confirmée de 7 jours à l’arrêt.',
];
