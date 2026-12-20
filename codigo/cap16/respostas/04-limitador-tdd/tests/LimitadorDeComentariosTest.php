<?php

declare(strict_types=1);

// Exercício 4: copie para projeto/blog/tests/Unidade/Servicos/ e rode composer test.

namespace Blog\Testes\Unidade\Servicos;

use Blog\Infra\RelogioFixo;
use Blog\Servicos\LimitadorDeComentarios;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LimitadorDeComentarios::class)]
#[UsesClass(RelogioFixo::class)]
final class LimitadorDeComentariosTest extends TestCase
{
    private RelogioFixo $relogio;
    private LimitadorDeComentarios $limitador;

    protected function setUp(): void
    {
        $this->relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 14:00:00'));
        $this->limitador = new LimitadorDeComentarios($this->relogio, maximo: 3, janelaEmSegundos: 600);
    }

    private function comentarVezes(int $vezes, string $email = 'ana@exemplo.com'): void
    {
        for ($i = 0; $i < $vezes; $i++) {
            $this->limitador->registrar($email);
            $this->relogio->avancar('+1 minute');
        }
    }

    // Ciclo 1
    #[Test]
    #[TestDox('Quem nunca comentou pode comentar')]
    public function primeiroComentario(): void
    {
        $this->assertTrue($this->limitador->podeComentar('ana@exemplo.com'));
    }

    // Ciclo 2
    #[Test]
    #[TestDox('Bloqueia depois do máximo de comentários na janela')]
    public function bloqueiaNoMaximo(): void
    {
        $this->comentarVezes(2);
        $this->assertTrue($this->limitador->podeComentar('ana@exemplo.com'));

        $this->comentarVezes(1);
        $this->assertFalse($this->limitador->podeComentar('ana@exemplo.com'));
    }

    // Ciclo 3
    #[Test]
    #[TestDox('Cada e-mail tem a sua contagem')]
    public function contagemPorEmail(): void
    {
        $this->comentarVezes(3, 'ana@exemplo.com');

        $this->assertTrue($this->limitador->podeComentar('bruno@exemplo.com'));
    }

    // Ciclo 4
    #[Test]
    #[TestDox('Maiúsculas e espaços não driblam o limite')]
    public function emailNormalizado(): void
    {
        $this->comentarVezes(3, 'ana@exemplo.com');

        $this->assertFalse($this->limitador->podeComentar('  ANA@Exemplo.com '));
    }

    // Ciclo 5
    #[Test]
    #[TestDox('Libera de novo quando os comentários antigos saem da janela')]
    public function liberaDepoisDaJanela(): void
    {
        $this->comentarVezes(3); // 14:00, 14:01 e 14:02; relógio em 14:03

        $this->assertSame(420, $this->limitador->segundosParaLiberar('ana@exemplo.com')); // até 14:10

        $this->relogio->avancar('+7 minutes'); // 14:10: o de 14:00 saiu da janela
        $this->assertTrue($this->limitador->podeComentar('ana@exemplo.com'));
        $this->assertSame(0, $this->limitador->segundosParaLiberar('ana@exemplo.com'));
    }

    // Ciclo 6
    #[Test]
    #[TestDox('Recusa configuração impossível')]
    public function configuracaoInvalida(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LimitadorDeComentarios($this->relogio, maximo: 0);
    }
}
