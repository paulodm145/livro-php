<?php

declare(strict_types=1);

// Exercício 5: um Decorator que segura as notificações entre 22h e 7h
// e as entrega todas de uma vez quando o horário silencioso termina.

require_once __DIR__ . '/../projeto/src/carregar.php';

final class NotificadorComHorarioSilencioso implements Notificador
{
    /** @var list<Notificacao> */
    public private(set) array $pendentes = [];

    public function __construct(
        private Notificador $original,
        private int $inicio = 22,
        private int $fim = 7,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        if ($this->ehSilencioso($notificacao->criadaEm)) {
            $this->pendentes[] = $notificacao;

            return;
        }

        $this->original->enviar($notificacao);
    }

    /**
     * Chamado de tempos em tempos (no Capítulo 26, por um agendador): entrega o que ficou retido.
     */
    public function liberarPendentes(DateTimeImmutable $agora): int
    {
        if ($this->ehSilencioso($agora)) {
            return 0;
        }

        $quantas = count($this->pendentes);
        array_map($this->original->enviar(...), $this->pendentes);
        $this->pendentes = [];

        return $quantas;
    }

    private function ehSilencioso(DateTimeImmutable $momento): bool
    {
        $hora = (int) $momento->format('G');

        return $hora >= $this->inicio || $hora < $this->fim; // a faixa atravessa a meia-noite
    }
}

$painel = new NotificadorNoPainel();
$silencioso = new NotificadorComHorarioSilencioso($painel);

foreach (['2026-12-10 21:15', '2026-12-10 23:40', '2026-12-11 02:05', '2026-12-11 08:30'] as $quando) {
    $silencioso->enviar(new Notificacao('joao@exemplo.com', "Comentário das $quando", '...', '/post', new DateTimeImmutable($quando)));
    printf("%s → no painel: %d, retidas: %d\n", $quando, count($painel), count($silencioso->pendentes));
}

echo 'Liberadas às 03:00: ' . $silencioso->liberarPendentes(new DateTimeImmutable('2026-12-11 03:00')) . "\n";
echo 'Liberadas às 07:00: ' . $silencioso->liberarPendentes(new DateTimeImmutable('2026-12-11 07:00')) . "\n";
echo 'No painel agora: ' . count($painel) . "\n";
