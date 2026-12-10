<?php

declare(strict_types=1);

// Exercício 3: exceções que sabem qual status HTTP representam,
// e uma função que transforma QUALQUER Throwable na resposta certa.

require_once __DIR__ . '/../projeto/src/carregar.php';

abstract class ExcecaoHttp extends RuntimeException
{
    abstract public int $status { get; }   // propriedade abstrata (PHP 8.4)
}

final class NaoEncontrado extends ExcecaoHttp
{
    public int $status { get => 404; }
}

final class Proibido extends ExcecaoHttp
{
    public int $status { get => 403; }
}

/**
 * @return array{int, string} status e mensagem para o usuário
 */
function resposta(Throwable $erro): array
{
    return match (true) {
        $erro instanceof ExcecaoHttp => [$erro->status, $erro->getMessage()],
        $erro instanceof DadosInvalidos => [422, 'Corrija os campos: ' . implode(', ', array_keys($erro->erros)) . '.'],
        default => [500, 'Algo deu errado. Tente de novo mais tarde.'], // nunca exponha a mensagem técnica
    };
}

$erros = [
    new NaoEncontrado('Post não encontrado.'),
    new Proibido('Só o autor pode editar este post.'),
    new DadosInvalidos(['titulo' => ['Título é obrigatório.']]),
    new PDOException('SQLSTATE[08006]: connection refused'),
    new TypeError('Argument #1 must be of type int'),
];

foreach ($erros as $erro) {
    [$status, $mensagem] = resposta($erro);
    echo mb_str_pad($erro::class, 16) . " → $status $mensagem\n";
}
