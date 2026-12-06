<?php

declare(strict_types=1);

// As entidades do blog em ação, ainda sem banco de dados.
// Uso: docker compose exec php php cap12/projeto/demo.php

require_once __DIR__ . '/src/Usuario.php';
require_once __DIR__ . '/src/Post.php';

// 1. Usuários
$maria = Usuario::cadastrar('Maria Silva', ' MARIA@Exemplo.com ', 'segredo123', Usuario::PAPEL_ADMIN);
$joao = Usuario::cadastrar('João Pereira', 'joao@exemplo.com', 'outrasenha');
$maria->atribuirId(1);
$joao->atribuirId(2);

echo "{$maria->nome} <{$maria->email}>, admin? " . ($maria->ehAdmin ? 'sim' : 'não') . "\n";
echo "{$joao->nome} <{$joao->email}>, admin? " . ($joao->ehAdmin ? 'sim' : 'não') . "\n";
echo 'Senha da Maria confere? ' . ($maria->confereSenha('segredo123') ? 'sim' : 'não') . "\n";
print_r($maria); // o __debugInfo() esconde o hash da senha

// 2. Um post nasce como rascunho
$post = new Post(
    titulo: 'Property hooks na prática',
    conteudo: str_repeat('Os property hooks do PHP 8.4 validam valores na hora da escrita. ', 40),
    autorId: $joao->id,
);
echo "\n\"{$post->titulo}\" → /{$post->slug} ({$post->status}, {$post->minutosDeLeitura} min de leitura)\n";
echo "Resumo: {$post->resumo}\n";

// 3. Enquanto é rascunho, o slug acompanha o título
$post->editar('Property hooks e visibilidade assimétrica', $post->conteudo);
echo "Editado: /{$post->slug}\n";

// 4. Publicado, o slug fica fixo
$post->publicar(new DateTimeImmutable('2026-12-06 09:00'));
$post->editar('Property hooks e visibilidade assimétrica no PHP 8.4', $post->conteudo);
echo "Publicado em {$post->publicadoEm->format('d/m/Y H:i')}: \"{$post->titulo}\" → /{$post->slug}\n";

// 5. As regras não deixam o objeto ficar inválido
$tentativas = [
    'título vazio' => fn () => $post->editar('   ', 'Texto'),
    'mudar o status direto' => fn () => $post->status = Post::RASCUNHO,
    'papel inexistente' => fn () => Usuario::cadastrar('Ana', 'ana@exemplo.com', 'senha-boa-123', 'superusuario'),
    'senha curta' => fn () => Usuario::cadastrar('Ana', 'ana@exemplo.com', '123'),
    'id duas vezes' => function () use ($post): void {
        $post->atribuirId(7);
        $post->atribuirId(8);
    },
];

echo "\n";
foreach ($tentativas as $descricao => $tentativa) {
    try {
        $tentativa();
    } catch (InvalidArgumentException | LogicException | Error $erro) {
        echo mb_str_pad($descricao, 22) . "→ {$erro->getMessage()}\n";
    }
}
