<?php
// A01 · Dashboard (medewerker en admin) – de cijfers komen in issue #14
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Customer;
use PechPal\Invoice;

Auth::requireRole("medewerker", "admin");

try {
    $customerCount = count(Customer::getAll());
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("Het aantal klanten kon niet worden opgehaald.");
}

try {
    $averageCallsPerCustomer = Customer::getAverageCallsPerCustomer();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("Het gemiddelde aantal oproepen per klant kon niet worden opgehaald.");
}

try {
    $unpaidInvoiceCount = Invoice::countUnpaid();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("Het aantal openstaande facturen kon niet worden opgehaald.");
}

try {
    $unpaidInvoiceTotal = Invoice::getUnpaidTotal();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("Het totaalbedrag van openstaande facturen kon niet worden opgehaald.");
}

try {
    $mechanicPerformance = Call::getBestAndWorstMechanics();
} catch (\Throwable $e) {
    error_log($e);
    throw new \Exception("De prestaties van de pechverhelpers konden niet worden opgehaald.");
}

$title = "Dashboard";
$active = "Dashboard";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header dashboard-header">
    <div>
        <p class="small muted">PechPal beheer</p>
        <h1>Dashboard</h1>
    </div>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <section class="card center" id="completed-calls"
             data-api="<?= e(url("/api/completed_calls.php")) ?>"
             data-login="<?= e(url("/index.php")) ?>">
        <p class="small muted">Afgehandelde oproepen</p>
        <strong id="completed-calls-count">Laden…</strong>
        <p class="small muted" id="completed-calls-status" role="status" aria-live="polite"></p>
    </section>

    <div class="grid-2">
    <section class="card center" aria-label="Aantal geregistreerde klanten">
        <strong><?= e((string) $customerCount) ?></strong>
        <p class="small muted">Klanten</p>
    </section>
    <section class="card center" aria-label="Gemiddeld aantal oproepen per klant">
        <strong><?= e(number_format($averageCallsPerCustomer, 1, ",", ".")) ?></strong>
        <p class="small muted">Gem. oproepen per klant</p>
    </section>
    </div>
  
    <section class="card center" aria-label="Aantal openstaande facturen">
        <strong><?= e((string) $unpaidInvoiceCount) ?></strong>
        <p class="small muted">openstaande facturen</p>
        <p class="small muted">Totaal verschuldigd: <?= e(euro($unpaidInvoiceTotal)) ?></p>
   
    <section class="card dashboard-performance">
        <h2>Pechverhelpers</h2>
        <p class="small muted">Rangschikking op basis van het aandeel teruggegeven oproepen.</p>
        <?php if ($mechanicPerformance["best"] === null || $mechanicPerformance["worst"] === null): ?>
            <p class="alert alert-warning" role="status">
                Er zijn nog niet genoeg gegevens om de beste en slechtste pechverhelper te bepalen.
            </p>
        <?php else: ?>
            <?php foreach ([
                ["label" => "Beste", "class" => "best", "mechanic" => $mechanicPerformance["best"]],
                ["label" => "Slechtste", "class" => "worst", "mechanic" => $mechanicPerformance["worst"]],
            ] as $performer): ?>
                <?php
                $mechanic = $performer["mechanic"];
                $initials = mb_strtoupper(mb_substr($mechanic["firstname"], 0, 1) . mb_substr($mechanic["lastname"], 0, 1));
                ?>
                <article class="dashboard-mechanic">
                    <span class="dashboard-initials dashboard-initials-<?= e($performer["class"]) ?>">
                        <?= e($initials) ?>
                    </span>
                    <div class="dashboard-mechanic-info">
                        <h3><?= e($mechanic["firstname"] . " " . $mechanic["lastname"]) ?></h3>
                        <p class="muted">
                            <?= e(number_format($mechanic["accepted_calls"], 0, ",", ".")) . ($mechanic["accepted_calls"] > 1 ? " oproepen" : " oproep") ?> aangenomen <br>
                            <?= e(number_format($mechanic["returned_calls"], 0, ",", ".")) ?> teruggegeven
                        </p>
                    </div>
                    <span class="badge badge-<?= e($performer["class"]) ?>"><?= e($performer["label"]) ?></span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<script src="<?= e(url("/assets/js/completed-calls.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
