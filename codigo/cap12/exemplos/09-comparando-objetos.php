<?php

declare(strict_types=1);

final readonly class Email
{
    public function __construct(
        public string $endereco,
    ) {
    }
}

$a = new Email('ana@exemplo.com');
$b = new Email('ana@exemplo.com');
$c = $a;

// == compara a classe e os valores das propriedades
var_dump($a == $b);  // mesmos valores
// === compara a identidade: é o mesmo objeto?
var_dump($a === $b); // objetos diferentes
var_dump($a === $c); // a mesma instância

// Cada objeto vivo tem um número de identificação
echo spl_object_id($a) . ' ' . spl_object_id($b) . ' ' . spl_object_id($c) . "\n";
