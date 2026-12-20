<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

/**
 * Funções de texto do Capítulo 6, agora como métodos estáticos de uma classe.
 * Uma classe pode ser carregada pelo autoload; funções soltas, não.
 */
final class Texto
{
    /**
     * Transforma um texto em um "slug", o trecho de URL amigável.
     * Exemplo: "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
     */
    public static function slug(string $texto, string $separador = '-'): string
    {
        $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);
        $slug = preg_replace('/[^a-z0-9]+/', $separador, $semAcentos);

        return trim($slug, $separador);
    }

    /**
     * Corta um texto em um limite de caracteres sem quebrar palavras no meio.
     */
    public static function resumir(string $texto, int $limite = 160, string $sufixo = '...'): string
    {
        $limpo = self::textoPuro($texto);

        if (mb_strlen($limpo) <= $limite) {
            return $limpo;
        }

        $cortado = mb_substr($limpo, 0, $limite);
        $ultimoEspaco = mb_strrpos($cortado, ' ');

        if ($ultimoEspaco !== false) {
            $cortado = mb_substr($cortado, 0, $ultimoEspaco);
        }

        return rtrim($cortado, ' .,;:!?-') . $sufixo;
    }

    /**
     * Estima o tempo de leitura de um texto, em minutos (no mínimo 1).
     */
    public static function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
    {
        $palavras = preg_split('/\s+/', self::textoPuro($texto), flags: PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($palavras) / $palavrasPorMinuto));
    }

    /**
     * Tira as tags HTML e junta os espaços repetidos em um só.
     * Tags de bloco (parágrafo, título, item de lista...) ganham um espaço antes:
     * assim "<p>Um</p><p>Dois</p>" vira "Um Dois", e não "UmDois".
     * Tags de trecho (<strong>, <a>...) não: "<b>PHP</b>!" continua "PHP!".
     * (Bug encontrado pelos testes do Capítulo 16 e corrigido na versão 1.0.1.)
     */
    private static function textoPuro(string $html): string
    {
        $comEspacos = preg_replace('#<(/?(?:p|div|br|hr|li|ul|ol|h[1-6]|blockquote|pre|tr|td|th|section|article)\b)#i', ' <$1', $html);

        return trim(preg_replace('/\s+/u', ' ', strip_tags($comEspacos)));
    }
}
