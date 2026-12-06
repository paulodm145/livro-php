<?php

declare(strict_types=1);

class Comentario
{
    // Propriedades tipadas, com valor padrão quando faz sentido
    public string $autor;
    public string $texto;
    public bool $aprovado = false;
    public ?string $resposta = null; // ? permite null: ainda não respondido
    public ?DateTimeImmutable $respondidoEm = null;

    public function __construct(string $autor, string $texto)
    {
        $this->autor = $autor;
        $this->texto = $texto;
    }

    public function aprovar(): void
    {
        $this->aprovado = true;
    }

    // Um método pode chamar outro do mesmo objeto com $this->
    public function responder(string $resposta): void
    {
        $this->aprovar();
        $this->resposta = $resposta;
        $this->respondidoEm = new DateTimeImmutable('2026-12-06 15:30');
    }

    public function resumo(): string
    {
        $situacao = $this->aprovado ? 'aprovado' : 'aguardando';

        return "{$this->autor}: \"{$this->texto}\" ({$situacao})";
    }
}

$comentario = new Comentario('Rita', 'Ótimo post!');
echo $comentario->resumo() . "\n";

$comentario->responder('Obrigado, Rita!');
echo $comentario->resumo() . "\n";

// Operador nullsafe (PHP 8.0): se $respondidoEm for null, para ali e devolve null,
// em vez de dar erro ao chamar format() em nada
echo 'Respondido em: ' . $comentario->respondidoEm?->format('d/m/Y H:i') . "\n";

$outro = new Comentario('Caio', 'Tenho uma dúvida.');
var_dump($outro->respondidoEm?->format('d/m/Y H:i'));

// new sem parênteses em volta (PHP 8.4): cria e já chama um método
echo new Comentario('Lia', 'Muito bom.')->resumo() . "\n";

// Ler uma propriedade tipada antes de ela receber valor é um erro
class Rascunho
{
    public string $titulo;
}

try {
    echo (new Rascunho())->titulo;
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
