<?php
// P03 · De pechverhelper vertrekt naar de klant: zijn aangenomen oproep gaat naar "onderweg" (knop op mechanic/call.php)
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

// Een id in de URL is maar een getal: enkel een oproep die deze pechverhelper aannam
$callId = get_int("id");
$mechanic = Mechanic::findByAccountId(Auth::accountId());
$mechanicId = $mechanic?->getId();
$call = ($callId !== null && $mechanicId !== null)
    ? Call::findForMechanic($callId, $mechanicId)
    : null;

if ($call === null || !$call->isOwnedBy($mechanicId)) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/mechanic/open-calls.php", "Oproepen");
}

if ($call->startDriving($mechanicId)) {
    Flash::set("Goede rit! De klant ziet nu dat je onderweg bent.");
} else {
    Flash::set("Deze oproep staat niet meer op aangenomen, dus je kan ze niet op onderweg zetten.", "warning");
}
redirect("/mechanic/call.php?id=" . $callId);
