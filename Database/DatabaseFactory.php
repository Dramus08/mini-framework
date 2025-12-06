<?php
namespace Database;

use Exception;

/**
 * Fabrique de connexions à différents SGBD.
 */
class DatabaseFactory
{
    public static function create(string $driver = 'mysql', array $config = []): AbstractDatabase
    {
        $driver = strtolower($driver);

        return match ($driver) {
            'mysql' => new MysqlDatabase(
                $config['host'] ?? DB_HOST,
                $config['user'] ?? DB_USER,
                $config['db']   ?? DB_NAME,
                $config['pass'] ?? DB_PASS,
                $config['port'] ?? 3306
            ),
            'sqlite' => new SQLiteDatabase(
                $config['path'] ?? __DIR__ . '/../app.db'
            ),
            default => throw new Exception("Pilote de base de données non supporté : {$driver}")
        };
    }

    /**
     * Crée une instance avec une configuration personnalisée
     */
    public static function createWithConfig(array $config): AbstractDatabase
    {
        $driver = $config['driver'] ?? 'mysql';
        return self::create($driver, $config);
    }
}