<?php
// JSON: een pechverhelper neemt een open oproep aan (knop "Aannemen" in P01).
// Antwoord: {"ok": true, "redirect": "..."} of {"ok": false, "reason": "...", "message": "..."}
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\CallException;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper"); // anders: {"error": "Geen toegang"} met code 403

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json(["ok" => false, "message" => "Enkel POST is toegestaan."], 405);
}

Csrf::check(); // fetch() stuurt het token mee in de header X-CSRF

// Het id komt van de gebruiker: eerst controleren of het een positief geheel getal is
$callId = filter_var(post("call_id"), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if ($callId === false) {
    json(["ok" => false, "message" => "Ongeldige oproep."], 400);
}

$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$call = Call::findById($callId);
if ($pechverhelper === null || $call === null) {
    json(["ok" => false, "message" => "Deze oproep bestaat niet."], 404);
}

try {
    if (!$call->accept($pechverhelper->getId())) {
        throw CallException::alreadyTaken(); // accept() gaf false: een collega was sneller
    }
    Flash::set("Oproep aangenomen. Je status is nu 'bezig'.");
    json(["ok" => true, "redirect" => url("/pech/oproep.php?id=" . $call->getId())]);
} catch (CallException $e) {
    json(["ok" => false, "reason" => $e->getReason(), "message" => $e->getMessage()], 409);
} catch (Throwable $e) {
    error_log($e); // de technische fout enkel in het logbestand, nooit naar de gebruiker
    json(["ok" => false, "message" => "Er ging iets mis. Probeer het opnieuw."], 500);
}
