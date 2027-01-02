<?php
// K10 · Mijn voertuigen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Subscription;
use PechPal\Tariff;

Auth::requireRole("klant");

$customer = Auth::customer();
$vehicles = $customer->getVehicles();
$tariff = Tariff::current();
$maxCalls = $tariff->getMaxCallsPerYear();

$title = "Mijn voertuigen";
$active = "Voertuigen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Mijn voertuigen</h1>
    <a class="icon-btn icon-btn-primary" href="<?= escape_html(url("/klant/voertuig-toevoegen.php")) ?>" aria-label="Voertuig toevoegen">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
    </a>
</header>
<main class="content">
    <?php if (!$vehicles): ?>
        <div class="card center stack-sm">
            <h3>Nog geen voertuigen</h3>
            <p class="small muted">Voeg je auto, camper of motor toe en koop een lidmaatschap om pechhulp te krijgen.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($vehicles as $vehicle):
        // enkel een prijs tonen als het voertuig nog geen actief lidmaatschap heeft
        $showEdit = true;
        $price = $vehicle->hasActiveSubscription() ? null : Subscription::calculatePrice($customer->getId(), $vehicle->getId());
        include __DIR__ . "/../templates/vehicle-card.php";
    endforeach; ?>

    <a class="card-dashed" href="<?= escape_html(url("/klant/voertuig-toevoegen.php")) ?>">+ Voertuig toevoegen</a>

    <p class="small muted">
        Enkel personenwagens, campers/mobilhomes en motors.
        Extra voertuigen krijgen <?= escape_html((float)$tariff->getExtraVehicleDiscountPct()) ?> % korting op het lidmaatschap.
    </p>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
