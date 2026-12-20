<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DateTimeImmutable;
use Exemplos\Tempo\CaixaDaLoja;
use Exemplos\Tempo\Cupom;
use Exemplos\Testes\Dubles\LoggerEmMemoria;
use Exemplos\Testes\Dubles\RelogioFixo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(CaixaDaLoja::class)]
#[UsesClass(Cupom::class)]
final class CaixaDaLojaTest extends TestCase
{
    private RelogioFixo $relogio;
    private LoggerEmMemoria $log;
    private CaixaDaLoja $caixa;

    protected function setUp(): void
    {
        $this->relogio = new RelogioFixo('2026-12-24 18:00');
        $this->log = new LoggerEmMemoria();
        $this->caixa = new CaixaDaLoja($this->relogio, $this->log);
        $this->caixa->cadastrar(new Cupom('NATAL10', 10, new DateTimeImmutable('2026-12-25 23:59:59')));
    }

    #[Test]
    public function aplicaODescontoDentroDaValidade(): void
    {
        $this->assertSame(9000, $this->caixa->aplicar('natal10', 10000));
        $this->assertSame(['info: Cupom aplicado: NATAL10'], $this->log->registros);
    }

    #[Test]
    public function recusaOCupomDepoisQueEleVence(): void
    {
        $this->relogio->avancar('+2 days'); // 26/12, sem esperar dois dias de verdade

        $this->assertSame(10000, $this->caixa->aplicar('NATAL10', 10000));
        $this->assertSame(['warning: Cupom vencido: NATAL10'], $this->log->registros);
    }

    #[Test]
    public function aindaValeNoUltimoSegundo(): void
    {
        $this->relogio = new RelogioFixo('2026-12-25 23:59:59');
        $caixa = new CaixaDaLoja($this->relogio, new NullLogger()); // aqui o log não importa
        $caixa->cadastrar(new Cupom('NATAL10', 10, new DateTimeImmutable('2026-12-25 23:59:59')));

        $this->assertSame(9000, $caixa->aplicar('NATAL10', 10000));
    }

    #[Test]
    public function registraCupomDesconhecido(): void
    {
        $this->caixa->aplicar('PASCOA', 10000);

        $this->assertSame(['notice: Cupom desconhecido: PASCOA'], $this->log->registros);
    }
}
