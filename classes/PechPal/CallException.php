<?php

namespace PechPal;

/**
 * Fouten bij het aannemen van een oproep.
 * De pagina leest getReason() om de juiste melding te kiezen.
 */
class CallException extends \Exception
{
    const ALREADY_TAKEN = "al_aangenomen";
    const MECHANIC_BUSY = "heeft_lopende_oproep";

    private string $reason;

    private function __construct(string $reason, string $message)
    {
        parent::__construct($message);
        $this->reason = $reason;
    }

    /** "al_aangenomen" of "heeft_lopende_oproep" */
    public function getReason(): string
    {
        return $this->reason;
    }

    /** Een collega was sneller */
    public static function alreadyTaken(): self
    {
        return new self(self::ALREADY_TAKEN, "Helaas, een collega was sneller. Deze oproep is al aangenomen.");
    }

    /** Je hebt al een oproep die nog loopt */
    public static function mechanicBusy(): self
    {
        return new self(self::MECHANIC_BUSY, "Je hebt al een lopende oproep. Sluit die eerst af voor je een nieuwe aanneemt.");
    }
}
