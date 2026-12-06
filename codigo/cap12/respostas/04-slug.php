<?php

declare(strict_types=1);

// Exercício 4: o slug como objeto de valor, que já nasce válido.

require_once __DIR__ . '/../projeto/src/utilitarios.php';

final readonly class Slug
{
    public function __construct(
        public string $valor,
    ) {
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $valor) || strlen($valor) > 200) {
            throw new InvalidArgumentException("Slug inválido: '$valor'");
        }
    }

    public static function aPartirDoTexto(string $texto): self
    {
        return new self(gerarSlug($texto));
    }

    public function comSufixo(string $sufixo): self
    {
        return new self($this->valor . '-' . $sufixo);
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}

$slug = Slug::aPartirDoTexto('Novidades do PHP 8.6: aplicação parcial!');
echo "/$slug\n";
echo '/' . $slug->comSufixo('2') . "\n";

foreach (['Com Espaço', 'acentuação', '-comeca-com-hifen', ''] as $invalido) {
    try {
        new Slug($invalido);
    } catch (InvalidArgumentException $erro) {
        echo $erro->getMessage() . "\n";
    }
}
