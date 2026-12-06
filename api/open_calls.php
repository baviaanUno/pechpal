<?php
// JSON: alle open oproepen voor de pechverhelper (P01). Wordt elke 5 seconden opgehaald met fetch().
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;

Auth::requireRole("pechverhelper"); // anders: {"error": "Geen toegang"} met code 403

$calls = array_map(fn($call) => $call->toArrayForPechverhelper(), Call::openCalls());

json(["calls" => $calls]);
