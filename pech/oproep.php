<?php
// Details van een oproep die je aannam (voorlopig heel eenvoudig, de volledige pagina komt later)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

// Een id in de URL is maar een getal: laad enkel een oproep van deze helper of een nog open oproep
$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$pechverhelperId = $pechverhelper?->getId();
$callId = get_int("id");
$call = ($pechverhelperId !== null && $callId !== null)
    ? Call::findForPechverhelper($callId, $pechverhelperId)
    : null;
if ($call === null) {
    not_found("Deze oproep bestaat niet of is niet aan jou toegewezen.", "/pech/oproepen.php", "Oproepen");
}

$location = $call->getAddress();
if ($location === null && $call->getLatitude() !== null && $call->getLongitude() !== null) {
    $location = $call->getLatitude() . ", " . $call->getLongitude();
}
$mapUrl = $location !== null
    ? "https://www.google.com/maps/search/?api=1&query=" . rawurlencode($location)
    : null;
$isOwnedByPechverhelper = $pechverhelperId !== null && $call->isOwnedBy($pechverhelperId);

$title = "Oproep";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/pech/oproepen.php")) ?>" aria-label="Terug">‹</a>
    <h1>Oproep #<?= e((string)$call->getId()) ?></h1>
    <span class="badge badge-<?= e($call->getStatus()) ?>"><?= e($call->getStatusLabel()) ?></span>
</header>
<main class="content">
    <section class="card stack-sm">
        <h2>Probleem</h2>
        <p class="small"><?= e($call->getDescription()) ?></p>
        <p class="small muted">Aangevraagd op <?= e(fmt_datetime($call->getTimeRequest())) ?></p>
        <?php if ($mapUrl !== null): ?>
            <p class="small">
                <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <?= e($location) ?> · Open in Google Maps
                </a>
            </p>
        <?php else: ?>
            <p class="small muted">Geen adres of GPS-locatie beschikbaar.</p>
        <?php endif; ?>
        <?php if ($call->getTimeAccepted() !== null): ?>
            <p class="small muted">Aangenomen op <?= e(fmt_datetime($call->getTimeAccepted())) ?></p>
        <?php endif; ?>
    </section>

    <section class="card stack-sm">
        <h2>Voertuig</h2>
        <span class="plate"><?= e($call->getLicensePlate()) ?></span>
        <h3><?= e($call->getVehicleName()) ?></h3>
        <div class="between small"><span class="muted">Brandstof</span><strong><?= e($call->getVehicleFuelLabel()) ?></strong></div>
        <div class="between small"><span class="muted">Type</span><strong><?= e($call->getVehicleTypeLabel()) ?></strong></div>
    </section>

    <section class="card stack-sm">
        <h2>Klant</h2>
        <p><?= e($call->getCustomerName()) ?></p>
    </section>

    <?php if ($call->getStatus() === "open"): ?>
        <section class="stack-sm">
            <button class="btn btn-primary" type="button" disabled>Aannemen</button>
            <p class="small muted">Acties worden later beschikbaar.</p>
        </section>
    <?php elseif ($isOwnedByPechverhelper && in_array($call->getStatus(), ["aangenomen", "onderweg"], true)): ?>
        <section class="stack-sm">
            <form class="stack-sm" method="post" enctype="multipart/form-data"
                  id="close-call-form"
                  action="<?= e(url("/pech/oproep-afsluiten.php?id=" . (string)$call->getId())) ?>">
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
                  action="<?= e(url("/pech/oproep-annuleren.php?id=" . (string)$call->getId())) ?>"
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
<script src="<?= e(url("/assets/js/close-call.js")) ?>" defer></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
