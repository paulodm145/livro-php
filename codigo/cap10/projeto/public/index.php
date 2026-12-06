<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();
$pdo = conectar();

// Busca e página vêm da URL: index.php?busca=ana&pagina=2
$busca = trim($_GET['busca'] ?? '');
$total = contarContatos($pdo, $busca);
$totalDePaginas = max(1, (int) ceil($total / CONTATOS_POR_PAGINA));
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$pagina = min(max(1, $pagina), $totalDePaginas);

$contatos = listarContatos($pdo, $busca, $pagina);
$flash = lerFlash();

// Monta o link de uma página mantendo a busca
$linkDaPagina = fn (int $numero): string => '?' . http_build_query(['busca' => $busca, 'pagina' => $numero]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agenda de contatos</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <h1>Agenda de contatos <a class="botao" href="form.php">+ Novo contato</a></h1>

    <?php if ($flash !== null): ?>
        <p class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif; ?>

    <form class="busca" method="get">
        <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar por nome, e-mail ou empresa">
        <button class="botao secundario">Buscar</button>
    </form>

    <?php if ($contatos === []): ?>
        <p class="vazio">Nenhum contato encontrado.</p>
    <?php else: ?>
        <table>
            <tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Empresa</th><th></th></tr>
            <?php foreach ($contatos as $contato): ?>
                <tr>
                    <td><?= $contato['favorito'] ? '<span class="estrela">★</span> ' : '' ?><?= e($contato['nome']) ?></td>
                    <td><?= e($contato['email']) ?></td>
                    <td><?= e($contato['telefone']) ?></td>
                    <td><?= e($contato['empresa']) ?></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $contato['id'] ?>">Editar</a>
                        <form method="post" action="excluir.php">
                            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                            <input type="hidden" name="id" value="<?= $contato['id'] ?>">
                            <button class="botao perigo" onclick="return confirm('Excluir este contato?')">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <nav class="paginacao">
            <span><?= $total ?> contato(s) · página</span>
            <?php for ($numero = 1; $numero <= $totalDePaginas; $numero++): ?>
                <?php if ($numero === $pagina): ?>
                    <span class="atual"><?= $numero ?></span>
                <?php else: ?>
                    <a href="<?= e($linkDaPagina($numero)) ?>"><?= $numero ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</body>
</html>
