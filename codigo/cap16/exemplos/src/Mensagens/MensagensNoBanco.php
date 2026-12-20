<?php

declare(strict_types=1);

namespace Exemplos\Mensagens;

use PDO;

/**
 * As mensagens de contato na tabela mensagens do PostgreSQL (Capítulo 10, exercício 5).
 */
final readonly class MensagensNoBanco
{
    public function __construct(private PDO $pdo)
    {
    }

    public function guardar(string $nome, string $email, string $assunto, string $mensagem): int
    {
        $sql = 'INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (:nome, :email, :assunto, :mensagem) RETURNING id';
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute(['nome' => $nome, 'email' => $email, 'assunto' => $assunto, 'mensagem' => $mensagem]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * @return array<string, int> assunto => quantidade, do mais frequente para o menos
     */
    public function contarPorAssunto(): array
    {
        $sql = 'SELECT assunto, count(*) AS total FROM mensagens GROUP BY assunto ORDER BY total DESC, assunto';

        return array_map(intval(...), $this->pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR));
    }
}
