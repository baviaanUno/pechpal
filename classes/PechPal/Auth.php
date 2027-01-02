<?php

namespace PechPal;

/** Inloggen en uitloggen. Wie ingelogd is, bewaren we in de sessie. */
class Auth
{
    /** Waar elke rol terechtkomt na het inloggen */
    const HOME_PER_ROLE = [
        "klant" => "/customer/home.php",
        "pechverhelper" => "/mechanic/open-calls.php",
        "medewerker" => "/admin/dashboard.php",
        "admin" => "/admin/dashboard.php",
    ];

    public static function login(string $email, string $password): bool
    {
        $account = Account::findByEmail($email);
        if ($account === null || !$account->checkPassword($password)) {
            return false; // zelfde antwoord bij fout e-mailadres en fout wachtwoord
        }
        if ($account->getRole() === "pechverhelper") {
            $accountId = $account->getId();
            $mechanic = $accountId === null ? null : Mechanic::findByAccountId($accountId);
            if ($mechanic === null || !$mechanic->isActive()) {
                return false;
            }
        }
        session_regenerate_id(true); // nieuwe sessie-id na inloggen (tegen session fixation)
        $_SESSION["account_id"] = $account->getId();
        $_SESSION["role"] = $account->getRole();
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION["account_id"]);
    }

    public static function accountId(): ?int
    {
        return $_SESSION["account_id"] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION["role"] ?? null;
    }

    /** Startpagina van de ingelogde gebruiker */
    public static function homeUrl(): string
    {
        return self::HOME_PER_ROLE[self::role()] ?? "/index.php";
    }

    /** Bovenaan elke beveiligde pagina, bv. Auth::requireRole("klant") of Auth::requireRole("medewerker", "admin") */
    public static function requireRole(string ...$roles): void
    {
        if (!self::isLoggedIn() || !in_array(self::role(), $roles, true)) {
            // Een AJAX-bestand in api/ krijgt JSON terug, een gewone pagina een redirect
            if (str_contains($_SERVER["SCRIPT_NAME"] ?? "", "/api/")) {
                json(["error" => "Geen toegang"], 403);
            }
            redirect("/index.php");
        }
    }

    /** De ingelogde klant (null als je geen klant bent) */
    public static function customer(): ?Customer
    {
        return self::isLoggedIn() ? Customer::findByAccountId(self::accountId()) : null;
    }

    /** De ingelogde pechverhelper (null als je geen pechverhelper bent), zoals customer() voor een klant */
    public static function mechanic(): ?Mechanic
    {
        return self::isLoggedIn() ? Mechanic::findByAccountId(self::accountId()) : null;
    }

    /**
     * De ingelogde klant, of stoppen met een foutmelding als er geen klantprofiel is.
     * Gebruik na Auth::requireRole("klant") op pagina's die zeker een klant nodig hebben.
     */
    public static function requireCustomer(): Customer
    {
        $customer = self::customer();
        if ($customer === null || $customer->getId() === null) {
            throw new \Exception("Je klantprofiel kon niet worden gevonden.");
        }
        return $customer;
    }
}
