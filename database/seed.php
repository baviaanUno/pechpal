<?php
/**
 * Demo-data: 1 admin, 1 medewerker, 2 pechverhelpers, 2 klanten met voertuigen.
 * Uitvoeren NA schema.sql, vanuit de projectmap:   php database/seed.php
 * (of in XAMPP: C:\xampp\php\php.exe database\seed.php)
 * Alle demo-accounts hebben wachtwoord: Pechpal123!
 */
if (PHP_SAPI !== 'cli') {
    exit('Enkel uitvoeren via de command line.');
}

$config = require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/services/Membership.php';

$hash = password_hash('Pechpal123!', PASSWORD_DEFAULT);

function account(PDO $pdo, string $email, string $role, string $hash): int
{
    $pdo->prepare('INSERT INTO accounts (email, password, role) VALUES (?, ?, ?)')->execute([$email, $hash, $role]);
    return (int)$pdo->lastInsertId();
}

// Firma
$pdo->prepare('INSERT INTO employees (account_id, firstname, lastname) VALUES (?, ?, ?)')
    ->execute([account($pdo, 'admin@pechpal.be', 'admin', $hash), 'Beheer', 'PechPal']);
$pdo->prepare('INSERT INTO employees (account_id, firstname, lastname) VALUES (?, ?, ?)')
    ->execute([account($pdo, 'medewerker@pechpal.be', 'medewerker', $hash), 'Mia', 'Medewerker']);

// Pechverhelpers
foreach ([['tom@pechpal.be', 'Tom', 'Vermeulen'], ['lotte@pechpal.be', 'Lotte', 'Claes']] as [$email, $fn, $ln]) {
    $pdo->prepare("INSERT INTO mechanics (account_id, firstname, lastname, status) VALUES (?, ?, ?, 'beschikbaar')")
        ->execute([account($pdo, $email, 'pechverhelper', $hash), $fn, $ln]);
}

// Klanten + voertuigen
$customers = [
    ['sarah@mail.be', 'Sarah', 'Peeters', [['1-ABC-123', 'Volkswagen', 'Golf', 'benzine', 'personenwagen', true],
                                           ['2-XYZ-987', 'Honda', 'CB650R', 'benzine', 'motor', false]]],
    ['jan@mail.be', 'Jan', 'De Smet', [['1-PGT-208', 'Peugeot', '208', 'diesel', 'personenwagen', true]]],
];
foreach ($customers as [$email, $fn, $ln, $vehicles]) {
    $pdo->prepare('INSERT INTO customers (account_id, firstname, lastname) VALUES (?, ?, ?)')
        ->execute([account($pdo, $email, 'klant', $hash), $fn, $ln]);
    $customerId = (int)$pdo->lastInsertId();

    foreach ($vehicles as [$plate, $brand, $model, $fuel, $type, $withMembership]) {
        $pdo->prepare('INSERT INTO vehicles (customer_id, license_plate, brand, model, fuel, type) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$customerId, $plate, $brand, $model, $fuel, $type]);
        if ($withMembership) {
            buy_membership($pdo, $customerId, (int)$pdo->lastInsertId());
        }
    }
}

echo "Demo-data aangemaakt. Wachtwoord voor alle accounts: Pechpal123!\n";
