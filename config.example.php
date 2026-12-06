<?php
// Kopieer naar config.php en vul je eigen gegevens in (config.php gaat niet naar GitHub).
return [
    "db" => [
        "host" => "127.0.0.1",
        "port" => 3306,
        "name" => "pechpal",
        "user" => "root",
        "pass" => "",
    ],
    // URL naar de projectmap, zonder slash op het einde (XAMPP: /pechpal)
    "base_url" => "/pechpal",
    // true = toon foutmeldingen op de foutpagina (enkel lokaal tijdens het programmeren!)
    "debug" => false,
];
