<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

use DateTimeInterface;

// Atalhos com os mesmos nomes do Capítulo 6, para quem já usava as funções.
// Funções não são carregadas pelo autoload PSR-4: por isso, o composer.json
// lista este arquivo em "autoload.files", e ele é incluído em toda execução.

function gerarSlug(string $texto, string $separador = '-'): string
{
    return Texto::slug($texto, $separador);
}

function resumirTexto(string $texto, int $limite = 160, string $sufixo = '...'): string
{
    return Texto::resumir($texto, $limite, $sufixo);
}

function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
{
    return Texto::tempoDeLeitura($texto, $palavrasPorMinuto);
}

function formatarData(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
{
    return new Formatador()->data($data, $padrao);
}

function formatarMoeda(float $valor): string
{
    return new Formatador()->moeda($valor);
}
