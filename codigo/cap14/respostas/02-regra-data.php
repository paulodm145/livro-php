<?php

declare(strict_types=1);

// Exercício 2: a regra #[Data(formato)], que recusa formatos errados e datas "ajustadas" como 31/02.

require_once __DIR__ . '/../projeto/src/carregar.php';

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Data implements Regra
{
    public function __construct(
        public string $formato = 'd/m/Y',
    ) {
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        $data = DateTimeImmutable::createFromFormat('!' . $this->formato, (string) $valor);

        return $data === false || $data->format($this->formato) !== $valor
            ? "$rotulo precisa ser uma data válida no formato " . new DateTimeImmutable('2026-12-31')->format($this->formato) . '.'
            : null;
    }
}

final readonly class AgendarPublicacao
{
    public function __construct(
        #[Rotulo('Data de publicação')]
        #[Obrigatorio, Data('d/m/Y')]
        public string $publicarEm,
    ) {
    }
}

$validador = new Validador();

foreach (['25/12/2026', '31/02/2026', '2026-12-25', '5/1/2027'] as $data) {
    try {
        $validador->validar(new AgendarPublicacao($data));
        echo "$data → válida\n";
    } catch (DadosInvalidos $erro) {
        echo "$data → {$erro->primeiroErro('publicarEm')}\n";
    }
}
