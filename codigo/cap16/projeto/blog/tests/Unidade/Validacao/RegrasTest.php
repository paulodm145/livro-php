<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Validacao;

use Blog\Dominio\PostStatus;
use Blog\Validacao\Regra;
use Blog\Validacao\Regras\Email;
use Blog\Validacao\Regras\Obrigatorio;
use Blog\Validacao\Regras\Padrao;
use Blog\Validacao\Regras\TamanhoMaximo;
use Blog\Validacao\Regras\TamanhoMinimo;
use Blog\Validacao\Regras\Url;
use Blog\Validacao\Regras\ValorDeEnum;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Obrigatorio::class)]
#[CoversClass(Email::class)]
#[CoversClass(Padrao::class)]
#[CoversClass(TamanhoMaximo::class)]
#[CoversClass(TamanhoMinimo::class)]
#[CoversClass(Url::class)]
#[CoversClass(ValorDeEnum::class)]
#[UsesClass(PostStatus::class)]
final class RegrasTest extends TestCase
{
    /**
     * Cada caso: a regra, o valor e a mensagem esperada (null = valor aceito).
     *
     * @return iterable<string, array{Regra, mixed, ?string}>
     */
    public static function casos(): iterable
    {
        yield 'obrigatório vazio' => [new Obrigatorio(), '', 'Preencha o campo Nome.'];
        yield 'obrigatório preenchido' => [new Obrigatorio(), 'Ana', null];
        yield 'e-mail válido' => [new Email(), 'ana@exemplo.com', null];
        yield 'e-mail sem domínio' => [new Email(), 'ana@', 'Nome precisa ser um e-mail válido.'];
        yield 'máximo respeitado' => [new TamanhoMaximo(5), 'ação!', null];
        yield 'máximo conta letras, não bytes' => [new TamanhoMaximo(4), 'ação', null];
        yield 'máximo estourado' => [new TamanhoMaximo(3), 'ação', 'Nome pode ter no máximo 3 caracteres (tem 4).'];
        yield 'mínimo não atingido' => [new TamanhoMinimo(3), 'Oi', 'Nome precisa ter pelo menos 3 caracteres.'];
        yield 'url com https' => [new Url(), 'https://paulorb.dev', null];
        yield 'url sem protocolo' => [new Url(), 'paulorb.dev', 'Nome precisa ser um endereço que comece com http:// ou https://.'];
        yield 'url javascript' => [new Url(), 'javascript:alert(1)', 'Nome precisa ser um endereço que comece com http:// ou https://.'];
        yield 'padrão aceito' => [new Padrao('/^[a-z0-9-]+$/', 'use só letras minúsculas, números e hífens'), 'meu-post', null];
        yield 'padrão recusado' => [new Padrao('/^[a-z0-9-]+$/', 'use só letras minúsculas, números e hífens'), 'Meu Post', 'Nome: use só letras minúsculas, números e hífens.'];
        yield 'enum aceito' => [new ValorDeEnum(PostStatus::class), 'publicado', null];
        yield 'enum recusado' => [new ValorDeEnum(PostStatus::class), 'arquivado', 'Nome precisa ser um destes: rascunho, publicado.'];
    }

    #[Test]
    #[DataProvider('casos')]
    public function cadaRegraDevolveAMensagemCerta(Regra $regra, mixed $valor, ?string $esperado): void
    {
        $this->assertSame($esperado, $regra->validar($valor, 'Nome'));
    }

    #[Test]
    public function tamanhoMaximoPrecisaSerPositivo(): void
    {
        $this->expectException(LogicException::class);

        new TamanhoMaximo(0);
    }
}
