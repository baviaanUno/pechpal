<?php
// A02 · Gebruikers: overzicht van klanten en pechverhelpers (medewerker en admin), issues #27 en #28
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Customer;
use PechPal\Pechverhelper;

Auth::requireRole("medewerker", "admin");

// Wat de admin in de zoekbalk typte staat in de URL: gebruikers.php?zoek=sarah
$search = is_string($_GET["zoek"] ?? null) ? trim($_GET["zoek"]) : "";
$tab = is_string($_GET["tab"] ?? null) && $_GET["tab"] === "pechverhelpers"
    ? "pechverhelpers"
    : "klanten";

if ($tab === "pechverhelpers") {
    $pechverhelpers = Pechverhelper::getOverview($search);
} else {
    $customers = Customer::getOverview($search);
    $totalCustomers = count(Customer::getAll()); // alle klanten, los van de zoekopdracht
}

$title = "Gebruikers";
$active = "Gebruikers";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Gebruikers</h1>
</header>
<main class="content">
    <nav class="row" aria-label="Gebruikerscategorie">
        <a class="<?= e($tab === "klanten" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/gebruikers.php?tab=klanten&zoek=" . rawurlencode($search))) ?>"
           aria-current="<?= e($tab === "klanten" ? "page" : "false") ?>">Klanten</a>
        <a class="<?= e($tab === "pechverhelpers" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= e(url("/admin/gebruikers.php?tab=pechverhelpers&zoek=" . rawurlencode($search))) ?>"
           aria-current="<?= e($tab === "pechverhelpers" ? "page" : "false") ?>">Pechverhelpers</a>
    </nav>

    <form method="get" action="<?= e(url("/admin/gebruikers.php")) ?>">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input class="input" type="search" name="zoek" value="<?= e($search) ?>"
               placeholder="Zoek op naam of e-mail" aria-label="Zoek op naam of e-mail">
    </form>

    <?php if ($tab === "klanten"): ?>
        <h2>Klanten (<?= e((string) $totalCustomers) ?>)</h2>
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
    <?php else: ?>
        <h2>Pechverhelpers (<?= e((string) count($pechverhelpers)) ?>)</h2>
        <?php if (!$pechverhelpers): ?>
            <div class="card center">
                <p class="small muted">Geen pechverhelpers gevonden.</p>
            </div>
        <?php endif; ?>

        <?php
        $statusLabels = [
            "beschikbaar" => "Beschikbaar",
            "bezig" => "Bezig",
            "offline" => "Offline",
        ];
        $statusBadgeClasses = [
            "beschikbaar" => "badge-afgesloten",
            "bezig" => "badge-onderweg",
            "offline" => "badge-geannuleerd",
        ];
        ?>
        <?php foreach ($pechverhelpers as $pechverhelper): ?>
            <article class="card between">
                <div>
                    <h3><?= e($pechverhelper["firstname"] . " " . $pechverhelper["lastname"]) ?></h3>
                    <p class="small muted"><?= e($pechverhelper["email"]) ?></p>
                </div>
                <div>
                    <span class="small muted">
                        <?= e((string) $pechverhelper["completed_call_count"]) ?> afgehandelde oproepen
                    </span>
                    <span class="badge <?= e($statusBadgeClasses[$pechverhelper["status"]] ?? "") ?>">
                        <?= e($statusLabels[$pechverhelper["status"]] ?? "Onbekend") ?>
                    </span>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
