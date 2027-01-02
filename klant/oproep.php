<?php
// K08 · Oproep live volgen (klant): tijdlijn Open → Aangenomen → Onderweg → Afgesloten
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;

Auth::requireRole("klant");

// Een id in de URL is maar een getal: laad de oproep enkel als ze van de ingelogde klant is
$customer = Auth::customer();
$callId = get_int("id");
$call = ($customer !== null && $callId !== null) ? Call::findForCustomer($callId, $customer->getId()) : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet van jou.", "/klant/oproepen.php", "Oproepen");
}

// De stappen van de tijdlijn, in volgorde (de sleutel = de status in de database)
$steps = [
    "open" => "Oproep geplaatst",
    "aangenomen" => "Pechverhelper gevonden",
    "onderweg" => "Pechverhelper is onderweg",
    "afgesloten" => "Afgehandeld",
];
// Op welke stap staan we? false bij "geannuleerd": die staat niet in de tijdlijn
$currentIndex = array_search($call->getStatus(), array_keys($steps), true);
$times = [
    "open" => date("H:i", strtotime($call->getTimeRequested())),
    "aangenomen" => $call->getTimeAccepted() !== null ? date("H:i", strtotime($call->getTimeAccepted())) : "",
    "onderweg" => "",
    "afgesloten" => $call->getTimeClosed() !== null ? date("H:i", strtotime($call->getTimeClosed())) : "",
];

$location = $call->getAddress();
if ($location === null && $call->getLatitude() !== null && $call->getLongitude() !== null) {
    $location = "GPS " . $call->getLatitude() . ", " . $call->getLongitude();
}

$title = "Oproep volgen";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/klant/oproepen.php")) ?>" aria-label="Terug">‹</a>
    <h1>Oproep #<?= e((string)$call->getId()) ?></h1>
</header>
<main class="content" id="call-status"
      data-api="<?= e(url("/api/call_status.php?id=" . (string)$call->getId())) ?>"
      data-login="<?= e(url("/index.php")) ?>"
      data-open="<?= e($call->isOpen() ? "1" : "0") ?>">

    <section class="card stack-sm">
        <div class="between">
            <span class="plate"><?= e($call->getLicensePlate()) ?></span>
            <span class="badge badge-<?= e($call->getStatus()) ?>" id="call-badge"><?= e($call->getStatusLabel()) ?></span>
        </div>
        <h2><?= e($call->getVehicleName()) ?></h2>
        <p class="small muted" id="call-live" <?= $call->isOpen() ? "" : "hidden" ?>>● Live · we werken de status automatisch bij</p>
        <p class="small muted" id="polling-message" role="status" hidden></p>
    </section>

    <section class="card stack-sm">
        <h2>Verloop</h2>
        <p class="small muted" id="call-cancelled" <?= $call->getStatus() === "geannuleerd" ? "" : "hidden" ?>>
            Deze oproep is geannuleerd.
        </p>
        <ol class="timeline" <?= $call->getStatus() === "geannuleerd" ? "hidden" : "" ?>>
            <?php $index = 0; foreach ($steps as $status => $label):
                $class = $currentIndex === false ? "" : ($index < $currentIndex ? "done" : ($index === $currentIndex ? "current" : ""));
                // De laatste stap is "klaar", niet "bezig": afgesloten telt als done
                if ($status === "afgesloten" && $class === "current") {
                    $class = "done";
                }
            ?>
                <li class="timeline-step <?= e($class) ?>" data-step="<?= e($status) ?>">
                    <span><?= e($label) ?></span>
                    <span class="small muted" data-time><?= e($times[$status]) ?></span>
                </li>
            <?php $index++; endforeach; ?>
        </ol>
    </section>

    <section class="card stack-sm">
        <p class="small"><?= e($call->getDescription()) ?></p>
        <hr class="divider">
        <div class="between small">
            <span class="muted">Locatie</span>
            <strong><?= e($location ?? "Geen locatie") ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Pechverhelper</span>
            <strong id="call-mechanic"><?= e($call->getMechanicName() ?? "Nog niet toegewezen") ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Aangevraagd op</span>
            <strong><?= e(fmt_datetime($call->getTimeRequested())) ?></strong>
        </div>
    </section>
</main>
<script src="<?= e(url("/assets/js/oproep-volgen.js")) ?>" defer></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
