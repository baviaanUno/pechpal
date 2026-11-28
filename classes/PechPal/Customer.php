<?php

namespace PechPal;

use PechPal\Interfaces\iPerson;
use PechPal\Interfaces\iSaveable;
use PechPal\Traits\HasName;

class Customer implements iPerson, iSaveable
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
        $this->accountId = $accountId;
        return $this;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        if ($this->id === null) {
            $stmt = $conn->prepare("INSERT INTO customers (account_id, firstname, lastname) VALUES (?, ?, ?)");
            $stmt->execute([$this->accountId, $this->firstname, $this->lastname]);
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE customers SET firstname = ?, lastname = ? WHERE id = ?");
            $stmt->execute([$this->firstname, $this->lastname, $this->id]);
        }
    }

    /** Nieuwe klant: account + klant samen opslaan (alles of niets) */
    public static function register(Account $account, Customer $customer): void
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $account->setRole("klant");
            $account->save();
            $customer->setAccountId($account->getId());
            $customer->save();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}
