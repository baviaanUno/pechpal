<?php

namespace PechPal;

use PechPal\Interfaces\iPerson;
use PechPal\Interfaces\iSaveable;
use PechPal\Traits\HasName;

/** Pechverhelper (tabel mechanics) */
class Pechverhelper implements iPerson, iSaveable
{
    use HasName;

    const STATUSES = ["beschikbaar", "bezig", "offline"];

    protected ?int $id = null;
    protected int $accountId = 0;
    protected string $status = "offline";

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccountId(): int
    {
        return $this->accountId;
    }

    public function setAccountId(int $accountId): self
    {
        if ($accountId <= 0) {
            throw new \Exception("Ongeldig account.");
        }
        $this->accountId = $accountId;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \Exception("Kies beschikbaar, bezig of offline.");
        }
        $this->status = $status;
        return $this;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        if ($this->id === null) {
            $stmt = $conn->prepare("INSERT INTO mechanics (account_id, firstname, lastname, status)
                                    VALUES (:account_id, :firstname, :lastname, :status)");
            $stmt->bindValue(":account_id", $this->accountId, \PDO::PARAM_INT);
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->bindValue(":status", $this->status);
            $stmt->execute();
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE mechanics SET firstname = :firstname, lastname = :lastname, status = :status
                                    WHERE id = :id");
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->bindValue(":status", $this->status);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    /** Heeft deze pechverhelper een oproep die nog loopt (aangenomen of onderweg)? */
    public function hasActiveCall(): bool
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM calls
                                              WHERE mechanic_id = :id AND status IN ('aangenomen', 'onderweg')");
        $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /** De pechverhelper bij het ingelogde account (null als dat account geen pechverhelper is) */
    public static function findByAccountId(int $accountId): ?Pechverhelper
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM mechanics WHERE account_id = :account_id");
        $stmt->bindValue(":account_id", $accountId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Overzicht voor de admin: elke pechverhelper met e-mailadres, status en aantal afgehandelde oproepen.
     * Met $search filter je op naam of e-mailadres. Leeg = alle pechverhelpers.
     *
     * @return array[] rijen met id, firstname, lastname, email, status en completed_call_count
     */
    public static function getOverview(string $search = ""): array
    {
        $like = "%" . addcslashes(trim($search), "%_\\") . "%";

        $stmt = Db::getConnection()->prepare(
            "SELECT mechanics.id, mechanics.firstname, mechanics.lastname, accounts.email, mechanics.status,
                    COUNT(calls.id) AS completed_call_count
             FROM mechanics
             INNER JOIN accounts ON accounts.id = mechanics.account_id AND accounts.role = 'pechverhelper'
             LEFT JOIN calls ON calls.mechanic_id = mechanics.id AND calls.status = 'afgesloten'
             WHERE CONCAT(mechanics.firstname, ' ', mechanics.lastname) LIKE :name
                OR accounts.email LIKE :email
             GROUP BY mechanics.id, mechanics.firstname, mechanics.lastname, accounts.email, mechanics.status
             ORDER BY mechanics.lastname, mechanics.firstname"
        );
        $stmt->bindValue(":name", $like);
        $stmt->bindValue(":email", $like);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Zoekt de pechverhelper en vergrendelt zijn rij tot het einde van de transactie (FOR UPDATE).
     * Zo kan dezelfde pechverhelper niet in twee tabbladen tegelijk twee oproepen aannemen.
     * Enkel gebruiken binnen een transactie (zie Call::accept()).
     */
    public static function findByIdForUpdate(int $id): ?Pechverhelper
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM mechanics WHERE id = :id FOR UPDATE");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Maakt een object van een rij uit de database (zonder de controles van de setters) */
    protected static function fromRow(array $row): Pechverhelper
    {
        $pechverhelper = new Pechverhelper();
        $pechverhelper->id = (int)$row["id"];
        $pechverhelper->accountId = (int)$row["account_id"];
        $pechverhelper->firstname = $row["firstname"];
        $pechverhelper->lastname = $row["lastname"];
        $pechverhelper->status = $row["status"];
        return $pechverhelper;
    }
}
