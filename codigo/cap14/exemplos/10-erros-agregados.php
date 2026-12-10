<?php

declare(strict_types=1);

/**
 * Às vezes, parar no primeiro erro não ajuda: numa importação de 500 linhas,
 * o usuário quer a lista de TODOS os problemas. Esta exceção junta vários erros.
 *
 * @implements IteratorAggregate<int, string>
 */
final class ImportacaoComErros extends RuntimeException implements Countable, IteratorAggregate
{
    /** @param array<int, string> $erros linha => mensagem */
    public function __construct(
        public readonly array $erros,
        public readonly int $linhasValidas,
    ) {
        parent::__construct(count($erros) . ' linha(s) com problema; nada foi importado.');
    }

    #[\Override]
    public function count(): int
    {
        return count($this->erros);
    }

    #[\Override]
    public function getIterator(): Generator
    {
        foreach ($this->erros as $linha => $mensagem) {
            yield "linha $linha: $mensagem";
        }
    }
}

/**
 * @return list<array{nome: string, email: string, nascimento: string}>
 */
function importarLeitores(string $csv): array
{
    $leitores = [];
    $erros = [];

    foreach (array_slice(explode("\n", trim($csv)), 1) as $indice => $texto) {
        $linha = $indice + 2; // +1 do cabeçalho, +1 porque a contagem humana começa em 1

        try {
            [$nome, $email, $nascimento] = str_getcsv($texto, ';', escape: '') + [null, null, null];

            $leitores[] = [
                'nome' => trim($nome ?? '') ?: throw new InvalidArgumentException('nome vazio'),
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ?: throw new InvalidArgumentException("e-mail inválido ($email)"),
                'nascimento' => new DateTimeImmutable($nascimento ?? throw new InvalidArgumentException('sem data'))->format('Y-m-d'),
            ];
        } catch (InvalidArgumentException | DateMalformedStringException $erro) {
            $erros[$linha] = $erro instanceof DateMalformedStringException ? "data inválida ($nascimento)" : $erro->getMessage();
        }
    }

    if ($erros !== []) {
        throw new ImportacaoComErros($erros, count($leitores));
    }

    return $leitores;
}

$csv = <<<CSV
    nome;email;nascimento
    Ana Souza;ana@exemplo.com;1990-04-12
    ;bruno@exemplo.com;1985-01-30
    Carla Dias;carla.exemplo.com;2001-09-09
    Davi Lima;davi@exemplo.com;30/09/1999
    Eva Rocha;eva@exemplo.com
    CSV;

try {
    importarLeitores($csv);
} catch (ImportacaoComErros $erro) {
    echo $erro->getMessage() . " ({$erro->linhasValidas} linha(s) válida(s))\n";
    foreach ($erro as $problema) {
        echo "  - $problema\n";
    }
}
