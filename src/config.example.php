<?php
// Kopieer dit bestand naar src/config.php en vul je eigen gegevens in.
// src/config.php staat in .gitignore en komt dus NIET op GitHub.
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'pechpal',
        'user' => 'root',
        'pass' => '',
    ],
    // URL naar de map public/, zonder slash op het einde
    // XAMPP: '/pechpal/public'   |   php -S localhost:8000 -t public: ''
    'base_url' => '/pechpal/public',
    'upload_dir' => __DIR__ . '/../public/uploads/',
];
