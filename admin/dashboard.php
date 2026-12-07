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
    <section class="card center" id="completed-calls"
             data-api="<?= e(url("/api/completed_calls.php")) ?>"
             data-login="<?= e(url("/index.php")) ?>">
        <p class="small muted">Afgehandelde oproepen</p>
        <strong id="completed-calls-count">Laden…</strong>
        <p class="small muted" id="completed-calls-status" role="status" aria-live="polite"></p>
    </section>
</main>
<script src="<?= e(url("/assets/js/completed-calls.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
