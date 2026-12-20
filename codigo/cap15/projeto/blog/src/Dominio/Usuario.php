<?php

declare(strict_types=1);

namespace Blog\Dominio;

use InvalidArgumentException;
use LogicException;

final class Usuario
{
    public const string PAPEL_ADMIN = 'admin';
    public const string PAPEL_AUTOR = 'autor';
    public const int TAMANHO_MINIMO_DA_SENHA = 8;

    public string $nome {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > 100) {
                throw new InvalidArgumentException('O nome deve ter de 1 a 100 caracteres.');
            }

            $this->nome = $valor;
        }
    }

    public string $email {
        set(string $valor) {
            $valor = mb_strtolower(trim($valor));

            if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException("E-mail inválido: $valor");
            }

            $this->email = $valor;
        }
    }

    // Leitura pública; a troca de papel só acontece pelos métodos da classe
    public private(set) string $papel {
        set(string $valor) {
            if (!in_array($valor, [self::PAPEL_ADMIN, self::PAPEL_AUTOR], true)) {
                throw new InvalidArgumentException("Papel inválido: $valor");
            }

            $this->papel = $valor;
        }
    }

    public bool $ehAdmin {
        get => $this->papel === self::PAPEL_ADMIN;
    }

    public private(set) ?int $id = null;

    // O hash da senha nunca sai do objeto: só confereSenha() o usa
    private string $senhaHash;

    private function __construct(string $nome, string $email, string $papel, string $senhaHash, ?int $id)
    {
        $this->nome = $nome;
        $this->email = $email;
        $this->papel = $papel;
        $this->senhaHash = $senhaHash;
        $this->id = $id;
    }

    /**
     * Cria um usuário novo, a partir da senha digitada.
     */
    public static function cadastrar(string $nome, string $email, string $senha, string $papel = self::PAPEL_AUTOR): self
    {
        return new self($nome, $email, $papel, self::gerarHash($senha), null);
    }

    /**
     * Recria um usuário que já existe, a partir de uma linha do banco.
     *
     * @param array{id: int, nome: string, email: string, papel: string, senha_hash: string} $linha
     */
    public static function reconstituir(array $linha): self
    {
        return new self($linha['nome'], $linha['email'], $linha['papel'], $linha['senha_hash'], $linha['id']);
    }

    public function confereSenha(string $senha): bool
    {
        return password_verify($senha, $this->senhaHash);
    }

    public function trocarSenha(string $senhaAtual, string $novaSenha): void
    {
        if (!$this->confereSenha($senhaAtual)) {
            throw new InvalidArgumentException('A senha atual não confere.');
        }

        $this->senhaHash = self::gerarHash($novaSenha);
    }

    public function promoverAAdmin(): void
    {
        $this->papel = self::PAPEL_ADMIN;
    }

    public function atribuirId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Este usuário já tem id.');
        }

        $this->id = $id;
    }

    /**
     * O que var_dump() e print_r() mostram: tudo, menos o hash da senha.
     */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'nome' => $this->nome, 'email' => $this->email, 'papel' => $this->papel];
    }

    private static function gerarHash(string $senha): string
    {
        if (mb_strlen($senha) < self::TAMANHO_MINIMO_DA_SENHA) {
            throw new InvalidArgumentException(
                'A senha precisa de pelo menos ' . self::TAMANHO_MINIMO_DA_SENHA . ' caracteres.'
            );
        }

        return password_hash($senha, PASSWORD_DEFAULT);
    }
}
