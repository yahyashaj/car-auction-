<?php

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'uploadBasePath' => '@app/web/uploads',
    'uploadBaseUrl' => '/uploads',
    'cdnBaseUrl' => null,
    'bidMinIncrement' => 50,
    'bidMinInterval' => 5, // seconds
    'auctionGracePeriod' => 60, // seconds before start allowed
    'pusher' => [
        'appId' => getenv('PUSHER_APP_ID') ?: '',
        'key' => getenv('PUSHER_KEY') ?: '',
        'secret' => getenv('PUSHER_SECRET') ?: '',
        'cluster' => getenv('PUSHER_CLUSTER') ?: 'mt1',
    ],
    'aws' => [
        'key' => getenv('AWS_KEY') ?: '',
        'secret' => getenv('AWS_SECRET') ?: '',
        'region' => getenv('AWS_REGION') ?: 'us-east-1',
        'bucket' => getenv('AWS_BUCKET') ?: '',
        'prefix' => getenv('AWS_PREFIX') ?: 'cars/',
        'cdnBaseUrl' => getenv('AWS_CDN_URL') ?: null,
    ],
];
