<?php

return [

    'project_id' => env('FIREBASE_PROJECT_ID'),

    'firestore_database' => env('FIREBASE_FIRESTORE_DATABASE', '(default)'),

    'credentials_path' => env(
        'FIREBASE_CREDENTIALS_PATH',
        storage_path('app/private/firebase/firebase-service-account.json')
    ),

    'web' => [
        'api_key' => env('FIREBASE_WEB_API_KEY'),
        'auth_domain' => env('FIREBASE_WEB_AUTH_DOMAIN'),
        'app_id' => env('FIREBASE_WEB_APP_ID'),
        'messaging_sender_id' => env('FIREBASE_WEB_MESSAGING_SENDER_ID'),
        'vapid_key' => env('FIREBASE_WEB_VAPID_KEY'),
    ],

];