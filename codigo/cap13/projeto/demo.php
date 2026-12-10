<?php

declare(strict_types=1);

// Sistema de notificações do blog: interfaces, atributos, enum, composite e decorator.
// Uso: docker compose exec php php cap13/projeto/demo.php

require_once __DIR__ . '/src/carregar.php';

// 1. A configuração viria do .env (Capítulo 10). Aqui, valores de exemplo.
$configuracao = [
    'email.remetente' => 'avisos@blog.exemplo',
    'email.senha_smtp' => getenv('SMTP_SENHA') ?: 'senha-de-exemplo',
    'webhook.url' => 'https://hooks.exemplo.com/blog',
    'webhook.token' => getenv('WEBHOOK_TOKEN') ?: 'token-de-exemplo',
];

// 2. O registro lê o atributo #[Canal] de cada classe
$registro = new RegistroDeCanais(
    [NotificadorPorEmail::class, NotificadorPorWebhook::class, NotificadorNoPainel::class, Comentario::class],
    $configuracao,
);

echo "Canais encontrados:\n";
foreach ($registro->disponiveis() as $nome => $descricao) {
    echo '  ' . mb_str_pad($nome, 9) . "$descricao\n";
}

// 3. Cada canal é montado com os valores de #[Configuracao]
$email = $registro->criar('email');
$webhook = $registro->criar('webhook');
$painel = $registro->criar('painel');

// Um canal fora do ar, escrito como classe anônima
$sms = new class implements Notificador {
    public function enviar(Notificacao $notificacao): void
    {
        throw new FalhaAoNotificar('serviço de SMS fora do ar');
    }
};

$todos = new NotificadorMultiplo($email, $webhook, $painel, $sms);
$comLog = new NotificadorComLog($todos);
$aviso = new AvisoDeComentario($comLog, 'https://blog.exemplo');

// 4. Um autor, um rascunho e um post publicado
$joao = Usuario::cadastrar('João Pereira', 'joao@exemplo.com', 'outrasenha');
$joao->atribuirId(2);

$rascunho = new Post('Enums na prática', 'Os enums chegaram no PHP 8.1 e acabam com as constantes soltas.', $joao->id);
$publicado = new Post('Atributos no lugar das annotations', 'Atributos são metadados que o próprio PHP entende.', $joao->id);
$publicado->publicar(new DateTimeImmutable('2026-12-10 09:00'));
$publicado->atribuirId(7);

foreach ([$rascunho, $publicado] as $post) {
    echo "\n\"{$post->titulo}\" está {$post->status->rotulo()} (valor no banco: '{$post->status->value}')\n";
}

// 5. Comentários chegam
$chegou = new DateTimeImmutable('2026-12-10 14:32');
$enviou = $aviso->avisar($rascunho, $joao, new Comentario(1, 'Ana', 'Ótimo começo!', $chegou));
echo "\nComentário no rascunho notificou? " . ($enviou ? 'sim' : 'não') . "\n";

$enviou = $aviso->avisar($publicado, $joao, new Comentario(7, 'Carlos', 'Finalmente entendi a diferença entre docblock e atributo. Obrigado pelo exemplo do roteador!', $chegou));
echo "Comentário no post publicado notificou? " . ($enviou ? 'sim' : 'não') . "\n";

// 6. O que cada canal recebeu
echo "\n--- E-mail ---\n" . $email->caixaDeSaida[0] . "\n";
echo "\n--- Webhook ---\n" . $webhook->requisicoes[0]['corpo'] . "\n";
echo "\n--- Painel: " . count($painel) . " aviso(s) ---\n";
foreach ($painel as $notificacao) {
    echo "{$notificacao->assunto}\n";
}
echo "\n--- Falhas ---\n" . implode("\n", $todos->falhas) . "\n";
echo "\n--- Log ---\n" . implode("\n", $comLog->log) . "\n";

// 7. Erros de configuração aparecem cedo, com mensagens claras
echo "\n";
foreach (['sms', 'email'] as $nome) {
    try {
        new RegistroDeCanais([NotificadorPorEmail::class], ['email.remetente' => 'avisos@blog.exemplo'])->criar($nome);
    } catch (InvalidArgumentException | LogicException $erro) {
        echo $erro::class . ': ' . $erro->getMessage() . "\n";
    }
}

// 8. O enum protege as transições de estado
try {
    $publicado->voltarParaRascunho();
    $publicado->publicar(new DateTimeImmutable('2026-12-11 08:00'));
    echo "Republicado em {$publicado->publicadoEm->format('d/m/Y H:i')}\n";
    var_dump(PostStatus::tryFrom('arquivado'));
    PostStatus::from('arquivado');
} catch (ValueError $erro) {
    echo 'ValueError: ' . $erro->getMessage() . "\n";
}
