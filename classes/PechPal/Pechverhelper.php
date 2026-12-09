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
}
