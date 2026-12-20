<?php

declare(strict_types=1);

// Exercício 1: copie para projeto/blog/tests/Unidade/Dominio/ e rode composer test.

namespace Blog\Testes\Unidade\Dominio;

use Blog\Dominio\Usuario;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Usuario::class)]
final class UsuarioTest extends TestCase
{
    private const string SENHA = 'senha-de-teste-123';

    private function usuario(): Usuario
    {
        return Usuario::cadastrar('Ana Souza', '  Ana@Exemplo.COM ', self::SENHA);
    }

    #[Test]
    #[TestDox('Cadastra como autor, com o e-mail limpo e em minúsculas')]
    public function cadastroBasico(): void
    {
        $ana = $this->usuario();

        $this->assertSame('ana@exemplo.com', $ana->email);
        $this->assertSame(Usuario::PAPEL_AUTOR, $ana->papel);
        $this->assertFalse($ana->ehAdmin);
        $this->assertNull($ana->id);
    }

    #[Test]
    #[TestDox('Confere a senha certa e recusa a errada')]
    public function confereSenha(): void
    {
        $ana = $this->usuario();

        $this->assertTrue($ana->confereSenha(self::SENHA));
        $this->assertFalse($ana->confereSenha('outra-senha-qualquer'));
    }

    #[Test]
    #[TestDox('Recusa dados inválidos')]
    #[TestWith(['', 'ana@exemplo.com', self::SENHA], 'nome vazio')]
    #[TestWith(['Ana', 'ana@', self::SENHA], 'e-mail inválido')]
    #[TestWith(['Ana', 'ana@exemplo.com', 'curta'], 'senha curta')]
    public function recusaDadosInvalidos(string $nome, string $email, string $senha): void
    {
        $this->expectException(InvalidArgumentException::class);

        Usuario::cadastrar($nome, $email, $senha);
    }

    #[Test]
    #[TestDox('Trocar a senha exige a senha atual')]
    public function trocarSenha(): void
    {
        $ana = $this->usuario();

        $ana->trocarSenha(self::SENHA, 'uma-senha-nova-456');

        $this->assertTrue($ana->confereSenha('uma-senha-nova-456'));
        $this->assertFalse($ana->confereSenha(self::SENHA));

        $this->expectExceptionObject(new InvalidArgumentException('A senha atual não confere.'));
        $ana->trocarSenha('chute-errado-000', 'mais-uma-senha-789');
    }

    #[Test]
    #[TestDox('Promover a admin muda o papel e a propriedade virtual ehAdmin')]
    public function promover(): void
    {
        $ana = $this->usuario();

        $ana->promoverAAdmin();

        $this->assertSame(Usuario::PAPEL_ADMIN, $ana->papel);
        $this->assertTrue($ana->ehAdmin);
    }

    #[Test]
    #[TestDox('O id só pode ser atribuído uma vez')]
    public function idUmaVezSo(): void
    {
        $ana = $this->usuario();
        $ana->atribuirId(10);

        $this->expectException(LogicException::class);

        $ana->atribuirId(11);
    }

    #[Test]
    #[TestDox('var_dump e print_r não mostram o hash da senha')]
    public function escondeOHash(): void
    {
        $saida = print_r($this->usuario(), true);

        $this->assertStringContainsString('ana@exemplo.com', $saida);
        $this->assertStringNotContainsString('senhaHash', $saida);
        $this->assertStringNotContainsString('$2y$', $saida); // começo de um hash bcrypt
    }
}
