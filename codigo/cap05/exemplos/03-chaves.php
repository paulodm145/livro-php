<?php

declare(strict_types=1);

$usuario = ['nome' => 'Bia', 'email' => 'bia@exemplo.com', 'telefone' => null];

// Chave que não existe: aviso + null
// echo $usuario['cidade'];

// Valor padrão com ??
echo ($usuario['cidade'] ?? 'Cidade não informada') . "\n";

// isset: a chave existe e o valor não é null
var_dump(isset($usuario['email']));
var_dump(isset($usuario['telefone']));

// array_key_exists: a chave existe, mesmo com valor null
var_dump(array_key_exists('telefone', $usuario));

// Primeira e última chave, primeiro e último valor
echo array_key_first($usuario) . "\n";
echo array_key_last($usuario) . "\n";
echo array_first($usuario) . "\n";
var_dump(array_last($usuario));

// Lista ou não?
var_dump(array_is_list(['a', 'b', 'c']));
var_dump(array_is_list([1 => 'a', 2 => 'b']));
