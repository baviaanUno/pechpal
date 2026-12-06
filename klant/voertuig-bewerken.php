<?php
// Voertuig bewerken of verwijderen (klant) – zelfde formulier als K04
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Vehicle;

Auth::requireRole("klant");

$customer = Auth::customer();

// 1. Is het id een geldig getal?  2. Is het voertuig van deze klant?
$id = get_int("id");
$vehicle = $id === null ? null : Vehicle::findForCustomer($id, $customer->getId());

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

$errors = [];
// het formulier start met de huidige gegevens van het voertuig
$old = [
    "license_plate" => $vehicle->getLicensePlate(),
    "type" => $vehicle->getType(),
    "brand" => $vehicle->getBrand(),
    "model" => $vehicle->getModel(),
    "fuel" => $vehicle->getFuel(),
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    // knop "Voertuig verwijderen" (eigen formulier met name="delete")
    if (isset($_POST["delete"])) {
        if ($vehicle->delete()) {
            Flash::set("Voertuig " . $vehicle->getLicensePlate() . " verwijderd.");
        } else {
            Flash::set("Dit voertuig heeft een lidmaatschapshistoriek en kan niet verwijderd worden.", "danger");
        }
        redirect("/klant/voertuigen.php");
    }

    foreach ($old as $field => $value) {
        $old[$field] = post($field);
    }
    attempt($errors, "license_plate", fn() => $vehicle->setLicensePlate(post("license_plate")));
    attempt($errors, "type", fn() => $vehicle->setType(post("type")));
    attempt($errors, "brand", fn() => $vehicle->setBrand(post("brand")));
    attempt($errors, "model", fn() => $vehicle->setModel(post("model")));
    attempt($errors, "fuel", fn() => $vehicle->setFuel(post("fuel")));

    if (!$errors) {
        attempt($errors, "license_plate", fn() => $vehicle->save()); // heeft al een id -> UPDATE
    }
    if (!$errors) {
        Flash::set("Voertuig " . $vehicle->getLicensePlate() . " bijgewerkt.");
        redirect("/klant/voertuigen.php");
    }
}

$title = "Voertuig bewerken";
$active = "Voertuigen";
$plain = true;
$submitLabel = "Wijzigingen opslaan";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/klant/voertuigen.php")) ?>" aria-label="Terug">‹</a>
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
