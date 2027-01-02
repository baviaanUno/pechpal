<?php
// K12 · Openstaande facturen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Invoice;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}
$customerId = $customer->getId();
if ($customerId === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    if (post("action") !== "pay") {
        throw new \Exception("Ongeldige actie.");
    }

    $invoiceId = filter_var(
        post("invoice_id"),
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );
    if ($invoiceId === false) {
        throw new \Exception("Ongeldig factuurnummer.");
    }

    $invoice = Invoice::findForCustomer($invoiceId, $customerId);
    if ($invoice === null) {
        not_found("Deze factuur bestaat niet of is niet van jou.", "/customer/invoices.php", "Profiel");
    }
    if ($invoice->isPaid()) {
        Flash::set("Deze factuur is al betaald.", "warning");
        redirect("/customer/invoices.php");
    }

    $invoice->payForCustomer($customerId);
    Flash::set($invoice->getType() === "lidmaatschap"
        ? "Je lidmaatschapsfactuur is betaald."
        : "Factuur betaald.");
    redirect("/customer/invoices.php");
}

$invoices = Invoice::allUnpaidForCustomer($customerId);

$title = "Facturen";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/profile.php")) ?>" aria-label="Terug naar profiel">‹</a>
    <h1>Facturen</h1>
</header>
<main class="content">
    <p class="small muted">Je openstaande facturen</p>

    <?php if ($invoices === []): ?>
        <section class="card center stack-sm">
            <h2>Geen openstaande facturen</h2>
            <p class="small muted">Je hebt momenteel geen facturen die nog betaald moeten worden.</p>
        </section>
    <?php else: ?>
        <?php foreach ($invoices as $invoice): ?>
            <article class="card stack-sm">
                <div class="between">
                    <h2>Factuur #<?= escape_html((string)$invoice->getId()) ?></h2>
                    <span class="badge badge-openstaand">Openstaand</span>
                </div>
                <p class="small muted">
                    <?= escape_html(ucfirst($invoice->getType())) ?> · <?= escape_html(format_date($invoice->getInvoiceDate())) ?>
                </p>
                <p class="small"><?= escape_html($invoice->getVehicleDescription() ?? "Geen voertuig gekoppeld") ?></p>
                <div class="between">
                    <span class="muted">Totaal incl. btw</span>
                    <strong><?= escape_html(euro($invoice->getAmountIncl())) ?></strong>
                </div>

                <form method="post" onsubmit="return confirm('Factuur van <?= escape_html(euro($invoice->getAmountIncl())) ?> betalen?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="pay">
                    <input type="hidden" name="invoice_id" value="<?= escape_html((string)$invoice->getId()) ?>">
                    <button class="btn btn-primary" type="submit">Betalen · <?= escape_html(euro($invoice->getAmountIncl())) ?></button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
