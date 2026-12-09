<?php
// Details van een oproep die je aannam (voorlopig heel eenvoudig, de volledige pagina komt later)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

// Een id in de URL is maar een getal: laad de oproep enkel als ze van de ingelogde pechverhelper is
$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$callId = get_int("id");
$call = ($pechverhelper && $callId) ? Call::findForPechverhelper($callId, $pechverhelper->getId()) : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/pech/oproepen.php", "Oproepen");
}

$title = "Oproep";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/pech/oproepen.php")) ?>" aria-label="Terug">‹</a>
    <h1>Oproep #<?= e((string)$call->getId()) ?></h1>
    <span class="badge badge-<?= e($call->getStatus()) ?>"><?= e($call->getStatus()) ?></span>
</header>
<main class="content">
    <section class="card stack-sm">
        <span class="plate"><?= e($call->getLicensePlate()) ?></span>
        <h3><?= e($call->getVehicleName()) ?></h3>
        <p class="small"><?= e($call->getDescription()) ?></p>
        <p class="small muted">
            <?= e($call->getAddress() ?? "GPS " . $call->getLatitude() . ", " . $call->getLongitude()) ?>
        </p>
        <p class="small muted">Aangenomen op <?= e(fmt_datetime($call->getTimeAccepted())) ?></p>
    </section>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
