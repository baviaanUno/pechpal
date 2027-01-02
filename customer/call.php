<?php
// K08 · Oproep live volgen (klant): tijdlijn Open → Aangenomen → Onderweg → Afgesloten
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;

Auth::requireRole("klant");

// Een id in de URL is maar een getal: laad de oproep enkel als ze van de ingelogde klant is
$customer = Auth::customer();
$callId = get_int("id");
$call = ($customer !== null && $callId !== null) ? Call::findForCustomer($callId, $customer->getId()) : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet van jou.", "/customer/calls.php", "Oproepen");
}

// De stappen van de tijdlijn, in volgorde (de sleutel = de status in de database)
$timelineSteps = [
    "open" => "Oproep geplaatst",
    "aangenomen" => "Pechverhelper gevonden",
    "onderweg" => "Pechverhelper is onderweg",
    "afgesloten" => "Afgehandeld",
];
// Op welke stap staan we? false bij "geannuleerd": die staat niet in de tijdlijn
$currentIndex = array_search($call->getStatus(), array_keys($timelineSteps), true);
$stepTimes = [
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
    <a class="back" href="<?= escape_html(url("/customer/calls.php")) ?>" aria-label="Terug">‹</a>
    <h1>Oproep #<?= escape_html((string)$call->getId()) ?></h1>
</header>
<main class="content" id="call-status"
      data-api="<?= escape_html(url("/api/call_status.php?id=" . (string)$call->getId())) ?>"
      data-login="<?= escape_html(url("/index.php")) ?>"
      data-open="<?= escape_html($call->isOpen() ? "1" : "0") ?>">

    <section class="card stack-sm">
        <div class="between">
            <span class="plate"><?= escape_html($call->getLicensePlate()) ?></span>
            <span class="badge badge-<?= escape_html($call->getStatus()) ?>" id="call-badge"><?= escape_html($call->getStatusLabel()) ?></span>
        </div>
        <h2><?= escape_html($call->getVehicleName()) ?></h2>
        <p class="small muted" id="call-live" <?= $call->isOpen() ? "" : "hidden" ?>>● Live · we werken de status automatisch bij</p>
        <p class="small muted" id="polling-message" role="status" hidden></p>
    </section>

    <section class="card stack-sm">
        <h2>Verloop</h2>
        <p class="small muted" id="call-cancelled" <?= $call->getStatus() === "geannuleerd" ? "" : "hidden" ?>>
            Deze oproep is geannuleerd.
        </p>
        <ol class="timeline" <?= $call->getStatus() === "geannuleerd" ? "hidden" : "" ?>>
            <?php $stepIndex = 0; foreach ($timelineSteps as $status => $label):
                $stepClass = $currentIndex === false ? "" : ($stepIndex < $currentIndex ? "done" : ($stepIndex === $currentIndex ? "current" : ""));
                // De laatste stap is "klaar", niet "bezig": afgesloten telt als done
                if ($status === "afgesloten" && $stepClass === "current") {
                    $stepClass = "done";
                }
            ?>
                <li class="timeline-step <?= escape_html($stepClass) ?>" data-step="<?= escape_html($status) ?>">
                    <span><?= escape_html($label) ?></span>
                    <span class="small muted" data-time><?= escape_html($stepTimes[$status]) ?></span>
                </li>
            <?php $stepIndex++; endforeach; ?>
        </ol>
    </section>

    <section class="card stack-sm">
        <p class="small"><?= escape_html($call->getDescription()) ?></p>
        <hr class="divider">
        <div class="between small">
            <span class="muted">Locatie</span>
            <strong><?= escape_html($location ?? "Geen locatie") ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Pechverhelper</span>
            <strong id="call-mechanic"><?= escape_html($call->getMechanicName() ?? "Nog niet toegewezen") ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Aangevraagd op</span>
            <strong><?= escape_html(format_datetime($call->getTimeRequested())) ?></strong>
        </div>
    </section>

    <?php if ($call->getStatus() === "open"): ?>
        <!-- Enkel zolang niemand de oproep aannam. follow-call.js haalt dit formulier weg zodra de status verandert. -->
        <form class="stack-sm" id="cancel-call-form" method="post"
              action="<?= escape_html(url("/customer/cancel-call.php?id=" . (string)$call->getId())) ?>"
              onsubmit="return confirm('Weet je zeker dat je deze oproep wilt annuleren?');">
            <?= Csrf::field() ?>
            <button class="btn btn-danger" type="submit">Oproep annuleren</button>
            <p class="small muted">Dit kan zolang nog geen pechverhelper je oproep heeft aangenomen.</p>
        </form>
    <?php endif; ?>
</main>
<script src="<?= escape_html(url("/assets/js/follow-call.js")) ?>" defer></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
