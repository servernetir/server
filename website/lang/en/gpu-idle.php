<?php

return [
    'admission' => 'Initial start requires 24 hours of available credit; billing starts when ready. Restart requires only one hour of credit.',
    'hourly_policy' => 'For hourly GPU services, retention after confirmed shutdown is 7 days. Restarting cancels the previous countdown. If the service is still confirmed stopped at the deadline, the service and its data will be deleted.',
    'credit_out_subject' => 'GPU credit exhausted — :service',
    'credit_out_body' => 'Your GPU service “:service” ran out of credit and shutdown was confirmed. Top up your wallet to continue. The verified retention deadline is shown on the service page.',
    'title' => 'GPU retention period',
    'policy' => 'After a confirmed shutdown, the service profile remains available for 7 days (168 hours). If you do not successfully start it before the deadline, the service will be automatically deleted and any remaining data may be permanently lost. Each successful start cancels the previous countdown. Hourly usage is charged only while running. Profile retention is not a data-storage or backup guarantee; back up important data.',
    'preview_policy' => 'The 7-day idle retention policy is being prepared. Automatic deletion under this policy is not enabled yet.',
    'running' => 'The service is running; the idle countdown is cancelled.',
    'checking' => 'Verifying shutdown and the retention deadline; automatic deletion will not take place without valid confirmation.',
    'countdown' => 'Time remaining in the retention period',
    'preview' => 'Time remaining in the proposed retention period (automatic deletion disabled)',
    'due' => 'The retention period has ended; awaiting final service verification.',
    'remaining' => ':days days and :clock',
    'delete_at' => 'Retention deadline:',
    'confirm_off' => 'Shut down this service? You have 7 days from confirmed shutdown to start it again. After the deadline, the service and its data may be permanently deleted.',
    'email_subject' => 'Your GPU retention deadline — :service',
    'email_body' => 'Your GPU service “:service” is stopped. The retention deadline for this stopped period is :deadline. To retain the service, start it in your control panel before this time and back up important data. If it remains stopped when the deadline expires and the final checks confirm its state, the service and its data will be automatically deleted. GPU usage is charged only while running. ' . "\n" . 'Control panel: https://console.servernet.cloud',
    'terminated' => 'GPU service terminated after the confirmed 7-day stopped retention period.',
];
