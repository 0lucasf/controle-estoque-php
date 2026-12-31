<?php

require_once __DIR__ . '/seguranca.php';

/**
 * Conexão única com o MySQL usando PDO.
 *
 * Centralizar a conexão aqui evita repetir a configuração em
 * cada página e garante que todas as consultas usem prepared
 * statements (proteção contra SQL injection).
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $configFile = __DIR__ . '/../config.php';
            if (!file_exists($configFile)) {
                throw new RuntimeException(
                    'Arquivo config.php não encontrado. ' .
                    'Copie config.example.php para config.php e ajuste os dados.'
                );
            }
            $config = require $configFile;
            exigirSenhaBancoSegura((string) ($config['db_pass'] ?? ''));

            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $config['db_host'],
                $config['db_name'],
                $config['db_charset'] ?? 'utf8mb4'
            );

            self::$instance = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$instance;
    }
}
