<?php

declare(strict_types=1);

// Exercício 3: um canal novo. Nenhuma linha do RegistroDeCanais nem do AvisoDeComentario mudou.

#[Canal('arquivo', 'Uma linha JSON por aviso em um arquivo de log')]
final class NotificadorEmArquivo implements Notificador
{
    public function __construct(
        #[Configuracao('arquivo.caminho')] private string $caminho,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $linha = json_encode([
            'quando' => $notificacao->criadaEm->format(DATE_ATOM),
            'para' => $notificacao->destinatario,
            'assunto' => $notificacao->assunto,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (file_put_contents($this->caminho, $linha . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new FalhaAoNotificar("Não consegui escrever em {$this->caminho}");
        }
    }
}
