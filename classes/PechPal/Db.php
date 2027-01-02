<?php

namespace PechPal;

class Db
{
    private static ?\PDO $connection = null;
    private static array $settings = [];

    /** Wordt één keer aangeroepen in bootstrap.php met $config["db"] (lokaal of online) */
    public static function configure(array $settings): void
    {
        self::$settings = $settings;
    }

    /** Eén gedeelde databaseverbinding voor de hele pagina */
    public static function getConnection(): \PDO
    {
        if (self::$connection === null) {
            $db = self::$settings;
            $port = (int)($db["port"] ?? 3306);
            self::$connection = new \PDO(
                "mysql:host={$db['host']};port={$port};dbname={$db['name']};charset=utf8mb4",
                $db["user"],
                $db["pass"],
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        return self::$connection;
    }
}
