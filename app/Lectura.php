<?php
namespace App;

use PDO;

final class Lectura
{
    public static function abrir(string $archivo): PDO
    {
        $opciones = PHP_VERSION_ID >= 80400
            ? [\Pdo\Sqlite::ATTR_OPEN_FLAGS => \Pdo\Sqlite::OPEN_READONLY]
            : [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY];
        return new PDO('sqlite:'.$archivo, null, null, $opciones);
    }
}
