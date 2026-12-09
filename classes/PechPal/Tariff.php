<?php

namespace PechPal;

/**
 * De prijzen en regels uit de tabel tariffs: lidmaatschap 200 €, 15 % korting per extra voertuig,
 * 80 € per extra oproep, 100 € kost per oproep voor de firma, 21 % btw, max. 3 oproepen per jaar.
 * Zo staat geen enkel bedrag vast in de code: de firma past enkel de tabel aan.
 */
class Tariff
{
    protected float $membershipPrice;
    protected float $extraVehicleDiscountPct;
    protected float $extraCallPrice;
    protected float $callCost;
    protected float $vatPct;
    protected int $maxCallsPerYear;

    /** De tarieven die vandaag gelden: de nieuwste rij waarvan valid_from niet in de toekomst ligt */
    public static function current(): Tariff
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM tariffs WHERE valid_from <= :today
                                              ORDER BY valid_from DESC, id DESC LIMIT 1");
        $stmt->bindValue(":today", date("Y-m-d"));
        $stmt->execute();
        $row = $stmt->fetch();
        if ($row === false) {
            throw new \Exception("Er zijn nog geen tarieven ingesteld in de tabel tariffs.");
        }

        $tariff = new Tariff();
        $tariff->membershipPrice = (float)$row["membership_price"];
        $tariff->extraVehicleDiscountPct = (float)$row["extra_vehicle_discount_pct"];
        $tariff->extraCallPrice = (float)$row["extra_call_price"];
        $tariff->callCost = (float)$row["call_cost"];
        $tariff->vatPct = (float)$row["vat_pct"];
        $tariff->maxCallsPerYear = (int)$row["max_calls_per_year"];
        return $tariff;
    }

    public function getMembershipPrice(): float
    {
        return $this->membershipPrice;
    }

    public function getExtraVehicleDiscountPct(): float
    {
        return $this->extraVehicleDiscountPct;
    }

    public function getExtraCallPrice(): float
    {
        return $this->extraCallPrice;
    }

    public function getCallCost(): float
    {
        return $this->callCost;
    }

    public function getVatPct(): float
    {
        return $this->vatPct;
    }

    public function getMaxCallsPerYear(): int
    {
        return $this->maxCallsPerYear;
    }

    /** Bedrag excl. btw -> incl. btw */
    public function withVat(float $amount): float
    {
        return round($amount * (1 + $this->vatPct / 100), 2);
    }
}
