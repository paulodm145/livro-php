<?php

declare(strict_types=1);

require_once __DIR__ . '/src/utilitarios.php';

$titulo = 'Ação & Reação: 10 dicas de PHP 8.6!';
$conteudo = <<<HTML
    <p>O PHP 8.6 chegou com <strong>aplicação parcial de funções</strong>, um recurso que
    combina muito bem com o operador pipe do PHP 8.5.</p>
    <p>Neste post, você vai ver exemplos práticos de cada novidade e entender quando
    vale a pena usá-las no dia a dia.</p>
    HTML;
$publicadoEm = new DateTimeImmutable('2026-12-05 14:30', new DateTimeZone('America/Sao_Paulo'));

echo 'Slug: ' . gerarSlug($titulo) . "\n";
echo 'Resumo: ' . resumirTexto($conteudo, 80) . "\n";
echo 'Leitura: ' . tempoDeLeitura($conteudo) . " min\n";
echo 'Publicado em: ' . formatarData($publicadoEm) . "\n";
echo 'Data curta: ' . formatarData($publicadoEm, 'dd/MM/yyyy HH:mm') . "\n";
echo 'Dia da semana: ' . formatarData($publicadoEm, 'EEEE') . "\n";
echo 'Preço do curso: ' . formatarMoeda(1234.5) . "\n";

// As funções combinam bem com o pipe e a aplicação parcial
$urlDoPost = $titulo
    |> gerarSlug(...)
    |> sprintf('https://meublog.dev/posts/%s', ?);

echo "URL: $urlDoPost\n";
