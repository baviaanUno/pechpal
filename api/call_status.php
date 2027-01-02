<?php
// JSON: de status van één oproep van de ingelogde klant (K08). Wordt elke 5 seconden opgehaald met fetch().
// Voorbeeld: api/call_status.php?id=12 -> {"call": {"status": "aangenomen", "status_label": "...", ...}}
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;

Auth::requireRole("klant"); // anders: {"error": "Geen toegang"} met code 403

$callId = get_int("id");
$customer = Auth::customer();

// Enkel een oproep van deze klant: een ander id geeft 404, zodat je niet kan zien of die oproep bestaat
$call = ($callId !== null && $customer !== null) ? Call::findForCustomer($callId, $customer->getId()) : null;
if ($call === null) {
    json(["error" => "Deze oproep bestaat niet."], 404);
}

json(["call" => $call->toArrayForCustomer()]);
