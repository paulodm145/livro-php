<?php

declare(strict_types=1);

require_once __DIR__ . '/acervo.php';

$livro = new Livro('Vidas Secas');
$revista = new Revista('Ciência Hoje', 412);

echo $livro->descricao() . "\n";
echo $revista->descricao() . "\n";

var_dump($revista instanceof Revista, $revista instanceof ItemDoAcervo, $revista instanceof Livro);
