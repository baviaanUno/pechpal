<?php
/**
 * Voertuigen (stap 5 van het stappenplan, schermen K03, K04, K10).
 * Formulieren en controles gebruiken dezelfde lijsten, zodat niemand
 * via de ontwikkelaarstools een brommer, camion of bus kan toevoegen.
 */
const VEHICLE_TYPES = [
    'personenwagen' => 'Personenwagen',
    'camper' => 'Camper / mobilhome',
    'motor' => 'Motor',
];

const FUELS = [
    'benzine' => 'Benzine',
    'diesel' => 'Diesel',
    'elektrisch' => 'Elektrisch',
    'hybride' => 'Hybride',
    'lpg' => 'LPG',
    'cng' => 'CNG',
];

/**
 * Belgische nummerplaat opkuisen: '1 abc 123' -> '1-ABC-123'.
 * Aanvaardt het huidige formaat (1-ABC-123) en de oudere formaten (ABC-123, 123-ABC).
 * Geeft null bij een ongeldige plaat.
 */
function normalize_plate(string $raw): ?string
{
    $p = strtoupper(preg_replace('/[\s.\-]/', '', $raw));
    if (preg_match('/^([1-9])([A-Z]{3})([0-9]{3})$/', $p, $m)) return "$m[1]-$m[2]-$m[3]";
    if (preg_match('/^([A-Z]{3})([0-9]{3})$/', $p, $m)) return "$m[1]-$m[2]";
    if (preg_match('/^([0-9]{3})([A-Z]{3})$/', $p, $m)) return "$m[1]-$m[2]";
    return null;
}

/**
 * Controleert de formulierwaarden.
 * Geeft [$errors, $clean] terug: $errors = lijst met meldingen, $clean = opgekuiste waarden.
 * $exceptId = id van het voertuig dat je bewerkt (zodat zijn eigen plaat niet als dubbel telt).
 */
function validate_vehicle(PDO $pdo, array $input, ?int $exceptId = null): array
{
    $errors = [];
    $str = fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
    $clean = [
        'license_plate' => normalize_plate($str('license_plate')),
        'type' => $str('type'),
        'brand' => trim($str('brand')),
        'model' => trim($str('model')),
        'fuel' => $str('fuel'),
    ];

    if ($clean['license_plate'] === null) {
        $errors['license_plate'] = 'Geef een geldige Belgische nummerplaat in, bv. 1-ABC-123.';
    } else {
        $s = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE license_plate = ? AND id <> ?');
        $s->execute([$clean['license_plate'], $exceptId ?? 0]);
        if ($s->fetchColumn() > 0) {
            $errors['license_plate'] = 'Deze nummerplaat is al geregistreerd.';
        }
    }
    if (!array_key_exists($clean['type'], VEHICLE_TYPES)) {
        $errors['type'] = 'Kies een personenwagen, camper/mobilhome of motor.';
    }
    if ($clean['brand'] === '' || mb_strlen($clean['brand']) > 100) {
        $errors['brand'] = 'Vul het merk in (max. 100 tekens).';
    }
    if ($clean['model'] === '' || mb_strlen($clean['model']) > 100) {
        $errors['model'] = 'Vul het model in (max. 100 tekens).';
    }
    if (!array_key_exists($clean['fuel'], FUELS)) {
        $errors['fuel'] = 'Kies een brandstof.';
    }
    return [$errors, $clean];
}

/** Gemeenschappelijke SELECT: voertuig + actief lidmaatschap + teller + historiek. */
function vehicle_select_sql(): string
{
    return "SELECT v.*,
                   s.id AS subscription_id,
                   s.end_date,
                   (SELECT COUNT(*) FROM calls c
                     WHERE c.subscription_id = s.id AND c.status <> 'geannuleerd') AS calls_used,
                   (SELECT MAX(s2.end_date) FROM subscriptions s2 WHERE s2.vehicle_id = v.id) AS last_end_date,
                   (SELECT COUNT(*) FROM subscriptions s3 WHERE s3.vehicle_id = v.id) AS subscription_count
            FROM vehicles v
            LEFT JOIN subscriptions s ON s.id = (
                SELECT s4.id FROM subscriptions s4
                WHERE s4.vehicle_id = v.id AND CURDATE() BETWEEN s4.start_date AND s4.end_date
                ORDER BY s4.end_date DESC LIMIT 1
            )";
}

/** Alle voertuigen van een klant, met actief lidmaatschap en aantal gebruikte oproepen. */
function customer_vehicles(PDO $pdo, int $customerId): array
{
    $s = $pdo->prepare(vehicle_select_sql() . ' WHERE v.customer_id = ? ORDER BY v.id');
    $s->execute([$customerId]);
    return $s->fetchAll();
}

/** Eén voertuig, ENKEL als het van deze klant is (anders null). */
function find_vehicle(PDO $pdo, int $vehicleId, int $customerId): ?array
{
    $s = $pdo->prepare(vehicle_select_sql() . ' WHERE v.id = ? AND v.customer_id = ?');
    $s->execute([$vehicleId, $customerId]);
    return $s->fetch() ?: null;
}

function add_vehicle(PDO $pdo, int $customerId, array $clean): int
{
    $pdo->prepare('INSERT INTO vehicles (customer_id, license_plate, brand, model, fuel, type)
                   VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$customerId, $clean['license_plate'], $clean['brand'], $clean['model'], $clean['fuel'], $clean['type']]);
    return (int)$pdo->lastInsertId();
}

function update_vehicle(PDO $pdo, int $vehicleId, int $customerId, array $clean): void
{
    $pdo->prepare('UPDATE vehicles SET license_plate = ?, brand = ?, model = ?, fuel = ?, type = ?
                   WHERE id = ? AND customer_id = ?')
        ->execute([$clean['license_plate'], $clean['brand'], $clean['model'], $clean['fuel'], $clean['type'],
                   $vehicleId, $customerId]);
}

/**
 * Verwijderen mag enkel als het voertuig nooit een lidmaatschap had.
 * Anders zouden facturen en dossiers naar een onbestaand voertuig verwijzen.
 */
function delete_vehicle(PDO $pdo, int $vehicleId, int $customerId): bool
{
    $s = $pdo->prepare('DELETE FROM vehicles
                        WHERE id = ? AND customer_id = ?
                          AND NOT EXISTS (SELECT 1 FROM subscriptions WHERE vehicle_id = ?)');
    $s->execute([$vehicleId, $customerId, $vehicleId]);
    return $s->rowCount() === 1;
}

/** Opslaan dat tegelijk door twee mensen gebeurt kan de UNIQUE-regel op de plaat raken. */
function is_duplicate_error(PDOException $e): bool
{
    return $e->getCode() === '23000';
}
