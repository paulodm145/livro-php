<?php

declare(strict_types=1);

final class ServicoForaDoAr extends RuntimeException
{
}

/**
 * Executa $operacao; se ela lançar uma das exceções "temporárias",
 * espera um pouco (cada vez o dobro) e tenta de novo.
 *
 * @template T
 * @param Closure(): T $operacao
 * @param list<class-string<Throwable>> $temporarias
 * @param Closure(int): void $esperar recebe os milissegundos (trocável nos testes)
 * @return T
 */
function tentarNovamente(
    Closure $operacao,
    int $maximoDeTentativas = 3,
    array $temporarias = [ServicoForaDoAr::class],
    ?Closure $esperar = null,
): mixed {
    $esperar ??= fn (int $ms) => usleep($ms * 1000);

    for ($tentativa = 1; ; $tentativa++) {
        try {
            return $operacao();
        } catch (Throwable $erro) {
            $ehTemporaria = array_any($temporarias, fn (string $classe): bool => $erro instanceof $classe);

            if (!$ehTemporaria || $tentativa >= $maximoDeTentativas) {
                throw $erro; // relança: o problema não é nosso para resolver
            }

            $espera = 100 * 2 ** ($tentativa - 1); // 100, 200, 400 ms...
            echo "  tentativa $tentativa falhou ({$erro->getMessage()}); esperando {$espera} ms\n";
            $esperar($espera);
        }
    }
}

// Um serviço de tradução que falha nas primeiras chamadas
function servicoInstavel(int $falhasAntesDeFuncionar): Closure
{
    $chamadas = 0;

    return function () use (&$chamadas, $falhasAntesDeFuncionar): string {
        $chamadas++;
        if ($chamadas <= $falhasAntesDeFuncionar) {
            throw new ServicoForaDoAr("tempo esgotado na chamada $chamadas");
        }

        return "resumo gerado na chamada $chamadas";
    };
}

$semEsperar = fn (int $ms) => null; // para o exemplo rodar rápido

echo "Falha 2 vezes, depois funciona:\n";
echo '  → ' . tentarNovamente(servicoInstavel(2), esperar: $semEsperar) . "\n";

echo "\nFalha sempre:\n";
try {
    tentarNovamente(servicoInstavel(10), esperar: $semEsperar);
} catch (ServicoForaDoAr $erro) {
    echo "  → desisti: {$erro->getMessage()}\n";
}

echo "\nErro que não é temporário: não adianta repetir\n";
try {
    tentarNovamente(fn () => throw new InvalidArgumentException('texto vazio'), esperar: $semEsperar);
} catch (InvalidArgumentException $erro) {
    echo "  → na primeira: {$erro->getMessage()}\n";
}
