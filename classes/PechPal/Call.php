<?php

namespace PechPal;

use PechPal\Interfaces\iSaveable;

/** Pechoproep (dossier): van "open" tot "afgesloten" */
class Call implements iSaveable
{
    const STATUSES = ["open", "aangenomen", "onderweg", "afgesloten", "geannuleerd"];
    const OPEN_STATUSES = ["open", "aangenomen", "onderweg"]; // de oproep loopt nog

    // Wat de klant ziet bij elke status (de sleutel = de waarde in de database)
    const STATUS_LABELS = [
        "open" => "Wachten op een pechverhelper",
        "aangenomen" => "Pechverhelper gevonden",
        "onderweg" => "Pechverhelper is onderweg",
        "afgesloten" => "Afgehandeld",
        "geannuleerd" => "Geannuleerd",
    ];
    const MIN_DESCRIPTION_LENGTH = 10;
    const MAX_DESCRIPTION_LENGTH = 1000;
    const MAX_ADDRESS_LENGTH = 255;

    protected ?int $id = null;
    protected int $subscriptionId = 0;
    protected string $description = "";
    protected ?string $address = null;
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected string $status = "open";
    protected float $costCompany = 0;
    protected bool $isExtra = false;
    protected float $priceCustomer = 0;
    protected string $timeRequest = "";
    protected ?int $mechanicId = null;       // null zolang niemand de oproep aannam
    protected ?string $timeAccepted = null;
    protected ?string $timeClosed = null;

    // Extra info, enkel gevuld als de oproep uit de database komt
    protected string $licensePlate = "";
    protected string $vehicleName = "";       // bv. "Volkswagen Golf"
    protected string $vehicleFuel = "";
    protected string $vehicleType = "";
    protected string $customerName = "";
    protected ?string $mechanicName = null;   // null zolang niemand de oproep aannam

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubscriptionId(): int
    {
        return $this->subscriptionId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /** "open" -> "Wachten op een pechverhelper" */
    public function getStatusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Loopt de oproep nog (open, aangenomen of onderweg)? */
    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isOwnedBy(int $pechverhelperId): bool
    {
        return $this->mechanicId === $pechverhelperId;
    }

    public function isExtra(): bool
    {
        return $this->isExtra;
    }

    /** Wat de klant betaalt voor deze oproep: 0 of 80 € (extra oproep), excl. btw */
    public function getPriceCustomer(): float
    {
        return $this->priceCustomer;
    }

    /** Wanneer de oproep geplaatst werd, bv. "2026-12-06 14:05:00" */
    public function getTimeRequest(): string
    {
        return $this->timeRequest;
    }

    /** Wanneer een pechverhelper de oproep aannam (null zolang ze open is) */
    public function getTimeAccepted(): ?string
    {
        return $this->timeAccepted;
    }

    public function getTimeClosed(): ?string
    {
        return $this->timeClosed;
    }

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    public function getVehicleName(): string
    {
        return $this->vehicleName;
    }

    public function getVehicleFuelLabel(): string
    {
        return Vehicle::FUELS[$this->vehicleFuel] ?? $this->vehicleFuel;
    }

    public function getVehicleTypeLabel(): string
    {
        return Vehicle::TYPES[$this->vehicleType] ?? $this->vehicleType;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getMechanicName(): ?string
    {
        return $this->mechanicName;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /** Wat er mis is, bv. "Auto start niet meer, lampjes branden wel." */
    public function setDescription(string $description): self
    {
        $description = trim($description);
        if (mb_strlen($description) < self::MIN_DESCRIPTION_LENGTH) {
            throw new \Exception("Beschrijf het probleem in minstens " . self::MIN_DESCRIPTION_LENGTH . " tekens.");
        }
        if (mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            throw new \Exception("Je beschrijving mag maximaal " . self::MAX_DESCRIPTION_LENGTH . " tekens hebben.");
        }
        $this->description = $description;
        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    /** Getypt adres, mag leeg zijn als de GPS-coördinaten er zijn */
    public function setAddress(string $address): self
    {
        $address = trim($address);
        if (mb_strlen($address) > self::MAX_ADDRESS_LENGTH) {
            throw new \Exception("Het adres mag maximaal " . self::MAX_ADDRESS_LENGTH . " tekens hebben.");
        }
        $this->address = $address === "" ? null : $address;
        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    /**
     * GPS-coördinaten uit het formulier (tekst). Allebei leeg = geen GPS.
     * Breedtegraad tussen -90 en 90, lengtegraad tussen -180 en 180.
     */
    public function setLocation(string $latitude, string $longitude): self
    {
        if ($latitude === "" && $longitude === "") {
            $this->latitude = null;
            $this->longitude = null;
            return $this;
        }
        $lat = filter_var($latitude, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($longitude, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new \Exception("Je GPS-locatie is ongeldig. Probeer opnieuw of typ een adres.");
        }
        $this->latitude = round($lat, 6);  // DECIMAL(9,6) in de tabel
        $this->longitude = round($lng, 6);
        return $this;
    }

    /**
     * Oproep plaatsen voor dit lidmaatschap. Controleert de regels uit de opdracht:
     * - er moet een locatie zijn (GPS of adres)
     * - per voertuig maar één lopende oproep
     * De kostprijs voor de firma komt uit Tariff en wordt bij de oproep bewaard.
     */
    public function place(Subscription $subscription): void
    {
        if ($this->latitude === null && $this->address === null) {
            throw new \Exception("Gebruik je locatie of typ een adres, zodat de pechverhelper je vindt.");
        }
        if (self::hasOpenCall($subscription->getVehicleId())) {
            throw new \Exception("Er loopt al een oproep voor dit voertuig.");
        }
        $this->subscriptionId = $subscription->getId();
        $this->status = "open";
        $this->costCompany = Tariff::current()->getCallCost();
        $this->save();
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        $stmt = $conn->prepare("INSERT INTO calls (subscription_id, latitude, longitude, address, description,
                                                   status, cost_company, time_request)
                                VALUES (:subscription_id, :latitude, :longitude, :address, :description,
                                        :status, :cost_company, :time_request)");
        $stmt->bindValue(":subscription_id", $this->subscriptionId, \PDO::PARAM_INT);
        // GPS en adres mogen leeg zijn (NULL), maar niet allebei: dat controleert place()
        $stmt->bindValue(":latitude", $this->latitude, $this->latitude === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":longitude", $this->longitude, $this->longitude === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":address", $this->address, $this->address === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":description", $this->description);
        $stmt->bindValue(":status", $this->status);
        $stmt->bindValue(":cost_company", $this->costCompany);
        $stmt->bindValue(":time_request", date("Y-m-d H:i:s"));
        $stmt->execute();
        $this->id = (int)$conn->lastInsertId();
        // Status aanpassen: aannemen staat in accept(), afsluiten in close().
    }

    /**
     * Een pechverhelper neemt deze oproep aan.
     *
     * Geeft true terug als het lukt en false als een collega sneller was.
     * Gooit een CallException als de pechverhelper al een lopende oproep heeft.
     *
     * Alles zit in één transactie: de oproep krijgt de pechverhelper én de pechverhelper wordt 'bezig',
     * of er verandert niets.
     */
    public function accept(int $pechverhelperId): bool
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            // Rij van de pechverhelper vergrendelen en pas daarna controleren
            $pechverhelper = Pechverhelper::findByIdForUpdate($pechverhelperId);
            if ($pechverhelper === null) {
                throw new \Exception("Pechverhelper niet gevonden.");
            }
            if ($pechverhelper->hasActiveCall()) {
                throw CallException::mechanicBusy();
            }

            // De kern tegen de race condition: de controle (status = 'open') en de wijziging
            // zijn ÉÉN query. De database laat maar één aanvraag tegelijk een rij wijzigen.
            $now = date("Y-m-d H:i:s");
            $stmt = $conn->prepare("UPDATE calls
                                    SET mechanic_id = :mechanic_id, status = 'aangenomen', time_accepted = :time_accepted
                                    WHERE id = :id AND status = 'open'");
            $stmt->bindValue(":mechanic_id", $pechverhelperId, \PDO::PARAM_INT);
            $stmt->bindValue(":time_accepted", $now);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $conn->rollBack(); // geen enkele rij gewijzigd: een collega was sneller
                return false;
            }

            $pechverhelper->setStatus("bezig")->save(); // zelfde transactie
            $conn->commit();

            $this->mechanicId = $pechverhelperId;
            $this->status = "aangenomen";
            $this->timeAccepted = $now;
            return true;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    /** Sluit deze oproep af en werk de afsluiting en helperstatus atomair bij */
    public function close(int $pechverhelperId, string $picture, string $signature): void
    {
        if (
            $this->id === null
            || !$this->isOwnedBy($pechverhelperId)
            || !in_array($this->status, ["aangenomen", "onderweg"], true)
            || preg_match("#\Apublic/uploads/[a-f0-9]{32}\.(?:jpg|png|webp)\z#D", $picture) !== 1
            || preg_match("#\Apublic/uploads/[a-f0-9]{32}\.png\z#D", $signature) !== 1
        ) {
            throw new \DomainException("Deze oproep kan niet worden afgesloten.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $pechverhelper = Pechverhelper::findByIdForUpdate($pechverhelperId);
            if ($pechverhelper === null) {
                throw new \DomainException("Deze pechverhelper bestaat niet.");
            }

            $closedAt = date("Y-m-d H:i:s");
            $stmt = $conn->prepare("UPDATE calls
                                    SET status = :status, time_closed = :time_closed
                                    WHERE id = :id AND mechanic_id = :mechanic_id
                                      AND status IN ('aangenomen', 'onderweg')");
            $stmt->bindValue(":status", "afgesloten");
            $stmt->bindValue(":time_closed", $closedAt);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->bindValue(":mechanic_id", $pechverhelperId, \PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() !== 1) {
                throw new \DomainException("Deze oproep is al afgesloten of niet meer van jou.");
            }

            $stmt = $conn->prepare("INSERT INTO call_closures (call_id, picture, signature, closed_at)
                                    VALUES (:call_id, :picture, :signature, :closed_at)");
            $stmt->bindValue(":call_id", $this->id, \PDO::PARAM_INT);
            $stmt->bindValue(":picture", $picture);
            $stmt->bindValue(":signature", $signature);
            $stmt->bindValue(":closed_at", $closedAt);
            $stmt->execute();

            $pechverhelper->setStatus("beschikbaar")->save();
            $conn->commit();

            $this->status = "afgesloten";
            $this->timeClosed = $closedAt;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    /** Eén oproep zoeken, ongeacht de status (null als ze niet bestaat) */
    public static function findById(int $id): ?Call
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . " WHERE c.id = :id");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Een oproep zoeken die van deze pechverhelper is of nog door niemand werd aangenomen */
    public static function findForPechverhelper(int $id, int $pechverhelperId): ?Call
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.id = :id
               AND (c.mechanic_id = :mechanic_id OR (c.mechanic_id IS NULL AND c.status = 'open'))");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":mechanic_id", $pechverhelperId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Loopt er al een oproep (open, aangenomen of onderweg) voor dit voertuig? */
    public static function hasOpenCall(int $vehicleId): bool
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM calls c
                                              JOIN subscriptions s ON s.id = c.subscription_id
                                              WHERE s.vehicle_id = :vehicle_id
                                                AND c.status IN ('open', 'aangenomen', 'onderweg')");
        $stmt->bindValue(":vehicle_id", $vehicleId, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Wat een pechverhelper over een open oproep mag zien, als array (wordt JSON in api/open_calls.php).
     * Bewust NIET: kostprijs voor de firma, prijs voor de klant of gegevens van de klant.
     */
    public function toArrayForPechverhelper(): array
    {
        return [
            "id" => $this->id,
            "license_plate" => $this->licensePlate,
            "vehicle" => $this->vehicleName,
            "description" => $this->description,
            "address" => $this->address,
            "latitude" => $this->latitude,
            "longitude" => $this->longitude,
            "time" => date("H:i", strtotime($this->timeRequest)),
        ];
    }

    /** @return Call[] alle oproepen van één klant, de nieuwste eerst */
    public static function allForCustomer(int $customerId): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE v.customer_id = :customer_id
             ORDER BY c.time_request DESC, c.id DESC");
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** @return Call[] alle oproepen die nog niemand aannam (P01), wie het langst wacht eerst */
    public static function openCalls(): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.status = 'open'
             ORDER BY c.time_request ASC, c.id ASC");
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** @return Call[] de lopende oproepen van één pechverhelper, nieuwste eerst */
    public static function activeForMechanic(int $mechanicId): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.mechanic_id = :mechanic_id
               AND c.status IN ('aangenomen', 'onderweg')
             ORDER BY c.time_accepted DESC, c.id DESC");
        $stmt->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** Oproep + voertuig- en klantnaam + naam van de pechverhelper (als die er al is) */
    /** Het aantal oproepen dat is afgehandeld */
    public static function getAllDone(): int
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM calls WHERE status = :status");
        $stmt->bindValue(":status", "afgesloten");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /**
     * De helpers met de laagste en hoogste verhouding teruggegeven oproepen.
     * @return array{best: ?array, worst: ?array}
     */
    public static function getBestAndWorstMechanics(): array
    {
        $stmt = Db::getConnection()->prepare("
            SELECT m.id, m.firstname, m.lastname,
                   COALESCE(accepted.call_count, 0) AS accepted_calls,
                   COALESCE(returned.call_count, 0) AS returned_calls,
                   COALESCE(accepted.call_count, 0) - COALESCE(returned.call_count, 0) AS rate
            FROM mechanics m
            LEFT JOIN (
                SELECT mechanic_id, COUNT(*) AS call_count
                FROM calls
                WHERE mechanic_id IS NOT NULL
                GROUP BY mechanic_id
            ) accepted ON accepted.mechanic_id = m.id
            LEFT JOIN (
                SELECT mechanic_id, COUNT(DISTINCT call_id) AS call_count
                FROM call_returns
                GROUP BY mechanic_id
            ) returned ON returned.mechanic_id = m.id
            ORDER BY rate DESC
        ");
        $stmt->execute();
        $mechanics = array_map(static function (array $row): array {
            $row["accepted_calls"] = (int)$row["accepted_calls"];
            $row["returned_calls"] = (int)$row["returned_calls"];
            $row["rate"] = (int)$row["rate"];
            return $row;
        }, $stmt->fetchAll());

        
        if (count($mechanics) < 2) {
            return ["best" => null, "worst" => null];
        }

        return [
            "best" => $mechanics[0],
            "worst" => $mechanics[count($mechanics) - 1],
        ];
    }

    /** Oproep + nummerplaat en naam van het voertuig + naam van de pechverhelper (als die er al is) */
    protected static function selectSql(): string
    {
        return "SELECT c.*, v.license_plate, v.brand, v.model, v.fuel, v.type,
                       customer.firstname AS customer_firstname, customer.lastname AS customer_lastname,
                       m.firstname AS mechanic_firstname, m.lastname AS mechanic_lastname
                FROM calls c
                JOIN subscriptions s ON s.id = c.subscription_id
                JOIN vehicles v ON v.id = s.vehicle_id
                JOIN customers customer ON customer.id = v.customer_id
                LEFT JOIN mechanics m ON m.id = c.mechanic_id";
    }

    /** Maakt een Call-object van een rij uit de database (zonder de controles van de setters) */
    protected static function fromRow(array $row): Call
    {
        $call = new Call();
        $call->id = (int)$row["id"];
        $call->subscriptionId = (int)$row["subscription_id"];
        $call->description = $row["description"];
        $call->address = $row["address"];
        $call->latitude = $row["latitude"] !== null ? (float)$row["latitude"] : null;
        $call->longitude = $row["longitude"] !== null ? (float)$row["longitude"] : null;
        $call->status = $row["status"];
        $call->costCompany = (float)$row["cost_company"];
        $call->isExtra = (bool)$row["is_extra"];
        $call->priceCustomer = (float)$row["price_customer"];
        $call->timeRequest = $row["time_request"];
        $call->mechanicId = $row["mechanic_id"] !== null ? (int)$row["mechanic_id"] : null;
        $call->timeAccepted = $row["time_accepted"];
        $call->timeClosed = $row["time_closed"];
        $call->licensePlate = $row["license_plate"];
        $call->vehicleName = $row["brand"] . " " . $row["model"];
        $call->vehicleFuel = $row["fuel"];
        $call->vehicleType = $row["type"];
        $call->customerName = $row["customer_firstname"] . " " . $row["customer_lastname"];
        $call->mechanicName = $row["mechanic_firstname"] !== null
            ? $row["mechanic_firstname"] . " " . $row["mechanic_lastname"]
            : null;
        return $call;
    }
}
