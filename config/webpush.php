<?php

return [

    'vapid' => [
        'subject' => env('VAPID_SUBJECT') ?: 'mailto:'.(env('SITE_NOTIFICATION_EMAIL') ?: env('MAIL_FROM_ADDRESS', 'info@example.com')),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    'allowed_hosts' => [
        'push.apple.com',
        'fcm.googleapis.com',
        'push.services.mozilla.com',
        'notify.windows.com',
    ],

    'timeout' => 5,

];
