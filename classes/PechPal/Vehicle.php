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

    // Info over het lidmaatschap: enkel gevuld als het voertuig uit de database komt (allForCustomer)
    protected ?int $activeSubscriptionId = null;
    protected ?string $endDate = null;      // einddatum van het actieve lidmaatschap
    protected ?string $lastEndDate = null;  // einddatum van het laatste lidmaatschap ooit
    protected int $callsUsed = 0;           // oproepen binnen het actieve lidmaatschap
    protected int $subscriptionCount = 0;   // hoeveel lidmaatschappen dit voertuig ooit had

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

    /** Controleert de nummerplaat en bewaart ze in één vaste vorm, bv. "1 abc 123" -> "1-ABC-123". */
    public function setLicensePlate(string $plate): self
    {
        $plate = self::normalizePlate($plate);
        if ($plate === null) {
            throw new \Exception("Geef een geldige Belgische nummerplaat in, bv. 1-ABC-123.");
        }
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM vehicles WHERE license_plate = :plate AND id <> :id");
        $stmt->bindValue(":plate", $plate);
        $stmt->bindValue(":id", $this->id ?? 0, \PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            throw new \Exception("Deze nummerplaat is al geregistreerd.");
        }
        $this->licensePlate = $plate;
        return $this;
    }

    /**
     * Kuist een Belgische nummerplaat op, of geeft null als ze ongeldig is.
     *   "1abc123", "1 abc 123", "1.ABC.123"  ->  "1-ABC-123"  (sinds 2010)
     *   "abc 123"                           ->  "ABC-123"    (oudere plaat)
     *   "123abc"                            ->  "123-ABC"    (oudere plaat)
     */
    public static function normalizePlate(string $plate): ?string
    {
        if (strlen($plate) > 20) {
            return null; // langer dan ooit nodig: meteen weigeren
        }
        $plate = strtoupper(preg_replace("/[\s.\-]/", "", $plate));
        if (preg_match("/^([1-9])([A-Z]{3})([0-9]{3})$/", $plate, $m)) {
            return "$m[1]-$m[2]-$m[3]";
        }
        if (preg_match("/^([A-Z]{3})([0-9]{3})$/", $plate, $m)) {
            return "$m[1]-$m[2]";
        }
        if (preg_match("/^([0-9]{3})([A-Z]{3})$/", $plate, $m)) {
            return "$m[1]-$m[2]";
        }
        return null;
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

    // De velden van het voertuigformulier (K04): naam in het formulier => setter die het veld controleert
    const FORM_FIELDS = [
        "license_plate" => "setLicensePlate",
        "type" => "setType",
        "brand" => "setBrand",
        "model" => "setModel",
        "fuel" => "setFuel",
    ];

    /**
     * Vult het voertuig met de waarden uit een formulier (bv. $_POST) via de setters.
     * Elke setter controleert zijn eigen veld. Geeft de fouten per veld terug, bv. ["brand" => "Vul het merk in."].
     * Een lege array = alles in orde.
     */
    public function fillFromForm(array $input): array
    {
        $errors = [];
        foreach (self::FORM_FIELDS as $field => $setter) {
            $value = is_string($input[$field] ?? null) ? $input[$field] : ""; // nooit een array
            try {
                $this->$setter($value);
            } catch (\Exception $e) {
                $errors[$field] = $e->getMessage();
            }
        }
        return $errors;
    }

    /** De huidige waarden in de vorm die het formulier verwacht (om "Voertuig bewerken" in te vullen) */
    public function toFormValues(): array
    {
        return [
            "license_plate" => $this->licensePlate,
            "type" => $this->type,
            "brand" => $this->brand,
            "model" => $this->model,
            "fuel" => $this->fuel,
        ];
    }

    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscriptionId !== null;
    }

    public function getActiveSubscriptionId(): ?int
    {
        return $this->activeSubscriptionId;
    }

    public function getEndDate(): ?string
    {
        return $this->endDate;
    }

    /** Ook als het lidmaatschap al verlopen is (om "Verlopen op ..." te tonen) */
    public function getLastEndDate(): ?string
    {
        return $this->lastEndDate;
    }

    /** Oproepen in het huidige lidmaatschapsjaar (geannuleerde tellen niet mee) */
    public function getCallsUsed(): int
    {
        return $this->callsUsed;
    }

    /** Verwijderen mag enkel als het voertuig nooit een lidmaatschap had (anders verdwijnt de historiek) */
    public function canBeDeleted(): bool
    {
        return $this->subscriptionCount === 0;
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        try {
            if ($this->id === null) {
                $stmt = $conn->prepare("INSERT INTO vehicles (customer_id, license_plate, brand, model, fuel, type)
                                        VALUES (:customer_id, :plate, :brand, :model, :fuel, :type)");
                $stmt->bindValue(":customer_id", $this->customerId, \PDO::PARAM_INT);
                $stmt->bindValue(":plate", $this->licensePlate);
                $stmt->bindValue(":brand", $this->brand);
                $stmt->bindValue(":model", $this->model);
                $stmt->bindValue(":fuel", $this->fuel);
                $stmt->bindValue(":type", $this->type);
                $stmt->execute();
                $this->id = (int)$conn->lastInsertId();
            } else {
                // customer_id in de WHERE: ook hier kan niemand andermans voertuig aanpassen
                $stmt = $conn->prepare("UPDATE vehicles SET license_plate = :plate, brand = :brand, model = :model,
                                               fuel = :fuel, type = :type
                                        WHERE id = :id AND customer_id = :customer_id");
                $stmt->bindValue(":plate", $this->licensePlate);
                $stmt->bindValue(":brand", $this->brand);
                $stmt->bindValue(":model", $this->model);
                $stmt->bindValue(":fuel", $this->fuel);
                $stmt->bindValue(":type", $this->type);
                $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
                $stmt->bindValue(":customer_id", $this->customerId, \PDO::PARAM_INT);
                $stmt->execute();
            }
        } catch (\PDOException $e) {
            // 23000 = dubbele waarde: twee mensen slaan op hetzelfde moment dezelfde plaat op
            if ($e->getCode() === "23000") {
                throw new \Exception("Deze nummerplaat is al geregistreerd.");
            }
            throw $e;
        }
    }

    /**
     * Verwijdert het voertuig. Gooit een Exception met de reden als het niet mag (lidmaatschapshistoriek).
     * De controle zit IN de query: ook als een pagina canBeDeleted() vergeet, verdwijnt er niets.
     */
    public function delete(): void
    {
        // :id en :vehicle_id zijn dezelfde waarde, maar elke naam mag maar één keer voorkomen in een query
        $stmt = Db::getConnection()->prepare("DELETE FROM vehicles
                                              WHERE id = :id AND customer_id = :customer_id
                                                AND NOT EXISTS (SELECT 1 FROM subscriptions WHERE vehicle_id = :vehicle_id)");
        $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
        $stmt->bindValue(":customer_id", $this->customerId, \PDO::PARAM_INT);
        $stmt->bindValue(":vehicle_id", $this->id, \PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() !== 1) {
            throw new \Exception("Dit voertuig heeft een lidmaatschapshistoriek en kan niet verwijderd worden.");
        }
    }

    /** @return Vehicle[] alle voertuigen van één klant, met de info over hun lidmaatschap */
    public static function allForCustomer(int $customerId): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . " WHERE v.customer_id = :customer_id ORDER BY v.id");
        $stmt->bindValue(":today", date("Y-m-d"));
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /**
     * Eén voertuig, ENKEL als het van deze klant is. Anders null (ook als het id niet bestaat).
     * Zo kan niemand andermans voertuig openen door het id in de URL te veranderen.
     */
    public static function findForCustomer(int $id, int $customerId): ?Vehicle
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . " WHERE v.id = :id AND v.customer_id = :customer_id");
        $stmt->bindValue(":today", date("Y-m-d"));
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Voertuig + zijn actieve lidmaatschap (als dat er is) + extra info.
     * :today is de datum van vandaag: "actief" = vandaag ligt tussen start_date en end_date.
     */
    protected static function selectSql(): string
    {
        return "SELECT v.*,
                       s.id AS subscription_id,
                       s.end_date,
                       (SELECT COUNT(*) FROM calls c
                         WHERE c.subscription_id = s.id AND c.status <> 'geannuleerd') AS calls_used,
                       (SELECT MAX(s2.end_date) FROM subscriptions s2
                         WHERE s2.vehicle_id = v.id
                           AND NOT EXISTS (SELECT 1 FROM invoices i
                                           WHERE i.subscription_id = s2.id
                                             AND i.type = 'lidmaatschap' AND i.paid = 0)) AS last_end_date,
                       (SELECT COUNT(*) FROM subscriptions s4 WHERE s4.vehicle_id = v.id) AS subscription_count
                FROM vehicles v
                LEFT JOIN subscriptions s ON s.id = (
                    SELECT s3.id FROM subscriptions s3
                    WHERE s3.vehicle_id = v.id AND :today BETWEEN s3.start_date AND s3.end_date
                      AND NOT EXISTS (SELECT 1 FROM invoices i
                                      WHERE i.subscription_id = s3.id
                                        AND i.type = 'lidmaatschap' AND i.paid = 0)
                    ORDER BY s3.end_date DESC LIMIT 1
                )";
    }

    /** Maakt een Vehicle-object van een rij uit selectSql() (zonder de controles van de setters) */
    protected static function fromRow(array $row): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->id = (int)$row["id"];
        $vehicle->customerId = (int)$row["customer_id"];
        $vehicle->licensePlate = $row["license_plate"];
        $vehicle->brand = $row["brand"];
        $vehicle->model = $row["model"];
        $vehicle->fuel = $row["fuel"];
        $vehicle->type = $row["type"];
        $vehicle->activeSubscriptionId = $row["subscription_id"] !== null ? (int)$row["subscription_id"] : null;
        $vehicle->endDate = $row["end_date"];
        $vehicle->lastEndDate = $row["last_end_date"];
        $vehicle->callsUsed = (int)$row["calls_used"];
        $vehicle->subscriptionCount = (int)$row["subscription_count"];
        return $vehicle;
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
