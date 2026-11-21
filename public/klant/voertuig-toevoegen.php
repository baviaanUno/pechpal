<?php
// K04 · Voertuig toevoegen (klant)
require __DIR__ . '/../../src/bootstrap.php';
require_role('klant');

$customerId = current_customer_id($pdo);
$errors = [];
$old = ['license_plate' => '', 'type' => '', 'brand' => '', 'model' => '', 'fuel' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = array_merge($old, array_map(fn($x) => is_string($x) ? $x : '', array_intersect_key($_POST, $old)));
    [$errors, $clean] = validate_vehicle($pdo, $_POST);

    if (!$errors) {
        try {
            add_vehicle($pdo, $customerId, $clean);
            flash('Voertuig ' . $clean['license_plate'] . ' toegevoegd. Koop nu een lidmaatschap om pechhulp te krijgen.');
            redirect('/klant/voertuigen.php');
        } catch (PDOException $e) {
            if (!is_duplicate_error($e)) throw $e;
            $errors['license_plate'] = 'Deze nummerplaat is al geregistreerd.';
        }
    }
}

$title = 'Voertuig toevoegen';
$active = 'Voertuigen';
$plain = true;
$submitLabel = 'Voertuig opslaan';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <a class="back" href="<?= url('/klant/voertuigen.php') ?>" aria-label="Terug">‹</a>
    <h1>Voertuig toevoegen</h1>
</header>
<main class="content">
    <?php require __DIR__ . '/../../templates/vehicle-form.php'; ?>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
