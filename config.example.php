<?php
// Copy to config.php (never commit config.php) and fill in real values.
return [
    'env' => 'production',                 // production | development
    'base_url' => 'https://czech-this.com', // scheme + host, no trailing slash
    'base_path' => '/job',                 // URL prefix of the app
    'default_lang' => 'cs',
    'langs' => ['cs', 'en'],

    'db' => [
        'host' => 'localhost',
        'name' => '',
        'user' => '',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'from' => 'job@czech-this.com',
        'from_name' => 'JOB · Czech Th!s',
    ],

    'security' => [
        'hsts' => false,                   // enable only after HTTPS is verified
        'app_key' => '',                   // random 64 hex chars: php -r "echo bin2hex(random_bytes(32));"
    ],

    // First admin account is created by tools/create-admin.php or the /admin/setup page (only while no admin exists).
    'setup_token' => '',                   // random string required by /admin/setup; empty = setup disabled

    'openai' => [
        'api_key' => '',                   // models, budget and limits are set in Admin → AI a náklady
        'fake' => false,                   // development only: canned answer from tools/fake/*.json, no API calls
    ],

    'vapid' => [
        'public_key' => '',
        'private_key' => '',
        'subject' => 'mailto:job@czech-this.com',
    ],
];
