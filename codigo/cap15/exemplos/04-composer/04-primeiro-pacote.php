<?php

declare(strict_types=1);

// Antes: composer install (dentro de cap15/exemplos/04-composer)
// Uso: docker compose exec php php cap15/exemplos/04-composer/04-primeiro-pacote.php

require __DIR__ . '/vendor/autoload.php'; // carrega o Monolog e tudo o que ele precisa

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;

// Um "canal" de log chamado blog, que escreve na saída do terminal
$saida = new StreamHandler('php://stdout', Level::Debug);
$saida->setFormatter(new LineFormatter("%channel%.%level_name%: %message% %context%\n", ignoreEmptyContextAndExtra: true));

$log = new Logger('blog', [$saida], [new PsrLogMessageProcessor(removeUsedContextFields: true)]);

$log->debug('Detalhe para quem está programando');
$log->info('Post {titulo} publicado', ['titulo' => 'Namespaces no PHP']);
$log->warning('Login falhou para {email}', ['email' => 'ana@exemplo.com', 'tentativas' => 3]);
$log->error('Banco fora do ar', ['exception' => new RuntimeException('Connection refused')]);

// Só registra do nível "warning" para cima: o que é comum em produção
$producao = new Logger('blog', [new StreamHandler('php://stdout', Level::Warning)]);
$producao->info('Isto não aparece');
$producao->warning('Isto aparece');
