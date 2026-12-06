<?php

namespace PechPal;

/** Lidmaatschap van één voertuig voor één jaar (scherm K05). Kopen komt in issue #11. */
class Subscription
{
    /**
     * Prijs van een lidmaatschap voor dit voertuig.
     * Heeft de klant al een ANDER voertuig met een actief lidmaatschap, dan krijgt hij korting (15 %).
     * @return array ["discount_pct" => 15.0, "excl" => 170.0, "vat_pct" => 21.0, "incl" => 205.7]
     */
    public static function calculatePrice(int $customerId, int $vehicleId): array
    {
        $tariff = Tariff::current();

        // Hoeveel ANDERE voertuigen van deze klant hebben vandaag een actief lidmaatschap?
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM subscriptions s
                                              JOIN vehicles v ON v.id = s.vehicle_id
                                              WHERE v.customer_id = ? AND v.id <> ?
                                                AND ? BETWEEN s.start_date AND s.end_date");
        $stmt->execute([$customerId, $vehicleId, date("Y-m-d")]);
        $hasOtherMembership = $stmt->fetchColumn() > 0;

        $discount = $hasOtherMembership ? $tariff->getExtraVehicleDiscountPct() : 0.0;
        $excl = round($tariff->getMembershipPrice() * (1 - $discount / 100), 2);

        return [
            "discount_pct" => $discount,
            "excl" => $excl,
            "vat_pct" => $tariff->getVatPct(),
            "incl" => $tariff->withVat($excl),
        ];
    }
}
