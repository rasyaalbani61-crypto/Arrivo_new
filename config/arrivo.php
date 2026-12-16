<?php

return [
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', 'ISI_MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY', 'ISI_MIDTRANS_CLIENT_KEY'),
        'production' => (bool) env('MIDTRANS_PRODUCTION', false),
        'verify_ssl' => (bool) env('MIDTRANS_VERIFY_SSL', true),
    ],
    'email' => [
        'gmail_user'         => env('ARRIVO_GMAIL_USER', 'email_kamu@gmail.com'),
        'gmail_app_password' => env('ARRIVO_GMAIL_APP_PASSWORD', 'ISI_APP_PASSWORD_GMAIL'),
    ],
    'admin_otp' => [
        'pengirim'     => env('ARRIVO_ADMIN_SENDER', 'email_pengirim@gmail.com'),
        'app_password' => env('ARRIVO_ADMIN_APP_PASSWORD', 'ISI_APP_PASSWORD_GMAIL'),
        'ke'           => env('ARRIVO_ADMIN_OTP_TO', 'email_penerima@gmail.com'),
        'mode_dev'     => (bool) env('ARRIVO_ADMIN_DEV_MODE', false),
    ],
];
