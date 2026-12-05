<?php
// P01 · Open oproepen (pechverhelper) – de lijst komt in issue #12
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;

Auth::requireRole("pechverhelper");

$title = "Oproepen";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Open oproepen</h1>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <div class="card center">
        <p class="small muted">Hier verschijnen straks live de nieuwe pechoproepen.</p>
    </div>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
