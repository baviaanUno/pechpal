<?php
// K03 · Startpagina klant
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Tariff;

Auth::requireRole("klant"); // enkel ingelogde klanten

$customer = Auth::customer();
$vehicles = $customer->getVehicles();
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
    <section class="card-navy">
        <h2>Pech onderweg?</h2>
        <p class="small">We sturen zo snel mogelijk een pechverhelper naar je locatie.</p>
        <a class="btn btn-primary" href="<?= escape_html(url("/klant/oproep-nieuw.php")) ?>">Pech melden</a>
    </section>

    <div class="section-title">
        <h2>Mijn voertuigen</h2>
        <a class="small" href="<?= escape_html(url("/klant/voertuig-toevoegen.php")) ?>">+ Toevoegen</a>
    </div>

    <?php if (!$vehicles): ?>
        <a class="card-dashed" href="<?= escape_html(url("/klant/voertuig-toevoegen.php")) ?>">+ Voeg je eerste voertuig toe</a>
    <?php endif; ?>

    <?php foreach ($vehicles as $vehicle):
        $price = null; // op Home tonen we geen prijzen, enkel de status
        include __DIR__ . "/../templates/vehicle-card.php";
    endforeach; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
