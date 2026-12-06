<?php
// K06 · Pechoproep plaatsen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Subscription;

Auth::requireRole("klant");

$customer = Auth::customer();

// enkel voertuigen met een actief lidmaatschap kunnen pechhulp krijgen
$vehicles = array_filter($customer->getVehicles(), fn($vehicle) => $vehicle->hasActiveSubscription());

$errors = [];
$old = ["vehicle_id" => "", "description" => "", "address" => "", "latitude" => "", "longitude" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    foreach ($old as $field => $value) {
        $old[$field] = post($field);
    }

    // het gekozen voertuig: geldig getal + van deze klant + actief lidmaatschap
    $vehicleId = filter_var(post("vehicle_id"), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $subscription = $vehicleId === false ? null : Subscription::findActive($vehicleId, $customer->getId());
    if ($subscription === null) {
        $errors["vehicle_id"] = "Kies een voertuig met een actief lidmaatschap.";
    }

    $call = new Call();
    attempt($errors, "description", fn() => $call->setDescription(post("description")));
    attempt($errors, "address", fn() => $call->setAddress(post("address")));
    attempt($errors, "location", fn() => $call->setLocation(post("latitude"), post("longitude")));

    if (!$errors) {
        attempt($errors, "location", fn() => $call->place($subscription)); // locatie verplicht + max. 1 lopende oproep
    }
    if (!$errors) {
        Flash::set("Je oproep is verstuurd. Een pechverhelper komt zo snel mogelijk.");
        redirect("/klant/oproepen.php"); // later: naar de pagina om je oproep live te volgen (K08)
    }
}

$title = "Pech melden";
$active = "Home";
$plain = true;
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/klant/home.php")) ?>" aria-label="Terug">‹</a>
    <h1>Pech melden</h1>
</header>
<main class="content">
    <?php if (!$vehicles): ?>
        <div class="card center stack-sm">
            <h3>Geen voertuig met lidmaatschap</h3>
            <p class="small muted">Je kan enkel pechhulp vragen voor een voertuig met een actief lidmaatschap.</p>
            <a class="btn btn-primary" href="<?= e(url("/klant/voertuigen.php")) ?>">Naar mijn voertuigen</a>
        </div>
    <?php else: ?>
        <form method="post" class="stack" novalidate>
            <?= Csrf::field() ?>

            <label class="field">Voertuig
                <select class="input <?= isset($errors["vehicle_id"]) ? "is-invalid" : "" ?>" name="vehicle_id" required>
                    <option value="" disabled <?= $old["vehicle_id"] === "" ? "selected" : "" ?>>Kies je voertuig</option>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <option value="<?= e($vehicle->getId()) ?>" <?= $old["vehicle_id"] === (string)$vehicle->getId() ? "selected" : "" ?>>
                            <?= e($vehicle->getLicensePlate() . " · " . $vehicle->getBrand() . " " . $vehicle->getModel()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors["vehicle_id"])): ?>
                    <span class="field-error"><?= e($errors["vehicle_id"]) ?></span>
                <?php endif; ?>
            </label>

            <label class="field">Wat is er aan de hand?
                <textarea class="input <?= isset($errors["description"]) ? "is-invalid" : "" ?>" name="description"
                          maxlength="1000" required placeholder="Bv. auto start niet meer, lampjes branden wel."><?= e($old["description"]) ?></textarea>
                <?php if (isset($errors["description"])): ?>
                    <span class="field-error"><?= e($errors["description"]) ?></span>
                <?php endif; ?>
            </label>

            <!-- GPS-coördinaten: worden ingevuld door assets/js/locatie.js -->
            <input type="hidden" name="latitude" value="<?= e($old["latitude"]) ?>">
            <input type="hidden" name="longitude" value="<?= e($old["longitude"]) ?>">
            <div class="stack-sm">
                <button class="btn btn-secondary" type="button" id="use-location">📍 Gebruik mijn locatie</button>
                <p class="small muted" id="location-status" role="status"></p>
            </div>

            <label class="field">Adres of plaats
                <input class="input <?= isset($errors["address"]) || isset($errors["location"]) ? "is-invalid" : "" ?>" name="address"
                       value="<?= e($old["address"]) ?>" maxlength="255" placeholder="Bv. E40 richting Brussel, ter hoogte van Aalter">
                <?php if (isset($errors["address"])): ?>
                    <span class="field-error"><?= e($errors["address"]) ?></span>
                <?php endif; ?>
                <?php if (isset($errors["location"])): ?>
                    <span class="field-error"><?= e($errors["location"]) ?></span>
                <?php endif; ?>
            </label>

            <button class="btn btn-primary" type="submit">Oproep versturen</button>
        </form>
    <?php endif; ?>
</main>
<script src="<?= e(url("/assets/js/locatie.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
