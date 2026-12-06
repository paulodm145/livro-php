<?php

declare(strict_types=1);

class Senha
{
    // Constante de classe com tipo (PHP 8.3)
    public const int TAMANHO_MINIMO = 8;

    // Propriedade estática: pertence à classe, compartilhada por todos os objetos
    private static int $geradas = 0;

    private function __construct(
        public readonly string $hash,
    ) {
    }

    // Construtor nomeado: um método estático que cria o objeto
    public static function aPartirDoTexto(string $texto): self
    {
        if (mb_strlen($texto) < self::TAMANHO_MINIMO) {
            throw new InvalidArgumentException(
                'A senha precisa de pelo menos ' . self::TAMANHO_MINIMO . ' caracteres.'
            );
        }

        self::$geradas++;

        return new self(password_hash($texto, PASSWORD_DEFAULT));
    }

    // Outro construtor nomeado: quando o hash já veio do banco
    public static function aPartirDoHash(string $hash): self
    {
        return new self($hash);
    }

    public static function quantasForamGeradas(): int
    {
        return self::$geradas;
    }

    public function confere(string $texto): bool
    {
        return password_verify($texto, $this->hash);
    }
}

echo 'Mínimo: ' . Senha::TAMANHO_MINIMO . " caracteres\n";

$senha = Senha::aPartirDoTexto('segredo123');
var_dump($senha->confere('segredo123'), $senha->confere('errada'));

$doBanco = Senha::aPartirDoHash($senha->hash);
var_dump($doBanco->confere('segredo123'));

try {
    Senha::aPartirDoTexto('123');
} catch (InvalidArgumentException $erro) {
    echo $erro->getMessage() . "\n";
}

echo 'Senhas geradas: ' . Senha::quantasForamGeradas() . "\n";

// O construtor é privado: só os métodos da classe podem usar new Senha(...)
try {
    $invalida = new Senha('qualquer coisa');
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
