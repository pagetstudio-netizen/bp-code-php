<?php

$loginEmail = strtolower(trim((string) env('ADMIN_LOGIN_EMAIL', '')));
$loginPhone = trim((string) env('ADMIN_LOGIN_PHONE', ''));
$loginPin = trim((string) env('ADMIN_LOGIN_PIN', ''));
$loginPassword = (string) env('ADMIN_LOGIN_PASSWORD', '');

return [
    'route' => trim((string) env('ADMIN_ROUTE', 'admin'), '/') ?: 'admin',

    'primary_login' => [
        'email' => $loginEmail,
        'phone' => $loginPhone,
        'pin' => $loginPin,
        'password' => $loginPassword,
        'enabled' => $loginEmail !== ''
            && $loginPhone !== ''
            && $loginPin !== ''
            && $loginPassword !== '',
    ],
];
