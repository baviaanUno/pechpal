<?php
// Een pechverhelper geeft een lopende oproep terug aan de open oproepenlijst.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Mechanic;

Auth::requireRole("pechverhelper");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Enkel POST is toegestaan.");
}

Csrf::check();

$callId = get_int("id");
$mechanic = Mechanic::findByAccountId(Auth::accountId());
$mechanicId = $mechanic?->getId();
$call = ($callId !== null && $mechanicId !== null)
    ? Call::findForMechanic($callId, $mechanicId)
    : null;

if ($call === null || !$call->isOwnedBy($mechanicId) || !$call->isOpen()) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/mechanic/open-calls.php", "Oproepen");
}

try {
    $call->returnToOpen($mechanicId, post("reason"));
} catch (\InvalidArgumentException | \DomainException $e) {
    Flash::set($e->getMessage(), "danger");
    redirect("/mechanic/call.php?id=" . $callId);
}

Flash::set("De oproep is teruggezet naar open. Je status is weer beschikbaar.");
redirect("/mechanic/open-calls.php");
