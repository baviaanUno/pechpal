<?php

namespace PechPal;

/** Inloggen en uitloggen. Wie ingelogd is, bewaren we in de sessie. */
class Auth
{
    public static function login(string $email, string $password): bool
    {
        $account = Account::findByEmail($email);
        if ($account === null || !$account->checkPassword($password)) {
            return false; // zelfde antwoord bij fout e-mailadres en fout wachtwoord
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

    /** De ingelogde klant (null als je geen klant bent) */
    public static function customer(): ?Customer
    {
        return self::isLoggedIn() ? Customer::findByAccountId(self::accountId()) : null;
    }
}
