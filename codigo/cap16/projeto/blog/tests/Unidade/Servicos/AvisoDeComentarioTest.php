<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Servicos;

use Blog\Dominio\Comentario;
use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use Blog\Dominio\Usuario;
use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use Blog\Servicos\AvisoDeComentario;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AvisoDeComentario::class)]
#[UsesClass(Comentario::class)]
#[UsesClass(Notificacao::class)]
#[UsesClass(Post::class)]
#[UsesClass(PostStatus::class)]
#[UsesClass(Usuario::class)]
final class AvisoDeComentarioTest extends TestCase
{
    private Usuario $autor;
    private Comentario $comentario;

    protected function setUp(): void
    {
        $this->autor = Usuario::cadastrar('Paulo', 'paulo@exemplo.com', 'uma senha bem comprida');
        $this->comentario = new Comentario(
            postId: 1,
            autor: 'Ana',
            texto: 'Adorei o capítulo sobre testes!',
            recebidoEm: new DateTimeImmutable('2026-12-20 14:32'),
        );
    }

    #[Test]
    #[TestDox('Avisa o autor de um post publicado, com o link para os comentários')]
    public function avisaOAutor(): void
    {
        $post = new Post('Testes com PHPUnit', 'Conteúdo.', autorId: 1);
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->once())
            ->method('enviar')
            ->with($this->callback(function (Notificacao $notificacao): bool {
                // O callback confere a notificação por dentro; cada assert explica o que falhou
                $this->assertSame('paulo@exemplo.com', $notificacao->destinatario);
                $this->assertSame('Novo comentário em "Testes com PHPUnit"', $notificacao->assunto);
                $this->assertSame('Ana escreveu: Adorei o capítulo sobre testes!', $notificacao->mensagem);
                $this->assertSame('https://blog.exemplo/testes-com-phpunit#comentarios', $notificacao->link);

                return true;
            }));

        $aviso = new AvisoDeComentario($notificador, 'https://blog.exemplo');

        $this->assertTrue($aviso->avisar($post, $this->autor, $this->comentario));
    }

    #[Test]
    #[TestDox('Não avisa nada quando o post ainda é rascunho')]
    public function rascunhoNaoAvisa(): void
    {
        $rascunho = new Post('Ainda não saiu', 'Conteúdo.', autorId: 1);

        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->never())->method('enviar');

        $aviso = new AvisoDeComentario($notificador, 'https://blog.exemplo');

        $this->assertFalse($aviso->avisar($rascunho, $this->autor, $this->comentario));
    }
}
