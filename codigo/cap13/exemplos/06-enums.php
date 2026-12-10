<?php

declare(strict_types=1);

// Enum "puro": um tipo com uma lista fechada de valores (PHP 8.1)
enum Naipe
{
    case Copas;
    case Espadas;
}

// Enum "com valor" (backed): cada caso tem um int ou string, ótimo para o banco
enum StatusDoPost: string
{
    case Rascunho = 'rascunho';
    case Revisao = 'revisao';
    case Publicado = 'publicado';

    // Constantes podem apontar para casos
    public const self INICIAL = self::Rascunho;

    // Enums podem ter métodos...
    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::Revisao => 'Em revisão',
            self::Publicado => 'Publicado',
        };
    }

    public function podeIrPara(self $novo): bool
    {
        return match ($this) {
            self::Rascunho => $novo === self::Revisao,
            self::Revisao => in_array($novo, [self::Rascunho, self::Publicado], true),
            self::Publicado => $novo === self::Rascunho,
        };
    }

    // ...e métodos estáticos
    public static function opcoesParaSelect(): array
    {
        return array_column(
            array_map(fn (self $s) => [$s->value, $s->rotulo()], self::cases()),
            1,
            0,
        );
    }
}

$status = StatusDoPost::INICIAL;
echo "{$status->name} / {$status->value} / {$status->rotulo()}\n";

// Do banco para o enum: from() lança erro se o valor não existe; tryFrom() devolve null
$doBanco = StatusDoPost::from('publicado');
var_dump($doBanco === StatusDoPost::Publicado);
var_dump(StatusDoPost::tryFrom('arquivado'));

try {
    StatusDoPost::from('arquivado');
} catch (ValueError $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}

// Transições permitidas
foreach (StatusDoPost::cases() as $de) {
    $destinos = array_filter(StatusDoPost::cases(), $de->podeIrPara(...));
    echo mb_str_pad($de->rotulo(), 11) . ' → ' . implode(', ', array_map(fn ($s) => $s->rotulo(), $destinos)) . "\n";
}

print_r(StatusDoPost::opcoesParaSelect());

// Um enum é um tipo: o parâmetro só aceita casos dele
function mudarStatus(StatusDoPost $atual, StatusDoPost $novo): StatusDoPost
{
    return $atual->podeIrPara($novo) ? $novo : throw new LogicException("De {$atual->rotulo()} para {$novo->rotulo()} não pode.");
}

try {
    mudarStatus(StatusDoPost::Rascunho, StatusDoPost::Publicado);
} catch (LogicException $erro) {
    echo $erro->getMessage() . "\n";
}

var_dump(Naipe::Copas instanceof UnitEnum, StatusDoPost::Rascunho instanceof BackedEnum);
