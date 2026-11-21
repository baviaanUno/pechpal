<?php
// A01 · Dashboard (enkel werknemers)
require __DIR__ . '/../../src/bootstrap.php';
require_role('medewerker', 'admin');

$year = (int)($_GET['year'] ?? date('Y'));

$customers = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();

$s = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE status <> 'geannuleerd' AND YEAR(time_request) = ?");
$s->execute([$year]);
$avgCalls = $customers ? $s->fetchColumn() / $customers : 0;

$s = $pdo->prepare('SELECT COALESCE(SUM(amount_excl), 0) FROM invoices WHERE YEAR(invoice_date) = ?');
$s->execute([$year]);
$revenue = (float)$s->fetchColumn();

$s = $pdo->prepare("SELECT COALESCE(SUM(cost_company), 0) FROM calls WHERE status = 'afgesloten' AND YEAR(time_closed) = ?");
$s->execute([$year]);
$costs = (float)$s->fetchColumn();

$open = $pdo->query('SELECT COUNT(*) AS n, COALESCE(SUM(amount_incl), 0) AS total FROM invoices WHERE paid = 0')->fetch();

// Score = afgehandeld − 2 × teruggegeven (leg jullie definitie uit in het verslag)
$mechanics = $pdo->query("SELECT m.firstname, m.lastname,
        (SELECT COUNT(*) FROM calls c WHERE c.mechanic_id = m.id AND c.status = 'afgesloten') AS closed,
        (SELECT COUNT(*) FROM call_returns r WHERE r.mechanic_id = m.id) AS returned
    FROM mechanics m ORDER BY closed - 2 * returned DESC")->fetchAll();

$title = 'Dashboard';
$active = 'Dashboard';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <div><p class="small muted">PechPal beheer</p><h1>Dashboard <?= $year ?></h1></div>
    <a class="small" href="<?= url('/logout.php') ?>">Uitloggen</a>
</header>
<main class="content">
    <section class="card card-navy stack-sm">
        <p class="small">Winstgevendheid <?= $year ?></p>
        <p class="display"><?= euro($revenue - $costs) ?></p>
        <div class="between small"><span>Omzet</span><strong><?= euro($revenue) ?></strong></div>
        <div class="between small"><span>Kosten</span><strong><?= euro($costs) ?></strong></div>
    </section>
    <div class="grid-2">
        <div class="card"><p class="h1"><?= $customers ?></p><p class="small muted">Klanten</p></div>
        <div class="card"><p class="h1"><?= number_format($avgCalls, 1, ',', '.') ?></p><p class="small muted">Gem. oproepen per klant</p></div>
        <div class="card"><p class="h1"><?= (int)$open['n'] ?></p><p class="small muted">Openstaande facturen · <?= euro((float)$open['total']) ?></p></div>
    </div>
    <section class="card stack-sm">
        <h3>Pechverhelpers</h3>
        <?php if ($mechanics): $best = $mechanics[0]; $worst = end($mechanics); ?>
            <div class="between small"><span>Beste: <?= e($best['firstname'] . ' ' . $best['lastname']) ?></span><span class="muted"><?= $best['closed'] ?> afgehandeld · <?= $best['returned'] ?> terug</span></div>
            <div class="between small"><span>Slechtste: <?= e($worst['firstname'] . ' ' . $worst['lastname']) ?></span><span class="muted"><?= $worst['closed'] ?> afgehandeld · <?= $worst['returned'] ?> terug</span></div>
        <?php else: ?>
            <p class="small muted">Nog geen pechverhelpers.</p>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
