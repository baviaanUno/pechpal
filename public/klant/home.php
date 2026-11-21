<?php
// K03 · Home (klant)
require __DIR__ . '/../../src/bootstrap.php';
require_role('klant');

$customerId = current_customer_id($pdo);
$s = $pdo->prepare('SELECT firstname FROM customers WHERE id = ?');
$s->execute([$customerId]);
$firstname = $s->fetchColumn();

$s = $pdo->prepare('SELECT * FROM vehicles WHERE customer_id = ? ORDER BY id');
$s->execute([$customerId]);
$vehicles = $s->fetchAll();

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

    <div class="section-title">
        <h2>Mijn voertuigen</h2>
        <a class="small" href="<?= url('/klant/voertuig-toevoegen.php') ?>">+ Toevoegen</a>
    </div>

    <?php if (!$vehicles): ?>
        <p class="muted">Je hebt nog geen voertuigen. Voeg er een toe om een lidmaatschap te kopen.</p>
    <?php endif; ?>

    <?php foreach ($vehicles as $v):
        $sub = active_subscription($pdo, (int)$v['id']); ?>
        <article class="card stack-sm">
            <div class="between">
                <span class="plate"><?= e($v['license_plate']) ?></span>
                <span class="badge <?= $sub ? 'badge-afgesloten' : 'badge-danger' ?>"><?= $sub ? 'Actief' : 'Verlopen' ?></span>
            </div>
            <div>
                <h3><?= e($v['brand'] . ' ' . $v['model']) ?></h3>
                <p class="small muted"><?= e(ucfirst($v['type']) . ' · ' . ucfirst($v['fuel'])) ?></p>
            </div>
            <?php if ($sub): ?>
                <div class="between small"><span class="muted">Lidmaatschap tot</span><strong><?= date('d/m/Y', strtotime($sub['end_date'])) ?></strong></div>
                <div class="between small"><span class="muted">Oproepen dit jaar</span><strong><?= calls_used($pdo, (int)$sub['id']) ?> / 3</strong></div>
            <?php else: ?>
                <a class="btn btn-secondary" href="<?= url('/klant/lidmaatschap.php?vehicle=' . $v['id']) ?>">Lidmaatschap kopen</a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <!-- TODO: kaart "Lopende oproep" (zie Figma K03) -->
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
