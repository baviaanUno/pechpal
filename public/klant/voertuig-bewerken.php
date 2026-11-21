<?php
// Voertuig bewerken of verwijderen (klant) – zelfde formulier als K04
require __DIR__ . '/../../src/bootstrap.php';
require_role('klant');

$customerId = current_customer_id($pdo);
$vehicleId = (int)($_GET['id'] ?? 0);
$vehicle = find_vehicle($pdo, $vehicleId, $customerId);   // enkel eigen voertuigen

if (!$vehicle) {
    http_response_code(404);
    $title = 'Niet gevonden';
    $active = 'Voertuigen';
    require __DIR__ . '/../../templates/header.php';
    ?>
    <header class="header"><a class="back" href="<?= url('/klant/voertuigen.php') ?>" aria-label="Terug">‹</a><h1>Niet gevonden</h1></header>
    <main class="content"><p class="muted">Dit voertuig bestaat niet of is niet van jou.</p></main>
    <?php
    require __DIR__ . '/../../templates/footer.php';
    exit;
}

$errors = [];
$old = [
    'license_plate' => $vehicle['license_plate'],
    'type' => $vehicle['type'],
    'brand' => $vehicle['brand'],
    'model' => $vehicle['model'],
    'fuel' => $vehicle['fuel'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['delete'])) {
        if (delete_vehicle($pdo, $vehicleId, $customerId)) {
            flash('Voertuig ' . $vehicle['license_plate'] . ' verwijderd.');
        } else {
            flash('Dit voertuig heeft een lidmaatschapshistoriek en kan niet verwijderd worden.', 'danger');
        }
        redirect('/klant/voertuigen.php');
    }

    $old = array_merge($old, array_map(fn($x) => is_string($x) ? $x : '', array_intersect_key($_POST, $old)));
    [$errors, $clean] = validate_vehicle($pdo, $_POST, $vehicleId);
    if (!$errors) {
        try {
            update_vehicle($pdo, $vehicleId, $customerId, $clean);
            flash('Voertuig ' . $clean['license_plate'] . ' bijgewerkt.');
            redirect('/klant/voertuigen.php');
        } catch (PDOException $e) {
            if (!is_duplicate_error($e)) throw $e;
            $errors['license_plate'] = 'Deze nummerplaat is al geregistreerd.';
        }
    }
}

$title = 'Voertuig bewerken';
$active = 'Voertuigen';
$plain = true;
$submitLabel = 'Wijzigingen opslaan';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <a class="back" href="<?= url('/klant/voertuigen.php') ?>" aria-label="Terug">‹</a>
    <h1>Voertuig bewerken</h1>
</header>
<main class="content">
    <?php require __DIR__ . '/../../templates/vehicle-form.php'; ?>

    <?php if ((int)$vehicle['subscription_count'] === 0): ?>
        <form method="post" onsubmit="return confirm('Voertuig <?= e($vehicle['license_plate']) ?> verwijderen?');">
            <?= csrf_field() ?>
            <button class="btn btn-danger" type="submit" name="delete" value="1">Voertuig verwijderen</button>
        </form>
    <?php else: ?>
        <p class="small muted center">Dit voertuig heeft (of had) een lidmaatschap en kan daarom niet verwijderd worden.</p>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
