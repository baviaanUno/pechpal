<?php
// P01 · Open oproepen (pechverhelper) – de lijst ververst zichzelf elke 5 seconden (AJAX)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;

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
    <a class="small" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <!-- melding bij "al aangenomen" of "al een lopende oproep" (staat buiten de lijst, die ververst elke 5 seconden) -->
    <div class="alert alert-danger" id="calls-message" role="alert" hidden></div>
    <div class="alert alert-warning" id="polling-message" role="alert" hidden></div>
    <!-- assets/js/open-oproepen.js vult deze lijst met de JSON van api/open_calls.php -->
    <div class="stack" id="calls-list"
         data-api="<?= escape_html(url("/api/open_calls.php")) ?>"
         data-accept="<?= escape_html(url("/api/accept_call.php")) ?>"
         data-details="<?= escape_html(url("/mechanic/call.php")) ?>"
         data-csrf="<?= escape_html(Csrf::token()) ?>"
         data-login="<?= escape_html(url("/index.php")) ?>"></div>
</main>
<script src="<?= escape_html(url("/assets/js/open-oproepen.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
