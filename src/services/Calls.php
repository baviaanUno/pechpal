<?php
const OPEN_STATUSES = ['open', 'aangenomen', 'onderweg'];

class CallException extends RuntimeException {}

/**
 * Oproep plaatsen (stap 6 van het stappenplan).
 * Gooit CallException met een melding voor de klant.
 * Geeft ['needs_confirm' => true] terug als dit de 4e+ oproep is en de klant nog niet bevestigde.
 */
function place_call(PDO $pdo, int $customerId, int $vehicleId, array $input, bool $confirmExtra): array
{
    $t = tariffs($pdo);

    $pdo->beginTransaction();
    try {
        // 1. Voertuig van deze klant + actief lidmaatschap, rij vergrendelen tegen dubbele klikken
        $s = $pdo->prepare('SELECT s.id FROM subscriptions s
                            JOIN vehicles v ON v.id = s.vehicle_id
                            WHERE v.id = ? AND v.customer_id = ?
                              AND CURDATE() BETWEEN s.start_date AND s.end_date
                            ORDER BY s.end_date DESC LIMIT 1 FOR UPDATE');
        $s->execute([$vehicleId, $customerId]);
        $subscriptionId = (int)$s->fetchColumn();
        if (!$subscriptionId) {
            throw new CallException('Dit voertuig heeft geen betaald lidmaatschap. Zonder lidmaatschap kan je geen oproep plaatsen.');
        }

        // 2. Max. 1 open oproep per voertuig
        $s = $pdo->prepare("SELECT COUNT(*) FROM calls c JOIN subscriptions s ON s.id = c.subscription_id
                            WHERE s.vehicle_id = ? AND c.status IN ('open','aangenomen','onderweg')");
        $s->execute([$vehicleId]);
        if ($s->fetchColumn() > 0) {
            throw new CallException('Er loopt al een oproep voor dit voertuig.');
        }

        // 3. Teller: 3 oproepen per jaar, daarna supplement
        $isExtra = calls_used($pdo, $subscriptionId) >= (int)$t['max_calls_per_year'];
        if ($isExtra && !$confirmExtra) {
            $pdo->rollBack();
            return ['needs_confirm' => true, 'price' => (float)$t['extra_call_price']];
        }

        // 4. Opslaan met de tarieven van vandaag (historiek blijft correct als tarieven wijzigen)
        $priceCustomer = $isExtra ? (float)$t['extra_call_price'] : 0.0;
        $pdo->prepare('INSERT INTO calls (subscription_id, latitude, longitude, address, description,
                                          is_extra, price_customer, cost_company)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $subscriptionId,
                $input['lat'] ?: null,
                $input['lng'] ?: null,
                $input['address'] ?: null,
                $input['description'],
                (int)$isExtra,
                $priceCustomer,
                (float)$t['call_cost'],
            ]);
        $callId = (int)$pdo->lastInsertId();

        // 5. 4e+ oproep: meteen factureren
        if ($isExtra) {
            $vat = (float)$t['vat_pct'];
            $pdo->prepare("INSERT INTO invoices (customer_id, call_id, type, amount_excl, vat_pct, amount_incl, invoice_date)
                           VALUES (?, ?, 'supplement', ?, ?, ?, CURDATE())")
                ->execute([$customerId, $callId, $priceCustomer, $vat, round($priceCustomer * (1 + $vat / 100), 2)]);
        }

        $pdo->commit();
        return ['call_id' => $callId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Oproep aannemen: ATOMAIR. Enkel de eerste pechverhelper slaagt.
 * De WHERE status = 'open' zorgt dat een tweede poging 0 rijen wijzigt.
 */
function accept_call(PDO $pdo, int $mechanicId, int $callId): bool
{
    // Heeft deze pechverhelper al een lopende oproep?
    $s = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE mechanic_id = ? AND status IN ('aangenomen','onderweg')");
    $s->execute([$mechanicId]);
    if ($s->fetchColumn() > 0) {
        return false;
    }

    $s = $pdo->prepare("UPDATE calls
                        SET mechanic_id = ?, status = 'aangenomen', time_accepted = NOW()
                        WHERE id = ? AND status = 'open'");
    $s->execute([$mechanicId, $callId]);
    if ($s->rowCount() !== 1) {
        return false;
    }
    $pdo->prepare("UPDATE mechanics SET status = 'bezig' WHERE id = ?")->execute([$mechanicId]);
    return true;
}

/** Klant annuleert: enkel zolang de oproep nog open is. */
function cancel_call(PDO $pdo, int $customerId, int $callId): bool
{
    $pdo->beginTransaction();
    $s = $pdo->prepare("UPDATE calls c
                        JOIN subscriptions s ON s.id = c.subscription_id
                        JOIN vehicles v ON v.id = s.vehicle_id
                        SET c.status = 'geannuleerd'
                        WHERE c.id = ? AND v.customer_id = ? AND c.status = 'open'");
    $s->execute([$callId, $customerId]);
    if ($s->rowCount() !== 1) {
        $pdo->rollBack();
        return false;
    }
    // Onbetaalde supplementfactuur van deze oproep vervalt
    $pdo->prepare("DELETE FROM invoices WHERE call_id = ? AND type = 'supplement' AND paid = 0")->execute([$callId]);
    $pdo->commit();
    return true;
}

/** Resterende reistijd in minuten (vogelvlucht × 1,3, aan gemiddeld 50 km/u). */
function eta_minutes(float $lat1, float $lng1, float $lat2, float $lng2, float $kmh = 50): int
{
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    $km = $r * 2 * atan2(sqrt($a), sqrt(1 - $a)) * 1.3;
    return max(1, (int)ceil($km / $kmh * 60));
}
