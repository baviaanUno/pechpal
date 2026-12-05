<?php

namespace PechPal;

/** Melding die één keer getoond wordt, op de pagina na een redirect */
class Flash
{
    // Toegelaten soorten = de CSS-klassen alert-success, alert-danger en alert-warning
    const TYPES = ["success", "danger", "warning"];

    /** Bv. Flash::set("Voertuig toegevoegd."); of Flash::set("Mislukt.", "danger"); */
    public static function set(string $message, string $type = "success"): void
    {
        if (!in_array($type, self::TYPES, true)) {
            $type = "success";
        }
        $_SESSION["flash"] = ["message" => $message, "type" => $type];
    }

    /** Ophalen en meteen wissen, zodat de melding maar één keer verschijnt (gebeurt in templates/header.php) */
    public static function get(): ?array
    {
        $flash = $_SESSION["flash"] ?? null;
        unset($_SESSION["flash"]);
        return $flash;
    }
}
