<?php

declare(strict_types=1);

class Usuario
{
    // Hook set: roda a cada escrita, inclusive no construtor (PHP 8.4)
    public string $nome {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '') {
                throw new InvalidArgumentException('O nome não pode ficar em branco.');
            }

            $this->nome = $valor;
        }
    }

    public string $email {
        set(string $valor) {
            if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException("E-mail inválido: $valor");
            }

            $this->email = mb_strtolower($valor);
        }
    }

    // Propriedade virtual: só tem get, e é calculada a cada leitura
    public string $primeiroNome {
        get => explode(' ', $this->nome)[0];
    }

    public function __construct(string $nome, string $email)
    {
        $this->nome = $nome;
        $this->email = $email;
    }
}

$usuario = new Usuario('  Maria Silva ', 'MARIA@exemplo.com');
echo "[{$usuario->nome}] <{$usuario->email}> primeiro nome: {$usuario->primeiroNome}\n";

// A validação continua valendo depois da criação
$usuario->email = 'Maria.Silva@Exemplo.com';
echo "Novo e-mail: {$usuario->email}\n";

$tentativas = [
    fn () => $usuario->email = 'isso não é um e-mail',
    fn () => $usuario->nome = '   ',
    fn () => $usuario->primeiroNome = 'Joana',
];

foreach ($tentativas as $tentativa) {
    try {
        $tentativa();
    } catch (InvalidArgumentException | Error $erro) {
        echo $erro::class . ': ' . $erro->getMessage() . "\n";
    }
}
