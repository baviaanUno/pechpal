<?php
// P02 · Lopende oproepen van de ingelogde pechverhelper
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$mechanicId = $pechverhelper?->getId();
if ($mechanicId === null) {
    not_found("Je pechverhelperprofiel is niet gevonden.", "/pech/oproepen.php", "Mijn dossier");
}

$calls = Call::activeForMechanic($mechanicId);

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
            <p>Je hebt geen lopende oproepen.</p>
        </div>
    <?php else: ?>
        <?php foreach ($calls as $call):
            $location = $call->getAddress();
            if ($location === null && $call->getLatitude() !== null && $call->getLongitude() !== null) {
                $location = "GPS " . $call->getLatitude() . ", " . $call->getLongitude();
            }
            $location ??= "Geen adres beschikbaar";
        ?>
            <a class="card stack-sm dossier-call"
               href="<?= e(url("/pech/oproep.php?id=" . (string)$call->getId())) ?>">
                <div class="between">
                    <h2>Oproep #<?= e((string)$call->getId()) ?></h2>
                    <span class="badge badge-<?= e($call->getStatus()) ?>"><?= e($call->getStatusLabel()) ?></span>
                </div>
                <span class="plate"><?= e($call->getLicensePlate()) ?></span>
                <h3><?= e($call->getVehicleName()) ?></h3>
                <div class="between small">
                    <span class="muted">Adres</span>
                    <strong><?= e($location) ?></strong>
                </div>
                <p class="small"><?= e($call->getDescription()) ?></p>
                <p class="small muted">Aangenomen op <?= e(fmt_datetime($call->getTimeAccepted())) ?></p>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
