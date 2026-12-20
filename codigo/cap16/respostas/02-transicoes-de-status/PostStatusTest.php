<?php

declare(strict_types=1);

// Exercício 2: copie para projeto/blog/tests/Unidade/Dominio/ e rode composer test.

namespace Blog\Testes\Unidade\Dominio;

use Blog\Dominio\PostStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(PostStatus::class)]
final class PostStatusTest extends TestCase
{
    /**
     * A tabela de transições permitidas, escrita à mão: é a especificação.
     */
    private const array PERMITIDAS = [
        'rascunho' => ['publicado'],
        'publicado' => ['rascunho'],
    ];

    /**
     * Gera TODAS as combinações de/para a partir de cases(): se alguém criar um
     * caso novo no enum (Arquivado, por exemplo), os testes novos aparecem sozinhos
     * e falham até a tabela PERMITIDAS ser atualizada.
     *
     * @return iterable<string, array{PostStatus, PostStatus, bool}>
     */
    public static function combinacoes(): iterable
    {
        foreach (PostStatus::cases() as $de) {
            foreach (PostStatus::cases() as $para) {
                $permitida = in_array($para->value, self::PERMITIDAS[$de->value] ?? [], true);
                yield "{$de->value} → {$para->value}" => [$de, $para, $permitida];
            }
        }
    }

    #[Test]
    #[DataProvider('combinacoes')]
    #[TestDox('De $de para $para: permitido = $permitida')]
    public function transicoes(PostStatus $de, PostStatus $para, bool $permitida): void
    {
        $this->assertSame($permitida, $de->podeIrPara($para));
    }

    #[Test]
    public function opcoesParaOSelect(): void
    {
        $this->assertSame(['rascunho' => 'Em rascunho', 'publicado' => 'Publicado'], PostStatus::opcoes());
    }
}
