<?php

return [
    // Web Push (free, browser-native). Generate a VAPID key pair once and
    // set these in the server .env; until then the UI shows a graceful
    // "notifications not configured" state and nothing breaks.
    'vapid_public_key' => env('VAPID_PUBLIC_KEY'),
    'vapid_private_key' => env('VAPID_PRIVATE_KEY'),
    'vapid_subject' => env('VAPID_SUBJECT', 'mailto:support@simplifyconnect.in'),
];
