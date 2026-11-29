<?php
return [
    'title' => 'Daily recovery points', 'back' => 'Back to server',
    'description' => 'Up to seven successful daily disk recovery points. The history grows from activation; earlier days cannot be reconstructed.',
    'warning' => 'These points share the server storage and are not an independent backup. Live disk points may be crash-consistent; application consistency is not guaranteed without guest coordination.',
    'choose' => 'Recovery date (UTC)',
    'stop_first' => 'Shut down the server from its management page first. Recovery is accepted only after the infrastructure confirms it is stopped. Start it yourself after recovery completes.',
    'acknowledge' => 'I understand that all current disks will return to the selected time and changes made afterwards will be lost. Previous passwords and application settings may also return.',
    'confirm' => 'Type RESTORE to confirm data replacement', 'restore' => 'Restore selected point',
    'submitted' => 'Recovery request recorded. Completion must be confirmed below.',
    'not_submitted' => 'Recovery was not confirmed. Check the operation state below; do not repeat an uncertain request. Contact support if it remains unresolved.',
    'unavailable' => 'Recovery points cannot be verified right now.',
    'empty' => 'No completed daily recovery point is available yet.',
    'state_dispatching' => 'Recovery admission is recorded. Awaiting confirmation; further power and recovery actions are blocked.',
    'state_processing' => 'Recovery is processing. This page checks the task every 15 seconds.',
    'state_uncertain' => 'The outcome is unknown. Further power and recovery actions are blocked until support reconciles it.',
    'state_done' => 'The infrastructure confirmed successful disk recovery. The server remains off; you can now start it from its management page.',
    'state_failed' => 'The infrastructure did not confirm successful recovery. Contact support before relying on the restored data.',
];
