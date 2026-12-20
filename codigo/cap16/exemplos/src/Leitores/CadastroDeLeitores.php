<?php

declare(strict_types=1);

namespace Exemplos\Leitores;

use Exemplos\Biblioteca\Leitor;
use InvalidArgumentException;

final readonly class CadastroDeLeitores
{
    public function __construct(private Notificador $notificador)
    {
    }

    public function cadastrar(string $nome, string $email): Leitor
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("E-mail inválido: $email");
        }

        $leitor = new Leitor($nome);

        $this->notificador->enviar(
            $email,
            "Boas-vindas à biblioteca, $nome!",
            sprintf('Você já pode pegar até %d livros emprestados.', Leitor::LIMITE),
        );

        return $leitor;
    }
}
