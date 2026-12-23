<?php
return [
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
        'user' => 'YOUR_DATABASE_USER',
        'pass' => 'YOUR_DATABASE_PASSWORD',
    ],
    'uploads' => dirname(__DIR__, 2) . '/garras-private/uploads',
    'session_minutes' => 120,
];
