<?php
// Tijdelijke startpagina: controleert of de databaseverbinding werkt.
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Db;

try {
    $conn = Db::getConnection();
    $tables = $conn->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
    $status = "Verbonden met de database. Aantal tabellen: " . count($tables);
    $ok = true;
} catch (\PDOException $e) {
    $status = "Geen verbinding: " . $e->getMessage();
    $ok = false;
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PechPal</title>
</head>
<body>
    <h1>PechPal</h1>
    <p style="color: <?= $ok ? "green" : "red" ?>;"><?= htmlspecialchars($status) ?></p>
</body>
</html>
