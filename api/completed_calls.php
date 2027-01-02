<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;

Auth::requireRole("medewerker", "admin");

try {
    json(["count" => Call::countCompleted()]);
} catch (\Throwable $e) {
    error_log($e);
    json(["error" => "Het aantal afgehandelde oproepen kon niet worden opgehaald."], 500);
}
