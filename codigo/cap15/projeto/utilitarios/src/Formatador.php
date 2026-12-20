<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

use DateTimeInterface;
use IntlDateFormatter;
use NumberFormatter;

/**
 * Formata datas e valores para um idioma e uma moeda.
 * Diferente do Capítulo 6, o idioma e a moeda agora são configuráveis.
 */
final readonly class Formatador
{
    public function __construct(
        public string $idioma = 'pt_BR',
        public string $moeda = 'BRL',
    ) {
    }

    /**
     * O padrão segue a notação da biblioteca ICU: "d 'de' MMMM 'de' y" gera "5 de dezembro de 2026".
     */
    public function data(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
    {
        $formatador = new IntlDateFormatter(
            $this->idioma,
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $data->getTimezone(),
            pattern: $padrao,
        );

        return $formatador->format($data);
    }

    public function moeda(float $valor): string
    {
        return new NumberFormatter($this->idioma, NumberFormatter::CURRENCY)->formatCurrency($valor, $this->moeda);
    }
}
