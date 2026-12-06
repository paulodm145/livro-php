<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contato.php';
require_once __DIR__ . '/../src/mensagens.php';

const ARQUIVO_MENSAGENS = __DIR__ . '/../storage/mensagens.json';

// As mais recentes primeiro
$mensagens = array_reverse(lerMensagens(ARQUIVO_MENSAGENS));

// Filtro opcional por assunto, vindo da URL: mensagens.php?assunto=duvida
$assunto = $_GET['assunto'] ?? '';

if (array_key_exists($assunto, ASSUNTOS)) {
    $mensagens = array_filter($mensagens, fn (array $m): bool => $m['assunto'] === $assunto);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mensagens recebidas</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        table { border-collapse: collapse; width: 100%; font-size: .95rem; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: #f4f4f4; }
        nav a { margin-right: 1rem; }
        .vazio { color: #666; }
    </style>
</head>
<body>
    <h1>Mensagens recebidas (<?= count($mensagens) ?>)</h1>

    <nav>
        <a href="mensagens.php">Todas</a>
        <?php foreach (ASSUNTOS as $valor => $rotulo): ?>
            <a href="?assunto=<?= e($valor) ?>"><?= e($rotulo) ?></a>
        <?php endforeach; ?>
        <a href="exportar.php">⬇ Exportar CSV</a>
    </nav>

    <?php if ($mensagens === []): ?>
        <p class="vazio">Nenhuma mensagem por aqui.</p>
    <?php else: ?>
        <table>
            <tr><th>#</th><th>Recebida em</th><th>De</th><th>Assunto</th><th>Mensagem</th><th>Anexo</th></tr>
            <?php foreach ($mensagens as $m): ?>
                <tr>
                    <td><?= $m['id'] ?></td>
                    <td><?= e(formatarRecebimento($m['recebidaEm'])) ?></td>
                    <td><?= e($m['nome']) ?><br><small><?= e($m['email']) ?></small></td>
                    <td><?= e(ASSUNTOS[$m['assunto']] ?? $m['assunto']) ?></td>
                    <td><?= e(mb_strimwidth($m['mensagem'], 0, 80, '…')) ?></td>
                    <td><?= $m['anexo'] !== null ? '📎' : '' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
