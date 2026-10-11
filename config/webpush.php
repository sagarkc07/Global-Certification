<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Phone notifications (Web Push)
    |--------------------------------------------------------------------------
    |
    | The admin panel can be added to an iPhone or Android home screen and
    | then gets a notification for every new request. Pushes are signed with
    | this VAPID key pair; create one with `php artisan push:keys --write`.
    | Leave the keys empty to switch phone notifications off.
    |
    | subject: a "mailto:" address (or https URL) the push services can use
    | to contact the site owner. Apple rejects example.com addresses.
    |
    */

    'vapid' => [
        'subject' => env('VAPID_SUBJECT') ?: 'mailto:'.(env('SITE_NOTIFICATION_EMAIL') ?: env('MAIL_FROM_ADDRESS', 'info@example.com')),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    /*
    | Pushes are only ever sent to these push services (and their subdomains),
    | so a saved subscription can't make the server call any other address.
    */

    'allowed_hosts' => [
        'push.apple.com',
        'fcm.googleapis.com',
        'push.services.mozilla.com',
        'notify.windows.com',
    ],

    /*
    | Seconds to wait for a push service. Pushes are sent after the visitor's
    | page has been returned, so a slow service never delays the website.
    */

    'timeout' => 5,

];
