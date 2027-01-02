<?php
// K05 · Lidmaatschap kopen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Invoice;
use PechPal\Subscription;
use PechPal\Tariff;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}
$customerId = $customer->getId();
if ($customerId === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

// 1. Is het id een geldig getal?  2. Is het voertuig van deze klant?
$vehicleId = get_int("vehicle");
$vehicle = $vehicleId === null ? null : Vehicle::findForCustomer($vehicleId, $customerId);

if ($vehicle === null) {
    not_found("Dit voertuig bestaat niet of is niet van jou.", "/customer/vehicles.php", "Voertuigen");
}

$error = null;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    if (post("action") !== "request") {
        throw new \Exception("Ongeldige actie.");
    }

    try {
        Subscription::request($customerId, $vehicle->getId());
        Flash::set("Je aanvraag is verstuurd. De factuur staat klaar bij Facturen.");
        redirect("/customer/membership.php?vehicle=" . $vehicle->getId());
    } catch (\PDOException $e) {
        error_log($e);
        throw new \Exception("Je aanvraag kon niet worden verwerkt. Probeer het later opnieuw.");
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$hasUnpaidMembershipRequest = Invoice::hasUnpaidMembershipForVehicle($customerId, $vehicle->getId());
$tariff = Tariff::current();
$price = Subscription::calculatePrice($customerId, $vehicle->getId());

$title = "Lidmaatschap";
$active = "Voertuigen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/vehicles.php")) ?>" aria-label="Terug">‹</a>
    <h1>Lidmaatschap</h1>
</header>
<main class="content">
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= escape_html($error) ?></div>
    <?php endif; ?>

    <section class="card stack-sm">
        <span class="plate"><?= escape_html($vehicle->getLicensePlate()) ?></span>
        <h3><?= escape_html($vehicle->getBrand() . " " . $vehicle->getModel()) ?></h3>
        <p class="small muted"><?= escape_html($vehicle->getTypeLabel() . " · " . $vehicle->getFuelLabel()) ?></p>
    </section>

    <?php if ($vehicle->hasActiveSubscription()): ?>
        <div class="alert alert-success">
            Dit voertuig heeft al een actief lidmaatschap tot <?= escape_html(format_date($vehicle->getEndDate())) ?>.
        </div>
    <?php else: ?>
        <section class="card card-navy stack-sm">
            <p class="small">Pechhulp voor 1 jaar</p>
            <p class="display"><?= escape_html(euro($price["incl"])) ?></p>
            <p class="small">incl. <?= escape_html((float)$price["vat_pct"]) ?> % btw</p>
        </section>

        <section class="card stack-sm">
            <div class="between small">
                <span class="muted">Periode</span>
                <strong>1 jaar vanaf betaling</strong>
            </div>
            <div class="between small">
                <span class="muted">Lidmaatschap</span>
                <strong><?= escape_html(euro($tariff->getMembershipPrice())) ?></strong>
            </div>
            <?php if ($price["discount_pct"] > 0): ?>
                <div class="between small">
                    <span class="muted">Korting extra voertuig (−<?= escape_html((float)$price["discount_pct"]) ?> %)</span>
                    <strong>−<?= escape_html(euro($tariff->getMembershipPrice() - $price["excl"])) ?></strong>
                </div>
            <?php endif; ?>
            <div class="between small">
                <span class="muted">Totaal excl. btw</span>
                <strong><?= escape_html(euro($price["excl"])) ?></strong>
            </div>
            <div class="between small">
                <span class="muted">Btw <?= escape_html((float)$price["vat_pct"]) ?> %</span>
                <strong><?= escape_html(euro($price["incl"] - $price["excl"])) ?></strong>
            </div>
            <hr class="divider">
            <div class="between">
                <strong>Te betalen</strong>
                <strong><?= escape_html(euro($price["incl"])) ?></strong>
            </div>
        </section>

        <section class="card card-orange small">
            Inbegrepen: <?= escape_html($tariff->getMaxCallsPerYear()) ?> oproepen per jaar.
            Elke extra oproep kost <?= escape_html(euro($tariff->getExtraCallPrice())) ?> excl. btw.
        </section>

    <?php endif; ?>

    <?php if ($hasUnpaidMembershipRequest): ?>
        <div class="alert alert-warning">
            Er staat al een openstaande factuur klaar voor dit voertuig. Het lidmaatschap wordt actief na betaling.
        </div>
        <a class="btn btn-secondary" href="<?= escape_html(url("/customer/invoices.php")) ?>">Naar openstaande facturen</a>
    <?php endif; ?>

    <?php if (!$vehicle->hasActiveSubscription() && !$hasUnpaidMembershipRequest): ?>
        <form method="post" onsubmit="return confirm('Lidmaatschap aanvragen voor <?= escape_html(euro($price["incl"])) ?>?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="request">
            <button class="btn btn-primary" type="submit">
                Lidmaatschap aanvragen · <?= escape_html(euro($price["incl"])) ?>
            </button>
        </form>
        <p class="small muted center">Je ontvangt een openstaande factuur. De dekking start pas na betaling.</p>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
