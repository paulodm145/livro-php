<?php

declare(strict_types=1);

// Peso de cada prioridade, usado para ordenar
const PESOS = ['alta' => 3, 'media' => 2, 'baixa' => 1];

// A lista começa com algumas tarefas de exemplo
$tarefas = [
    ['id' => 1, 'titulo' => 'Instalar o Docker', 'prioridade' => 'alta', 'concluida' => true],
    ['id' => 2, 'titulo' => 'Ler o capítulo de arrays', 'prioridade' => 'media', 'concluida' => false],
    ['id' => 3, 'titulo' => 'Fazer os exercícios', 'prioridade' => 'alta', 'concluida' => false],
    ['id' => 4, 'titulo' => 'Organizar a mesa', 'prioridade' => 'baixa', 'concluida' => false],
];
$proximoId = 5;

while (true) {
    echo <<<MENU

        ===== LISTA DE TAREFAS =====
        1 - Adicionar tarefa
        2 - Listar todas
        3 - Listar pendentes
        4 - Buscar por palavra
        5 - Concluir tarefa
        6 - Remover tarefa
        7 - Estatísticas
        8 - Limpar concluídas
        0 - Sair

        MENU;

    $opcao = trim((string) readline('Opção: '));
    $paraExibir = null;

    if ($opcao === '0') {
        break;
    } elseif ($opcao === '1') {
        // Adicionar
        $titulo = trim((string) readline('Título: '));

        if ($titulo === '') {
            echo "O título não pode ficar vazio.\n";
            continue;
        }

        $prioridade = mb_strtolower(trim((string) readline('Prioridade (alta, media, baixa): ')));

        if (!array_key_exists($prioridade, PESOS)) {
            echo "Prioridade inválida. Usei \"media\".\n";
            $prioridade = 'media';
        }

        $tarefas[] = ['id' => $proximoId, 'titulo' => $titulo, 'prioridade' => $prioridade, 'concluida' => false];
        echo "Tarefa #$proximoId adicionada.\n";
        $proximoId++;
    } elseif ($opcao === '2') {
        // Listar todas, ordenadas por prioridade
        $resposta = mb_strtolower(trim((string) readline('Mais importantes primeiro? (s/n): ')));
        $direcao = $resposta === 'n' ? SortDirection::Ascending : SortDirection::Descending;

        $paraExibir = $tarefas;
        usort($paraExibir, fn (array $a, array $b) => match ($direcao) {
            SortDirection::Ascending => [PESOS[$a['prioridade']], $a['id']] <=> [PESOS[$b['prioridade']], $b['id']],
            SortDirection::Descending => [PESOS[$b['prioridade']], $a['id']] <=> [PESOS[$a['prioridade']], $b['id']],
        });
    } elseif ($opcao === '3') {
        // Listar pendentes
        $paraExibir = array_filter($tarefas, fn (array $t) => !$t['concluida']);
    } elseif ($opcao === '4') {
        // Buscar por palavra no título
        $termo = trim((string) readline('Buscar por: '));
        $paraExibir = array_filter(
            $tarefas,
            fn (array $t) => mb_stripos($t['titulo'], $termo) !== false,
        );
    } elseif ($opcao === '5' || $opcao === '6') {
        // Concluir ou remover: os dois começam encontrando a tarefa pelo id
        $id = (int) readline('Número da tarefa: ');
        $chave = array_find_key($tarefas, fn (array $t) => $t['id'] === $id);

        if ($chave === null) {
            echo "Tarefa #$id não encontrada.\n";
            continue;
        }

        if ($opcao === '5') {
            $tarefas[$chave]['concluida'] = true;
            echo "Tarefa #$id concluída.\n";
        } else {
            unset($tarefas[$chave]);
            echo "Tarefa #$id removida.\n";
        }
    } elseif ($opcao === '7') {
        // Estatísticas
        $total = count($tarefas);
        $concluidas = count(array_filter($tarefas, fn (array $t) => $t['concluida']));
        $percentual = $total > 0 ? round($concluidas / $total * 100) : 0;
        $porPrioridade = array_count_values(array_column($tarefas, 'prioridade'));
        $urgentePendente = array_any($tarefas, fn (array $t) => $t['prioridade'] === 'alta' && !$t['concluida']);

        echo "\nTotal: $total | Concluídas: $concluidas ($percentual%)\n";

        foreach (PESOS as $nome => $peso) {
            echo "  $nome: " . ($porPrioridade[$nome] ?? 0) . "\n";
        }

        echo $urgentePendente
            ? "Atenção: há tarefas de prioridade alta pendentes.\n"
            : "Nenhuma tarefa de prioridade alta pendente.\n";

        if ($total > 0 && array_all($tarefas, fn (array $t) => $t['concluida'])) {
            echo "Parabéns, tudo concluído!\n";
        }
    } elseif ($opcao === '8') {
        // Limpar concluídas
        $antes = count($tarefas);
        $tarefas = array_filter($tarefas, fn (array $t) => !$t['concluida']);
        $removidas = $antes - count($tarefas);
        echo "$removidas tarefa(s) concluída(s) removida(s).\n";
    } else {
        echo "Opção inválida.\n";
    }

    // Exibição compartilhada pelas opções 2, 3 e 4
    if ($paraExibir !== null) {
        if (count($paraExibir) === 0) {
            echo "Nenhuma tarefa encontrada.\n";
            continue;
        }

        echo "\n";

        foreach ($paraExibir as ['id' => $id, 'titulo' => $titulo, 'prioridade' => $prioridade, 'concluida' => $concluida]) {
            $marca = $concluida ? '[x]' : '[ ]';
            echo "$marca #$id $titulo ($prioridade)\n";
        }
    }
}

echo "Até logo!\n";
