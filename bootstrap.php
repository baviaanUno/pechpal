<?php
// Elke pagina begint met: include_once(__DIR__ . "/bootstrap.php");

// 1. Autoloader van Composer (PSR-4, zie composer.json): PHP laadt een klasse pas als je ze gebruikt.
//    PechPal\Db  ->  classes/PechPal/Db.php
//    De map vendor/ staat niet op GitHub: maak ze met "composer dump-autoload".
if (!file_exists(__DIR__ . "/vendor/autoload.php")) {
    exit("Voer eerst 'composer dump-autoload' uit in de projectmap.");
}
require __DIR__ . "/vendor/autoload.php";

// 2. Instellingen
//    Lokaal (XAMPP): uit config.php (staat niet op GitHub).
//    Online (Railway): er is geen config.php, dus lezen we de omgevingsvariabelen die Railway instelt.
//    Zo staat er nooit een wachtwoord in de code.
if (file_exists(__DIR__ . "/config.php")) {
    $config = require __DIR__ . "/config.php";
} else {
    $config = [
        "db" => [
            "host" => getenv("MYSQLHOST") ?: "127.0.0.1",
            "port" => getenv("MYSQLPORT") ?: 3306,
            "name" => getenv("MYSQLDATABASE") ?: "pechpal",
            "user" => getenv("MYSQLUSER") ?: "root",
            "pass" => getenv("MYSQLPASSWORD") ?: "",
        ],
        "base_url" => getenv("BASE_URL") ?: "",   // online staat PechPal in de root: geen /pechpal
        "debug" => getenv("DEBUG") === "true",
    ];
}
define("BASE_URL", $config["base_url"]);
PechPal\Db::configure($config["db"]);

// 3. Sessie starten (nodig voor inloggen later)
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_start();

// 4. Hulpfuncties: escape_html(), url(), redirect()
include_once(__DIR__ . "/functions.php");

// 5. Onverwachte fouten (bv. database staat uit): nooit technische details aan de gebruiker tonen.
//    De echte fout komt in het logbestand (XAMPP: xampp/php/logs/php_error_log).
//    Zet in config.php "debug" => true om de fout tijdens het programmeren wel te zien.
set_exception_handler(function (Throwable $e) use ($config) {
    error_log($e);
    if (PHP_SAPI === "cli") {
        echo "Fout: " . $e->getMessage() . "\n";
        exit(1);
    }
    http_response_code(500);
    $details = !empty($config["debug"]) ? $e->getMessage() : null;
    include __DIR__ . "/templates/error.php";
    exit;
});
