<?php

declare(strict_types=1);

// O blog do Capítulo 15 (com os testes do Capítulo 16): classes dos Capítulos 12 a 14, agora com
// namespaces, autoload do Composer, log PSR-3 (Monolog) e relógio PSR-20.
// Uso: docker compose exec php composer --working-dir=cap16/projeto/blog demo

require __DIR__ . '/../vendor/autoload.php'; // o único require do projeto

use Blog\Dominio\Comentario;
use Blog\Dominio\Post;
use Blog\Dominio\Usuario;
use Blog\Formularios\NovoPost;
use Blog\Infra\FabricaDeLog;
use Blog\Infra\RelogioFixo;
use Blog\Notificacoes\NotificadorComLog;
use Blog\Notificacoes\NotificadorNoPainel;
use Blog\Notificacoes\NotificadorPorEmail;
use Blog\Notificacoes\RegistroDeCanais;
use Blog\Servicos\AvisoDeComentario;
use Blog\Servicos\PublicacaoDePosts;
use Blog\Validacao\DadosInvalidos;
use Blog\Validacao\Validador;
use LivroPhp\Utilitarios\Formatador;

// 1. Infraestrutura: log em arquivo e um relógio parado, para a saída ser sempre a mesma
$arquivoDeLog = __DIR__ . '/../storage/logs/demo.log';
@unlink($arquivoDeLog);
$relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00', new DateTimeZone('America/Sao_Paulo')));
$log = FabricaDeLog::criar($arquivoDeLog, desenvolvimento: true, relogio: $relogio);

// 2. Validação de um post vindo de um formulário (Capítulo 14)
$validador = new Validador();
$dados = NovoPost::aPartirDe([
    'titulo' => 'Namespaces e Composer',
    'slug' => 'namespaces-e-composer',
    'conteudo' => str_repeat('O Composer instala pacotes e gera o autoload do projeto. ', 3),
]);

try {
    $validador->validar($dados);
    echo "Formulário válido.\n";
} catch (DadosInvalidos $erro) {
    exit("Formulário inválido: {$erro->getMessage()}\n");
}

// 3. Entidades e serviço de publicação (Capítulos 12 e 13)
$autora = Usuario::cadastrar('Maria Silva', 'maria@exemplo.com', 'segredo123');
$autora->atribuirId(1);
$post = new Post($dados->titulo, $dados->conteudo, $autora->id, $dados->slug);
$post->atribuirId(10);

new PublicacaoDePosts($relogio, $log)->publicar($post);
$formatador = new Formatador();
echo "Publicado: \"{$post->titulo}\" em {$formatador->data($post->publicadoEm)}, "
    . "{$post->minutosDeLeitura} min de leitura → /{$post->slug}\n";

// 4. Notificações descobertas pelos atributos (Capítulo 13)
$registro = new RegistroDeCanais(
    [NotificadorPorEmail::class, NotificadorNoPainel::class],
    ['email.remetente' => 'avisos@blog.exemplo', 'email.senha_smtp' => 'senha-de-exemplo'],
);
$painel = new NotificadorNoPainel();
$aviso = new AvisoDeComentario(new NotificadorComLog($painel, $log), 'https://blog.exemplo');

$relogio->avancar('+5 hours 32 minutes');
$aviso->avisar($post, $autora, new Comentario($post->id, 'Carlos', 'Agora o autoload faz sentido!', $relogio->now()));
echo 'Canais disponíveis: ' . implode(', ', array_keys($registro->disponiveis())) . "\n";
echo 'Avisos no painel: ' . count($painel) . "\n";

// 5. As classes vieram de onde? O autoload do Composer carregou cada uma na primeira vez que foi usada
echo "\nClasses carregadas pelo autoload:\n";
$doProjeto = array_filter(get_declared_classes(), fn (string $c): bool => str_starts_with($c, 'Blog\\') || str_starts_with($c, 'LivroPhp\\'));
foreach ($doProjeto as $classe) {
    echo "  $classe\n";
}

echo "\nLog (storage/logs/demo.log):\n" . file_get_contents($arquivoDeLog);
