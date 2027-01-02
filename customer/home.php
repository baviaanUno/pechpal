<?php
// K03 · Startpagina klant
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Tariff;

Auth::requireRole("klant"); // enkel ingelogde klanten

$customer = Auth::customer();
$vehicles = $customer->getVehicles();
$activeCalls = Call::allActiveForCustomer($customer->getId()); // lopende oproepen: dan tonen we de status i.p.v. de hulpknop
$maxCalls = Tariff::current()->getMaxCallsPerYear();

$title = "Home";
$active = "Home";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <div>
        <p class="small muted">Welkom terug</p>
        <h1><?= escape_html($customer->getFirstname()) ?></h1>
    </div>
    <a class="small" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <?php if (!$activeCalls): ?>
        <section class="card-navy">
            <h2>Pech onderweg?</h2>
            <p class="small">We sturen zo snel mogelijk een pechverhelper naar je locatie.</p>
            <a class="btn btn-primary" href="<?= escape_html(url("/customer/new-call.php")) ?>">Pech melden</a>
        </section>
    <?php else: ?>
        <?php foreach ($activeCalls as $call): ?>
            <section class="card card-orange stack-sm">
                <div class="between">
                    <span class="plate"><?= escape_html($call->getLicensePlate()) ?></span>
                    <span class="badge badge-<?= escape_html($call->getStatus()) ?>"><?= escape_html($call->getStatusLabel()) ?></span>
                </div>
                <h2><?= escape_html($call->getVehicleName()) ?></h2>
                <p class="small">
                    <?php if ($call->getMechanicName() !== null): ?>
                        Je pechverhelper is <strong><?= escape_html($call->getMechanicName()) ?></strong>.
                    <?php else: ?>
                        We zoeken een pechverhelper voor je.
                    <?php endif; ?>
                </p>
                <a class="btn btn-primary" href="<?= escape_html(url("/customer/call.php?id=" . (string)$call->getId())) ?>">Volg je oproep</a>
            </section>
        <?php endforeach; ?>
        <?php if (count($vehicles) > count($activeCalls)): ?>
            <a class="small" href="<?= escape_html(url("/customer/new-call.php")) ?>">Pech met een ander voertuig? Meld het hier.</a>
        <?php endif; ?>
    <?php endif; ?>

    <div class="section-title">
        <h2>Mijn voertuigen</h2>
        <a class="small" href="<?= escape_html(url("/customer/add-vehicle.php")) ?>">+ Toevoegen</a>
    </div>

    <?php if (!$vehicles): ?>
        <a class="card-dashed" href="<?= escape_html(url("/customer/add-vehicle.php")) ?>">+ Voeg je eerste voertuig toe</a>
    <?php endif; ?>

    <?php foreach ($vehicles as $vehicle):
        $price = null; // op Home tonen we geen prijzen, enkel de status
        include __DIR__ . "/../templates/vehicle-card.php";
    endforeach; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
