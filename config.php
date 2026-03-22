<?php
/**
 * EA Gold Trading - Configuration
 */

// Database Configuration
define('DB_HOST', 'db5020062320.hosting-data.io');
define('DB_NAME', 'dbs15466145');
define('DB_USER', 'dbu5743475');
define('DB_PASS', 'Sakpasse2026@');

// SMTP Configuration
define('SMTP_HOST', 'smtp.ionos.fr');
define('SMTP_PORT', 465);
define('SMTP_USER', 'info@eagoldtrading.ca');
define('SMTP_PASS', 'Sakpasse2026@');
define('SENDER_EMAIL', 'info@eagoldtrading.ca');
define('SENDER_NAME', 'EA Gold Trading');

// Admin
define('ADMIN_EMAIL', 'caspeur@hotmail.com');
define('ADMIN_PASSWORD', 'EAGold2026!');

// Site
define('SITE_URL', 'https://eagoldtrading.ca');

// Wallets
define('ETH_WALLET', '0xCd7ba41d45Ae5Bb4D45422661719Ca0813aF50D0');
define('USDT_WALLET', '0xCd7ba41d45Ae5Bb4D45422661719Ca0813aF50D0');

// Products
$PRODUCTS = [
    'standard' => [
        'id' => 'standard',
        'name' => 'EA Gold Trading',
        'description' => 'Without Configuration',
        'price' => 500,
        'features' => [
            'Full EA Robot Access',
            'MT5 Compatible',
            'XAUUSD Trading',
            'Basic Documentation',
            'Email Support'
        ]
    ],
    'configured' => [
        'id' => 'configured',
        'name' => 'EA Gold Trading',
        'description' => 'With Configuration',
        'price' => 700,
        'features' => [
            'Full EA Robot Access',
            'MT5 Compatible',
            'XAUUSD Trading',
            'Complete Documentation',
            'Personal Configuration Setup',
            'Priority Email Support',
            '1 Month Free Updates'
        ],
        'recommended' => true
    ]
];