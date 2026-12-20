<?php

declare(strict_types=1);

namespace Blog\Dominio;

/**
 * Os estados de um post. O valor (string) é o que fica gravado na coluna posts.status.
 */
enum PostStatus: string
{
    case Rascunho = 'rascunho';
    case Publicado = 'publicado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'em rascunho',
            self::Publicado => 'publicado',
        };
    }

    public function podeIrPara(self $novo): bool
    {
        return match ($this) {
            self::Rascunho => $novo === self::Publicado,
            self::Publicado => $novo === self::Rascunho,
        };
    }

    /** @return array<string, string> valor => rótulo, pronto para um <select> */
    public static function opcoes(): array
    {
        return array_column(
            array_map(fn (self $s) => [$s->value, ucfirst($s->rotulo())], self::cases()),
            1,
            0,
        );
    }
}
