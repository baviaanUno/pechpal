<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Invoice;

Auth::requireRole("medewerker", "admin");

$status = null;
if (array_key_exists("status", $_GET)) {
    if (!is_string($_GET["status"])) {
        throw new \Exception("Ongeldige factuurstatus.");
    }
    $status = $_GET["status"];
}

try {
    $invoices = Invoice::getByStatus($status);
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("De facturen konden niet worden opgehaald.");
}

$title = "Facturen";
$active = "Facturen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <div>
        <p class="small muted">PechPal beheer</p>
        <h1>Facturen</h1>
    </div>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <nav class="row" aria-label="Facturen filter">
        <a class="<?= e($status === null ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/facturen.php")) ?>">Alle facturen</a>
        <a class="<?= e($status === "openstaand" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/facturen.php?status=openstaand")) ?>">Openstaand</a>
    </nav>

    <?php if ($invoices === []): ?>
        <section class="card">
            <p class="muted">Geen facturen gevonden.</p>
        </section>
    <?php else: ?>
        <?php foreach ($invoices as $invoice): ?>
            <article class="card stack-sm">
                <div class="between">
                    <h2>Factuur #<?= e((string) $invoice["id"]) ?></h2>
                    <span class="badge <?= (int) $invoice["paid"] === 1 ? "badge-betaald" : "badge-openstaand" ?>">
                        <?= (int) $invoice["paid"] === 1 ? "Betaald" : "Openstaand" ?>
                    </span>
                </div>
                <p><?= e($invoice["customer_name"]) ?></p>
                <p class="small muted"><?= e(ucfirst($invoice["type"])) ?> · <?= e(fmt_date($invoice["invoice_date"])) ?></p>
                <p><strong><?= e(euro((float) $invoice["amount_incl"])) ?></strong></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
