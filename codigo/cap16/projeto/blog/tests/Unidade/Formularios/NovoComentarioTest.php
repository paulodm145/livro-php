<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Formularios;

use Blog\Formularios\NovoComentario;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(NovoComentario::class)]
final class NovoComentarioTest extends TestCase
{
    #[Test]
    #[TestDox('Limpa os espaços e deixa o e-mail em minúsculas')]
    public function limpaOsDados(): void
    {
        $comentario = NovoComentario::aPartirDe([
            'autor' => '  Ana  ',
            'email' => ' ANA@Exemplo.COM ',
            'texto' => "Ótimo!\n",
        ]);

        $this->assertSame('Ana', $comentario->autor);
        $this->assertSame('ana@exemplo.com', $comentario->email);
        $this->assertSame('', $comentario->site); // campo ausente vira texto vazio
        $this->assertSame('Ótimo!', $comentario->texto);
    }

    #[Test]
    #[TestDox('Recusa arrays enviados como campo[]=... (vira texto vazio)')]
    public function recusaArrays(): void
    {
        $comentario = NovoComentario::aPartirDe(['autor' => ['Ana', 'Bruno'], 'texto' => 'Oi']);

        $this->assertSame('', $comentario->autor);
    }
}
