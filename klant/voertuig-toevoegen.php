<?php
// K04 · Voertuig toevoegen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();
$errors = [];
$old = ["license_plate" => "", "type" => "", "brand" => "", "model" => "", "fuel" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    // onthoud wat ingevuld was, zodat het formulier niet leeg is na een fout
    foreach ($old as $field => $value) {
        $old[$field] = post($field);
    }

    // elke setter controleert zijn eigen veld en gooit een Exception bij een fout
    $vehicle = new Vehicle();
    $vehicle->setCustomerId($customer->getId()); // de eigenaar komt uit de sessie, nooit uit het formulier
    attempt($errors, "license_plate", fn() => $vehicle->setLicensePlate(post("license_plate")));
    attempt($errors, "type", fn() => $vehicle->setType(post("type")));
    attempt($errors, "brand", fn() => $vehicle->setBrand(post("brand")));
    attempt($errors, "model", fn() => $vehicle->setModel(post("model")));
    attempt($errors, "fuel", fn() => $vehicle->setFuel(post("fuel")));

    if (!$errors) {
        attempt($errors, "license_plate", fn() => $vehicle->save()); // dubbele plaat op hetzelfde moment
    }
    if (!$errors) {
        Flash::set("Voertuig " . $vehicle->getLicensePlate() . " toegevoegd.");
        redirect("/klant/home.php"); // in issue #9 wordt dit de pagina Mijn voertuigen
    }
}

$title = "Voertuig toevoegen";
$active = "Voertuigen";
$plain = true;
$submitLabel = "Voertuig opslaan";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/klant/home.php")) ?>" aria-label="Terug">‹</a>
    <h1>Voertuig toevoegen</h1>
</header>
<main class="content">
    <?php include_once(__DIR__ . "/../templates/vehicle-form.php"); ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
