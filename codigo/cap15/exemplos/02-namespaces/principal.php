<?php

declare(strict_types=1);

// Sem autoload ainda: incluímos os arquivos à mão (a Seção 15.2 resolve isso)
require_once __DIR__ . '/src/Blog/Dominio/Comentario.php';
require_once __DIR__ . '/src/Blog/Dominio/Post.php';
require_once __DIR__ . '/src/Blog/funcoes.php';
require_once __DIR__ . '/src/Loja/Comentario.php';

use Blog\Dominio\Post;
use Blog\Dominio\Comentario;                       // importa a classe
use Loja\Comentario as AvaliacaoDeProduto;         // importa com outro nome (apelido)
use function Blog\saudacao;                        // importa uma função
use const Blog\VERSAO;                             // importa uma constante

$post = new Post('Namespaces no PHP');
$comentario = $post->comentar('Agora entendi!');
$avaliacao = new AvaliacaoDeProduto('Livro de PHP', 5);

echo saudacao('Ana') . "\n";
echo 'Versão: ' . VERSAO . "\n\n";

// ::class devolve o nome completo, sem precisar criar objeto
echo Post::class . "\n";
echo $comentario::class . "\n";
echo $avaliacao::class . "\n";
echo AvaliacaoDeProduto::class . "\n\n";

var_dump($comentario instanceof Comentario, $avaliacao instanceof Comentario);

// O nome completo (com a barra inicial) funciona em qualquer lugar, sem "use"
$outro = new \Blog\Dominio\Comentario('Nome completo');
echo "\n" . get_debug_type($outro) . "\n";

// Este arquivo não declara namespace: strtoupper é a do PHP
echo strtoupper('global') . ' / ' . \Blog\strtoupper('do blog') . "\n";
