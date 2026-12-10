<?php

declare(strict_types=1);

// Exercício 1: a regra #[Entre(minimo, maximo)] para números, usada em uma avaliação de 1 a 5.

require_once __DIR__ . '/../projeto/src/carregar.php';

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Entre implements Regra
{
    public function __construct(
        public int|float $minimo,
        public int|float $maximo,
    ) {
        if ($minimo > $maximo) {
            throw new LogicException("Em #[Entre], o mínimo ($minimo) é maior que o máximo ($maximo).");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        if (!is_numeric($valor)) {
            return "$rotulo precisa ser um número.";
        }

        return $valor < $this->minimo || $valor > $this->maximo
            ? "$rotulo precisa estar entre {$this->minimo} e {$this->maximo}."
            : null;
    }
}

final readonly class NovaAvaliacao
{
    public function __construct(
        #[Rotulo('Nota')]
        #[Obrigatorio, Entre(1, 5)]
        public string $nota,
    ) {
    }
}

$validador = new Validador();

foreach (['4', '0', '5.5', 'cinco', ''] as $nota) {
    try {
        $validador->validar(new NovaAvaliacao($nota));
        echo "'$nota' → válida\n";
    } catch (DadosInvalidos $erro) {
        echo "'$nota' → {$erro->primeiroErro('nota')}\n";
    }
}
