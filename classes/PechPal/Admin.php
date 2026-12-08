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
}
