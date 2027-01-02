<?php
// Voertuig bewerken of verwijderen (klant) – zelfde formulier als K04
// De pagina controleert rechten, laat het voertuig zichzelf aanpassen en toont het formulier.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();

// 1. Is het id een geldig getal?  2. Is het voertuig van deze klant?
$vehicleId = get_int("id");
$vehicle = $vehicleId === null ? null : Vehicle::findForCustomer($vehicleId, $customer->getId());
if ($vehicle === null) {
    not_found("Dit voertuig bestaat niet of is niet van jou.", "/customer/vehicles.php", "Voertuigen");
}

$errors = [];
$formValues = $vehicle->toFormValues(); // het formulier start met de huidige gegevens

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    // knop "Voertuig verwijderen": de klasse beslist of het mag en zegt waarom niet
    if (isset($_POST["delete"])) {
        try {
            $vehicle->delete();
            Flash::set("Voertuig " . $vehicle->getLicensePlate() . " verwijderd.");
        } catch (Exception $e) {
            Flash::set($e->getMessage(), "danger");
        }
        redirect("/customer/vehicles.php");
    }

    $errors = $vehicle->fillFromForm($_POST); // alle setters + fouten per veld
    if (!$errors) {
        validate_field($errors, "license_plate", fn() => $vehicle->save()); // heeft al een id -> UPDATE
    }
    if (!$errors) {
        Flash::set("Voertuig " . $vehicle->getLicensePlate() . " bijgewerkt.");
        redirect("/customer/vehicles.php");
    }

    // fout: het formulier toont opnieuw wat ingevuld was
    foreach ($formValues as $field => $value) {
        $formValues[$field] = post($field);
    }
}

$title = "Voertuig bewerken";
$active = "Voertuigen";
$whiteBackground = true;
$submitLabel = "Wijzigingen opslaan";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/vehicles.php")) ?>" aria-label="Terug">‹</a>
    <h1>Voertuig bewerken</h1>
</header>
<main class="content">
    <?php include_once(__DIR__ . "/../templates/vehicle-form.php"); ?>

    <?php if ($vehicle->canBeDeleted()): ?>
        <form method="post" onsubmit="return confirm('Dit voertuig verwijderen?');">
            <?= Csrf::field() ?>
            <button class="btn btn-danger" type="submit" name="delete" value="1">Voertuig verwijderen</button>
        </form>
    <?php else: ?>
        <p class="small muted center">Dit voertuig heeft (of had) een lidmaatschap en kan daarom niet verwijderd worden.</p>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
