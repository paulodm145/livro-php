<?php

declare(strict_types=1);

require_once __DIR__ . '/src/utilitarios.php';

// Um verificador simples: compara o resultado com o esperado e mostra OK ou FALHOU
function verificar(string $descricao, mixed $obtido, mixed $esperado): bool
{
    $passou = $obtido === $esperado;
    $marca = $passou ? 'OK     ' : 'FALHOU ';

    echo $marca . $descricao . "\n";

    if (!$passou) {
        echo '       esperado: ' . var_export($esperado, true) . "\n";
        echo '       obtido:   ' . var_export($obtido, true) . "\n";
    }

    return $passou;
}

$resultados = [
    verificar('slug simples', gerarSlug('Olá Mundo'), 'ola-mundo'),
    verificar('slug com pontuação', gerarSlug('PHP 8.6: o que mudou?'), 'php-8-6-o-que-mudou'),
    verificar('slug com acentos', gerarSlug('Ação, Reação e Coração'), 'acao-reacao-e-coracao'),
    verificar('slug com separador', gerarSlug('Meu Post', '_'), 'meu_post'),
    verificar('slug sem sobras', gerarSlug('  --Olá!--  '), 'ola'),
    verificar('resumo curto fica igual', resumirTexto('Texto curto', 50), 'Texto curto'),
    verificar('resumo não corta palavra', resumirTexto('Uma frase um pouco maior que o limite', 20), 'Uma frase um pouco...'),
    verificar('resumo remove HTML', resumirTexto('<p>Olá <b>mundo</b></p>'), 'Olá mundo'),
    verificar('leitura mínima de 1 minuto', tempoDeLeitura('poucas palavras'), 1),
    verificar('leitura de 450 palavras', tempoDeLeitura(str_repeat('palavra ', 450)), 3),
    verificar('data por extenso', formatarData(new DateTimeImmutable('2026-01-15')), '15 de janeiro de 2026'),
    verificar('data em outro padrão', formatarData(new DateTimeImmutable('2026-01-15'), 'dd/MM/yyyy'), '15/01/2026'),
    verificar('moeda', formatarMoeda(1234.5), "R$\u{a0}1.234,50"),
];

$total = count($resultados);
$aprovados = count(array_filter($resultados));

echo "\n$aprovados de $total verificações passaram.\n";
exit($aprovados === $total ? 0 : 1);
