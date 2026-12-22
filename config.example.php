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

    // Web push: the key pair is generated in Admin → Zdroje a upozornění and stored in the database.
    'vapid' => [
        'subject' => 'mailto:job@czech-this.com',
    ],

    // Job sources. Bundesagentur, Arbeitnow and Remotive need no key; on/off switches are in the admin.
    'feeds' => [
        'adzuna' => ['app_id' => '', 'app_key' => ''],   // https://developer.adzuna.com/
        'jooble' => ['CZ' => '', 'DE' => ''],            // one key per country: https://jooble.org/api/about
        'fake' => false,                                  // development only: answers from tools/fake/feeds/*.json
    ],

    // "Sign in with Google": OAuth client (type Web application) from https://console.cloud.google.com/apis/credentials
    // Authorized redirect URI: https://czech-this.com/job/prihlaseni/google/zpet ; empty = button hidden.
    'google' => [
        'client_id' => '',
        'client_secret' => '',
    ],

    // Czech Th!s Report crawler log (ctr-bots.php); secret key from the report dashboard, never commit it.
    'ctr' => ['bot_key' => ''],

    // Secret for the cron URL /job/cron/{key}; empty = URL disabled (CLI tools/cron.php still works).
    'cron_key' => '',
];
