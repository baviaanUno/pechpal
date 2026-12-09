<?php
// A02 · Gebruikers: overzicht van alle klanten (medewerker en admin), issue #27
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Customer;

Auth::requireRole("medewerker", "admin");

// Wat de admin in de zoekbalk typte staat in de URL: gebruikers.php?zoek=sarah
$search = is_string($_GET["zoek"] ?? null) ? trim($_GET["zoek"]) : "";

$customers = Customer::getOverview($search);
$totalCustomers = count(Customer::getAll()); // alle klanten, los van de zoekopdracht

$title = "Gebruikers";
$active = "Gebruikers";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Gebruikers</h1>
</header>
<main class="content">
    <h2>Klanten (<?= e((string) $totalCustomers) ?>)</h2>

    <form method="get" action="<?= e(url("/admin/gebruikers.php")) ?>">
        <input class="input" type="search" name="zoek" value="<?= e($search) ?>"
               placeholder="Zoek op naam of e-mail" aria-label="Zoek op naam of e-mail">
    </form>

    <?php if (!$customers): ?>
        <div class="card center">
            <p class="small muted">Geen klanten gevonden.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($customers as $customer): ?>
        <article class="card between">
            <div>
                <h3><?= e($customer["firstname"] . " " . $customer["lastname"]) ?></h3>
                <p class="small muted"><?= e($customer["email"]) ?></p>
            </div>
            <span class="small muted">Oproepen: <?= e((string) $customer["call_count"]) ?></span>
        </article>
    <?php endforeach; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
