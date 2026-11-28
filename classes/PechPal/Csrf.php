<?php

namespace PechPal;

/** Beveiliging van formulieren: elk formulier krijgt een geheime code mee */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION["csrf"])) {
            $_SESSION["csrf"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["csrf"];
    }

    /** In elk formulier: <?= Csrf::field() ?> */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::token() . '">';
    }

    /** Bovenaan elke POST: Csrf::check(). Werkt ook met fetch() + header X-CSRF. */
    public static function check(): void
    {
        $sent = $_POST["csrf"] ?? $_SERVER["HTTP_X_CSRF"] ?? "";
        if (!is_string($sent) || !hash_equals($_SESSION["csrf"] ?? "", $sent)) {
            http_response_code(419);
            exit("Ongeldig formulier, herlaad de pagina.");
        }
    }
}
