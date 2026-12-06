<?php

declare(strict_types=1);

const ASSUNTOS = [
    'duvida' => 'Dúvida',
    'orcamento' => 'Orçamento',
    'sugestao' => 'Sugestão',
];

const TIPOS_DE_ANEXO = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];

const TAMANHO_MAXIMO_ANEXO = 2 * 1024 * 1024; // 2 MB

/**
 * Limpa os dados recebidos do formulário.
 *
 * @return array{nome: string, email: string, assunto: string, mensagem: string}
 */
function lerDadosDoContato(array $entrada): array
{
    return [
        'nome' => trim((string) ($entrada['nome'] ?? '')),
        'email' => trim((string) ($entrada['email'] ?? '')),
        'assunto' => (string) ($entrada['assunto'] ?? ''),
        'mensagem' => trim((string) ($entrada['mensagem'] ?? '')),
    ];
}

/**
 * Valida os dados do contato.
 *
 * @return array<string, string> mensagens de erro, indexadas pelo nome do campo
 */
function validarContato(array $dados): array
{
    $erros = [];

    if (mb_strlen($dados['nome']) < 3) {
        $erros['nome'] = 'Informe o seu nome, com pelo menos 3 letras.';
    }

    if (filter_var($dados['email'], FILTER_VALIDATE_EMAIL) === false) {
        $erros['email'] = 'Informe um e-mail válido.';
    }

    if (!array_key_exists($dados['assunto'], ASSUNTOS)) {
        $erros['assunto'] = 'Escolha um assunto da lista.';
    }

    $tamanho = mb_strlen($dados['mensagem']);

    if ($tamanho < 10 || $tamanho > 2000) {
        $erros['mensagem'] = 'A mensagem deve ter entre 10 e 2.000 caracteres.';
    }

    return $erros;
}

/**
 * Valida e salva o anexo enviado, se houver.
 *
 * @return array{arquivo: ?string, erro: ?string}
 */
function salvarAnexo(?array $arquivo, string $pastaDestino): array
{
    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['arquivo' => null, 'erro' => null];
    }

    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ter no máximo 2 MB.'];
    }

    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        return ['arquivo' => null, 'erro' => 'Não foi possível receber o anexo. Tente de novo.'];
    }

    if ($arquivo['size'] > TAMANHO_MAXIMO_ANEXO) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ter no máximo 2 MB.'];
    }

    // O tipo é descoberto pelo conteúdo do arquivo, e não pelo nome
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $extensao = TIPOS_DE_ANEXO[$tipo] ?? null;

    if ($extensao === null) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ser PDF, JPG ou PNG.'];
    }

    // Nome aleatório: o nome original nunca é usado para gravar
    $nomeSalvo = bin2hex(random_bytes(16)) . '.' . $extensao;

    if (!move_uploaded_file($arquivo['tmp_name'], $pastaDestino . '/' . $nomeSalvo)) {
        return ['arquivo' => null, 'erro' => 'Não foi possível salvar o anexo.'];
    }

    return ['arquivo' => $nomeSalvo, 'erro' => null];
}
