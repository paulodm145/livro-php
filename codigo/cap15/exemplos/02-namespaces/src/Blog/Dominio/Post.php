<?php

declare(strict_types=1);

namespace Blog\Dominio;

// Dentro do mesmo namespace, não é preciso "use": Comentario é Blog\Dominio\Comentario
final class Post
{
    /** @var list<Comentario> */
    public private(set) array $comentarios = [];

    public const int LIMITE_DE_COMENTARIOS = 100;

    public function __construct(
        public string $titulo,
    ) {
    }

    public function comentar(string $texto): Comentario
    {
        if (\count($this->comentarios) >= self::LIMITE_DE_COMENTARIOS) {
            // Classe do PHP dentro de um namespace: barra no início (ou "use LogicException")
            throw new \LogicException('Comentários encerrados.');
        }

        return $this->comentarios[] = new Comentario($texto);
    }
}
