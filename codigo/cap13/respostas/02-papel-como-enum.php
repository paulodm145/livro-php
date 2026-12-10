<?php

declare(strict_types=1);

// Exercício 2: os papéis do Usuario (constantes PAPEL_ADMIN e PAPEL_AUTOR) viram um enum,
// com as permissões de cada papel em um segundo enum.

enum Permissao
{
    case EscreverPost;
    case PublicarPost;
    case ModerarComentario;
    case GerenciarUsuarios;
}

enum Papel: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Autor = 'autor';

    /** @return list<Permissao> */
    public function permissoes(): array
    {
        return match ($this) {
            self::Admin => Permissao::cases(), // tudo
            self::Editor => [Permissao::EscreverPost, Permissao::PublicarPost, Permissao::ModerarComentario],
            self::Autor => [Permissao::EscreverPost],
        };
    }

    public function pode(Permissao $permissao): bool
    {
        return in_array($permissao, $this->permissoes(), true);
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Editor => 'Editor',
            self::Autor => 'Autor',
        };
    }
}

// Tabela de permissões
echo mb_str_pad('', 15);
foreach (Permissao::cases() as $permissao) {
    echo mb_str_pad($permissao->name, 19);
}
echo "\n";

foreach (Papel::cases() as $papel) {
    echo mb_str_pad($papel->rotulo(), 15);
    foreach (Permissao::cases() as $permissao) {
        echo mb_str_pad($papel->pode($permissao) ? 'sim' : '-', 19);
    }
    echo "\n";
}

// Vindo do banco (coluna usuarios.papel)
$doBanco = ['admin', 'autor', 'visitante'];
foreach ($doBanco as $valor) {
    $papel = Papel::tryFrom($valor);
    echo "'$valor' → " . ($papel?->rotulo() ?? 'papel desconhecido') . "\n";
}
