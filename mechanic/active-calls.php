<?php
// P02 · Lopende oproepen van de ingelogde pechverhelper
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Mechanic;

Auth::requireRole("pechverhelper");

$mechanic = Mechanic::findByAccountId(Auth::accountId());
$mechanicId = $mechanic?->getId();
if ($mechanicId === null) {
    not_found("Je pechverhelperprofiel is niet gevonden.", "/mechanic/open-calls.php", "Mijn dossier");
}

$calls = Call::allActiveForMechanic($mechanicId);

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
               href="<?= escape_html(url("/mechanic/call.php?id=" . (string)$call->getId())) ?>">
                <div class="between">
                    <h2>Oproep #<?= escape_html((string)$call->getId()) ?></h2>
                    <span class="badge badge-<?= escape_html($call->getStatus()) ?>"><?= escape_html($call->getStatusLabel()) ?></span>
                </div>
                <span class="plate"><?= escape_html($call->getLicensePlate()) ?></span>
                <h3><?= escape_html($call->getVehicleName()) ?></h3>
                <div class="between small">
                    <span class="muted">Adres</span>
                    <strong><?= escape_html($location) ?></strong>
                </div>
                <p class="small"><?= escape_html($call->getDescription()) ?></p>
                <p class="small muted">Aangenomen op <?= escape_html(format_datetime($call->getTimeAccepted())) ?></p>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
