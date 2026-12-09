<?php
// Mijn dossier: lopende oproepen van de ingelogde pechverhelper
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

$accountId = Auth::accountId();
if ($accountId === null) {
    redirect("/index.php");
}

$pechverhelper = Pechverhelper::findByAccountId($accountId);
if ($pechverhelper === null || $pechverhelper->getId() === null) {
    not_found("Je pechverhelperprofiel is niet gevonden.", "/pech/oproepen.php", "Oproepen");
}

$calls = Call::activeForMechanic($pechverhelper->getId());

$title = "Mijn dossier";
$active = "Mijn dossier";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Mijn dossier</h1>
</header>
<main class="content">
    <?php if (!$calls): ?>
        <div class="card center stack-sm">
            <h2>Geen lopende oproepen</h2>
            <p class="small muted">Je hebt geen lopende oproepen.</p>
        </div>
    <?php else: ?>
        <?php foreach ($calls as $call):
            $location = $call->getAddress();
            if ($location === null && $call->getLatitude() !== null && $call->getLongitude() !== null) {
                $location = $call->getLatitude() . ", " . $call->getLongitude();
            }
        ?>
            <article class="card stack-sm">
                <div class="between">
                    <h2>Oproep #<?= e((string)$call->getId()) ?></h2>
                    <span class="badge badge-<?= e($call->getStatus()) ?>"><?= e($call->getStatusLabel()) ?></span>
                </div>
                <div class="between small">
                    <span class="muted">Locatie</span>
                    <strong><?= e($location ?? "Locatie niet beschikbaar") ?></strong>
                </div>
                <div class="stack-sm">
                    <span class="plate"><?= e($call->getLicensePlate()) ?></span>
                    <strong><?= e($call->getVehicleName()) ?></strong>
                </div>
                <p class="small"><?= e($call->getDescription()) ?></p>
                <p class="small muted">Aangenomen op <?= e(fmt_datetime($call->getTimeAccepted())) ?></p>
                <a class="btn btn-primary" href="<?= e(url("/pech/oproep.php?id=" . (string)$call->getId())) ?>">
                    Bekijk oproep en afsluiten
                </a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
