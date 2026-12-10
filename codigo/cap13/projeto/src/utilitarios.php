<?php

declare(strict_types=1);

/**
 * Transforma um texto em um "slug", o trecho de URL amigável.
 * Exemplo: "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
 */
function gerarSlug(string $texto, string $separador = '-'): string
{
    // Remove acentos e passa para minúsculas: "Ação" vira "acao"
    $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);

    // Troca tudo o que não for letra ou número pelo separador
    $slug = preg_replace('/[^a-z0-9]+/', $separador, $semAcentos);

    // Remove separadores sobrando no início e no fim
    return trim($slug, $separador);
}

/**
 * Corta um texto em um limite de caracteres sem quebrar palavras no meio.
 */
function resumirTexto(string $texto, int $limite = 160, string $sufixo = '...'): string
{
    // Remove tags HTML e junta espaços e quebras de linha repetidos
    $limpo = trim(preg_replace('/\s+/', ' ', strip_tags($texto)));

    if (mb_strlen($limpo) <= $limite) {
        return $limpo;
    }

    $cortado = mb_substr($limpo, 0, $limite);
    $ultimoEspaco = mb_strrpos($cortado, ' ');

    if ($ultimoEspaco !== false) {
        $cortado = mb_substr($cortado, 0, $ultimoEspaco);
    }

    // Tira pontuação solta no fim antes de acrescentar o sufixo
    return rtrim($cortado, ' .,;:!?-') . $sufixo;
}

/**
 * Estima o tempo de leitura de um texto, em minutos (no mínimo 1).
 */
function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
{
    $palavras = preg_split('/\s+/', trim(strip_tags($texto)), flags: PREG_SPLIT_NO_EMPTY);

    return max(1, (int) ceil(count($palavras) / $palavrasPorMinuto));
}

/**
 * Formata uma data por extenso em português.
 * O padrão segue a notação da biblioteca ICU: "d 'de' MMMM 'de' y" gera "5 de dezembro de 2026".
 */
function formatarData(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
{
    $formatador = new IntlDateFormatter(
        'pt_BR',
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        $data->getTimezone(),
        pattern: $padrao,
    );

    return $formatador->format($data);
}

/**
 * Formata um valor como moeda brasileira: 1234.5 vira "R$ 1.234,50".
 */
function formatarMoeda(float $valor): string
{
    $formatador = new NumberFormatter('pt_BR', NumberFormatter::CURRENCY);

    return $formatador->formatCurrency($valor, 'BRL');
}
