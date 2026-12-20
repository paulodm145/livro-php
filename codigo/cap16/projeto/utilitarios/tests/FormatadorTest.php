<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios\Testes;

use DateTimeImmutable;
use DateTimeZone;
use LivroPhp\Utilitarios\Formatador;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Formatador::class)]
final class FormatadorTest extends TestCase
{
    #[Test]
    public function formataDatasPorExtensoEmPortugues(): void
    {
        $data = new DateTimeImmutable('2026-12-05 10:00', new DateTimeZone('America/Sao_Paulo'));

        $this->assertSame('5 de dezembro de 2026', new Formatador()->data($data));
    }

    #[Test]
    public function usaOFusoHorarioDaPropriaData(): void
    {
        // 01h de 1º de janeiro em UTC ainda é 31 de dezembro em São Paulo
        $utc = new DateTimeImmutable('2027-01-01 01:00', new DateTimeZone('UTC'));
        $saoPaulo = $utc->setTimezone(new DateTimeZone('America/Sao_Paulo'));

        $this->assertSame('01/01/2027', new Formatador()->data($utc, 'dd/MM/y'));
        $this->assertSame('31/12/2026', new Formatador()->data($saoPaulo, 'dd/MM/y'));
    }

    #[Test]
    public function formataReais(): void
    {
        // O ICU separa "R$" do número com um espaço que não quebra linha (U+00A0), não com um espaço comum
        $this->assertSame("R$\u{A0}1.234,50", new Formatador()->moeda(1234.5));
    }

    #[Test]
    #[TestWith(['en_US', 'USD', '$1,234.50'])]
    #[TestWith(['pt_BR', 'USD', "US$\u{A0}1.234,50"])]
    #[TestWith(['de_DE', 'EUR', "1.234,50\u{A0}€"])]
    public function aceitaOutrosIdiomasEMoedas(string $idioma, string $moeda, string $esperado): void
    {
        $this->assertSame($esperado, new Formatador($idioma, $moeda)->moeda(1234.5));
    }
}
