<?php

declare(strict_types=1);

// Exercício 5 (desafio): busca por texto e paginação na lista de mensagens
// Rode com: php -S 0.0.0.0:8000 -t cap08 e abra /respostas/05-mensagens-paginadas.php

require_once __DIR__ . '/../projeto/src/web.php';
require_once __DIR__ . '/../projeto/src/contato.php';
require_once __DIR__ . '/../projeto/src/mensagens.php';

const ARQUIVO_MENSAGENS = __DIR__ . '/../projeto/storage/mensagens.json';
const POR_PAGINA = 5;

$busca = trim((string) ($_GET['busca'] ?? ''));
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

$mensagens = array_reverse(lerMensagens(ARQUIVO_MENSAGENS));

if ($busca !== '') {
    $mensagens = array_values(array_filter(
        $mensagens,
        fn (array $m): bool => mb_stripos($m['nome'] . ' ' . $m['email'] . ' ' . $m['mensagem'], $busca) !== false,
    ));
}

$total = count($mensagens);
$totalDePaginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina = min($pagina, $totalDePaginas);
$daPagina = array_slice($mensagens, ($pagina - 1) * POR_PAGINA, POR_PAGINA);

function linkDaPagina(int $numero, string $busca): string
{
    return '?' . http_build_query(['busca' => $busca, 'pagina' => $numero]);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Mensagens</title>
</head>
<body>
    <form method="get">
        <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar...">
        <button>Buscar</button>
    </form>

    <p><?= $total ?> mensagem(ns) encontrada(s). Página <?= $pagina ?> de <?= $totalDePaginas ?>.</p>

    <ul>
        <?php foreach ($daPagina as $m): ?>
            <li>#<?= $m['id'] ?> <?= e(formatarRecebimento($m['recebidaEm'])) ?>, <?= e($m['nome']) ?>: <?= e($m['mensagem']) ?></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($pagina > 1): ?><a href="<?= e(linkDaPagina($pagina - 1, $busca)) ?>">« Anterior</a><?php endif; ?>
    <?php if ($pagina < $totalDePaginas): ?><a href="<?= e(linkDaPagina($pagina + 1, $busca)) ?>">Próxima »</a><?php endif; ?>
</body>
</html>
