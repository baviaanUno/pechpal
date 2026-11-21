<?php
/** Actief lidmaatschap van een voertuig (vandaag tussen start en einde), of null. */
function active_subscription(PDO $pdo, int $vehicleId): ?array
{
    $s = $pdo->prepare('SELECT * FROM subscriptions
                        WHERE vehicle_id = ? AND CURDATE() BETWEEN start_date AND end_date
                        ORDER BY end_date DESC LIMIT 1');
    $s->execute([$vehicleId]);
    return $s->fetch() ?: null;
}

/**
 * Prijs van een lidmaatschap voor dit voertuig.
 * 15 % korting als de klant al een ANDER voertuig met een actief lidmaatschap heeft.
 */
function membership_price(PDO $pdo, int $customerId, int $vehicleId): array
{
    $t = tariffs($pdo);
    $s = $pdo->prepare('SELECT COUNT(*) FROM subscriptions s
                        JOIN vehicles v ON v.id = s.vehicle_id
                        WHERE v.customer_id = ? AND v.id <> ?
                          AND CURDATE() BETWEEN s.start_date AND s.end_date');
    $s->execute([$customerId, $vehicleId]);

    $discount = $s->fetchColumn() > 0 ? (float)$t['extra_vehicle_discount_pct'] : 0.0;
    $excl = round((float)$t['membership_price'] * (1 - $discount / 100), 2);
    $vat = (float)$t['vat_pct'];
    $incl = round($excl * (1 + $vat / 100), 2);
    return ['discount_pct' => $discount, 'excl' => $excl, 'vat_pct' => $vat, 'incl' => $incl];
}

/**
 * Betaling (gesimuleerd): maakt het lidmaatschap + een betaalde factuur in één transactie.
 * Het jaar loopt vanaf de betaaldatum; verlengen werkt op dezelfde manier.
 */
function buy_membership(PDO $pdo, int $customerId, int $vehicleId): int
{
    $price = membership_price($pdo, $customerId, $vehicleId);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO subscriptions (vehicle_id, start_date, end_date, price_excl, discount_pct)
                       VALUES (?, CURDATE(), DATE_SUB(DATE_ADD(CURDATE(), INTERVAL 1 YEAR), INTERVAL 1 DAY), ?, ?)')
            ->execute([$vehicleId, $price['excl'], $price['discount_pct']]);
        $subscriptionId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO invoices (customer_id, subscription_id, type, amount_excl, vat_pct, amount_incl,
                                             invoice_date, paid, paid_date)
                       VALUES (?, ?, 'lidmaatschap', ?, ?, ?, CURDATE(), 1, NOW())")
            ->execute([$customerId, $subscriptionId, $price['excl'], $price['vat_pct'], $price['incl']]);

        $pdo->commit();
        return $subscriptionId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Aantal oproepen (niet geannuleerd) binnen dit lidmaatschapsjaar. */
function calls_used(PDO $pdo, int $subscriptionId): int
{
    $s = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE subscription_id = ? AND status <> 'geannuleerd'");
    $s->execute([$subscriptionId]);
    return (int)$s->fetchColumn();
}
