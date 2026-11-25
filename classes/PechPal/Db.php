<?php

namespace PechPal;

class Db
{
    private static ?\PDO $conn = null;

    /** Eén gedeelde databaseverbinding voor de hele pagina */
    public static function getConnection(): \PDO
    {
        if (self::$conn === null) {
            $config = require __DIR__ . "/../../config.php";
            $db = $config["db"];
            self::$conn = new \PDO(
                "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4",
                $db["user"],
                $db["pass"],
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        return self::$conn;
    }
}
