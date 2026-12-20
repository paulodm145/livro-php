<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DateTimeImmutable;
use Exemplos\Mensagens\CaixaDeMensagens;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CaixaDeMensagens::class)]
final class CaixaDeMensagensTest extends TestCase
{
    private string $pasta;
    private string $arquivo;
    private CaixaDeMensagens $caixa;

    // Roda ANTES de cada teste: cada um ganha uma pasta nova e vazia
    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/caixa-' . bin2hex(random_bytes(4));
        mkdir($this->pasta);
        $this->arquivo = $this->pasta . '/mensagens.json';
        $this->caixa = new CaixaDeMensagens($this->arquivo);
    }

    // Roda DEPOIS de cada teste, mesmo que ele falhe: limpa o que o teste criou
    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->pasta . '/*'));
        rmdir($this->pasta);
    }

    #[Test]
    public function comecaVaziaQuandoOArquivoNaoExiste(): void
    {
        $this->assertSame([], $this->caixa->todas());
        $this->assertFileDoesNotExist($this->arquivo);
    }

    #[Test]
    public function guardaAsMensagensNaOrdemEmQueChegam(): void
    {
        $this->caixa->guardar('Ana', 'Adorei o post!', new DateTimeImmutable('2026-12-20 10:00'));
        $this->caixa->guardar('Bruno', 'Quando sai o próximo?', new DateTimeImmutable('2026-12-20 11:30'));

        $this->assertSame(2, $this->caixa->total());
        $this->assertSame('Bruno', $this->caixa->todas()[1]['nome']);
        $this->assertFileExists($this->arquivo);
    }

    #[Test]
    public function gravaAcentosSemEscapar(): void
    {
        $this->caixa->guardar('Joana', 'Parabéns pela explicação', new DateTimeImmutable('2026-12-20 10:00'));

        $this->assertStringContainsString('Parabéns pela explicação', file_get_contents($this->arquivo));
    }

    #[Test]
    public function avisaQuandoOArquivoEstaCorrompido(): void
    {
        file_put_contents($this->arquivo, '[{"nome": "Ana",');

        $this->expectException(JsonException::class);

        $this->caixa->todas();
    }
}
