<?php
// Elke pagina begint met: include_once(__DIR__ . "/bootstrap.php");

// 1. Autoloader: PHP laadt een klasse pas als je ze gebruikt.
//    PechPal\Db  ->  classes/PechPal/Db.php
spl_autoload_register(function ($class) {
    include_once(__DIR__ . "/classes/" . str_replace("\\", "/", $class) . ".php");
});

// 2. Instellingen uit config.php (staat niet op GitHub)
$config = require __DIR__ . "/config.php";
define("BASE_URL", $config["base_url"]);

// 3. Sessie starten (nodig voor inloggen later)
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_start();

// 4. Hulpfuncties: e(), url(), redirect()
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
