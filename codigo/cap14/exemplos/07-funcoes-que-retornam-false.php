<?php

declare(strict_types=1);

// Muitas funções antigas do PHP não lançam exceções: devolvem false (ou null)
// e guardam o erro em outro lugar. É preciso conferir o retorno.

// 1. json_decode: prefira JSON_THROW_ON_ERROR
$json = <<<JSON
    {
        "titulo": "Exceções",
        "tags": ["php", "erros",]
    }
    JSON;

var_dump(json_decode($json));                           // NULL: mas por quê?
echo 'json_last_error_msg(): ' . json_last_error_msg() . "\n";

try {
    json_decode($json, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $erro) {
    echo "JsonException: {$erro->getMessage()}\n";      // PHP 8.6: linha e coluna do erro
}

// 2. Datas em formato fixo: createFromFormat devolve false
$data = DateTimeImmutable::createFromFormat('!d/m/Y', '31/02/2026');
$avisos = DateTimeImmutable::getLastErrors();
echo "\n31/02/2026 virou " . $data->format('d/m/Y') . ' (avisos: ' . implode(', ', $avisos['warnings'] ?? []) . ")\n";

function dataDoFormulario(string $texto): DateTimeImmutable
{
    $data = DateTimeImmutable::createFromFormat('!d/m/Y', $texto);

    // Rejeita tanto o formato errado (false) quanto datas "ajustadas", como 31/02
    if ($data === false || $data->format('d/m/Y') !== $texto) {
        throw new InvalidArgumentException("Data inválida: $texto");
    }

    return $data;
}

foreach (['10/12/2026', '31/02/2026', '2026-12-10'] as $texto) {
    try {
        echo "$texto → " . dataDoFormulario($texto)->format('Y-m-d') . "\n";
    } catch (InvalidArgumentException $erro) {
        echo "$texto → {$erro->getMessage()}\n";
    }
}

// 3. Expressões regulares: false indica erro, 0 indica "não casou"
$resultado = preg_match('/(a+)+$/', str_repeat('a', 5000) . 'b');
echo "\npreg_match devolveu " . var_export($resultado, true) . ': ' . preg_last_error_msg() . "\n";
