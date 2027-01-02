<?php

namespace PechPal;

use PechPal\Interfaces\iPerson;
use PechPal\Interfaces\iSaveable;
use PechPal\Traits\HasName;

/** Werknemer van de firma, rol medewerker of admin (tabel employees) */
class Admin implements iPerson, iSaveable
{
    use HasName;

    protected ?int $id = null;
    protected int $accountId = 0;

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

    public function save(): void
    {
        $conn = Db::getConnection();
        if ($this->id === null) {
            $stmt = $conn->prepare("INSERT INTO employees (account_id, firstname, lastname)
                                    VALUES (:account_id, :firstname, :lastname)");
            $stmt->bindValue(":account_id", $this->accountId, \PDO::PARAM_INT);
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->execute();
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE employees SET firstname = :firstname, lastname = :lastname WHERE id = :id");
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    /** De admin of medewerker bij het ingelogde account (null als dat account geen werknemer is) */
    public static function findByAccountId(int $accountId): ?Admin
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM employees WHERE account_id = :account_id");
        $stmt->bindValue(":account_id", $accountId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Maakt een Admin-object van een rij uit de database (zonder de controles van de setters) */
    protected static function fromRow(array $row): Admin
    {
        $admin = new Admin();
        $admin->id = (int)$row["id"];
        $admin->accountId = (int)$row["account_id"];
        $admin->firstname = $row["firstname"];
        $admin->lastname = $row["lastname"];
        return $admin;
    }
}
