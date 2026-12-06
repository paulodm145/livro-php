<?php

declare(strict_types=1);

final class Endereco
{
    public function __construct(
        public string $cidade,
        public ?string $complemento = null,
    ) {
    }
}

final class Autor
{
    public function __construct(
        public string $nome,
        public ?Endereco $endereco = null,
    ) {
    }

    public function saudacao(string $prefixo): string
    {
        return "$prefixo, {$this->nome}!";
    }
}

final class Post
{
    public function __construct(
        public string $titulo,
        public ?Autor $autor = null,
    ) {
    }
}

$completo = new Post('Novidades do PHP 8.6', new Autor('Maria', new Endereco('Vitória')));
$semAutor = new Post('Post anônimo');

// 1. Nullsafe (?->, PHP 8.0): a cadeia para no primeiro null
echo "1. " . var_export($completo->autor?->endereco?->cidade, true)
    . ' | ' . var_export($semAutor->autor?->endereco?->cidade, true) . "\n";

// 2. Nullsafe + ?? (coalescência nula): um valor padrão no fim da cadeia
echo '2. Cidade: ' . ($semAutor->autor?->endereco?->cidade ?? 'não informada') . "\n";

// 3. Curto-circuito: se a cadeia para, os argumentos nem são avaliados
$contador = 0;
$semAutor->autor?->saudacao(prefixo: (string) ++$contador);
echo "3. Argumento avaliado $contador vez(es)\n";

// 4. ?? com propriedades e chaves que talvez não existam: sem avisos
$dados = ['autor' => ['nome' => 'João']];
echo '4. ' . ($dados['autor']['endereco']['cidade'] ?? 'sem cidade') . "\n";

// 5. ??= : atribui só se estiver null (inicialização preguiçosa)
$completo->autor->endereco->complemento ??= 'sem complemento';
echo "5. {$completo->autor->endereco->complemento}\n";

// 6. ?: (ternário curto): usa a esquerda se ela for "verdadeira"; cuidado com '' e 0
$apelido = '';
echo '6. ' . ($apelido ?: 'sem apelido') . ' | ' . var_export($apelido ?? 'sem apelido', true) . "\n";

// 7. ::class em um objeto (PHP 8.0) e instanceof dentro de um match(true)
$descrever = fn (object $o): string => match (true) {
    $o instanceof Post => "post \"{$o->titulo}\"",
    $o instanceof Autor => "autor {$o->nome}",
    default => 'um ' . $o::class,
};
echo '7. ' . $descrever($completo) . ' | ' . $descrever($completo->autor) . ' | ' . $descrever(new ArrayObject()) . "\n";

// 8. Método como callable de primeira classe (PHP 8.1) e aplicação parcial (PHP 8.6)
$ola = $completo->autor->saudacao(...);
$bomDia = $completo->autor->saudacao('Bom dia', ...);
echo "8. {$ola('Olá')} | {$bomDia()}\n";

// 9. Pipe (|>, PHP 8.5) encadeando métodos e funções
$titulo = $completo->titulo
    |> trim(...)
    |> mb_strtoupper(...)
    |> (fn (string $t): string => "« $t »");
echo "9. $titulo\n";

// 10. Espalhar um array com chaves como argumentos nomeados de um construtor
$linha = ['titulo' => 'Vindo do banco', 'autor' => null];
$doBanco = new Post(...$linha);
echo "10. {$doBanco->titulo}\n";

// 11. new com chamada direta (PHP 8.4)
echo '11. ' . new Autor('Rita')->saudacao('Oi') . "\n";
