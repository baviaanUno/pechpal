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
    const MAX_RETURN_REASON_LENGTH = 500;

    protected ?int $id = null;
    protected int $subscriptionId = 0;
    protected string $description = "";
    protected ?string $address = null;
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected string $status = "open";
    protected float $companyCost = 0;
    protected bool $isExtra = false;
    protected float $customerPrice = 0;
    protected string $timeRequested = "";
    protected ?int $mechanicId = null;       // null zolang niemand de oproep aannam
    protected ?string $timeAccepted = null;
    protected ?string $timeClosed = null;      // null zolang de oproep niet afgesloten is
    protected ?string $returnReason = null;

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

    public function isOwnedBy(int $mechanicId): bool
    {
        return $this->mechanicId === $mechanicId;
    }

    /** De verplichte reden waarom de pechverhelper de oproep teruggeeft */
    public function setReturnReason(string $reason): self
    {
        if (mb_strlen($reason) > self::MAX_RETURN_REASON_LENGTH) {
            throw new \InvalidArgumentException("De reden mag maximaal " . self::MAX_RETURN_REASON_LENGTH . " tekens hebben.");
        }
        $reason = trim($reason);
        if ($reason === "") {
            throw new \InvalidArgumentException("Vul een reden in om de oproep te annuleren.");
        }
        $this->returnReason = $reason;
        return $this;
    }

    public function isExtra(): bool
    {
        return $this->isExtra;
    }

    /** Wat de klant betaalt voor deze oproep: 0 of 80 € (extra oproep), excl. btw */
    public function getCustomerPrice(): float
    {
        return $this->customerPrice;
    }

    /** Wanneer de oproep geplaatst werd, bv. "2026-12-06 14:05:00" */
    public function getTimeRequested(): string
    {
        return $this->timeRequested;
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

    /** Waar de klant staat, als tekst: het adres, anders "GPS 50.85, 4.35", anders null (geen locatie) */
    public function getLocationText(): ?string
    {
        if ($this->address !== null) {
            return $this->address;
        }
        if ($this->latitude !== null && $this->longitude !== null) {
            return "GPS " . $this->latitude . ", " . $this->longitude;
        }
        return null;
    }

    /** Link naar Google Maps met het adres of de GPS-coördinaten, of null als er geen locatie is */
    public function getMapUrl(): ?string
    {
        $query = $this->address;
        if ($query === null && $this->latitude !== null && $this->longitude !== null) {
            $query = $this->latitude . "," . $this->longitude;
        }
        return $query === null ? null : "https://www.google.com/maps/search/?api=1&query=" . rawurlencode($query);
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
     * - voor extra oproepen moet de klant vooraf akkoord gaan
     * Geeft false terug als eerst akkoord nodig is; anders plaatst ze de oproep en geeft true terug.
     */
    public function place(Subscription $subscription, bool $extraCallConfirmed = false): bool
    {
        if ($this->latitude === null && $this->address === null) {
            throw new \Exception("Gebruik je locatie of typ een adres, zodat de pechverhelper je vindt.");
        }

        $subscriptionId = $subscription->getId();
        if ($subscriptionId === null) {
            throw new \Exception("Dit lidmaatschap is niet geldig.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $lock = $conn->prepare("SELECT id FROM subscriptions WHERE id = :id FOR UPDATE");
            $lock->bindValue(":id", $subscriptionId, \PDO::PARAM_INT);
            $lock->execute();
            if ($lock->fetchColumn() === false) {
                throw new \Exception("Dit lidmaatschap bestaat niet meer.");
            }

            if (self::hasOpenCall($subscription->getVehicleId())) {
                throw new \Exception("Er loopt al een oproep voor dit voertuig.");
            }

            $tariff = Tariff::current();
            $this->isExtra = $subscription->needsExtraPayment();
            if ($this->isExtra && !$extraCallConfirmed) {
                $conn->rollBack();
                return false;
            }

            $this->subscriptionId = $subscriptionId;
            $this->status = "open";
            $this->companyCost = $tariff->getCallCost();
            $this->customerPrice = $this->isExtra ? $tariff->getExtraCallPrice() : 0.0;
            $this->save();

            if ($this->isExtra) {
                $invoice = new Invoice();
                $invoice->setCustomerId($subscription->getCustomerId())
                    ->setCallId($this->id)
                    ->setType("supplement")
                    ->setAmountExcl($this->customerPrice)
                    ->setVatPct($tariff->getVatPct())
                    ->save();
            }

            $conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    public function save(): void
    {
        $conn = Db::getConnection();
        $stmt = $conn->prepare("INSERT INTO calls (subscription_id, latitude, longitude, address, description,
                                                   status, is_extra, price_customer, cost_company, time_request)
                                VALUES (:subscription_id, :latitude, :longitude, :address, :description,
                                        :status, :is_extra, :price_customer, :cost_company, :time_request)");
        $stmt->bindValue(":subscription_id", $this->subscriptionId, \PDO::PARAM_INT);
        // GPS en adres mogen leeg zijn (NULL), maar niet allebei: dat controleert place()
        $stmt->bindValue(":latitude", $this->latitude, $this->latitude === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":longitude", $this->longitude, $this->longitude === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":address", $this->address, $this->address === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(":description", $this->description);
        $stmt->bindValue(":status", $this->status);
        $stmt->bindValue(":is_extra", (int)$this->isExtra, \PDO::PARAM_INT);
        $stmt->bindValue(":price_customer", $this->customerPrice);
        $stmt->bindValue(":cost_company", $this->companyCost);
        $stmt->bindValue(":time_request", date("Y-m-d H:i:s"));
        $stmt->execute();
        $this->id = (int)$conn->lastInsertId();
        // status aanpassen: aannemen staat in accept(), afsluiten komt in een later issue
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
    public function accept(int $mechanicId): bool
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            // Rij van de pechverhelper vergrendelen en pas daarna controleren
            $mechanic = Mechanic::findByIdForUpdate($mechanicId);
            if ($mechanic === null) {
                throw new \Exception("Pechverhelper niet gevonden.");
            }
            if (!$mechanic->isActive()) {
                throw CallException::mechanicInactive();
            }
            if ($mechanic->hasActiveCall()) {
                throw CallException::mechanicBusy();
            }

            // De kern tegen de race condition: de controle (status = 'open') en de wijziging
            // zijn ÉÉN query. De database laat maar één aanvraag tegelijk een rij wijzigen.
            $now = date("Y-m-d H:i:s");
            $stmt = $conn->prepare("UPDATE calls
                                    SET mechanic_id = :mechanic_id, status = 'aangenomen', time_accepted = :time_accepted
                                    WHERE id = :id AND status = 'open'");
            $stmt->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
            $stmt->bindValue(":time_accepted", $now);
            $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $conn->rollBack(); // geen enkele rij gewijzigd: een collega was sneller
                return false;
            }

            $mechanic->setStatus("bezig")->save(); // zelfde transactie
            $conn->commit();

            $this->mechanicId = $mechanicId;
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

    /**
     * De pechverhelper vertrekt naar de klant: de oproep gaat van "aangenomen" naar "onderweg".
     *
     * Geeft true terug als het lukt en false als de oproep niet (meer) aangenomen is door deze pechverhelper,
     * bv. omdat hij al op "Ik vertrek" klikte of de oproep intussen afsloot.
     */
    public function startDriving(int $mechanicId): bool
    {
        if ($this->id === null) {
            throw new \DomainException("Deze oproep kan niet op onderweg gezet worden.");
        }

        // De controle (van deze pechverhelper + status 'aangenomen') en de wijziging zijn ÉÉN query
        $stmt = Db::getConnection()->prepare("UPDATE calls SET status = 'onderweg'
                                              WHERE id = :id AND mechanic_id = :mechanic_id AND status = 'aangenomen'");
        $stmt->bindValue(":id", $this->id, \PDO::PARAM_INT);
        $stmt->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() !== 1) {
            return false;
        }

        $this->status = "onderweg";
        return true;
    }

    /**
     * De klant annuleert zijn eigen oproep, zolang niemand ze heeft aangenomen.
     *
     * Geeft true terug als het lukt en false als een pechverhelper de oproep net aannam.
     * Een onbetaalde supplementfactuur (extra oproep) verdwijnt mee, in dezelfde transactie.
     * Is die factuur al betaald, dan kan de klant niet meer zelf annuleren.
     */
    public function cancel(int $customerId): bool
    {
        if ($this->id === null) {
            throw new \DomainException("Deze oproep kan niet geannuleerd worden.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            // De rij van de oproep vergrendelen, en meteen controleren dat ze van deze klant is
            $lock = $conn->prepare("SELECT c.id FROM calls c
                                    JOIN subscriptions s ON s.id = c.subscription_id
                                    JOIN vehicles v ON v.id = s.vehicle_id
                                    WHERE c.id = :id AND v.customer_id = :customer_id
                                    FOR UPDATE");
            $lock->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $lock->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
            $lock->execute();
            if (!$lock->fetch()) {
                throw new \DomainException("Deze oproep bestaat niet of is niet van jou.");
            }

            if (Invoice::hasPaidSupplementForCall($this->id)) {
                throw new \DomainException("Je hebt deze extra oproep al betaald. Neem contact met ons op om ze te annuleren.");
            }

            // Zoals in accept(): de controle (status = 'open') en de wijziging zijn ÉÉN query
            $update = $conn->prepare("UPDATE calls SET status = 'geannuleerd' WHERE id = :id AND status = 'open'");
            $update->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $update->execute();
            if ($update->rowCount() !== 1) {
                $conn->rollBack(); // niet meer open: een pechverhelper was sneller
                return false;
            }

            Invoice::deleteUnpaidSupplementForCall($this->id);
            $conn->commit();

            $this->status = "geannuleerd";
            return true;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Geeft een lopende oproep terug aan de open lijst.
     *
     * Alles zit in één transactie: de reden wordt bewaard, de oproep wordt open
     * en de pechverhelper beschikbaar, of geen van die wijzigingen wordt gedaan.
     */
    public function returnToOpen(int $mechanicId, string $reason): void
    {
        if ($this->id === null) {
            throw new \DomainException("Deze oproep kan niet meer geannuleerd worden.");
        }
        $this->setReturnReason($reason);

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $mechanic = Mechanic::findByIdForUpdate($mechanicId);
            if ($mechanic === null) {
                throw new \DomainException("Je pechverhelperprofiel kon niet worden gevonden.");
            }

            if (!$this->lockActiveCallOfMechanic($mechanicId)) {
                throw new \DomainException("Deze oproep is niet meer van jou of kan niet meer geannuleerd worden.");
            }

            $return = $conn->prepare("INSERT INTO call_returns (call_id, mechanic_id, reason)
                                      VALUES (:call_id, :mechanic_id, :reason)");
            $return->bindValue(":call_id", $this->id, \PDO::PARAM_INT);
            $return->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
            $return->bindValue(":reason", $this->returnReason);
            $return->execute();

            $update = $conn->prepare("UPDATE calls
                                      SET mechanic_id = NULL, status = 'open', time_accepted = NULL
                                      WHERE id = :id
                                        AND mechanic_id = :mechanic_id
                                        AND status IN ('aangenomen', 'onderweg')");
            $update->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $update->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
            $update->execute();
            if ($update->rowCount() !== 1) {
                throw new \DomainException("Deze oproep kan niet meer geannuleerd worden.");
            }

            $mechanic->setStatus("beschikbaar")->save();
            $conn->commit();

            $this->mechanicId = null;
            $this->status = "open";
            $this->timeAccepted = null;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Sluit een lopende oproep af en bewaart de bewijsbestanden.
     *
     * De afsluiting, de status van de pechverhelper en het sluitbewijs worden
     * samen opgeslagen, zodat een fout geen gedeeltelijk afgesloten oproep geeft.
     */
    public function close(int $mechanicId, string $picture, string $signature): void
    {
        if ($this->id === null) {
            throw new \DomainException("Deze oproep kan niet meer worden afgesloten.");
        }
        if (!Upload::isValidFilename($picture) || !Upload::isValidFilename($signature)) {
            throw new \InvalidArgumentException("Voeg een geldige foto en handtekening toe.");
        }

        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $mechanic = Mechanic::findByIdForUpdate($mechanicId);
            if ($mechanic === null) {
                throw new \DomainException("Je pechverhelperprofiel kon niet worden gevonden.");
            }

            if (!$this->lockActiveCallOfMechanic($mechanicId)) {
                throw new \DomainException("Deze oproep is niet meer van jou of kan niet meer worden afgesloten.");
            }

            $now = date("Y-m-d H:i:s");
            $closure = $conn->prepare("INSERT INTO call_closures (call_id, picture, signature, closed_at)
                                       VALUES (:call_id, :picture, :signature, :closed_at)");
            $closure->bindValue(":call_id", $this->id, \PDO::PARAM_INT);
            $closure->bindValue(":picture", $picture);
            $closure->bindValue(":signature", $signature);
            $closure->bindValue(":closed_at", $now);
            $closure->execute();

            $update = $conn->prepare("UPDATE calls
                                      SET status = 'afgesloten', time_closed = :time_closed
                                      WHERE id = :id
                                        AND mechanic_id = :mechanic_id
                                        AND status IN ('aangenomen', 'onderweg')");
            $update->bindValue(":time_closed", $now);
            $update->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $update->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
            $update->execute();
            if ($update->rowCount() !== 1) {
                throw new \DomainException("Deze oproep kan niet meer worden afgesloten.");
            }

            $mechanic->setStatus("beschikbaar")->save();
            $conn->commit();

            $this->status = "afgesloten";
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
    public static function findForMechanic(int $id, int $mechanicId): ?Call
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.id = :id
               AND (c.mechanic_id = :mechanic_id OR (c.mechanic_id IS NULL AND c.status = 'open'))");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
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
    public function toArrayForMechanic(): array
    {
        return [
            "id" => $this->id,
            "license_plate" => $this->licensePlate,
            "vehicle" => $this->vehicleName,
            "description" => $this->description,
            "address" => $this->address,
            "latitude" => $this->latitude,
            "longitude" => $this->longitude,
            "time" => date("H:i", strtotime($this->timeRequested)),
        ];
    }

    /** Een oproep zoeken, maar enkel als ze van deze klant is (anders null: zo kan je niet andermans oproep openen) */
    public static function findForCustomer(int $id, int $customerId): ?Call
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . " WHERE c.id = :id AND v.customer_id = :customer_id");
        $stmt->bindValue(":id", $id, \PDO::PARAM_INT);
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Wat de klant over zijn eigen oproep mag zien, als array (wordt JSON in api/call_status.php).
     * Bewust NIET: kostprijs voor de firma of het id van de pechverhelper.
     */
    public function toArrayForCustomer(): array
    {
        return [
            "id" => $this->id,
            "status" => $this->status,
            "status_label" => $this->getStatusLabel(),
            "is_open" => $this->isOpen(),
            "mechanic" => $this->mechanicName,
            "time_accepted" => $this->timeAccepted !== null ? date("H:i", strtotime($this->timeAccepted)) : null,
            "time_closed" => $this->timeClosed !== null ? date("H:i", strtotime($this->timeClosed)) : null,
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

    /** @return Call[] de lopende oproepen (open, aangenomen of onderweg) van één klant, nieuwste eerst */
    public static function allActiveForCustomer(int $customerId): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE v.customer_id = :customer_id
               AND c.status IN ('open', 'aangenomen', 'onderweg')
             ORDER BY c.time_request DESC, c.id DESC");
        $stmt->bindValue(":customer_id", $customerId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** @return Call[] alle oproepen die nog niemand aannam (P01), wie het langst wacht eerst */
    public static function allOpen(): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.status = 'open'
             ORDER BY c.time_request ASC, c.id ASC");
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** @return Call[] lopende oproepen van één pechverhelper, nieuwste aangenomen oproep eerst */
    public static function allActiveForMechanic(int $mechanicId): array
    {
        $stmt = Db::getConnection()->prepare(self::selectSql() . "
             WHERE c.mechanic_id = :mechanic_id
               AND c.status IN ('aangenomen', 'onderweg')
             ORDER BY c.time_accepted DESC, c.id DESC");
        $stmt->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, "fromRow"], $stmt->fetchAll());
    }

    /** Het aantal oproepen dat is afgehandeld */
    public static function countCompleted(): int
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

    /**
     * Vergrendelt de rij van deze oproep (FOR UPDATE) als ze een lopende oproep is van deze pechverhelper.
     * Enkel te gebruiken binnen een transactie: de rij blijft vergrendeld tot commit() of rollBack().
     * Geeft false terug als de oproep niet (meer) van hem is of niet meer loopt.
     */
    private function lockActiveCallOfMechanic(int $mechanicId): bool
    {
        $lock = Db::getConnection()->prepare("SELECT id FROM calls
                                              WHERE id = :id
                                                AND mechanic_id = :mechanic_id
                                                AND status IN ('aangenomen', 'onderweg')
                                              FOR UPDATE");
        $lock->bindValue(":id", $this->id, \PDO::PARAM_INT);
        $lock->bindValue(":mechanic_id", $mechanicId, \PDO::PARAM_INT);
        $lock->execute();
        return $lock->fetch() !== false;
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
        $call->companyCost = (float)$row["cost_company"];
        $call->isExtra = (bool)$row["is_extra"];
        $call->customerPrice = (float)$row["price_customer"];
        $call->timeRequested = $row["time_request"];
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
