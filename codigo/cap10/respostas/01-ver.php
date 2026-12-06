<?php

declare(strict_types=1);

// Exercício 1: página de detalhes de um contato (ver.php?id=3).
// Copie para cap10/projeto/public/ver.php e ligue o nome na lista a ela.

require_once __DIR__ . '/../projeto/src/conexao.php';
require_once __DIR__ . '/../projeto/src/web.php';
require_once __DIR__ . '/../projeto/src/contatos.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$contato = $id !== false ? buscarContato(conectar(), $id) : null;

if ($contato === null) {
    http_response_code(404);
    exit('Contato não encontrado.');
}

// timestamptz chega como texto, com o fuso: o DateTimeImmutable entende
$formatar = fn (string $data): string => (new DateTimeImmutable($data))
    ->setTimezone(new DateTimeZone('America/Sao_Paulo'))
    ->format('d/m/Y \à\s H:i');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= e($contato['nome']) ?></title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <h1><?= $contato['favorito'] ? '★ ' : '' ?><?= e($contato['nome']) ?></h1>
    <dl>
        <dt>E-mail</dt><dd><a href="mailto:<?= e($contato['email']) ?>"><?= e($contato['email']) ?></a></dd>
        <dt>Telefone</dt><dd><?= e($contato['telefone'] ?? '—') ?></dd>
        <dt>Empresa</dt><dd><?= e($contato['empresa'] ?? '—') ?></dd>
        <dt>Observações</dt><dd><?= nl2br(e($contato['observacoes'] ?? '—')) ?></dd>
        <dt>Cadastrado em</dt><dd><?= $formatar($contato['criado_em']) ?></dd>
        <dt>Atualizado em</dt><dd><?= $formatar($contato['atualizado_em']) ?></dd>
    </dl>
    <p><a href="form.php?id=<?= $contato['id'] ?>">Editar</a> · <a href="index.php">Voltar</a></p>
</body>
</html>
