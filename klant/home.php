<?php
// K03 · Startpagina klant (voorlopig enkel een begroeting)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;

Auth::requireRole("klant"); // enkel ingelogde klanten

$customer = Auth::customer();

$title = "Home";
$active = "Home";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <div>
        <p class="small muted">Welkom terug</p>
        <h1><?= e($customer ? $customer->getFirstname() : "") ?></h1>
    </div>
    <a class="small" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</header>
<main class="content">
    <section class="card-navy">
        <h2>Pech onderweg?</h2>
        <p class="small">Hier komt later de knop om pechhulp op te roepen.</p>
    </section>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
