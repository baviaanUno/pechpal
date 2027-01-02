<?php
// A02 · Gebruikers: overzicht en beheer van klanten en pechverhelpers, issues #27, #28 en #29
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Customer;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Mechanic;

Auth::requireRole("medewerker", "admin");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Auth::requireRole("admin");
    Csrf::check();

    $id = get_int("id");
    if ($id === null) {
        not_found("Deze pechverhelper bestaat niet.", "/admin/gebruikers.php?tab=pechverhelpers", "Gebruikers");
    }
    $mechanic = Mechanic::findById($id);
    if ($mechanic === null) {
        not_found("Deze pechverhelper bestaat niet.", "/admin/gebruikers.php?tab=pechverhelpers", "Gebruikers");
    }

    try {
        $action = post("action");
        if ($action === "deactivate") {
            $mechanic->deactivate();
            Flash::set("De pechverhelper is gedeactiveerd.");
        } elseif ($action === "activate") {
            $mechanic->activate();
            Flash::set("De pechverhelper is geactiveerd.");
        } else {
            http_response_code(400);
            exit("Ongeldige actie.");
        }
    } catch (\DomainException $e) {
        Flash::set($e->getMessage(), "danger");
    }
    redirect("/admin/gebruikers.php?tab=pechverhelpers");
}

// Wat de admin in de zoekbalk typte staat in de URL: gebruikers.php?zoek=sarah
$search = is_string($_GET["zoek"] ?? null) ? trim($_GET["zoek"]) : "";
$tab = is_string($_GET["tab"] ?? null) && $_GET["tab"] === "pechverhelpers"
    ? "pechverhelpers"
    : "klanten";

if ($tab === "pechverhelpers") {
    $mechanics = Mechanic::getOverview($search);
} else {
    $customers = Customer::getOverview($search);
    $totalCustomers = Customer::countAll(); // alle klanten, los van de zoekopdracht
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
        <a class="<?= escape_html($tab === "klanten" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= escape_html(url("/admin/gebruikers.php?tab=klanten&zoek=" . rawurlencode($search))) ?>"
           aria-current="<?= escape_html($tab === "klanten" ? "page" : "false") ?>">Klanten</a>
        <a class="<?= escape_html($tab === "pechverhelpers" ? "btn btn-primary" : "btn btn-secondary") ?>"
           href="<?= escape_html(url("/admin/gebruikers.php?tab=pechverhelpers&zoek=" . rawurlencode($search))) ?>"
           aria-current="<?= escape_html($tab === "pechverhelpers" ? "page" : "false") ?>">Pechverhelpers</a>
    </nav>

    <?php if ($tab === "pechverhelpers" && Auth::role() === "admin"): ?>
        <a class="btn btn-primary" href="<?= escape_html(url("/admin/nieuwe-pechverhelper.php")) ?>">+ Pechverhelper</a>
    <?php endif; ?>

    <form method="get" action="<?= escape_html(url("/admin/gebruikers.php")) ?>">
        <input type="hidden" name="tab" value="<?= escape_html($tab) ?>">
        <input class="input" type="search" name="zoek" value="<?= escape_html($search) ?>"
               placeholder="Zoek op naam of e-mail" aria-label="Zoek op naam of e-mail">
    </form>

    <?php if ($tab === "klanten"): ?>
        <section data-customer-calls-url="<?= escape_html(url("/api/admin_customer_calls.php")) ?>">
            <h2>Klanten (<?= escape_html((string) $totalCustomers) ?>)</h2>
            <?php if (!$customers): ?>
                <div class="card center">
                    <p class="small muted">Geen klanten gevonden.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($customers as $customer): ?>
                <article class="card between" data-customer-id="<?= escape_html((string) $customer["id"]) ?>">
                    <div>
                        <h3><?= escape_html($customer["firstname"] . " " . $customer["lastname"]) ?></h3>
                        <p class="small muted"><?= escape_html($customer["email"]) ?></p>
                    </div>
                    <span class="small muted">Oproepen: <span data-call-count><?= escape_html((string) $customer["call_count"]) ?></span></span>
                </article>
            <?php endforeach; ?>
        </section>
        <script src="<?= escape_html(url("/assets/js/customer-calls.js")) ?>"></script>
    <?php else: ?>
        <h2>Pechverhelpers (<?= escape_html((string) count($mechanics)) ?>)</h2>
        <?php if (!$mechanics): ?>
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
        <?php foreach ($mechanics as $mechanic): ?>
            <article class="card between">
                <div>
                    <h3><?= escape_html($mechanic["firstname"] . " " . $mechanic["lastname"]) ?></h3>
                    <p class="small muted"><?= escape_html($mechanic["email"]) ?></p>
                </div>
                <div>
                    <span class="small muted">
                        <?= escape_html((string) $mechanic["completed_call_count"]) ?> afgehandelde oproepen
                    </span>
                    <span class="badge <?= escape_html($statusBadgeClasses[$mechanic["status"]] ?? "") ?>">
                        <?= escape_html($statusLabels[$mechanic["status"]] ?? "Onbekend") ?>
                    </span>
                    <?php if (!$mechanic["active"]): ?>
                        <span class="badge badge-geannuleerd">Inactief</span>
                    <?php endif; ?>
                </div>
                <?php if (Auth::role() === "admin"): ?>
                    <form method="post" action="<?= escape_html(url("/admin/gebruikers.php?id=" . rawurlencode((string) $mechanic["id"]))) ?>">
                        <?= Csrf::field() ?>
                        <button class="btn btn-secondary" type="submit"
                                name="action" value="<?= escape_html($mechanic["active"] ? "deactivate" : "activate") ?>">
                            <?= escape_html($mechanic["active"] ? "Deactiveren" : "Activeren") ?>
                        </button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
