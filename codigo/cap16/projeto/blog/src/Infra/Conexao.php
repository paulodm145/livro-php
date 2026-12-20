<?php

declare(strict_types=1);

namespace Blog\Infra;

use PDO;
use RuntimeException;

final class Conexao
{
    /**
     * Abre uma conexão com o PostgreSQL usando as variáveis de ambiente do .env (Capítulo 10).
     *
     * @throws RuntimeException se faltar alguma variável (PDOException, que também é
     *                          uma RuntimeException, se o banco recusar a conexão)
     */
    public static function abrir(): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            self::variavel('POSTGRES_DB'),
        );

        return new PDO($dsn, self::variavel('POSTGRES_USER'), self::variavel('POSTGRES_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /**
     * Antes do Capítulo 16, uma variável ausente virava um TypeError confuso no new PDO().
     * O teste de integração mostrou o problema; agora a mensagem diz o que fazer.
     */
    private static function variavel(string $nome): string
    {
        $valor = getenv($nome);

        if ($valor === false || $valor === '') {
            throw new RuntimeException("A variável de ambiente $nome não está definida. Confira o arquivo .env.");
        }

        return $valor;
    }
}
