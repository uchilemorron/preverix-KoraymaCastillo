<?php

declare(strict_types=1);

final class Conexion
{
    public static function abrir(): PDO
    {
        $externo = getenv('PREVERIX_DB_CONFIG');
        $archivo = $externo ?: dirname(__DIR__) . '/app/config.php';
        if (!is_file($archivo)) {
            throw new RuntimeException('Falta la configuración local de MySQL.');
        }

        $config = require $archivo;
        if ($externo && strcasecmp(trim($config['user']), 'root') === 0) {
            throw new RuntimeException('El despliegue requiere una cuenta de aplicación.');
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        );
        $pdo = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->prepare("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'")->execute();

        return $pdo;
    }
}
