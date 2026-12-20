<?php

declare(strict_types=1);

namespace Blog\Infra;

use PDO;

final class Conexao
{
    /**
     * Abre uma conexão com o PostgreSQL usando as variáveis de ambiente do .env (Capítulo 10).
     */
    public static function abrir(): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            getenv('POSTGRES_DB'),
        );

        return new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
