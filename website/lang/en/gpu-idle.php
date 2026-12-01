<?php

return [
    'admission' => 'Initial start requires 24 hours of available credit; billing starts when ready. Restart requires only one hour of credit.',
    'hourly_policy' => 'Fully stopping an hourly GPU deletes its local files. The service profile is retained for 7 days (168 hours) after confirmed shutdown. A successful restart cancels the countdown; a later stop starts a new countdown. If not restarted, the profile is deleted automatically after the deadline and final confirmation.',
    'credit_out_subject' => 'GPU credit exhausted — :service',
    'credit_out_body' => 'Your GPU service “:service” ran out of credit and shutdown was confirmed. Top up your wallet to continue. The verified retention deadline is shown on the service page.',
    'title' => 'GPU retention period',
    'policy' => 'Fully stopping an hourly GPU deletes its local files at that time. The 7-day (168-hour) period after confirmed shutdown retains only the service profile, not your data or a backup. If you do not restart it, the profile is deleted automatically after the deadline and final confirmation. A successful restart cancels the old countdown; a later stop starts a new one. GPU execution is billed only while running. Save important files to independent storage before stopping.',
    'preview_policy' => 'The 7-day idle retention policy is being prepared. Automatic deletion under this policy is not enabled yet.',
    'running' => 'The service is running; the idle countdown is cancelled.',
    'checking' => 'Verifying shutdown and the retention deadline; automatic deletion will not take place without valid confirmation.',
    'countdown' => 'Time remaining in the retention period',
    'preview' => 'Time remaining in the proposed retention period (automatic deletion disabled)',
    'due' => 'The retention period has ended; awaiting final service verification.',
    'remaining' => ':days days and :clock',
    'delete_at' => 'Retention deadline:',
    'confirm_off' => 'Stop this service? Fully stopping it deletes local files. Save them to independent storage before stopping. Only the profile is retained for 7 days after confirmed shutdown; if not restarted, it is deleted automatically after the deadline and final confirmation.',
    'email_subject' => 'Your GPU retention deadline — :service',
    'email_body' => 'Your GPU service “:service” is stopped. Local files are deleted on full shutdown; this retention period applies only to the profile, until :deadline. Restart the service in the panel before that time to keep it. If it remains stopped and final confirmation succeeds, the profile is deleted automatically after the deadline. GPU execution is billed only while running. Panel: https://console.servernet.cloud',
    'terminated' => 'GPU service terminated after the confirmed 7-day stopped retention period.',
];
