<?php
// Details van een oproep die je aannam (voorlopig heel eenvoudig, de volledige pagina komt later)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Mechanic;

Auth::requireRole("pechverhelper");

// Een id in de URL is maar een getal: laad enkel een oproep van deze helper of een nog open oproep
$mechanic = Mechanic::findByAccountId(Auth::accountId());
$mechanicId = $mechanic?->getId();
$callId = get_int("id");
$call = ($mechanicId !== null && $callId !== null)
    ? Call::findForMechanic($callId, $mechanicId)
    : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/mechanic/open-calls.php", "Oproepen");
}

$location = $call->getAddress();
if ($location === null && $call->getLatitude() !== null && $call->getLongitude() !== null) {
    $location = $call->getLatitude() . ", " . $call->getLongitude();
}
$mapUrl = $location !== null
    ? "https://www.google.com/maps/search/?api=1&query=" . rawurlencode($location)
    : null;
$isOwnedByMechanic = $mechanicId !== null && $call->isOwnedBy($mechanicId);

$title = "Oproep";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/mechanic/open-calls.php")) ?>" aria-label="Terug">‹</a>
    <h1>Oproep #<?= escape_html((string)$call->getId()) ?></h1>
    <span class="badge badge-<?= escape_html($call->getStatus()) ?>"><?= escape_html($call->getStatusLabel()) ?></span>
</header>
<main class="content">
    <section class="card stack-sm">
        <h2>Probleem</h2>
        <p class="small"><?= escape_html($call->getDescription()) ?></p>
        <p class="small muted">Aangevraagd op <?= escape_html(format_datetime($call->getTimeRequested())) ?></p>
        <?php if ($mapUrl !== null): ?>
            <p class="small">
                <a href="<?= escape_html($mapUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <?= escape_html($location) ?> · Open in Google Maps
                </a>
            </p>
        <?php else: ?>
            <p class="small muted">Geen adres of GPS-locatie beschikbaar.</p>
        <?php endif; ?>
        <?php if ($call->getTimeAccepted() !== null): ?>
            <p class="small muted">Aangenomen op <?= escape_html(format_datetime($call->getTimeAccepted())) ?></p>
        <?php endif; ?>
    </section>

    <section class="card stack-sm">
        <h2>Voertuig</h2>
        <span class="plate"><?= escape_html($call->getLicensePlate()) ?></span>
        <h3><?= escape_html($call->getVehicleName()) ?></h3>
        <div class="between small"><span class="muted">Brandstof</span><strong><?= escape_html($call->getVehicleFuelLabel()) ?></strong></div>
        <div class="between small"><span class="muted">Type</span><strong><?= escape_html($call->getVehicleTypeLabel()) ?></strong></div>
    </section>

    <section class="card stack-sm">
        <h2>Klant</h2>
        <p><?= escape_html($call->getCustomerName()) ?></p>
    </section>

    <?php if ($call->getStatus() === "open"): ?>
        <section class="stack-sm">
            <button class="btn btn-primary" type="button" disabled>Aannemen</button>
            <p class="small muted">Acties worden later beschikbaar.</p>
        </section>
    <?php elseif ($isOwnedByMechanic && in_array($call->getStatus(), ["aangenomen", "onderweg"], true)): ?>
        <section class="stack-sm">
            <?php if ($call->getStatus() === "aangenomen"): ?>
                <!-- Eerst vertrekken: de klant ziet dan in zijn tijdlijn dat je onderweg bent -->
                <form method="post" action="<?= escape_html(url("/mechanic/start-driving.php?id=" . (string)$call->getId())) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-primary" type="submit">Ik vertrek</button>
                </form>
            <?php else: ?>
                <p class="small muted">Je bent onderweg. Sluit de oproep af zodra de klant geholpen is.</p>
            <?php endif; ?>
            <form class="stack-sm" method="post" enctype="multipart/form-data"
                  id="close-call-form"
                  action="<?= escape_html(url("/mechanic/close-call.php?id=" . (string)$call->getId())) ?>">
                <?= Csrf::field() ?>
                <div class="field">
                    <label for="closure-picture">Foto van de herstelling</label>
                    <div class="file-picker">
                        <input class="file-picker-input" id="closure-picture" type="file" name="picture"
                               accept="image/jpeg,image/png,image/webp" required>
                        <label class="file-picker-button" for="closure-picture">Foto kiezen</label>
                        <span class="file-picker-name" id="closure-picture-name" aria-live="polite">Nog geen foto gekozen</span>
                    </div>
                </div>
                <div class="field">
                    <span>Handtekening van de klant</span>
                    <p class="small muted">Teken hieronder met je muis of touchscreen.</p>
                    <canvas class="signature-canvas" id="signature-pad" width="600" height="220"
                            aria-label="Teken hier de handtekening" tabindex="0"></canvas>
                    <input type="hidden" id="signature-data" name="signature" value="">
                    <div class="signature-controls">
                        <p class="small muted" id="signature-status" role="status" aria-live="polite">
                            Teken een handtekening in het vak.
                        </p>
                        <button class="btn btn-secondary signature-clear" id="clear-signature" type="button">
                            Wissen
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Afsluiten</button>
            </form>
            <form class="stack-sm" method="post"
                  action="<?= escape_html(url("/mechanic/return-call.php?id=" . (string)$call->getId())) ?>"
                  onsubmit="return confirm('Weet je zeker dat je deze oproep wilt annuleren en teruggeven aan de open oproepen?');">
                <?= Csrf::field() ?>
                <label class="field" for="return-reason">
                    Reden voor annuleren
                    <textarea class="input" id="return-reason" name="reason" rows="4"
                              maxlength="500" required></textarea>
                </label>
                <button class="btn btn-danger" type="submit">Annuleren</button>
            </form>
        </section>
    <?php endif; ?>
</main>
<script src="<?= escape_html(url("/assets/js/close-call.js")) ?>" defer></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
