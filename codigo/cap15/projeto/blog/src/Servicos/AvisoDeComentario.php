<?php

declare(strict_types=1);

namespace Blog\Servicos;

use Blog\Dominio\Comentario;
use Blog\Dominio\Post;
use Blog\Dominio\Usuario;
use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use LivroPhp\Utilitarios\Texto;

/**
 * Serviço que avisa o autor de um post quando chega um comentário.
 * Ele depende da interface Notificador, e não de um canal específico.
 */
final class AvisoDeComentario
{
    public function __construct(
        private Notificador $notificador,
        private string $enderecoDoBlog,
    ) {
    }

    /**
     * Devolve true se a notificação foi enviada.
     */
    public function avisar(Post $post, Usuario $autor, Comentario $comentario): bool
    {
        // Rascunhos não recebem comentários públicos: nada a avisar
        if (!$post->estaPublicado) {
            return false;
        }

        $this->notificador->enviar(new Notificacao(
            destinatario: $autor->email,
            assunto: "Novo comentário em \"{$post->titulo}\"",
            mensagem: "{$comentario->autor} escreveu: " . Texto::resumir($comentario->texto, 80),
            link: "{$this->enderecoDoBlog}/{$post->slug}#comentarios",
            criadaEm: $comentario->recebidoEm,
        ));

        return true;
    }
}
