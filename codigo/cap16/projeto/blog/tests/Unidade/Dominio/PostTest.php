<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Dominio;

use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ValueError;

#[CoversClass(Post::class)]
#[CoversClass(PostStatus::class)]
final class PostTest extends TestCase
{
    private function novoPost(string $titulo = 'Testes com PHPUnit'): Post
    {
        return new Post($titulo, 'Um texto qualquer sobre testes automatizados.', autorId: 1);
    }

    #[Test]
    #[TestDox('Um post novo nasce como rascunho e com o slug gerado do título')]
    public function nasceComoRascunho(): void
    {
        $post = $this->novoPost();

        $this->assertSame(PostStatus::Rascunho, $post->status);
        $this->assertSame('testes-com-phpunit', $post->slug);
        $this->assertNull($post->publicadoEm);
        $this->assertFalse($post->estaPublicado);
    }

    #[Test]
    #[TestDox('Recusa título inválido')]
    #[TestWith([''], 'vazio')]
    #[TestWith(['    '], 'só espaços')]
    #[TestWith(['muito longo'], 'mais de 200 caracteres')]
    public function recusaTituloInvalido(string $titulo): void
    {
        $titulo = $titulo === 'muito longo' ? str_repeat('a', 201) : $titulo;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('de 1 a 200 caracteres');

        $this->novoPost($titulo);
    }

    #[Test]
    #[TestDox('Publicar grava a data e publicar de novo não muda a data original')]
    public function publicarGuardaAPrimeiraData(): void
    {
        $post = $this->novoPost();
        $primeira = new DateTimeImmutable('2026-12-20 09:00');

        $post->publicar($primeira);
        $post->publicar(new DateTimeImmutable('2026-12-21 10:00'));

        $this->assertTrue($post->estaPublicado);
        $this->assertSame($primeira, $post->publicadoEm);
    }

    #[Test]
    #[TestDox('Enquanto é rascunho, editar o título muda o slug')]
    public function editarRascunhoMudaOSlug(): void
    {
        $post = $this->novoPost();

        $post->editar('Testes de unidade', 'Outro conteúdo.');

        $this->assertSame('testes-de-unidade', $post->slug);
    }

    #[Test]
    #[TestDox('Depois de publicado, o slug não muda, para não quebrar links')]
    public function editarPublicadoMantemOSlug(): void
    {
        $post = $this->novoPost();
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $post->editar('Testes de unidade', 'Outro conteúdo.');

        $this->assertSame('Testes de unidade', $post->titulo);
        $this->assertSame('testes-com-phpunit', $post->slug);
    }

    #[Test]
    #[TestDox('Voltar para rascunho apaga a data de publicação')]
    public function voltarParaRascunho(): void
    {
        $post = $this->novoPost();
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $post->voltarParaRascunho();

        $this->assertSame(PostStatus::Rascunho, $post->status);
        $this->assertNull($post->publicadoEm);
    }

    #[Test]
    #[TestDox('Resumo e tempo de leitura são calculados a partir do conteúdo')]
    public function propriedadesVirtuais(): void
    {
        $post = new Post('Longo', str_repeat('palavra ', 450), autorId: 1);

        $this->assertSame(3, $post->minutosDeLeitura);
        $this->assertLessThanOrEqual(123, mb_strlen($post->resumo)); // 120 + "..."
        $this->assertStringEndsWith('...', $post->resumo);
    }

    #[Test]
    #[TestDox('Reconstitui um post a partir de uma linha do banco')]
    public function reconstituir(): void
    {
        $post = Post::reconstituir([
            'id' => 7, 'titulo' => 'Do banco', 'conteudo' => 'Texto.', 'autor_id' => 1,
            'slug' => 'do-banco', 'status' => 'publicado', 'publicado_em' => '2026-12-01 08:00:00-03',
        ]);

        $this->assertSame(7, $post->id);
        $this->assertTrue($post->estaPublicado);
        $this->assertSame('2026-12-01', $post->publicadoEm->format('Y-m-d'));
    }

    #[Test]
    #[TestDox('Um status desconhecido no banco gera ValueError')]
    public function statusDesconhecido(): void
    {
        $this->expectException(ValueError::class);

        Post::reconstituir([
            'id' => 7, 'titulo' => 'Do banco', 'conteudo' => 'Texto.', 'autor_id' => 1,
            'slug' => 'do-banco', 'status' => 'arquivado', 'publicado_em' => null,
        ]);
    }
}
