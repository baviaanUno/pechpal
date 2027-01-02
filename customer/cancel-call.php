<?php
// K08 · De klant annuleert zijn eigen oproep zolang die nog open is (knop op customer/call.php)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;

Auth::requireRole("klant");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Enkel POST is toegestaan.");
}

Csrf::check();

// Een id in de URL is maar een getal: enkel een oproep van de ingelogde klant
$customer = Auth::customer();
$callId = get_int("id");
$call = ($customer !== null && $callId !== null) ? Call::findForCustomer($callId, $customer->getId()) : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet van jou.", "/customer/calls.php", "Oproepen");
}

try {
    $cancelled = $call->cancel($customer->getId());
} catch (\DomainException $e) {
    Flash::set($e->getMessage(), "danger");
    redirect("/customer/call.php?id=" . $callId);
}

if ($cancelled) {
    Flash::set("Je oproep is geannuleerd. Ze telt niet mee voor je oproepen van dit jaar.");
} else {
    Flash::set("Een pechverhelper heeft je oproep net aangenomen, dus annuleren kan niet meer. Volg hieronder de status.", "warning");
}
redirect("/customer/call.php?id=" . $callId);
