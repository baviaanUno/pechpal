<?php

namespace PechPal;

use PechPal\Interfaces\iSaveable;

/** Pechoproep (dossier): van "open" tot "afgesloten" */
class Call implements iSaveable
{
    const STATUSES = ["open", "aangenomen", "onderweg", "afgesloten", "geannuleerd"];
    const OPEN_STATUSES = ["open", "aangenomen", "onderweg"]; // de oproep loopt nog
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
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$this->subscriptionId, $this->latitude, $this->longitude, $this->address, $this->description,
                        $this->status, $this->costCompany, date("Y-m-d H:i:s")]);
        $this->id = (int)$conn->lastInsertId();
        // status aanpassen (aannemen, afsluiten ...) komt in latere issues
    }

    /** Loopt er al een oproep (open, aangenomen of onderweg) voor dit voertuig? */
    public static function hasOpenCall(int $vehicleId): bool
    {
        $stmt = Db::getConnection()->prepare("SELECT COUNT(*) FROM calls c
                                              JOIN subscriptions s ON s.id = c.subscription_id
                                              WHERE s.vehicle_id = ? AND c.status IN ('open', 'aangenomen', 'onderweg')");
        $stmt->execute([$vehicleId]);
        return $stmt->fetchColumn() > 0;
    }
}
