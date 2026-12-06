<?php
// K05 · Lidmaatschap kopen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Subscription;
use PechPal\Tariff;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();

// 1. Is het id een geldig getal?  2. Is het voertuig van deze klant?
$vehicleId = get_int("vehicle");
$vehicle = $vehicleId === null ? null : Vehicle::findForCustomer($vehicleId, $customer->getId());

if ($vehicle === null) {
    http_response_code(404);
    $title = "Niet gevonden";
    $active = "Voertuigen";
    include_once(__DIR__ . "/../templates/header.php");
    ?>
    <header class="header">
        <a class="back" href="<?= e(url("/klant/voertuigen.php")) ?>" aria-label="Terug">‹</a>
        <h1>Niet gevonden</h1>
    </header>
    <main class="content"><p class="muted">Dit voertuig bestaat niet of is niet van jou.</p></main>
    <?php
    include_once(__DIR__ . "/../templates/footer.php");
    exit;
}

// Knop "Betalen": gesimuleerde betaling -> lidmaatschap + betaalde factuur (in één transactie)
$error = null;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    try {
        $subscription = Subscription::buy($customer->getId(), $vehicle->getId());
        Flash::set("Betaling gelukt. " . $vehicle->getLicensePlate() . " is gedekt tot " . fmt_date($subscription->getEndDate()) . ".");
        redirect("/klant/voertuigen.php");
    } catch (Exception $e) {
        $error = $e->getMessage(); // bv. "Dit voertuig heeft al een actief lidmaatschap."
    }
}

$tariff = Tariff::current();
$price = Subscription::calculatePrice($customer->getId(), $vehicle->getId());
$startDate = date("Y-m-d");
$endDate = date("Y-m-d", strtotime("+1 year -1 day")); // zelfde periode als in Subscription::buy()

$title = "Lidmaatschap";
$active = "Voertuigen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/klant/voertuigen.php")) ?>" aria-label="Terug">‹</a>
    <h1>Lidmaatschap</h1>
</header>
<main class="content">
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card stack-sm">
        <span class="plate"><?= e($vehicle->getLicensePlate()) ?></span>
        <h3><?= e($vehicle->getBrand() . " " . $vehicle->getModel()) ?></h3>
        <p class="small muted"><?= e($vehicle->getTypeLabel() . " · " . $vehicle->getFuelLabel()) ?></p>
    </section>

    <?php if ($vehicle->hasActiveSubscription()): ?>
        <div class="alert alert-success">
            Dit voertuig heeft al een actief lidmaatschap tot <?= e(fmt_date($vehicle->getEndDate())) ?>.
        </div>
    <?php else: ?>
        <section class="card card-navy stack-sm">
            <p class="small">Pechhulp voor 1 jaar</p>
            <p class="display"><?= e(euro($price["incl"])) ?></p>
            <p class="small">incl. <?= e((float)$price["vat_pct"]) ?> % btw</p>
        </section>

        <section class="card stack-sm">
            <div class="between small">
                <span class="muted">Periode</span>
                <strong><?= e(fmt_date($startDate) . " – " . fmt_date($endDate)) ?></strong>
            </div>
            <div class="between small">
                <span class="muted">Lidmaatschap</span>
                <strong><?= e(euro($tariff->getMembershipPrice())) ?></strong>
            </div>
            <?php if ($price["discount_pct"] > 0): ?>
                <div class="between small">
                    <span class="muted">Korting extra voertuig (−<?= e((float)$price["discount_pct"]) ?> %)</span>
                    <strong>−<?= e(euro($tariff->getMembershipPrice() - $price["excl"])) ?></strong>
                </div>
            <?php endif; ?>
            <div class="between small">
                <span class="muted">Totaal excl. btw</span>
                <strong><?= e(euro($price["excl"])) ?></strong>
            </div>
            <div class="between small">
                <span class="muted">Btw <?= e((float)$price["vat_pct"]) ?> %</span>
                <strong><?= e(euro($price["incl"] - $price["excl"])) ?></strong>
            </div>
            <hr class="divider">
            <div class="between">
                <strong>Te betalen</strong>
                <strong><?= e(euro($price["incl"])) ?></strong>
            </div>
        </section>

        <section class="card card-orange small">
            Inbegrepen: <?= e($tariff->getMaxCallsPerYear()) ?> oproepen per jaar.
            Elke extra oproep kost <?= e(euro($tariff->getExtraCallPrice())) ?> excl. btw.
        </section>

        <form method="post" onsubmit="return confirm('<?= e(euro($price["incl"])) ?> betalen?');">
            <?= Csrf::field() ?>
            <button class="btn btn-primary" type="submit">Betalen · <?= e(euro($price["incl"])) ?></button>
        </form>
        <p class="small muted center">Dit is een gesimuleerde betaling: er wordt geen geld afgeschreven.</p>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
