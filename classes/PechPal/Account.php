<?php

namespace PechPal;

use PechPal\Interfaces\iSaveable;

/** Inloggegevens + rol. Elke klant, pechverhelper en admin heeft één account. */
class Account implements iSaveable
{
    const ROLES = ["klant", "pechverhelper", "medewerker", "admin"];
    const MAX_EMAIL_LENGTH = 255;   // zoals VARCHAR(255) in de tabel accounts
    const MIN_PASSWORD_LENGTH = 8;
    const MAX_PASSWORD_LENGTH = 72; // password_hash() gebruikt enkel de eerste 72 bytes

    protected ?int $id = null;
    protected string $email = "";
    protected string $passwordHash = "";
    protected string $role = "klant";
    protected string $createdAt = "";

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function setEmail(string $email): self
    {
        $email = trim($email);
        if (strlen($email) > self::MAX_EMAIL_LENGTH) {
            throw new \Exception("Je e-mailadres mag maximaal " . self::MAX_EMAIL_LENGTH . " tekens hebben.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception("Geef een geldig e-mailadres in.");
        }
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM accounts WHERE email = :email AND id <> :id");
        $stmt->bindValue(":email", $email);
        $stmt->bindValue(":id", $this->id ?? 0, \PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            throw new \Exception("Er bestaat al een account met dit e-mailadres.");
        }
        $this->email = $email;
        return $this;
    }

    /** Bewaart nooit het wachtwoord zelf, enkel de hash */
    public function setPassword(string $password): self
    {
        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new \Exception("Je wachtwoord moet minstens " . self::MIN_PASSWORD_LENGTH . " tekens hebben.");
        }
        if (strlen($password) > self::MAX_PASSWORD_LENGTH) {
            throw new \Exception("Je wachtwoord mag maximaal " . self::MAX_PASSWORD_LENGTH . " tekens hebben.");
        }
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT);
        return $this;
    }

    public function checkPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new \Exception("Onbekende rol.");
        }
        $this->role = $role;
        return $this;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        if ($this->id === null) {
            $stmt = $conn->prepare("INSERT INTO accounts (email, password, role) VALUES (:email, :password, :role)");
            $stmt->bindValue(":email", $this->email);
            $stmt->bindValue(":password", $this->passwordHash);
            $stmt->bindValue(":role", $this->role);
            $stmt->execute();
            $this->id = (int)$conn->lastInsertId();
        } else {
            $stmt = $conn->prepare("UPDATE accounts SET email = :email, password = :password, role = :role WHERE id = :id");
            $stmt->bindValue(":email", $this->email);
            $stmt->bindValue(":password", $this->passwordHash);
            $stmt->bindValue(":role", $this->role);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    public static function findByEmail(string $email): ?Account
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM accounts WHERE email = :email");
        $stmt->bindValue(":email", trim($email));
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findById(int $id): ?Account
    {
        $stmt = Db::getConnection()->prepare("SELECT * FROM accounts WHERE id = :id");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Maakt een object van een rij uit de database (zonder de controles van de setters) */
    protected static function fromRow(array $row): Account
    {
        $account = new Account();
        $account->id = (int)$row["id"];
        $account->email = $row["email"];
        $account->passwordHash = $row["password"];
        $account->role = $row["role"];
        $account->createdAt = $row["created_at"];
        return $account;
    }
}
