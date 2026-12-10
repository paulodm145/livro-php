<?php

declare(strict_types=1);

// Para mostrar os avisos do PHP de forma curta, sem caminho de arquivo
set_error_handler(function (int $tipo, string $mensagem): bool {
    echo '  [' . match ($tipo) { E_USER_DEPRECATED, E_DEPRECATED => 'obsoleto', E_WARNING, E_USER_WARNING => 'aviso', default => 'erro' } . "] $mensagem\n";

    return true;
});

// #[\Deprecated] (PHP 8.4): marca algo como obsoleto; o PHP avisa quem usar
final class Formatador
{
    #[\Deprecated(message: 'use formatarData()', since: '2.0')]
    public static function dataBr(string $data): string
    {
        return self::formatarData(new DateTimeImmutable($data));
    }

    public static function formatarData(DateTimeImmutable $data): string
    {
        return $data->format('d/m/Y');
    }
}

echo "1. #[\\Deprecated]\n";
echo '  ' . Formatador::dataBr('2026-12-10') . "\n";

// #[\NoDiscard] (PHP 8.5): avisa quando o valor de retorno é ignorado
#[\NoDiscard('a nova data não substitui a antiga: guarde o retorno')]
function adiarUmDia(DateTimeImmutable $data): DateTimeImmutable
{
    return $data->modify('+1 day');
}

echo "2. #[\\NoDiscard]\n";
$prazo = new DateTimeImmutable('2026-12-10');
adiarUmDia($prazo);            // erro comum: achar que $prazo mudou
$prazo = adiarUmDia($prazo);   // certo
echo '  Prazo: ' . $prazo->format('d/m') . "\n";
(void) adiarUmDia($prazo);     // ignorando de propósito: sem aviso

// #[\SensitiveParameter] (PHP 8.2): esconde o valor nos rastros de erro
function conectarAoBanco(string $usuario, #[\SensitiveParameter] string $senha): never
{
    throw new RuntimeException('Servidor fora do ar');
}

echo "3. #[\\SensitiveParameter]\n";
try {
    conectarAoBanco('livro', 'livro123');
} catch (RuntimeException $erro) {
    $chamada = $erro->getTrace()[0];
    echo '  Argumentos no rastro do erro: ' . json_encode(array_map(
        fn ($a) => $a instanceof SensitiveParameterValue ? '[oculto]' : $a,
        $chamada['args'] ?? ['(desligado no php.ini)'],
    )) . "\n";
}

restore_error_handler();
