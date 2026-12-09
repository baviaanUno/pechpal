<?php
// Details van een oproep die je aannam (voorlopig heel eenvoudig, de volledige pagina komt later)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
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
    <?php elseif ($isOwnedByPechverhelper && $call->isOpen()): ?>
        <section class="stack-sm">
            <a class="btn btn-primary" href="<?= e(url("/pech/oproep-afsluiten.php?id=" . (string)$call->getId())) ?>">Afsluiten</a>
            <button class="btn btn-danger" type="button" disabled>Annuleren</button>
            <p class="small muted">Annuleren wordt later beschikbaar.</p>
        </section>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
