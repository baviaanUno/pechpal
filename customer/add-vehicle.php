<?php
// K04 · Voertuig toevoegen (klant)
// De pagina controleert rechten, laat het voertuig zichzelf invullen en toont het formulier.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();
$errors = [];
$formValues = array_fill_keys(array_keys(Vehicle::FORM_FIELDS), ""); // lege velden: license_plate, type, ...

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    $vehicle = new Vehicle();
    $vehicle->setCustomerId($customer->getId()); // de eigenaar komt uit de sessie, nooit uit het formulier
    $errors = $vehicle->fillFromForm($_POST);     // alle setters + fouten per veld
    if (!$errors) {
        validate_field($errors, "license_plate", fn() => $vehicle->save()); // dubbele plaat op hetzelfde moment
    }
    if (!$errors) {
        Flash::set("Voertuig " . $vehicle->getLicensePlate() . " toegevoegd.");
        redirect("/customer/vehicles.php");
    }

    // fout: het formulier toont opnieuw wat ingevuld was
    foreach ($formValues as $field => $value) {
        $formValues[$field] = post($field);
    }
}

$title = "Voertuig toevoegen";
$active = "Voertuigen";
$whiteBackground = true;
$submitLabel = "Voertuig opslaan";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/vehicles.php")) ?>" aria-label="Terug">‹</a>
    <h1>Voertuig toevoegen</h1>
</header>
<main class="content">
    <?php include_once(__DIR__ . "/../templates/vehicle-form.php"); ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
