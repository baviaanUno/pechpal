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
            $stmt = $conn->prepare("INSERT INTO customers (account_id, firstname, lastname)
                                    VALUES (:account_id, :firstname, :lastname)");
            $stmt->bindValue(":account_id", $this->accountId, \PDO::PARAM_INT);
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->execute();
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE customers SET firstname = :firstname, lastname = :lastname WHERE id = :id");
            $stmt->bindValue(":firstname", $this->firstname);
            $stmt->bindValue(":lastname", $this->lastname);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();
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

    /** @return Vehicle[] de voertuigen van deze klant */
    public function getVehicles(): array
    {
        return Vehicle::allForCustomer($this->id);
    }

    public static function findByAccountId(int $accountId): ?Customer
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM customers WHERE account_id = :account_id");
        $stmt->bindValue(":account_id", $accountId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** @return Customer[] alle geregistreerde klanten */
    public static function getAll(): array
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM customers");
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    protected static function fromRow(array $row): Customer
    {
        $customer = new Customer();
        $customer->id = (int)$row["id"];
        $customer->accountId = (int)$row["account_id"];
        $customer->firstname = $row["firstname"];
        $customer->lastname = $row["lastname"];
        return $customer;
    }
}
