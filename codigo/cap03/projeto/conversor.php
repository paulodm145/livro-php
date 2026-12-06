<?php

declare(strict_types=1);

// Fatores de conversão
const KM_PARA_MILHAS = 0.621371;
const METROS_PARA_PES = 3.28084;
const KG_PARA_LIBRAS = 2.20462;
const LITROS_PARA_GALOES = 0.264172;
const ZERO_ABSOLUTO_CELSIUS = -273.15;

echo "=== Conversor de unidades ===\n\n";

// 1. Lê o valor digitado. Aceita vírgula ou ponto como separador decimal.
$entrada = readline('Digite um valor: ');
$entrada = str_replace(',', '.', trim((string) $entrada));

if (!is_numeric($entrada)) {
    echo "\"$entrada\" não é um número válido.\n";
    exit(1);
}

$valor = (float) $entrada;

// 2. Faz as conversões
$milhas = $valor * KM_PARA_MILHAS;
$pes = $valor * METROS_PARA_PES;
$libras = $valor * KG_PARA_LIBRAS;
$galoes = $valor * LITROS_PARA_GALOES;
$fahrenheit = $valor * 9 / 5 + 32;
$kelvin = $valor - ZERO_ABSOLUTO_CELSIUS;

// 3. Formata os números no padrão brasileiro: 1.234,56
$valorBr = number_format($valor, 2, ',', '.');
$milhasBr = number_format($milhas, 2, ',', '.');
$pesBr = number_format($pes, 2, ',', '.');
$librasBr = number_format($libras, 2, ',', '.');
$galoesBr = number_format($galoes, 2, ',', '.');
$fahrenheitBr = number_format($fahrenheit, 2, ',', '.');
$kelvinBr = number_format($kelvin, 2, ',', '.');

// 4. Mostra o resultado
echo <<<RESULTADO

    Distância:    $valorBr km  =  $milhasBr milhas
    Comprimento:  $valorBr m   =  $pesBr pés
    Massa:        $valorBr kg  =  $librasBr libras
    Volume:       $valorBr L   =  $galoesBr galões (EUA)
    Temperatura:  $valorBr °C  =  $fahrenheitBr °F  =  $kelvinBr K

    RESULTADO;

// 5. Um aviso, usando o operador ternário
$aviso = $valor < ZERO_ABSOLUTO_CELSIUS
    ? "Atenção: $valorBr °C está abaixo do zero absoluto, o que é fisicamente impossível."
    : 'A temperatura está acima do zero absoluto.';

echo PHP_EOL . $aviso . PHP_EOL;
