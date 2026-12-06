<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();

// Excluir muda dados: só aceita POST, e com o token CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use o botão Excluir da agenda.');
}

if (!csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulário expirado. Volte e tente de novo.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($id !== false && excluirContato(conectar(), $id)) {
    definirFlash('sucesso', 'Contato excluído.');
} else {
    definirFlash('erro', 'Esse contato não existe mais.');
}

redirecionar('index.php');
