<?php

namespace PechPal;

/** Lidmaatschap van één voertuig voor één jaar (scherm K05) */
class Subscription
{
    protected ?int $id = null;
    protected int $vehicleId = 0;
    protected int $customerId = 0;
    protected string $startDate = "";
    protected string $endDate = "";
    protected float $priceExcl = 0;
    protected float $discountPct = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVehicleId(): int
    {
        return $this->vehicleId;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getStartDate(): string
    {
        return $this->startDate;
    }

    public function getEndDate(): string
    {
        return $this->endDate;
    }

    public function getPriceExcl(): float
    {
        return $this->priceExcl;
    }

    public function getDiscountPct(): float
    {
        return $this->discountPct;
    }

    /** Aantal niet-geannuleerde oproepen binnen dit lidmaatschapsjaar */
    public function countCalls(): int
    {
        if ($this->id === null) {
            throw new \Exception("Dit lidmaatschap is nog niet opgeslagen.");
        }

        $stmt = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM calls
             WHERE subscription_id = :subscription_id AND status <> :cancelled_status"
        );
        $stmt->bindValue(":subscription_id", $this->id, \PDO::PARAM_INT);
        $stmt->bindValue(":cancelled_status", "geannuleerd");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function needsExtraPayment(): bool
    {
        return $this->countCalls() >= Tariff::current()->getMaxCallsPerYear();
    }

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
                                              WHERE v.customer_id = :customer_id AND v.id <> :vehicle_id
                                                AND :today BETWEEN s.start_date AND s.end_date");
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
        $stmt->bindValue(":today", date("Y-m-d"));
        $stmt->execute();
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

    /**
     * Lidmaatschap kopen (betaling gesimuleerd): lidmaatschap + betaalde factuur, in één transactie.
     * Het jaar loopt vanaf vandaag tot de dag vóór dezelfde datum volgend jaar.
     */
    public static function buy(int $customerId, int $vehicleId): Subscription
    {
        // Is het voertuig van deze klant, en heeft het nog geen actief lidmaatschap?
        $vehicle = Vehicle::findForCustomer($vehicleId, $customerId);
        if ($vehicle === null) {
            throw new \Exception("Dit voertuig bestaat niet of is niet van jou.");
        }
        if ($vehicle->hasActiveSubscription()) {
            throw new \Exception("Dit voertuig heeft al een actief lidmaatschap.");
        }

        $price = self::calculatePrice($customerId, $vehicleId);

        $subscription = new Subscription();
        $subscription->vehicleId = $vehicleId;
        $subscription->customerId = $customerId;
        $subscription->startDate = date("Y-m-d");
        $subscription->endDate = date("Y-m-d", strtotime("+1 year -1 day"));
        $subscription->priceExcl = $price["excl"];
        $subscription->discountPct = $price["discount_pct"];

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            // 1. het lidmaatschap
            $stmt = $conn->prepare("INSERT INTO subscriptions (vehicle_id, start_date, end_date, price_excl, discount_pct)
                                    VALUES (:vehicle_id, :start_date, :end_date, :price_excl, :discount_pct)");
            $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
            $stmt->bindValue(":start_date", $subscription->startDate);
            $stmt->bindValue(":end_date", $subscription->endDate);
            $stmt->bindValue(":price_excl", $subscription->priceExcl);
            $stmt->bindValue(":discount_pct", $subscription->discountPct);
            $stmt->execute();
            $subscription->id = (int)$conn->lastInsertId();

            // 2. de betaalde factuur (method chaining)
            $invoice = new Invoice();
            $invoice->setCustomerId($customerId)
                ->setSubscriptionId($subscription->id)
                ->setType("lidmaatschap")
                ->setAmountExcl($price["excl"])
                ->setVatPct($price["vat_pct"])
                ->markPaid()
                ->save();

            $conn->commit();   // allebei gelukt: definitief
        } catch (\Throwable $e) {
            $conn->rollBack(); // iets mislukt: allebei ongedaan
            throw $e;
        }
        return $subscription;
    }

    /**
     * Het actieve lidmaatschap van een voertuig, ENKEL als het voertuig van deze klant is. Anders null.
     * Nodig om een oproep te plaatsen: een oproep hoort bij een lidmaatschap, niet rechtstreeks bij een voertuig.
     */
    public static function findActive(int $vehicleId, int $customerId): ?Subscription
    {
        $stmt = Db::getConnection()->prepare("SELECT s.*, v.customer_id FROM subscriptions s
                                              JOIN vehicles v ON v.id = s.vehicle_id
                                              WHERE v.id = :vehicle_id AND v.customer_id = :customer_id
                                                AND :today BETWEEN s.start_date AND s.end_date
                                              ORDER BY s.end_date DESC LIMIT 1");
        $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":today", date("Y-m-d"));
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Maakt een Subscription-object van een rij uit de database */
    protected static function fromRow(array $row): Subscription
    {
        $subscription = new Subscription();
        $subscription->id = (int)$row["id"];
        $subscription->vehicleId = (int)$row["vehicle_id"];
        $subscription->customerId = (int)$row["customer_id"];
        $subscription->startDate = $row["start_date"];
        $subscription->endDate = $row["end_date"];
        $subscription->priceExcl = (float)$row["price_excl"];
        $subscription->discountPct = (float)$row["discount_pct"];
        return $subscription;
    }
}
