<?php

namespace PechPal;

use PechPal\Interfaces\iSaveable;

/**
 * Factuur voor een lidmaatschap of voor een extra oproep vanaf de 4e (supplement).
 * Betalen is gesimuleerd: markPaid() zet de factuur op betaald.
 */
class Invoice implements iSaveable
{
    const TYPES = ["lidmaatschap", "supplement"];

    protected ?int $id = null;
    protected int $customerId = 0;
    protected ?int $subscriptionId = null;
    protected ?int $callId = null;
    protected string $type = "lidmaatschap";
    protected float $amountExcl = 0;
    protected float $vatPct = 21;
    protected string $invoiceDate = "";
    protected bool $paid = false;
    protected ?string $paidDate = null;
    protected ?string $vehicleDescription = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubscriptionId(): ?int
    {
        return $this->subscriptionId;
    }

    public function getInvoiceDate(): string
    {
        return $this->invoiceDate;
    }

    public function getVehicleDescription(): ?string
    {
        return $this->vehicleDescription;
    }

    public function setCustomerId(int $customerId): self
    {
        if ($customerId <= 0) {
            throw new \Exception("Ongeldige klant.");
        }
        $this->customerId = $customerId;
        return $this;
    }

    /** null = geen lidmaatschap (bv. bij een supplement) */
    public function setSubscriptionId(?int $subscriptionId): self
    {
        if ($subscriptionId !== null && $subscriptionId <= 0) {
            throw new \Exception("Ongeldig lidmaatschap.");
        }
        $this->subscriptionId = $subscriptionId;
        return $this;
    }

    /** null = geen oproep (bv. bij een lidmaatschap) */
    public function setCallId(?int $callId): self
    {
        if ($callId !== null && $callId <= 0) {
            throw new \Exception("Ongeldige oproep.");
        }
        $this->callId = $callId;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \Exception("Onbekend factuurtype.");
        }
        $this->type = $type;
        return $this;
    }

    public function getAmountExcl(): float
    {
        return $this->amountExcl;
    }

    public function setAmountExcl(float $amount): self
    {
        if ($amount < 0) {
            throw new \Exception("Een bedrag kan niet negatief zijn.");
        }
        $this->amountExcl = round($amount, 2);
        return $this;
    }

    public function getVatPct(): float
    {
        return $this->vatPct;
    }

    public function setVatPct(float $vatPct): self
    {
        if ($vatPct < 0 || $vatPct > 100) {
            throw new \Exception("Het btw-percentage moet tussen 0 en 100 liggen.");
        }
        $this->vatPct = $vatPct;
        return $this;
    }

    /** Berekend uit excl. + btw, zodat het nooit kan afwijken */
    public function getAmountIncl(): float
    {
        return round($this->amountExcl * (1 + $this->vatPct / 100), 2);
    }

    public function isPaid(): bool
    {
        return $this->paid;
    }

    /** Gesimuleerde betaling: betaald, met het tijdstip van nu */
    public function markPaid(): self
    {
        $this->paid = true;
        $this->paidDate = date("Y-m-d H:i:s");
        return $this;
    }

    public function payForCustomer(int $customerId): void
    {
        if ($customerId <= 0 || $this->id === null || $this->customerId !== $customerId) {
            throw new \Exception("Deze factuur bestaat niet of is niet van jou.");
        }
        if ($this->paid) {
            throw new \Exception("Deze factuur is al betaald.");
        }
        if (!in_array($this->type, self::TYPES, true)) {
            throw new \Exception("Onbekend factuurtype.");
        }
        $subscriptionId = 0;
        if ($this->type === "lidmaatschap") {
            if ($this->subscriptionId === null) {
                throw new \Exception("Deze lidmaatschapsfactuur heeft geen aanvraag.");
            }
            $subscriptionId = $this->subscriptionId;
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            if ($this->type === "lidmaatschap") {
                Subscription::activateRequestedForCustomer($subscriptionId, $customerId);
            }
            $this->markPaid()->save();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    public static function countUnpaidForCustomer(int $customerId): int
    {
        if ($customerId <= 0) {
            throw new \Exception("Ongeldige klant.");
        }

        $stmt = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM invoices WHERE customer_id = :customer_id AND paid = :paid"
        );
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public static function hasUnpaidMembershipForVehicle(int $customerId, int $vehicleId): bool
    {
        if ($customerId <= 0 || $vehicleId <= 0) {
            throw new \Exception("Ongeldige klant of voertuig.");
        }

        $stmt = Db::getConnection()->prepare(
            "SELECT COUNT(*)
             FROM invoices i
             JOIN subscriptions s ON s.id = i.subscription_id
             JOIN vehicles v ON v.id = s.vehicle_id
             WHERE i.customer_id = :invoice_customer_id
               AND v.customer_id = :vehicle_customer_id
               AND v.id = :vehicle_id
               AND i.type = :type
               AND i.paid = :paid"
        );
        $stmt->bindValue(":invoice_customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":vehicle_customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
        $stmt->bindValue(":type", "lidmaatschap");
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Is de supplementfactuur van deze oproep (extra oproep) al betaald? */
    public static function hasPaidSupplementForCall(int $callId): bool
    {
        $stmt = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM invoices WHERE call_id = :call_id AND type = :type AND paid = :paid"
        );
        $stmt->bindValue(":call_id", $callId, \PDO::PARAM_INT);
        $stmt->bindValue(":type", "supplement");
        $stmt->bindValue(":paid", 1, \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Verwijdert de onbetaalde supplementfactuur van deze oproep (bij annuleren).
     * Een betaalde factuur blijft altijd staan: daarvoor zorgt "paid = 0" in de WHERE.
     */
    public static function deleteUnpaidSupplementForCall(int $callId): void
    {
        $stmt = Db::getConnection()->prepare(
            "DELETE FROM invoices WHERE call_id = :call_id AND type = :type AND paid = :paid"
        );
        $stmt->bindValue(":call_id", $callId, \PDO::PARAM_INT);
        $stmt->bindValue(":type", "supplement");
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
    }

    /** @return Invoice[] de openstaande facturen van één klant */
    public static function allUnpaidForCustomer(int $customerId): array
    {
        if ($customerId <= 0) {
            throw new \Exception("Ongeldige klant.");
        }

        $stmt = Db::getConnection()->prepare(
            "SELECT i.*,
                    CONCAT(v.license_plate, ' · ', v.brand, ' ', v.model) AS vehicle_description
             FROM invoices i
             LEFT JOIN subscriptions membership_subscription ON membership_subscription.id = i.subscription_id
             LEFT JOIN calls c ON c.id = i.call_id
             LEFT JOIN subscriptions call_subscription ON call_subscription.id = c.subscription_id
             LEFT JOIN vehicles v ON v.id = COALESCE(membership_subscription.vehicle_id, call_subscription.vehicle_id)
             WHERE i.customer_id = :customer_id AND i.paid = :paid
             ORDER BY i.invoice_date DESC, i.id DESC"
        );
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":paid", 0, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    public static function findForCustomer(int $id, int $customerId): ?Invoice
    {
        if ($id <= 0 || $customerId <= 0) {
            throw new \Exception("Ongeldige factuur of klant.");
        }

        $stmt = Db::getConnection()->prepare(
            "SELECT * FROM invoices WHERE id = :id AND customer_id = :customer_id"
        );
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function countAllUnpaid(): int
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM invoices WHERE paid = 0");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public static function getUnpaidTotal(): float
    {
        $stmt = Db::getConnection()->prepare("SELECT COALESCE(SUM(amount_incl), 0) FROM invoices WHERE paid = 0");
        $stmt->execute();
        return (float)$stmt->fetchColumn();
    }

    /**
     * @return array{openstaand: array{total: float, count: int}, betaald: array{total: float, count: int}}
     */
    public static function getTotals(): array
    {
        $stmt = Db::getConnection()->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN paid = 0 THEN amount_incl ELSE 0 END), 0) AS openstaand_total,
                COUNT(CASE WHEN paid = 0 THEN 1 END) AS openstaand_count,
                COALESCE(SUM(CASE WHEN paid = 1 THEN amount_incl ELSE 0 END), 0) AS betaald_total,
                COUNT(CASE WHEN paid = 1 THEN 1 END) AS betaald_count
             FROM invoices"
        );
        $stmt->execute();
        $totals = $stmt->fetch();

        return [
            "openstaand" => [
                "total" => (float)$totals["openstaand_total"],
                "count" => (int)$totals["openstaand_count"],
            ],
            "betaald" => [
                "total" => (float)$totals["betaald_total"],
                "count" => (int)$totals["betaald_count"],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> Facturen inclusief klantnaam */
    public static function allByStatus(?string $status = null): array
    {
        if ($status !== null && !in_array($status, ["openstaand", "betaald"], true)) {
            throw new \Exception("Onbekende factuurstatus.");
        }

        $sql = "SELECT i.*, CONCAT(c.firstname, ' ', c.lastname) AS customer_name
                FROM invoices i
                JOIN customers c ON c.id = i.customer_id";
        if ($status !== null) {
            $sql .= " WHERE i.paid = :paid";
        }
        $sql .= " ORDER BY i.invoice_date DESC, i.id DESC";

        $stmt = Db::getConnection()->prepare($sql);
        if ($status !== null) {
            $stmt->bindValue(":paid", $status === "betaald" ? 1 : 0, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function markAsPaidById(int $id): bool
    {
        if ($id <= 0) {
            throw new \Exception("Ongeldige factuur.");
        }

        $stmt = Db::getConnection()->prepare(
            "UPDATE invoices
             SET paid = :paid, paid_date = :paid_date
             WHERE id = :id AND paid = :unpaid"
        );
        $stmt->bindValue(":paid", 1, \PDO::PARAM_INT);
        $stmt->bindValue(":paid_date", date("Y-m-d H:i:s"));
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":unpaid", 0, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() === 1;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        if ($this->id === null) {
            $this->invoiceDate = $this->invoiceDate ?: date("Y-m-d");
            $stmt = $conn->prepare("INSERT INTO invoices (customer_id, subscription_id, call_id, type, amount_excl, vat_pct,
                                                          amount_incl, invoice_date, paid, paid_date)
                                    VALUES (:customer_id, :subscription_id, :call_id, :type, :amount_excl, :vat_pct,
                                            :amount_incl, :invoice_date, :paid, :paid_date)");
            $stmt->bindValue(":customer_id", $this->customerId, \PDO::PARAM_INT);
            // subscription_id en call_id mogen leeg zijn (NULL): dan binden we ze als PARAM_NULL
            $stmt->bindValue(":subscription_id", $this->subscriptionId,
                             $this->subscriptionId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
            $stmt->bindValue(":call_id", $this->callId, $this->callId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
            $stmt->bindValue(":type", $this->type);
            $stmt->bindValue(":amount_excl", $this->amountExcl);
            $stmt->bindValue(":vat_pct", $this->vatPct);
            $stmt->bindValue(":amount_incl", $this->getAmountIncl());
            $stmt->bindValue(":invoice_date", $this->invoiceDate);
            $stmt->bindValue(":paid", (int)$this->paid, \PDO::PARAM_INT);
            $stmt->bindValue(":paid_date", $this->paidDate, $this->paidDate === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
            $stmt->execute();
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE invoices SET paid = :paid, paid_date = :paid_date WHERE id = :id");
            $stmt->bindValue(":paid", (int)$this->paid, \PDO::PARAM_INT);
            $stmt->bindValue(":paid_date", $this->paidDate, $this->paidDate === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    protected static function fromRow(array $row): Invoice
    {
        $invoice = new Invoice();
        $invoice->id = (int)$row["id"];
        $invoice->customerId = (int)$row["customer_id"];
        $invoice->subscriptionId = $row["subscription_id"] !== null ? (int)$row["subscription_id"] : null;
        $invoice->callId = $row["call_id"] !== null ? (int)$row["call_id"] : null;
        $invoice->type = $row["type"];
        $invoice->amountExcl = (float)$row["amount_excl"];
        $invoice->vatPct = (float)$row["vat_pct"];
        $invoice->invoiceDate = $row["invoice_date"];
        $invoice->paid = (bool)$row["paid"];
        $invoice->paidDate = $row["paid_date"];
        $invoice->vehicleDescription = $row["vehicle_description"] ?? null;
        return $invoice;
    }
}
