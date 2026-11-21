<?php
// Include dit bovenaan elke pagina: require __DIR__ . '/../src/bootstrap.php';
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    exit('src/config.php ontbreekt. Kopieer src/config.example.php naar src/config.php.');
}
$config = require $configFile;

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/services/Vehicles.php';
require __DIR__ . '/services/Membership.php';
require __DIR__ . '/services/Calls.php';
