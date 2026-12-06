<?php
// P01 · Open oproepen (pechverhelper) – de lijst ververst zichzelf elke 5 seconden (AJAX)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;

Auth::requireRole("pechverhelper");

$title = "Oproepen";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <div>
        <h1>Open oproepen</h1>
        <p class="small live" id="calls-status" role="status">Laden…</p>
    </div>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <!-- assets/js/open-oproepen.js vult deze lijst met de JSON van api/open_calls.php -->
    <div class="stack" id="calls-list"
         data-api="<?= e(url("/api/open_calls.php")) ?>"
         data-login="<?= e(url("/index.php")) ?>"></div>
</main>
<script src="<?= e(url("/assets/js/open-oproepen.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
