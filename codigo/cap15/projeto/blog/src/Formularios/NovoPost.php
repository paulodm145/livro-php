<?php

declare(strict_types=1);

namespace Blog\Formularios;

use Blog\Dominio\PostStatus;
use Blog\Validacao\Regras\Obrigatorio;
use Blog\Validacao\Regras\Padrao;
use Blog\Validacao\Regras\TamanhoMaximo;
use Blog\Validacao\Regras\TamanhoMinimo;
use Blog\Validacao\Regras\ValorDeEnum;
use Blog\Validacao\Rotulo;

final readonly class NovoPost
{
    public function __construct(
        #[Rotulo('Título')]
        #[Obrigatorio, TamanhoMinimo(3), TamanhoMaximo(200)]
        public string $titulo,

        #[Rotulo('Endereço (slug)')]
        #[Padrao('/^[a-z0-9]+(-[a-z0-9]+)*$/', 'use só letras minúsculas, números e hifens entre as palavras')]
        #[TamanhoMaximo(80)]
        public string $slug,

        #[Rotulo('Conteúdo')]
        #[Obrigatorio, TamanhoMinimo(50)]
        public string $conteudo,

        #[Rotulo('Status')]
        #[Obrigatorio, ValorDeEnum(PostStatus::class)]
        public string $status,
    ) {
    }

    /** @param array<string, mixed> $entrada */
    public static function aPartirDe(array $entrada): self
    {
        $texto = fn (string $campo): string => is_string($entrada[$campo] ?? '') ? trim($entrada[$campo] ?? '') : '';

        return new self(
            titulo: $texto('titulo'),
            slug: $texto('slug'),
            conteudo: $texto('conteudo'),
            status: $texto('status') ?: PostStatus::Rascunho->value,
        );
    }
}
