<?php

declare(strict_types=1);

/*
 * Exercício 2: marcar e desmarcar favorito com um clique.
 * Copie para cap10/projeto/public/favoritar.php e, na lista, troque a estrela por:
 *
 *   <form method="post" action="favoritar.php">
 *       <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
 *       <input type="hidden" name="id" value="<?= $contato['id'] ?>">
 *       <button><?= $contato['favorito'] ? '★' : '☆' ?></button>
 *   </form>
 *
 * (Dentro de um comentário de linha, //, um ?> encerraria o PHP;
 * em um comentário de bloco como este, não.)
 */

require_once __DIR__ . '/../projeto/src/conexao.php';
require_once __DIR__ . '/../projeto/src/web.php';

iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Requisição inválida.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

// Um único UPDATE inverte o valor e devolve como ficou: sem SELECT antes,
// e sem risco de dois cliques ao mesmo tempo se atrapalharem
$consulta = conectar()->prepare(
    'UPDATE contatos SET favorito = NOT favorito, atualizado_em = now()
      WHERE id = :id
  RETURNING nome, favorito'
);
$consulta->execute(['id' => $id === false ? 0 : $id]);
$contato = $consulta->fetch();

if ($contato === false) {
    definirFlash('erro', 'Esse contato não existe mais.');
} else {
    $situacao = $contato['favorito'] ? 'agora é favorito' : 'saiu dos favoritos';
    definirFlash('sucesso', "{$contato['nome']} $situacao.");
}

redirecionar('index.php');
