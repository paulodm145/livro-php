<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Servicos;

use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use Blog\Infra\RelogioFixo;
use Blog\Servicos\PublicacaoDePosts;
use Blog\Testes\Dubles\LoggerEmMemoria;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PublicacaoDePosts::class)]
#[UsesClass(Post::class)]
#[UsesClass(PostStatus::class)]
#[UsesClass(RelogioFixo::class)]
final class PublicacaoDePostsTest extends TestCase
{
    #[Test]
    #[TestDox('Publica com a hora do relógio e registra no log')]
    public function publicaComAHoraDoRelogio(): void
    {
        $relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00'));
        $log = new LoggerEmMemoria();
        $post = new Post('Testes com PHPUnit', 'Conteúdo.', autorId: 1);

        new PublicacaoDePosts($relogio, $log)->publicar($post);

        $this->assertEquals(new DateTimeImmutable('2026-12-20 09:00'), $post->publicadoEm);
        $this->assertSame(['info: Post publicado: Testes com PHPUnit'], $log->mensagens());
    }

    #[Test]
    #[TestDox('Dois posts publicados com intervalo ficam com horas diferentes')]
    public function relogioAvancando(): void
    {
        $relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00'));
        $publicacao = new PublicacaoDePosts($relogio, new LoggerEmMemoria());
        $primeiro = new Post('Primeiro', 'Conteúdo.', autorId: 1);
        $segundo = new Post('Segundo', 'Conteúdo.', autorId: 1);

        $publicacao->publicar($primeiro);
        $relogio->avancar('+90 minutes');
        $publicacao->publicar($segundo);

        $this->assertSame('09:00', $primeiro->publicadoEm->format('H:i'));
        $this->assertSame('10:30', $segundo->publicadoEm->format('H:i'));
    }
}
