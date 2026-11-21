<?php
// K10 · Mijn voertuigen (klant)
require __DIR__ . '/../../src/bootstrap.php';
require_role('klant');

$customerId = current_customer_id($pdo);
$vehicles = customer_vehicles($pdo, $customerId);
$tariffs = tariffs($pdo);
$maxCalls = (int)$tariffs['max_calls_per_year'];

$title = 'Mijn voertuigen';
$active = 'Voertuigen';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <h1>Mijn voertuigen</h1>
    <a class="icon-btn icon-btn-primary" href="<?= url('/klant/voertuig-toevoegen.php') ?>" aria-label="Voertuig toevoegen">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
    </a>
</header>
<main class="content">
    <?php if (!$vehicles): ?>
        <div class="card center stack-sm">
            <h3>Nog geen voertuigen</h3>
            <p class="small muted">Voeg je auto, camper of motor toe en koop een lidmaatschap om pechhulp te krijgen.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($vehicles as $v):
        $showEdit = true;
        $price = $v['subscription_id'] === null ? membership_price($pdo, $customerId, (int)$v['id']) : null;
        require __DIR__ . '/../../templates/vehicle-card.php';
    endforeach; ?>

    <a class="card-dashed" href="<?= url('/klant/voertuig-toevoegen.php') ?>">+ Voertuig toevoegen</a>

    <p class="small muted">
        Enkel personenwagens, campers/mobilhomes en motors.
        Extra voertuigen krijgen <?= (float)$tariffs['extra_vehicle_discount_pct'] ?> % korting op het lidmaatschap.
    </p>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
