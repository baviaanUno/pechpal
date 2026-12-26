<?php
// Een pechverhelper geeft een lopende oproep terug aan de open oproepenlijst.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Enkel POST is toegestaan.");
}

Csrf::check();

$callId = get_int("id");
$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$pechverhelperId = $pechverhelper?->getId();
$call = ($callId !== null && $pechverhelperId !== null)
    ? Call::findForPechverhelper($callId, $pechverhelperId)
    : null;

if ($call === null || !$call->isOwnedBy($pechverhelperId) || !$call->isOpen()) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/pech/oproepen.php", "Oproepen");
}

try {
    $call->release($pechverhelperId, post("reason"));
} catch (\InvalidArgumentException | \DomainException $e) {
    Flash::set($e->getMessage(), "danger");
    redirect("/pech/oproep.php?id=" . $callId);
}

Flash::set("De oproep is teruggezet naar open. Je status is weer beschikbaar.");
redirect("/pech/oproepen.php");
