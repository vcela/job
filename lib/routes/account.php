<?php
declare(strict_types=1);

return [
    ['GET|POST', '/prihlaseni/overeni', 'Account@twoFactor'],
    ['GET', '/prihlaseni/google', 'GoogleAuth@start'],
    ['GET', '/prihlaseni/google/zpet', 'GoogleAuth@callback'],

    ['GET', '/app/ucet', 'AccountSettings@index', ['auth' => 'user']],
    ['POST', '/app/ucet/heslo', 'AccountSettings@password', ['auth' => 'user']],
    ['POST', '/app/ucet/2fa/zapnout', 'AccountSettings@enable2fa', ['auth' => 'user']],
    ['POST', '/app/ucet/2fa/vypnout', 'AccountSettings@disable2fa', ['auth' => 'user']],
    ['POST', '/app/ucet/2fa/kody', 'AccountSettings@newCodes', ['auth' => 'user']],
    ['POST', '/app/ucet/google/odpojit', 'AccountSettings@unlinkGoogle', ['auth' => 'user']],
    ['GET', '/app/ucet/export', 'AccountSettings@export', ['auth' => 'user']],
    ['POST', '/app/ucet/smazat', 'AccountSettings@delete', ['auth' => 'user']],
];
