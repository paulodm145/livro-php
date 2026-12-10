<?php

declare(strict_types=1);

// O validador em ação, no terminal.
// Uso: docker compose exec php php cap14/projeto/demo.php

require_once __DIR__ . '/src/carregar.php';

$validador = new Validador();

function testar(Validador $validador, object $dados): void
{
    try {
        $validador->validar($dados);
        echo "  ✔ válido\n";
    } catch (DadosInvalidos $erro) {
        echo "  ✘ {$erro->getMessage()}\n";
        foreach ($erro as $campo => $mensagens) {
            foreach ($mensagens as $mensagem) {
                echo "    - $mensagem\n";
            }
        }
    }
}

echo "1. Comentário correto\n";
testar($validador, NovoComentario::aPartirDe([
    'autor' => 'Ana', 'email' => 'ANA@exemplo.com', 'site' => '', 'texto' => 'Ótimo post!',
]));

echo "\n2. Comentário com problemas (e um campo enviado como array)\n";
testar($validador, NovoComentario::aPartirDe([
    'autor' => ['Ana'], 'email' => 'ana@', 'site' => 'javascript:alert(1)', 'texto' => 'ok',
]));

echo "\n3. Post com vários erros no mesmo campo\n";
testar($validador, NovoPost::aPartirDe([
    'titulo' => 'Oi', 'slug' => str_repeat('Meu Post! ', 9), 'conteudo' => 'Curto demais.', 'status' => 'arquivado',
]));

echo "\n4. Post correto\n";
testar($validador, NovoPost::aPartirDe([
    'titulo' => 'Exceções no PHP',
    'slug' => 'excecoes-no-php',
    'conteudo' => str_repeat('Exceções separam o caminho feliz do tratamento de erros. ', 2),
]));

// 5. Um atributo mal configurado é um erro de PROGRAMAÇÃO, não do usuário:
//    ele aparece como LogicException, na primeira vez que a classe é validada
final readonly class FormularioComDefeito
{
    public function __construct(
        #[TamanhoMaximo(0)] public string $nome = 'x',
    ) {
    }
}

echo "\n5. Atributo mal configurado\n";
try {
    $validador->validar(new FormularioComDefeito());
} catch (LogicException $erro) {
    echo '  ' . $erro::class . ": {$erro->getMessage()}\n";
}
