<?php

declare(strict_types=1);

// O estilo "Java": propriedades privadas, e um get e um set para cada uma.
// Você vai encontrar muito código assim, e é bom saber ler.
class UsuarioAntigo
{
    private string $nome;
    private string $email;

    public function __construct(string $nome, string $email)
    {
        $this->setNome($nome);
        $this->setEmail($email);
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): void
    {
        $this->nome = trim($nome);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("E-mail inválido: $email");
        }

        $this->email = strtolower($email);
    }
}

$usuario = new UsuarioAntigo('  Maria Silva ', 'MARIA@exemplo.com');
echo $usuario->getNome() . ' <' . $usuario->getEmail() . ">\n";

$usuario->setEmail('maria.silva@exemplo.com');
echo $usuario->getNome() . ' <' . $usuario->getEmail() . ">\n";

// 30 linhas para duas propriedades. Nas próximas seções, o PHP 8.4
// faz o mesmo com bem menos código (veja 07-property-hooks.php).
