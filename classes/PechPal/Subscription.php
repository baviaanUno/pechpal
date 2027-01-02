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
     * Wat de volgende oproep zou kosten als het een extra oproep is (4de of later), voor de waarschuwing (K07).
     * @return array ["number" => 4, "price_excl" => 80.0, "price_incl" => 96.8]
     */
    public function getExtraCallQuote(): array
    {
        $tariff = Tariff::current();
        $priceExcl = $tariff->getExtraCallPrice();
        return [
            "number" => $this->countCalls() + 1,
            "price_excl" => $priceExcl,
            "price_incl" => $tariff->withVat($priceExcl),
        ];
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
                                                AND :today BETWEEN s.start_date AND s.end_date
                                                AND NOT EXISTS (SELECT 1 FROM invoices i
                                                                WHERE i.subscription_id = s.id
                                                                  AND i.type = 'lidmaatschap' AND i.paid = 0)");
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

    /** Maakt een aanvraag met openstaande factuur; de dekking start pas na betaling. */
    public static function request(int $customerId, int $vehicleId): Subscription
    {
        return self::createForVehicle($customerId, $vehicleId, false);
    }

    /** Direct betaald lidmaatschap; gebruikt voor bestaande workflows zoals de demo-seed. */
    public static function buy(int $customerId, int $vehicleId): Subscription
    {
        return self::createForVehicle($customerId, $vehicleId, true);
    }

    private static function createForVehicle(int $customerId, int $vehicleId, bool $paid): Subscription
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $stmt = $conn->prepare(
                "SELECT id FROM vehicles WHERE id = :vehicle_id AND customer_id = :customer_id FOR UPDATE"
            );
            $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
            $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->fetchColumn() === false) {
                throw new \Exception("Dit voertuig bestaat niet of is niet van jou.");
            }

            $vehicle = Vehicle::findForCustomer($vehicleId, $customerId);
            if ($vehicle === null) {
                throw new \Exception("Dit voertuig bestaat niet of is niet van jou.");
            }
            if ($vehicle->hasActiveSubscription()) {
                throw new \Exception("Dit voertuig heeft al een actief lidmaatschap.");
            }
            if (!$paid && Invoice::hasUnpaidMembershipForVehicle($customerId, $vehicleId)) {
                throw new \Exception("Er staat al een openstaande factuur voor dit voertuig.");
            }

            $price = self::calculatePrice($customerId, $vehicleId);
            $subscription = new Subscription();
            $subscription->vehicleId = $vehicleId;
            $subscription->startDate = date("Y-m-d");
            $subscription->endDate = date("Y-m-d", strtotime("+1 year -1 day"));
            $subscription->priceExcl = $price["excl"];
            $subscription->discountPct = $price["discount_pct"];

            // 1. het lidmaatschap (een aanvraag blijft inactief tot de factuur betaald is)
            $stmt = $conn->prepare("INSERT INTO subscriptions (vehicle_id, start_date, end_date, price_excl, discount_pct)
                                    VALUES (:vehicle_id, :start_date, :end_date, :price_excl, :discount_pct)");
            $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
            $stmt->bindValue(":start_date", $subscription->startDate);
            $stmt->bindValue(":end_date", $subscription->endDate);
            $stmt->bindValue(":price_excl", $subscription->priceExcl);
            $stmt->bindValue(":discount_pct", $subscription->discountPct);
            $stmt->execute();
            $subscription->id = (int)$conn->lastInsertId();

            // 2. de factuur; alleen buy markeert die meteen als betaald
            $invoice = new Invoice();
            $invoice->setCustomerId($customerId)
                ->setSubscriptionId($subscription->id)
                ->setType("lidmaatschap")
                ->setAmountExcl($price["excl"])
                ->setVatPct($price["vat_pct"]);
            if ($paid) {
                $invoice->markPaid();
            }
            $invoice->save();

            $conn->commit();   // allebei gelukt: definitief
        } catch (\Throwable $e) {
            $conn->rollBack(); // iets mislukt: allebei ongedaan
            throw $e;
        }
        return $subscription;
    }

    public static function activateRequestedForCustomer(int $subscriptionId, int $customerId): void
    {
        if ($subscriptionId <= 0 || $customerId <= 0) {
            throw new \Exception("Ongeldig lidmaatschap of klant.");
        }

        $conn = Db::getConnection();
        $stmt = $conn->prepare(
            "SELECT s.vehicle_id
             FROM subscriptions s
             JOIN vehicles v ON v.id = s.vehicle_id
             JOIN invoices i ON i.subscription_id = s.id
             WHERE s.id = :subscription_id
               AND v.customer_id = :vehicle_customer_id
               AND i.customer_id = :invoice_customer_id
               AND i.type = :invoice_type
               AND i.paid = :paid"
        );
        $stmt->bindValue(":subscription_id", $subscriptionId, \PDO::PARAM_INT);
        $stmt->bindValue(":vehicle_customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":invoice_customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":invoice_type", "lidmaatschap");
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
        $vehicleId = $stmt->fetchColumn();
        if ($vehicleId === false) {
            throw new \Exception("De openstaande lidmaatschapsaanvraag kon niet worden gevonden.");
        }
        $vehicleId = (int)$vehicleId;

        $today = date("Y-m-d");
        // Meerdere betaalde aanvragen voor hetzelfde voertuig lopen na elkaar, niet tegelijk.
        $stmt = $conn->prepare(
            "SELECT MAX(s.end_date)
             FROM subscriptions s
             WHERE s.vehicle_id = :vehicle_id
               AND s.end_date >= :today
               AND NOT EXISTS (SELECT 1 FROM invoices i
                               WHERE i.subscription_id = s.id
                                 AND i.type = :invoice_type AND i.paid = :paid)"
        );
        $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
        $stmt->bindValue(":today", $today);
        $stmt->bindValue(":invoice_type", "lidmaatschap");
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
        $lastEndDate = $stmt->fetchColumn();

        $startDate = $today;
        if (is_string($lastEndDate) && $lastEndDate !== "") {
            $startDate = date("Y-m-d", strtotime($lastEndDate . " +1 day"));
        }
        $endDate = date("Y-m-d", strtotime($startDate . " +1 year -1 day"));

        $stmt = $conn->prepare(
            "UPDATE subscriptions SET start_date = :start_date, end_date = :end_date
             WHERE id = :subscription_id"
        );
        $stmt->bindValue(":start_date", $startDate);
        $stmt->bindValue(":end_date", $endDate);
        $stmt->bindValue(":subscription_id", $subscriptionId, \PDO::PARAM_INT);
        $stmt->execute();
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
                                                AND NOT EXISTS (SELECT 1 FROM invoices i
                                                                WHERE i.subscription_id = s.id
                                                                  AND i.type = 'lidmaatschap' AND i.paid = 0)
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
