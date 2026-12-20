<?php

declare(strict_types=1);

namespace Blog\Formularios;

use Blog\Validacao\Regras\Email;
use Blog\Validacao\Regras\Obrigatorio;
use Blog\Validacao\Regras\TamanhoMaximo;
use Blog\Validacao\Regras\TamanhoMinimo;
use Blog\Validacao\Regras\Url;
use Blog\Validacao\Rotulo;

/**
 * Os dados do formulário de comentário, já com as regras de cada campo.
 */
final readonly class NovoComentario
{
    public function __construct(
        #[Rotulo('Nome')]
        #[Obrigatorio, TamanhoMaximo(100)]
        public string $autor,

        #[Rotulo('E-mail')]
        #[Obrigatorio, Email, TamanhoMaximo(200)]
        public string $email,

        #[Rotulo('Site')]
        #[Url, TamanhoMaximo(200)]
        public string $site,

        #[Rotulo('Comentário')]
        #[Obrigatorio, TamanhoMinimo(3), TamanhoMaximo(2000)]
        public string $texto,
    ) {
    }

    /**
     * Cria a partir de $_POST. Campos ausentes viram texto vazio; arrays (campo[]=...) são recusados.
     *
     * @param array<string, mixed> $entrada
     */
    public static function aPartirDe(array $entrada): self
    {
        $texto = fn (string $campo): string => is_string($entrada[$campo] ?? '') ? trim($entrada[$campo] ?? '') : '';

        return new self(
            autor: $texto('autor'),
            email: mb_strtolower($texto('email')),
            site: $texto('site'),
            texto: $texto('texto'),
        );
    }
}
