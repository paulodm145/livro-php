<?php

declare(strict_types=1);

require_once __DIR__ . '/../../projeto/src/carregar.php';
require_once __DIR__ . '/NotificadorEmArquivo.php';

$caminho = sys_get_temp_dir() . '/avisos-' . getmypid() . '.log';

$registro = new RegistroDeCanais(
    [NotificadorNoPainel::class, NotificadorEmArquivo::class],
    ['arquivo.caminho' => $caminho],
);
print_r($registro->disponiveis());

$aviso = new AvisoDeComentario($registro->criarVarios('arquivo', 'painel'), 'https://blog.exemplo');

$autora = Usuario::cadastrar('Maria Silva', 'maria@exemplo.com', 'segredo123');
$post = new Post('Traits sem mistério', 'Traits copiam código para dentro da classe.', 1);
$post->publicar(new DateTimeImmutable('2026-12-09 10:00'));

foreach (['Bia', 'Caio'] as $i => $leitor) {
    $aviso->avisar($post, $autora, new Comentario(1, $leitor, 'Gostei!', new DateTimeImmutable("2026-12-10 1$i:00")));
}

echo file_get_contents($caminho);
unlink($caminho);
