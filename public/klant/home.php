<?php
// K03 · Home (klant)
require __DIR__ . '/../../src/bootstrap.php';
require_role('klant');

$customerId = current_customer_id($pdo);
$s = $pdo->prepare('SELECT firstname FROM customers WHERE id = ?');
$s->execute([$customerId]);
$firstname = $s->fetchColumn();

$vehicles = customer_vehicles($pdo, $customerId);
$maxCalls = (int)tariffs($pdo)['max_calls_per_year'];

$title = 'Home';
$active = 'Home';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <div>
        <p class="small muted">Welkom</p>
        <h1>Hallo, <?= e($firstname) ?></h1>
    </div>
    <a class="small" href="<?= url('/logout.php') ?>">Uitloggen</a>
</header>
<main class="content">
    <section class="card card-navy">
        <h2>Pech onderweg?</h2>
        <p class="small">We sturen meteen een pechverhelper naar je locatie.</p>
        <a class="btn btn-primary" href="<?= url('/klant/oproep.php') ?>">Pechverhelper oproepen</a>
    </section>

    <!-- TODO (taak 4): kaart "Lopende oproep" (zie Figma K03) -->

    <div class="section-title">
        <h2>Mijn voertuigen</h2>
        <a class="small" href="<?= url('/klant/voertuig-toevoegen.php') ?>">+ Toevoegen</a>
    </div>

    <?php if (!$vehicles): ?>
        <a class="card-dashed" href="<?= url('/klant/voertuig-toevoegen.php') ?>">+ Voeg je eerste voertuig toe</a>
    <?php endif; ?>

    <?php foreach ($vehicles as $v):
        $showEdit = false;
        $price = null;
        require __DIR__ . '/../../templates/vehicle-card.php';
    endforeach; ?>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
