<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Validacao;

use Blog\Formularios\NovoComentario;
use Blog\Validacao\DadosInvalidos;
use Blog\Validacao\Regras\Email;
use Blog\Validacao\Regras\Obrigatorio;
use Blog\Validacao\Regras\TamanhoMaximo;
use Blog\Validacao\Regras\TamanhoMinimo;
use Blog\Validacao\Regras\Url;
use Blog\Validacao\Rotulo;
use Blog\Validacao\Validador;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Validador::class)]
#[CoversClass(DadosInvalidos::class)]
#[UsesClass(NovoComentario::class)]
#[UsesClass(Obrigatorio::class)]
#[UsesClass(Email::class)]
#[UsesClass(TamanhoMaximo::class)]
#[UsesClass(TamanhoMinimo::class)]
#[UsesClass(Url::class)]
#[UsesClass(Rotulo::class)]
final class ValidadorTest extends TestCase
{
    private Validador $validador;

    protected function setUp(): void
    {
        $this->validador = new Validador();
    }

    private function comentario(array $alteracoes = []): NovoComentario
    {
        return new NovoComentario(...[
            'autor' => 'Ana',
            'email' => 'ana@exemplo.com',
            'site' => '',
            'texto' => 'Ótimo capítulo!',
            ...$alteracoes,
        ]);
    }

    #[Test]
    #[TestDox('Um comentário correto passa sem erros')]
    public function comentarioValido(): void
    {
        $this->validador->validar($this->comentario());

        $this->addToAssertionCount(1); // chegar aqui sem exceção já é o resultado esperado
    }

    #[Test]
    #[TestDox('Campo opcional vazio não é validado pelas outras regras')]
    public function campoOpcionalVazio(): void
    {
        $this->validador->validar($this->comentario(['site' => '']));

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[TestDox('Junta os erros de todos os campos, com o rótulo de cada um')]
    public function juntaTodosOsErros(): void
    {
        try {
            $this->validador->validar($this->comentario(['autor' => '', 'email' => 'ana', 'texto' => 'Oi']));
            $this->fail('Deveria ter lançado DadosInvalidos.');
        } catch (DadosInvalidos $erros) {
            $this->assertSame(['autor', 'email', 'texto'], array_keys($erros->erros));
            $this->assertSame('Preencha o campo Nome.', $erros->primeiroErro('autor'));
            $this->assertSame('E-mail precisa ser um e-mail válido.', $erros->primeiroErro('email'));
            $this->assertStringContainsString('Comentário', $erros->primeiroErro('texto'));
            $this->assertCount(3, $erros);
            $this->assertFalse($erros->temErro('site'));
        }
    }

    #[Test]
    #[TestDox('Um campo pode ter mais de um erro')]
    public function maisDeUmErroNoMesmoCampo(): void
    {
        $email = str_repeat('a', 200) . '@@exemplo';

        try {
            $this->validador->validar($this->comentario(['email' => $email]));
            $this->fail('Deveria ter lançado DadosInvalidos.');
        } catch (DadosInvalidos $erros) {
            $this->assertCount(2, $erros->erros['email']);
        }
    }

    #[Test]
    #[TestDox('Funciona com qualquer classe, até uma classe anônima')]
    public function classeAnonima(): void
    {
        $dados = new class ('') {
            public function __construct(
                #[Rotulo('Apelido')]
                #[Obrigatorio]
                public string $apelido,
            ) {
            }
        };

        $this->expectException(DadosInvalidos::class);
        $this->expectExceptionMessageIsOrContains('apelido');

        $this->validador->validar($dados);
    }
}
