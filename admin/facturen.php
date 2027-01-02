<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Invoice;

Auth::requireRole("medewerker", "admin");

$status = null;
if (array_key_exists("status", $_GET)) {
    if (!is_string($_GET["status"]) || !in_array($_GET["status"], ["openstaand", "betaald"], true)) {
        throw new \Exception("Ongeldige factuurstatus.");
    }
    $status = $_GET["status"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    if (post("action") !== "mark_paid") {
        throw new \Exception("Ongeldige factuuractie.");
    }

    $invoiceId = filter_var(post("invoice_id"), FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    if ($invoiceId === false) {
        throw new \Exception("Ongeldige factuur.");
    }

    if (Invoice::markAsPaidById($invoiceId)) {
        Flash::set("Factuur #" . $invoiceId . " is als betaald gemarkeerd.");
    } else {
        Flash::set("Deze factuur bestaat niet of is al betaald.", "warning");
    }

    $filterUrl = "/admin/facturen.php" . ($status === null ? "" : "?status=" . rawurlencode($status));
    redirect($filterUrl);
}

try {
    $totals = Invoice::getTotals();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("De totalen van de facturen konden niet worden opgehaald.");
}

try {
    $invoices = Invoice::allByStatus($status);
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
    <div class="grid-2">
        <section class="card center" aria-label="Totaal openstaande facturen">
            <strong><?= e((string) $totals["openstaand"]["count"]) ?></strong>
            <p class="small muted">Openstaand</p>
            <p class="small muted">Totaal: <?= e(euro($totals["openstaand"]["total"])) ?></p>
        </section>
        <section class="card center" aria-label="Totaal betaalde facturen">
            <strong><?= e((string) $totals["betaald"]["count"]) ?></strong>
            <p class="small muted">Betaald</p>
            <p class="small muted">Totaal: <?= e(euro($totals["betaald"]["total"])) ?></p>
        </section>
    </div>

    <nav class="row" aria-label="Facturen filter">
        <a class="<?= e($status === null ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/facturen.php")) ?>">Alle</a>
        <a class="<?= e($status === "openstaand" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/facturen.php?status=openstaand")) ?>">Openstaand</a>
        <a class="<?= e($status === "betaald" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/facturen.php?status=betaald")) ?>">Betaald</a>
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
                <?php if ((int) $invoice["paid"] !== 1): ?>
                    <form method="post" action="<?= e(url("/admin/facturen.php" . ($status === null ? "" : "?status=" . rawurlencode($status)))) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="invoice_id" value="<?= e((string) $invoice["id"]) ?>">
                        <button class="btn btn-primary" type="submit">Markeer als betaald</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
