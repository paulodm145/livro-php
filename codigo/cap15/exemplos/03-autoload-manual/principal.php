<?php

declare(strict_types=1);

// Um autoloader PSR-4 em poucas linhas: o prefixo App\ corresponde à pasta src/.
// App\Validacao\Validador  →  src/Validacao/Validador.php
spl_autoload_register(function (string $classe): void {
    $prefixo = 'App\\';
    $pasta = __DIR__ . '/src/';

    if (!str_starts_with($classe, $prefixo)) {
        return; // não é nossa: outro autoloader pode cuidar dela
    }

    $relativo = substr($classe, strlen($prefixo));
    $arquivo = $pasta . str_replace('\\', '/', $relativo) . '.php';

    echo "  [autoload] $classe → " . substr($arquivo, strlen(__DIR__) + 1) . "\n";

    if (is_file($arquivo)) {
        require $arquivo;
    }
});

use App\Dominio\Post;
use App\Validacao\Validador;

echo "Antes de usar qualquer classe: nada foi carregado.\n";

$post = new Post('Autoload');          // só agora o PHP procura App\Dominio\Post
$validador = new Validador();          // ...e App\Validacao\Validador
var_dump($validador->tituloValido($post));

$outro = new Post('Ok');               // já carregada: o autoloader não é chamado de novo
var_dump($validador->tituloValido($outro));

var_dump(class_exists('App\Dominio\Comentario')); // tenta carregar e não acha: false, sem erro
