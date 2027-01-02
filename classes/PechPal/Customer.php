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

    /**
     * Bewaart de gewijzigde naam (Customer) en het gewijzigde e-mailadres (Account) samen: alles of niets.
     * De setters zijn al uitgevoerd en gecontroleerd; dit bewaart enkel.
     */
    public function updateProfile(Account $account): void
    {
        if ($this->id === null || $account->getId() !== $this->accountId) {
            throw new \Exception("Dit account hoort niet bij deze klant.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $this->save();
            $account->save();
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

    /** @return Vehicle[] enkel de voertuigen met een actief lidmaatschap (die kunnen pechhulp krijgen) */
    public function getVehiclesWithActiveSubscription(): array
    {
        return array_values(array_filter(
            $this->getVehicles(),
            fn(Vehicle $vehicle) => $vehicle->hasActiveSubscription()
        ));
    }

    /** Aantal voertuigen met een actief lidmaatschap */
    public function countActiveMemberships(): int
    {
        return count($this->getVehiclesWithActiveSubscription());
    }

    public static function findByAccountId(int $accountId): ?Customer
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM customers WHERE account_id = :account_id");
        $stmt->bindValue(":account_id", $accountId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Het aantal geregistreerde klanten (de database telt, zonder alle klanten in te laden) */
    public static function countAll(): int
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM customers");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /** Gemiddeld aantal niet-geannuleerde oproepen per geregistreerde klant */
    public static function getAverageCallsPerCustomer(): float
    {
        $stmt = Db::getConnection()->prepare(
            "SELECT COALESCE(COUNT(calls.id) / NULLIF(COUNT(DISTINCT customers.id), 0), 0)
             FROM customers
             LEFT JOIN vehicles ON vehicles.customer_id = customers.id
             LEFT JOIN subscriptions ON subscriptions.vehicle_id = vehicles.id
             LEFT JOIN calls ON calls.subscription_id = subscriptions.id AND calls.status <> 'geannuleerd'"
        );
        $stmt->execute();
        return (float)$stmt->fetchColumn();
    }

    /**
     * Overzicht voor de admin: elke klant met e-mailadres en aantal oproepen.
     * Met $search filter je op naam of e-mailadres. Leeg = alle klanten.
     *
     * @return array[] rijen met id, firstname, lastname, email en call_count
     */
    public static function getOverview(string $search = ""): array
    {
        // % betekent "eender welke tekst". addcslashes() zorgt dat een % of _ die de admin typt gewone tekst blijft.
        $like = "%" . addcslashes(trim($search), "%_\\") . "%";

        // LEFT JOIN: ook klanten zonder voertuig of oproep blijven in de lijst (met 0 oproepen)
        $stmt = Db::getConnection()->prepare(
            "SELECT customers.id, customers.firstname, customers.lastname, accounts.email,
                    COUNT(calls.id) AS call_count
             FROM customers
             INNER JOIN accounts ON accounts.id = customers.account_id
             LEFT JOIN vehicles ON vehicles.customer_id = customers.id
             LEFT JOIN subscriptions ON subscriptions.vehicle_id = vehicles.id
             LEFT JOIN calls ON calls.subscription_id = subscriptions.id AND calls.status <> 'geannuleerd'
             WHERE CONCAT(customers.firstname, ' ', customers.lastname) LIKE :name
                OR accounts.email LIKE :email
             GROUP BY customers.id, customers.firstname, customers.lastname, accounts.email
             ORDER BY customers.lastname, customers.firstname"
        );
        $stmt->bindValue(":name", $like);
        $stmt->bindValue(":email", $like);
        $stmt->execute();
        return $stmt->fetchAll();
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
