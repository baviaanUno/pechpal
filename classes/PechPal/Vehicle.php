<?php

namespace PechPal;

use PechPal\Interfaces\iSaveable;

/** Voertuig van een klant (schermen K03, K04, K10) */
class Vehicle implements iSaveable
{
    // Enkel deze types zijn toegelaten (geen brommers, camions of bussen). Sleutel = waarde in de database.
    const TYPES = [
        "personenwagen" => "Personenwagen",
        "camper" => "Camper / mobilhome",
        "motor" => "Motor",
    ];

    const FUELS = [
        "benzine" => "Benzine",
        "diesel" => "Diesel",
        "elektrisch" => "Elektrisch",
        "hybride" => "Hybride",
        "lpg" => "LPG",
        "cng" => "CNG",
    ];

    const MAX_TEXT_LENGTH = 100; // merk en model: VARCHAR(100)

    protected ?int $id = null;
    protected int $customerId = 0;
    protected string $licensePlate = "";
    protected string $brand = "";
    protected string $model = "";
    protected string $fuel = "";
    protected string $type = "";

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function setCustomerId(int $customerId): self
    {
        if ($customerId <= 0) {
            throw new \Exception("Ongeldige klant.");
        }
        $this->customerId = $customerId;
        return $this;
    }

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    public function getBrand(): string
    {
        return $this->brand;
    }

    public function setBrand(string $brand): self
    {
        $this->brand = self::checkText($brand, "het merk");
        return $this;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function setModel(string $model): self
    {
        $this->model = self::checkText($model, "het model");
        return $this;
    }

    public function getFuel(): string
    {
        return $this->fuel;
    }

    /** "elektrisch" -> "Elektrisch" (om te tonen) */
    public function getFuelLabel(): string
    {
        return self::FUELS[$this->fuel] ?? $this->fuel;
    }

    public function setFuel(string $fuel): self
    {
        if (!array_key_exists($fuel, self::FUELS)) {
            throw new \Exception("Kies een brandstof uit de lijst.");
        }
        $this->fuel = $fuel;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /** "camper" -> "Camper / mobilhome" (om te tonen) */
    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function setType(string $type): self
    {
        if (!array_key_exists($type, self::TYPES)) {
            throw new \Exception("Kies een personenwagen, camper/mobilhome of motor.");
        }
        $this->type = $type;
        return $this;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        $stmt = $conn->prepare("INSERT INTO vehicles (customer_id, license_plate, brand, model, fuel, type)
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$this->customerId, $this->licensePlate, $this->brand, $this->model, $this->fuel, $this->type]);
        $this->id = (int)$conn->lastInsertId();
        // bewerken (UPDATE) komt in issue #10
    }

    /**
     * Merk of model: niet leeg, max. 100 tekens, enkel letters, cijfers, spaties en . - / ' +
     * Voorbeelden die mogen: "Mercedes-Benz", "ID.3", "C 220d", "3008"
     */
    private static function checkText(string $value, string $field): string
    {
        $value = trim($value);
        if ($value === "") {
            throw new \Exception("Vul $field in.");
        }
        if (mb_strlen($value) > self::MAX_TEXT_LENGTH) {
            throw new \Exception("Je mag maximaal " . self::MAX_TEXT_LENGTH . " tekens gebruiken voor $field.");
        }
        if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} .\-\/'+]*$/u", $value)) {
            throw new \Exception("Gebruik voor $field enkel letters, cijfers, spaties en . - / ' +");
        }
        return $value;
    }
}
