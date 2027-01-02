<?php
// K06 · Pechoproep plaatsen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Subscription;
use PechPal\Tariff;

Auth::requireRole("klant");

$customer = Auth::customer();

// enkel voertuigen met een actief lidmaatschap kunnen pechhulp krijgen
$vehicles = array_filter($customer->getVehicles(), fn($vehicle) => $vehicle->hasActiveSubscription());

$errors = [];
$showExtraCallWarning = false;
$extraCallConfirmed = false;
$extraCallNumber = null;
$extraCallPriceExcl = 0.0;
$extraCallPriceIncl = 0.0;
$formValues = ["vehicle_id" => "", "description" => "", "address" => "", "latitude" => "", "longitude" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    foreach ($formValues as $field => $value) {
        $formValues[$field] = post($field);
    }
    $extraCallConfirmed = post("confirm_extra_call") === "1";

    // het gekozen voertuig: geldig getal + van deze klant + actief lidmaatschap
    $vehicleId = filter_var(post("vehicle_id"), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $subscription = $vehicleId === false ? null : Subscription::findActive($vehicleId, $customer->getId());
    if ($subscription === null) {
        $errors["vehicle_id"] = "Kies een voertuig met een actief lidmaatschap.";
    } elseif ($subscription->needsExtraPayment()) {
        $showExtraCallWarning = true;
        $extraCallNumber = $subscription->countCalls() + 1;
        $extraCallPriceExcl = Tariff::current()->getExtraCallPrice();
        $extraCallPriceIncl = Tariff::current()->withVat($extraCallPriceExcl);
    }

    $call = new Call();
    validate_field($errors, "description", fn() => $call->setDescription(post("description")));
    validate_field($errors, "address", fn() => $call->setAddress(post("address")));
    validate_field($errors, "location", fn() => $call->setLocation(post("latitude"), post("longitude")));

    if (!$errors) {
        $placed = false;
        validate_field($errors, "location", function () use ($call, $subscription, $extraCallConfirmed, &$placed): void {
            $placed = $call->place($subscription, $extraCallConfirmed);
        });
        if (!$errors && !$placed) {
            $showExtraCallWarning = true;
            $extraCallNumber = $subscription->countCalls() + 1;
            $extraCallPriceExcl = Tariff::current()->getExtraCallPrice();
            $extraCallPriceIncl = Tariff::current()->withVat($extraCallPriceExcl);
        }
    }
    if (!$errors && $placed) {
        if ($call->isExtra()) {
            Flash::set(
                "Je extra oproep is verstuurd. Er staat een supplementfactuur open. Je kunt deze bekijken en betalen via Facturen in je profiel.",
                "warning"
            );
        } else {
            Flash::set("Je oproep is verstuurd. Een pechverhelper komt zo snel mogelijk.");
        }
        redirect("/customer/call.php?id=" . (string)$call->getId()); // meteen naar de pagina om je oproep live te volgen (K08)
    }
}

$title = "Pech melden";
$active = "Home";
$whiteBackground = true;
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/home.php")) ?>" aria-label="Terug">‹</a>
    <h1>Pech melden</h1>
</header>
<main class="content">
    <?php if (!$vehicles): ?>
        <div class="card center stack-sm">
            <h3>Geen voertuig met lidmaatschap</h3>
            <p class="small muted">Je kan enkel pechhulp vragen voor een voertuig met een actief lidmaatschap.</p>
            <a class="btn btn-primary" href="<?= escape_html(url("/customer/vehicles.php")) ?>">Naar mijn voertuigen</a>
        </div>
    <?php else: ?>
        <form method="post" class="stack" novalidate>
            <?= Csrf::field() ?>

            <?php if ($showExtraCallWarning): ?>
                <div class="alert alert-warning" role="alert">
                    Dit is je <?= escape_html((string)$extraCallNumber) ?>e oproep, die kost
                    <?= escape_html(euro($extraCallPriceExcl)) ?> excl. btw
                    (<?= escape_html(euro($extraCallPriceIncl)) ?> incl.).
                </div>
                <label class="field">
                    <span>
                        <input type="checkbox" name="confirm_extra_call" value="1"
                            <?= $extraCallConfirmed ? "checked" : "" ?>>
                        Ik ga akkoord met de extra kosten.
                    </span>
                </label>
            <?php endif; ?>

            <label class="field">Voertuig
                <select class="input <?= isset($errors["vehicle_id"]) ? "is-invalid" : "" ?>" name="vehicle_id" required>
                    <option value="" disabled <?= $formValues["vehicle_id"] === "" ? "selected" : "" ?>>Kies je voertuig</option>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?= escape_html($vehicle->getId()) ?>" <?= $formValues["vehicle_id"] === (string)$vehicle->getId() ? "selected" : "" ?>>
                            <?= escape_html($vehicle->getLicensePlate() . " · " . $vehicle->getBrand() . " " . $vehicle->getModel()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors["vehicle_id"])): ?>
                    <span class="field-error"><?= escape_html($errors["vehicle_id"]) ?></span>
                <?php endif; ?>
            </label>

            <label class="field">Wat is er aan de hand?
                <textarea class="input <?= isset($errors["description"]) ? "is-invalid" : "" ?>" name="description"
                          maxlength="1000" required placeholder="Bv. auto start niet meer, lampjes branden wel."><?= escape_html($formValues["description"]) ?></textarea>
                <?php if (isset($errors["description"])): ?>
                    <span class="field-error"><?= escape_html($errors["description"]) ?></span>
                <?php endif; ?>
            </label>

            <!-- GPS-coördinaten: worden ingevuld door assets/js/location.js -->
            <input type="hidden" name="latitude" value="<?= escape_html($formValues["latitude"]) ?>">
            <input type="hidden" name="longitude" value="<?= escape_html($formValues["longitude"]) ?>">
            <div class="stack-sm">
                <button class="btn btn-secondary" type="button" id="use-location">📍 Gebruik mijn locatie</button>
                <p class="small muted" id="location-status" role="status"></p>
            </div>

            <label class="field">Adres of plaats
                <input class="input <?= isset($errors["address"]) || isset($errors["location"]) ? "is-invalid" : "" ?>" name="address"
                       value="<?= escape_html($formValues["address"]) ?>" maxlength="255" placeholder="Bv. E40 richting Brussel, ter hoogte van Aalter">
                <?php if (isset($errors["address"])): ?>
                    <span class="field-error"><?= escape_html($errors["address"]) ?></span>
                <?php endif; ?>
                <?php if (isset($errors["location"])): ?>
                    <span class="field-error"><?= escape_html($errors["location"]) ?></span>
                <?php endif; ?>
            </label>

            <button class="btn btn-primary" type="submit">
                <?= $showExtraCallWarning ? "Akkoord en oproep versturen" : "Oproep versturen" ?>
            </button>
        </form>
    <?php endif; ?>
</main>
<script src="<?= escape_html(url("/assets/js/location.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
