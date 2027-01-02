<?php

namespace PechPal;

use PechPal\Interfaces\iPerson;
use PechPal\Interfaces\iSaveable;
use PechPal\Traits\HasName;

/** Mechanic: een pechverhelper (tabel mechanics) */
class Mechanic implements iPerson, iSaveable
{
    use HasName;

    const STATUSES = ["beschikbaar", "bezig", "offline"];

    // Wat de gebruiker ziet bij elke status (de sleutel = de waarde in de database), zoals Call::STATUS_LABELS
    const STATUS_LABELS = [
        "beschikbaar" => "Beschikbaar",
        "bezig" => "Bezig",
        "offline" => "Offline",
    ];

    protected ?int $id = null;
    protected int $accountId = 0;
    protected string $status = "offline";
    protected bool $active = true;
    protected ?string $email = null;
    protected ?string $picture = null;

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

    public function getStatusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPicture(): ?string
    {
        return $this->picture;
    }

    public function isActive(): bool
    {
        return $this->active;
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

    /** Nieuwe pechverhelper: account en profiel samen opslaan (alles of niets) */
    public static function register(Account $account, Mechanic $mechanic): void
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $account->setRole("pechverhelper");
            $account->save();
            $mechanic->setAccountId($account->getId());
            $mechanic->save();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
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

    /** Het aantal oproepen dat deze pechverhelper heeft afgesloten */
    public function countCompletedCalls(): int
    {
        if ($this->id === null) {
            throw new \DomainException("Deze pechverhelper is niet opgeslagen.");
        }

        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM calls
                                              WHERE mechanic_id = :mechanic_id AND status = 'afgesloten'");
        $stmt->bindValue(":mechanic_id", $this->id, \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /** De pechverhelper bij het ingelogde account (null als dat account geen pechverhelper is) */
    public static function findByAccountId(int $accountId): ?Mechanic
    {
        $stmt = Db::getConnection()->prepare("SELECT mechanics.id, mechanics.account_id, mechanics.firstname,
                                                     mechanics.lastname, mechanics.status, mechanics.active, mechanics.picture,
                                                     accounts.email
                                              FROM mechanics
                                              INNER JOIN accounts
                                                  ON accounts.id = mechanics.account_id
                                                 AND accounts.role = 'pechverhelper'
                                              WHERE mechanics.account_id = :account_id");
        $stmt->bindValue(":account_id", $accountId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Eén pechverhelper zoeken (null als die niet bestaat) */
    public static function findById(int $id): ?Mechanic
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM mechanics WHERE id = :id");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Deactiveert deze pechverhelper als er geen lopende oproep is. */
    public function deactivate(): void
    {
        if ($this->id === null) {
            throw new \DomainException("Deze pechverhelper kan niet gedeactiveerd worden.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $mechanic = self::findByIdForUpdate($this->id);
            if ($mechanic === null) {
                throw new \DomainException("Deze pechverhelper bestaat niet meer.");
            }

            if ($mechanic->hasActiveCall()) {
                throw new \DomainException("Deze pechverhelper heeft nog een lopende oproep en kan niet gedeactiveerd worden.");
            }

            $stmt = $conn->prepare("UPDATE mechanics SET active = 0, status = 'offline' WHERE id = :id");
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();

            $conn->commit();
            $this->active = false;
            $this->status = "offline";
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    /** Activeert deze pechverhelper opnieuw. */
    public function activate(): void
    {
        if ($this->id === null) {
            throw new \DomainException("Deze pechverhelper kan niet geactiveerd worden.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $mechanic = self::findByIdForUpdate($this->id);
            if ($mechanic === null) {
                throw new \DomainException("Deze pechverhelper bestaat niet meer.");
            }

            $stmt = $conn->prepare("UPDATE mechanics SET active = 1 WHERE id = :id");
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();

            $conn->commit();
            $this->active = true;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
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
                    mechanics.active,
                    COUNT(calls.id) AS completed_call_count
             FROM mechanics
             INNER JOIN accounts ON accounts.id = mechanics.account_id AND accounts.role = 'pechverhelper'
             LEFT JOIN calls ON calls.mechanic_id = mechanics.id AND calls.status = 'afgesloten'
             WHERE CONCAT(mechanics.firstname, ' ', mechanics.lastname) LIKE :name
                OR accounts.email LIKE :email
             GROUP BY mechanics.id, mechanics.firstname, mechanics.lastname, accounts.email, mechanics.status,
                      mechanics.active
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
    public static function findByIdForUpdate(int $id): ?Mechanic
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM mechanics WHERE id = :id FOR UPDATE");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Maakt een object van een rij uit de database (zonder de controles van de setters) */
    protected static function fromRow(array $row): Mechanic
    {
        $mechanic = new Mechanic();
        $mechanic->id = (int)$row["id"];
        $mechanic->accountId = (int)$row["account_id"];
        $mechanic->firstname = $row["firstname"];
        $mechanic->lastname = $row["lastname"];
        $mechanic->status = $row["status"];
        $mechanic->active = (bool)$row["active"];
        $mechanic->email = $row["email"] ?? null;
        $mechanic->picture = $row["picture"] ?? null;
        return $mechanic;
    }
}
