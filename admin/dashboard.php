<?php
// A01 · Dashboard (medewerker en admin) – de cijfers komen in issue #14
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;

Auth::requireRole("medewerker", "admin");

$title = "Dashboard";
$active = "Dashboard";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <div>
        <p class="small muted">PechPal beheer</p>
        <h1>Dashboard</h1>
    </div>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <div class="card center">
        <p class="small muted">Hier komen straks omzet, kosten en winst.</p>
    </div>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
