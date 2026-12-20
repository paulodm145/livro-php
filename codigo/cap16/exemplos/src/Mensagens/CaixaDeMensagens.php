<?php

declare(strict_types=1);

namespace Exemplos\Mensagens;

use DateTimeImmutable;
use RuntimeException;

/**
 * As mensagens do formulário de contato guardadas em um arquivo JSON (Capítulo 8).
 */
final class CaixaDeMensagens
{
    public function __construct(private readonly string $arquivo)
    {
    }

    public function guardar(string $nome, string $texto, DateTimeImmutable $quando): void
    {
        $mensagens = $this->todas();
        $mensagens[] = ['nome' => $nome, 'texto' => $texto, 'recebida_em' => $quando->format(DATE_ATOM)];

        if (file_put_contents($this->arquivo, json_encode($mensagens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new RuntimeException("Não foi possível gravar em {$this->arquivo}.");
        }
    }

    /**
     * @return list<array{nome: string, texto: string, recebida_em: string}>
     */
    public function todas(): array
    {
        if (!is_file($this->arquivo)) {
            return [];
        }

        return json_decode(file_get_contents($this->arquivo), true, flags: JSON_THROW_ON_ERROR);
    }

    public function total(): int
    {
        return count($this->todas());
    }
}
