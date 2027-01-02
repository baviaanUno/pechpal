<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Invoice;

Auth::requireRole("medewerker", "admin");

$invoiceStatus = null;
if (array_key_exists("status", $_GET)) {
    if (!is_string($_GET["status"]) || !in_array($_GET["status"], ["openstaand", "betaald"], true)) {
        throw new \Exception("Ongeldige factuurstatus.");
    }
    $invoiceStatus = $_GET["status"];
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

    $filterUrl = "/admin/invoices.php" . ($invoiceStatus === null ? "" : "?status=" . rawurlencode($invoiceStatus));
    redirect($filterUrl);
}

try {
    $totals = Invoice::getTotals();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("De totalen van de facturen konden niet worden opgehaald.");
}

try {
    $invoices = Invoice::allByStatus($invoiceStatus);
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
    <a class="small" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <div class="grid-2">
        <section class="card center" aria-label="Totaal openstaande facturen">
            <strong><?= escape_html((string) $totals["openstaand"]["count"]) ?></strong>
            <p class="small muted">Openstaand</p>
            <p class="small muted">Totaal: <?= escape_html(euro($totals["openstaand"]["total"])) ?></p>
        </section>
        <section class="card center" aria-label="Totaal betaalde facturen">
            <strong><?= escape_html((string) $totals["betaald"]["count"]) ?></strong>
            <p class="small muted">Betaald</p>
            <p class="small muted">Totaal: <?= escape_html(euro($totals["betaald"]["total"])) ?></p>
        </section>
    </div>

    <nav class="row" aria-label="Facturen filter">
        <a class="<?= escape_html($invoiceStatus === null ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= escape_html(url("/admin/invoices.php")) ?>">Alle</a>
        <a class="<?= escape_html($invoiceStatus === "openstaand" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= escape_html(url("/admin/invoices.php?status=openstaand")) ?>">Openstaand</a>
        <a class="<?= escape_html($invoiceStatus === "betaald" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= escape_html(url("/admin/invoices.php?status=betaald")) ?>">Betaald</a>
    </nav>

    <?php if ($invoices === []): ?>
        <section class="card">
            <p class="muted">Geen facturen gevonden.</p>
        </section>
    <?php else: ?>
        <?php foreach ($invoices as $invoice): ?>
            <article class="card stack-sm">
                <div class="between">
                    <h2>Factuur #<?= escape_html((string) $invoice["id"]) ?></h2>
                    <span class="badge <?= (int) $invoice["paid"] === 1 ? "badge-betaald" : "badge-openstaand" ?>">
                        <?= (int) $invoice["paid"] === 1 ? "Betaald" : "Openstaand" ?>
                    </span>
                </div>
                <p><?= escape_html($invoice["customer_name"]) ?></p>
                <p class="small muted"><?= escape_html(ucfirst($invoice["type"])) ?> · <?= escape_html(format_date($invoice["invoice_date"])) ?></p>
                <p><strong><?= escape_html(euro((float) $invoice["amount_incl"])) ?></strong></p>
                <?php if ((int) $invoice["paid"] !== 1): ?>
                    <form method="post" action="<?= escape_html(url("/admin/invoices.php" . ($invoiceStatus === null ? "" : "?status=" . rawurlencode($invoiceStatus)))) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="invoice_id" value="<?= escape_html((string) $invoice["id"]) ?>">
                        <button class="btn btn-primary" type="submit">Markeer als betaald</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
