<?php

declare(strict_types=1);

const CONTATOS_POR_PAGINA = 5;

/**
 * Lista uma página de contatos, com busca opcional por nome, e-mail ou empresa.
 * Os favoritos vêm primeiro; depois, ordem alfabética.
 */
function listarContatos(PDO $pdo, string $busca = '', int $pagina = 1): array
{
    $consulta = $pdo->prepare(
        'SELECT id, nome, email, telefone, empresa, favorito
           FROM contatos
          WHERE :busca = \'\' OR nome ILIKE :padrao OR email ILIKE :padrao OR empresa ILIKE :padrao
          ORDER BY favorito DESC, lower(nome)
          LIMIT :limite OFFSET :pular'
    );
    $consulta->bindValue('busca', $busca);
    $consulta->bindValue('padrao', '%' . $busca . '%');
    $consulta->bindValue('limite', CONTATOS_POR_PAGINA, PDO::PARAM_INT);
    $consulta->bindValue('pular', ($pagina - 1) * CONTATOS_POR_PAGINA, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}

/**
 * Conta os contatos que atendem à busca (para a paginação).
 */
function contarContatos(PDO $pdo, string $busca = ''): int
{
    $consulta = $pdo->prepare(
        'SELECT count(*) FROM contatos
          WHERE :busca = \'\' OR nome ILIKE :padrao OR email ILIKE :padrao OR empresa ILIKE :padrao'
    );
    $consulta->execute(['busca' => $busca, 'padrao' => '%' . $busca . '%']);

    return $consulta->fetchColumn();
}

/**
 * Busca um contato pelo id. Devolve null se ele não existir.
 */
function buscarContato(PDO $pdo, int $id): ?array
{
    $consulta = $pdo->prepare('SELECT * FROM contatos WHERE id = :id');
    $consulta->execute(['id' => $id]);

    return $consulta->fetch() ?: null;
}

/**
 * Lê e limpa os campos do formulário.
 */
function lerDadosDoContato(array $entrada): array
{
    $texto = fn (string $campo): string => trim((string) ($entrada[$campo] ?? ''));

    return [
        'nome' => $texto('nome'),
        'email' => mb_strtolower($texto('email')),
        'telefone' => $texto('telefone'),
        'empresa' => $texto('empresa'),
        'observacoes' => $texto('observacoes'),
        'favorito' => isset($entrada['favorito']),
    ];
}

/**
 * Valida os dados e devolve os erros por campo (vazio = tudo certo).
 */
function validarContato(array $dados): array
{
    $erros = [];

    if ($dados['nome'] === '') {
        $erros['nome'] = 'Informe o nome.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros['nome'] = 'Use no máximo 100 caracteres.';
    }

    if (filter_var($dados['email'], FILTER_VALIDATE_EMAIL) === false) {
        $erros['email'] = 'Informe um e-mail válido.';
    }

    if ($dados['telefone'] !== '' && !preg_match('/^[0-9 ()+-]{8,20}$/', $dados['telefone'])) {
        $erros['telefone'] = 'Use só números, espaços, parênteses, + e -.';
    }

    return $erros;
}

/**
 * Prepara os dados para o banco: campos opcionais vazios viram NULL.
 */
function paraOBanco(array $dados): array
{
    $vazioViraNull = fn (string $valor): ?string => $valor === '' ? null : $valor;

    return [
        'nome' => $dados['nome'],
        'email' => $dados['email'],
        'telefone' => $vazioViraNull($dados['telefone']),
        'empresa' => $vazioViraNull($dados['empresa']),
        'observacoes' => $vazioViraNull($dados['observacoes']),
        'favorito' => $dados['favorito'] ? 'true' : 'false',
    ];
}

/**
 * Grava um contato novo e devolve o id gerado pelo banco.
 */
function criarContato(PDO $pdo, array $dados): int
{
    $consulta = $pdo->prepare(
        'INSERT INTO contatos (nome, email, telefone, empresa, observacoes, favorito)
         VALUES (:nome, :email, :telefone, :empresa, :observacoes, :favorito)
         RETURNING id'
    );
    $consulta->execute(paraOBanco($dados));

    return $consulta->fetchColumn();
}

/**
 * Atualiza um contato. Devolve false se o id não existir.
 */
function atualizarContato(PDO $pdo, int $id, array $dados): bool
{
    $consulta = $pdo->prepare(
        'UPDATE contatos
            SET nome = :nome, email = :email, telefone = :telefone, empresa = :empresa,
                observacoes = :observacoes, favorito = :favorito, atualizado_em = now()
          WHERE id = :id'
    );
    $consulta->execute([...paraOBanco($dados), 'id' => $id]);

    return $consulta->rowCount() === 1;
}

/**
 * Exclui um contato. Devolve false se o id não existir.
 */
function excluirContato(PDO $pdo, int $id): bool
{
    $consulta = $pdo->prepare('DELETE FROM contatos WHERE id = :id');
    $consulta->execute(['id' => $id]);

    return $consulta->rowCount() === 1;
}

/**
 * Diz se o erro do banco é de e-mail repetido (violação de UNIQUE).
 */
function emailRepetido(PDOException $erro): bool
{
    return $erro->getCode() === '23505';
}
