<?php

declare(strict_types=1);

// Exercício 3: a entidade Comentario do blog.

final class Comentario
{
    public const int TAMANHO_MAXIMO = 2000;

    public private(set) string $texto {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > self::TAMANHO_MAXIMO) {
                throw new InvalidArgumentException('O comentário deve ter de 1 a ' . self::TAMANHO_MAXIMO . ' caracteres.');
            }

            $this->texto = $valor;
        }
    }

    public private(set) string $autorEmail {
        set(string $valor) {
            $valor = mb_strtolower(trim($valor));

            if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException("E-mail inválido: $valor");
            }

            $this->autorEmail = $valor;
        }
    }

    public private(set) bool $aprovado = false;

    // Pronto para ir no HTML: escapado e com as quebras de linha preservadas
    public string $textoParaExibir {
        get => nl2br(htmlspecialchars($this->texto), false);
    }

    public function __construct(
        public readonly int $postId,
        public readonly string $autorNome,
        string $autorEmail,
        string $texto,
        public readonly DateTimeImmutable $criadoEm = new DateTimeImmutable(),
    ) {
        $this->autorEmail = $autorEmail;
        $this->texto = $texto;
    }

    public function aprovar(): void
    {
        $this->aprovado = true;
    }

    public function reprovar(): void
    {
        $this->aprovado = false;
    }
}

$comentario = new Comentario(1, 'Rita', 'RITA@exemplo.com', "Ótimo post!\n<script>alert('oi')</script>");
$comentario->aprovar();
echo "{$comentario->autorNome} <{$comentario->autorEmail}>, aprovado? " . ($comentario->aprovado ? 'sim' : 'não') . "\n";
echo $comentario->textoParaExibir . "\n";

try {
    new Comentario(1, 'Spam', 'spam@exemplo.com', str_repeat('a', 3000));
} catch (InvalidArgumentException $erro) {
    echo "Recusado: {$erro->getMessage()}\n";
}
