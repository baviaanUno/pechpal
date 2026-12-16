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

    public function getId(): ?int
    {
        return $this->id;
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

    public static function countUnpaid(): int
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
    public static function getByStatus(?string $status = null): array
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

    public static function markAsPaid(int $id): bool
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
}
