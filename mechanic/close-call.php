<?php
// Een pechverhelper sluit een eigen lopende oproep af met een foto en handtekening.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Mechanic;
use PechPal\Upload;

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

if (
    $call === null
    || !$call->isOwnedBy($mechanicId)
    || !in_array($call->getStatus(), ["aangenomen", "onderweg"], true)
) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/mechanic/open-calls.php", "Oproepen");
}

$uploadedFiles = [];
$cleanupUploads = static function () use (&$uploadedFiles): void {
    foreach ($uploadedFiles as $filename) {
        try {
            Upload::delete($filename);
        } catch (\RuntimeException $cleanupError) {
            error_log($cleanupError);
        }
    }
};

try {
    $uploadedFiles["picture"] = Upload::saveImage($_FILES["picture"] ?? null);
    $uploadedFiles["signature"] = Upload::saveSignatureDataUrl(post("signature"));
    $call->close($mechanicId, $uploadedFiles["picture"], $uploadedFiles["signature"]);
} catch (\InvalidArgumentException | \DomainException $e) {
    $cleanupUploads();
    Flash::set($e->getMessage(), "danger");
    redirect("/mechanic/call.php?id=" . $callId);
} catch (\Throwable $e) {
    $cleanupUploads();
    throw $e;
}

Flash::set("De oproep is afgesloten. Je status is weer beschikbaar.");
redirect("/mechanic/open-calls.php");
