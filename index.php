<?php
// Tijdelijke startpagina: controleert of de databaseverbinding werkt.
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Db;

try {
    $tables = Db::getConnection()->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
    $status = "Verbonden met de database. Aantal tabellen: " . count($tables);
    $ok = true;
} catch (\PDOException $e) {
    $status = "Geen verbinding: " . $e->getMessage();
    $ok = false;
}

$title = "Welkom";
include_once(__DIR__ . "/templates/header.php");
?>
<header class="header">
    <div class="logo">
        <span class="logo-icon"></span>
        PechPal
    </div>
</header>
<main class="content">
    <section class="card-navy">
        <h1>Pech onderweg?</h1>
        <p class="small">Wij helpen je snel weer op weg.</p>
    </section>
    <div class="alert <?= $ok ? "alert-success" : "alert-danger" ?>"><?= e($status) ?></div>
    <a class="btn btn-primary" href="<?= url("/") ?>">Testknop</a>
</main>
<?php include_once(__DIR__ . "/templates/footer.php"); ?>
