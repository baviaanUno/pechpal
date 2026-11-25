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
