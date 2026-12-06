<?php
/**
 * Installeert de database als ze nog leeg is: schema.sql + demo-data (seed.php).
 * Draait automatisch bij elke start van de container (docker/start.sh).
 * Staan de tabellen er al, dan gebeurt er NIETS: je online data blijft bewaard.
 * Lokaal: C:\xampp\php\php.exe database\install.php
 */
if (PHP_SAPI !== "cli") {
    exit("Enkel uitvoeren via de command line.");
}

include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Db;

$conn = Db::getConnection();

// Bestaat de tabel accounts al? Dan is de database al geïnstalleerd.
$exists = $conn->query("SHOW TABLES LIKE 'accounts'")->fetchColumn();
if ($exists) {
    echo "Database is al geïnstalleerd, er wordt niets veranderd.\n";
    exit(0);
}

echo "Lege database: tabellen aanmaken...\n";

// schema.sql opdelen in losse SQL-opdrachten (elke opdracht eindigt op ;) en ze één voor één uitvoeren
$sql = file_get_contents(__DIR__ . "/schema.sql");
$sql = preg_replace("/^--.*$/m", "", $sql); // commentaarregels weg
foreach (array_filter(array_map("trim", explode(";", $sql))) as $statement) {
    $conn->exec($statement);
}

echo "Demo-data toevoegen...\n";
include __DIR__ . "/seed.php";
