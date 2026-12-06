# Capítulo 4: Controle de fluxo

Neste capítulo, você vai:

- fazer o programa tomar decisões com `if`, `elseif` e `else`;
- escolher entre vários valores com `match`, a forma moderna, e conhecer o `switch`, a forma antiga;
- repetir tarefas com `while`, `do-while`, `for` e `foreach`;
- controlar repetições com `break` e `continue`;
- construir um jogo de adivinhação completo no terminal.

**Pré-requisitos:** Capítulo 3.

**Código do capítulo:** pasta `codigo/cap04` do repositório do livro. Rode os exemplos com `docker compose exec php php cap04/exemplos/nome-do-arquivo.php`.

## 4.1 O que é controle de fluxo

Até aqui, os seus programas rodaram de cima para baixo, uma linha depois da outra, sempre do mesmo jeito. Programas de verdade precisam fazer duas coisas a mais:

- **decidir**: executar um trecho ou outro, conforme uma condição. Por exemplo: se a senha estiver certa, entra; se não, mostra um erro.
- **repetir**: executar um trecho várias vezes. Por exemplo: mostrar cada produto de uma lista.

As instruções que fazem isso se chamam **estruturas de controle de fluxo**, porque controlam o caminho que a execução segue dentro do código (PHP GROUP, 2026a).

## 4.2 Decisões com `if`, `elseif` e `else`

O `if` executa um bloco de código só quando uma condição é verdadeira:

```php
<?php

declare(strict_types=1);

$media = 6.5;

if ($media >= 7) {
    echo "Aprovado\n";
} elseif ($media >= 5) {
    echo "Recuperação\n";
} else {
    echo "Reprovado\n";
}
```

Resultado:

```text
Recuperação
```

O PHP testa as condições na ordem em que aparecem:

1. `$media >= 7` é falso, então o primeiro bloco é pulado.
2. `$media >= 5` é verdadeiro, então o bloco do `elseif` é executado.
3. Assim que um bloco é executado, todo o resto é ignorado, inclusive o `else`.

A Figura 4.1 mostra esse caminho em um **fluxograma**, um desenho em que os losangos são perguntas e as setas mostram o caminho seguido conforme a resposta.

![Figura 4.1 – Fluxograma do if, elseif e else](../figuras/cap04/fluxo-if-elseif-else.png)

*Fonte: elaborada pelo autor (2026).*

O `elseif` e o `else` são opcionais. Você pode ter quantos `elseif` quiser, mas só um `else`, sempre no fim.

### Condições combinadas

Você pode juntar condições com os operadores lógicos do Capítulo 3:

```php
<?php

$idade = 17;
$autorizadoPelosPais = true;

if ($idade >= 18 || $autorizadoPelosPais) {
    echo "Pode participar da excursão\n";
}
```

Com `||` (ou), basta uma das condições ser verdadeira. Com `&&` (e), as duas precisam ser.

### Valores verdadeiros e falsos

A condição de um `if` não precisa ser uma comparação. Qualquer valor serve, e o PHP o converte para lógico com as regras que você viu no Capítulo 3:

```php
<?php

$nome = '';

if (!$nome) {
    echo "O nome está vazio\n";
}
```

Como o texto vazio vira `false`, `!$nome` é verdadeiro. Esse atalho é comum, mas tome cuidado: o texto `'0'` também vira `false`. Quando o valor puder ser `'0'`, prefira uma comparação explícita, como `$nome === ''`.

> **Boa prática:** use sempre chaves `{ }` nos blocos do `if`, mesmo quando houver uma linha só. O PHP aceita omitir as chaves, mas isso facilita erros quando alguém acrescenta uma segunda linha depois. O guia de estilo PSR-12 exige as chaves (PHP FRAMEWORK INTEROP GROUP, 2026).

## 4.3 Escolhendo um valor com `match`

Muitas vezes, você quer escolher um valor conforme outro valor. Com `if`, isso fica longo e repetitivo. Para esses casos, o PHP 8.0 criou a expressão `match`:

```php
<?php

declare(strict_types=1);

$codigoStatus = 404;

$mensagem = match ($codigoStatus) {
    200 => 'OK',
    301, 302 => 'Redirecionamento',
    404 => 'Página não encontrada',
    500 => 'Erro no servidor',
    default => 'Status desconhecido',
};

echo $mensagem . "\n";   // Página não encontrada
```

O `match` compara o valor entre parênteses com cada opção da esquerda e devolve o valor da direita da primeira opção igual (PHP GROUP, 2026c). Alguns detalhes:

- Uma linha pode ter várias opções separadas por vírgula, como `301, 302`.
- `default` é usado quando nenhuma opção corresponde.
- O `match` é uma **expressão**: ele devolve um valor, que pode ser guardado em uma variável, passado para o `echo` ou usado em uma conta. Por isso, termina com ponto e vírgula depois da chave.

> **Novidade do PHP 8.0:** a expressão `match` surgiu no PHP 8.0 (TOVILO, 2020). Em códigos mais antigos, você vai encontrar o `switch` no lugar dela, que você vai ver na seção 4.4.

### `match` com condições

E quando a escolha depende de faixas de valores, e não de valores exatos? Use `match (true)`. Cada opção vira uma condição, e vence a primeira condição verdadeira:

```php
<?php

$temperatura = 31;

$sensacao = match (true) {
    $temperatura < 15 => 'Frio',
    $temperatura < 25 => 'Agradável',
    $temperatura < 30 => 'Quente',
    default => 'Muito quente',
};

echo $sensacao . "\n";   // Muito quente
```

Esse padrão é uma alternativa limpa a uma sequência longa de `if` e `elseif` que só servem para escolher um valor.

### `match` é estrito

O `match` compara com `===`, ou seja, valor e tipo:

```php
<?php

$valor = '1';

echo match ($valor) {
    1 => "Inteiro 1\n",
    '1' => "Texto '1'\n",
};
// Texto '1'
```

E se nenhuma opção corresponder e não houver `default`, o PHP lança um erro em vez de seguir em frente com um valor vazio:

```php
<?php

try {
    echo match (99) {
        1 => 'um',
        2 => 'dois',
    };
} catch (\UnhandledMatchError $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
// Erro: Unhandled match case 99
```

O `try` e o `catch` capturam o erro para que o programa possa mostrá-lo. Você vai estudar erros e exceções no Capítulo 14. Por ora, o importante é que o `match` avisa quando um caso foi esquecido.

## 4.4 O `switch`, a forma antiga

Antes do `match`, a forma de escolher entre vários valores era o `switch`. Ele ainda aparece em muito código, então vale conhecê-lo:

```php
<?php

$diaDaSemana = 6;

switch ($diaDaSemana) {
    case 0:
    case 6:
        echo "Fim de semana\n";
        break;
    case 5:
        echo "Sexta-feira!\n";
        break;
    default:
        echo "Dia útil\n";
}
// Fim de semana
```

O `switch` procura o `case` igual ao valor e começa a executar dali. Ele **não para sozinho**: continua executando os `case` seguintes até encontrar um `break`. Veja o que acontece quando o `break` é esquecido:

```php
<?php

$nivel = 1;

switch ($nivel) {
    case 1:
        echo "Acesso ao painel\n";
    case 2:
        echo "Acesso aos relatórios\n";
    case 3:
        echo "Acesso às configurações\n";
}
```

Resultado:

```text
Acesso ao painel
Acesso aos relatórios
Acesso às configurações
```

O usuário de nível 1 deveria ver só o painel, mas recebeu acesso a tudo. Esse comportamento, chamado de *fall-through*, é a causa de muitos bugs.

| | `match` | `switch` |
| --- | --- | --- |
| Comparação | Estrita (`===`) | Com conversão (`==`) |
| Devolve um valor | Sim | Não |
| Precisa de `break` | Não | Sim |
| Caso não previsto | Lança erro | Não faz nada |
| Disponível desde | PHP 8.0 | Sempre |

> **Boa prática:** em código novo, prefira o `match`. Use o `switch` só quando cada caso precisar executar várias instruções, e não apenas escolher um valor. Mesmo assim, um `if` costuma ficar mais claro.

## 4.5 Repetindo com `while` e `do-while`

O `while` repete um bloco **enquanto** uma condição for verdadeira:

```php
<?php

$contagem = 3;

while ($contagem > 0) {
    echo "$contagem...\n";
    $contagem--;
}

echo "Fogo!\n";
```

Resultado:

```text
3...
2...
1...
Fogo!
```

Repare na seta que volta para a pergunta na Figura 4.2: é ela que forma o laço.

![Figura 4.2 – Fluxograma do while](../figuras/cap04/fluxo-while.png)

*Fonte: elaborada pelo autor (2026).*

A cada volta, chamada de **iteração**, o PHP testa a condição. Se for verdadeira, executa o bloco e volta ao teste. Quando ficar falsa, segue para a linha depois do laço.

> **Cuidado:** se a condição nunca ficar falsa, o laço roda para sempre. Esse é o famoso **laço infinito**. No exemplo, a linha `$contagem--` é o que garante o fim. Sem ela, o programa mostraria "3..." eternamente. Se isso acontecer no terminal, pressione `Ctrl+C` para interromper.

O `do-while` é parecido, mas testa a condição **no fim**. Por isso, o bloco sempre roda pelo menos uma vez:

```php
<?php

$tentativas = 0;

do {
    $tentativas++;
    $dado = random_int(1, 6);
    echo "Tentativa $tentativas: tirei $dado\n";
} while ($dado !== 6);

echo "Consegui um 6 em $tentativas tentativa(s)\n";
```

Um resultado possível:

```text
Tentativa 1: tirei 5
Tentativa 2: tirei 3
Tentativa 3: tirei 6
Consegui um 6 em 3 tentativa(s)
```

A função `random_int(1, 6)` sorteia um inteiro de 1 a 6, como um dado. Cada execução dá um resultado diferente. O `do-while` é a escolha natural aqui: não dá para testar se saiu 6 antes de jogar o dado.

> **Boa prática:** para sorteios, use `random_int()`. Ela usa uma fonte de números aleatórios segura do sistema operacional, adequada até para senhas e códigos de verificação (PHP GROUP, 2026b). Funções antigas, como `rand()`, são previsíveis.

## 4.6 Repetindo um número definido de vezes com `for`

Quando você sabe quantas vezes quer repetir, o `for` é mais prático. Ele junta em uma linha as três partes de uma contagem:

```php
<?php

for ($i = 1; $i <= 10; $i++) {
    echo "7 x $i = " . 7 * $i . "\n";
}
```

Resultado:

```text
7 x 1 = 7
7 x 2 = 14
...
7 x 10 = 70
```

Dentro dos parênteses do `for`, há três partes separadas por ponto e vírgula:

1. `$i = 1`: o **início**, executado uma vez, antes de tudo.
2. `$i <= 10`: a **condição**, testada antes de cada volta.
3. `$i++`: o **passo**, executado no fim de cada volta.

O passo pode ser qualquer operação. Este exemplo conta de 2 em 2, de trás para a frente:

```php
<?php

for ($i = 10; $i >= 0; $i -= 2) {
    echo $i . ' ';
}
// 10 8 6 4 2 0
```

O nome `$i` (de "índice") é uma convenção para contadores de laço. Em laços maiores, prefira nomes que digam o que está sendo contado.

## 4.7 Percorrendo listas com `foreach`

O `foreach` percorre cada item de uma lista. Ele é o laço que você mais vai usar em PHP:

```php
<?php

$frutas = ['maçã', 'banana', 'uva'];

foreach ($frutas as $fruta) {
    echo "Eu gosto de $fruta\n";
}
```

Resultado:

```text
Eu gosto de maçã
Eu gosto de banana
Eu gosto de uva
```

A cada volta, a variável `$fruta` recebe o próximo item da lista. Quando a lista acaba, o laço termina sozinho, sem contador e sem condição.

Quando cada item tem um nome, como em uma tabela de preços, o `foreach` pode receber o nome (a **chave**) e o valor:

```php
<?php

$precos = ['café' => 4.5, 'pão de queijo' => 6.0, 'suco' => 8.0];

foreach ($precos as $produto => $preco) {
    echo "$produto: R$ " . number_format($preco, 2, ',', '.') . "\n";
}
```

Resultado:

```text
café: R$ 4,50
pão de queijo: R$ 6,00
suco: R$ 8,00
```

Essas listas são **arrays**, o assunto do Capítulo 5. Lá, você vai ver muitos outros usos do `foreach`.

### Qual laço usar?

| Situação | Laço |
| --- | --- |
| Percorrer todos os itens de uma lista | `foreach` |
| Repetir um número conhecido de vezes | `for` |
| Repetir até algo acontecer, sem saber quantas vezes | `while` |
| Igual ao anterior, mas executando pelo menos uma vez | `do-while` |

## 4.8 Interrompendo laços com `break` e `continue`

Duas instruções mudam o andamento de qualquer laço:

- `continue` pula o resto da volta atual e vai direto para a próxima.
- `break` sai do laço imediatamente.

```php
<?php

// continue: pula para a próxima volta
for ($i = 1; $i <= 10; $i++) {
    if ($i % 2 !== 0) {
        continue;
    }

    echo $i . ' ';
}
// 2 4 6 8 10

// break: sai do laço
$numeros = [4, 8, 15, 16, 23, 42];

foreach ($numeros as $numero) {
    if ($numero > 20) {
        echo "Primeiro número maior que 20: $numero\n";
        break;
    }
}
// Primeiro número maior que 20: 23
```

No primeiro laço, o `continue` pula os números ímpares, então só os pares são mostrados. No segundo, o `break` para a busca assim que encontra o primeiro número maior que 20. Não faz sentido continuar olhando o 42.

## 4.9 Laços dentro de laços

Um laço pode ficar dentro de outro. Para cada volta do laço de fora, o de dentro roda completo:

```php
<?php

for ($tabuada = 1; $tabuada <= 3; $tabuada++) {
    echo "Tabuada do $tabuada: ";

    for ($i = 1; $i <= 5; $i++) {
        echo $tabuada * $i . ' ';
    }

    echo "\n";
}
```

Resultado:

```text
Tabuada do 1: 1 2 3 4 5
Tabuada do 2: 2 4 6 8 10
Tabuada do 3: 3 6 9 12 15
```

> **Cuidado:** laços aninhados multiplicam o trabalho. Dois laços de 1.000 voltas, um dentro do outro, fazem um milhão de voltas. Se os seus dados forem grandes, pense se dá para resolver com um laço só.

## 4.10 Projeto prático: jogo de adivinhação

Agora você vai juntar tudo o que viu em um jogo completo. O computador sorteia um número, e o jogador tenta adivinhá-lo. A cada palpite errado, o jogo diz se o número secreto é maior ou menor e se o jogador está perto. O jogo tem três níveis de dificuldade, permite jogar várias partidas e mostra um placar no fim.

Crie o arquivo `cap04/projeto/adivinhacao.php`:

```php
<?php

declare(strict_types=1);

echo "=============================\n";
echo "    JOGO DE ADIVINHAÇÃO\n";
echo "=============================\n";

$partidas = 0;
$vitorias = 0;

do {
    // 1. Escolha da dificuldade
    echo "\nEscolha a dificuldade:\n";
    echo "  1 - Fácil   (1 a 50, 10 tentativas)\n";
    echo "  2 - Médio   (1 a 100, 7 tentativas)\n";
    echo "  3 - Difícil (1 a 500, 9 tentativas)\n";

    $opcao = trim((string) readline('Opção: '));

    [$maximo, $limiteTentativas] = match ($opcao) {
        '1' => [50, 10],
        '2' => [100, 7],
        '3' => [500, 9],
        default => [100, 7],
    };

    if (!in_array($opcao, ['1', '2', '3'], true)) {
        echo "Opção inválida. Vamos no nível médio.\n";
    }

    // 2. Sorteio do número secreto
    $secreto = random_int(1, $maximo);
    $tentativas = 0;
    $acertou = false;

    echo "\nPensei em um número de 1 a $maximo. Você tem $limiteTentativas tentativas.\n";

    // 3. Laço das tentativas
    while ($tentativas < $limiteTentativas) {
        $restantes = $limiteTentativas - $tentativas;
        $entrada = trim((string) readline("[$restantes restante(s)] Seu palpite: "));

        // Entrada inválida não gasta tentativa
        if (!ctype_digit($entrada)) {
            echo "Digite apenas números inteiros positivos.\n";
            continue;
        }

        $palpite = (int) $entrada;

        if ($palpite < 1 || $palpite > $maximo) {
            echo "O número está entre 1 e $maximo.\n";
            continue;
        }

        $tentativas++;

        if ($palpite === $secreto) {
            $acertou = true;
            break;
        }

        // 4. Dica de direção e de distância
        $direcao = $palpite < $secreto ? 'maior' : 'menor';
        $distancia = abs($secreto - $palpite);

        $temperatura = match (true) {
            $distancia <= 3 => 'Está fervendo!',
            $distancia <= 10 => 'Está quente.',
            $distancia <= 25 => 'Está morno.',
            default => 'Está frio.',
        };

        echo "O número secreto é $direcao que $palpite. $temperatura\n";
    }

    // 5. Resultado da partida
    $partidas++;

    if ($acertou) {
        $vitorias++;
        echo "\nParabéns! Você acertou o número $secreto em $tentativas tentativa(s).\n";
    } else {
        echo "\nSuas tentativas acabaram. O número era $secreto.\n";
    }

    $jogarDeNovo = mb_strtolower(trim((string) readline('Jogar de novo? (s/n): ')));
} while ($jogarDeNovo === 's');

// 6. Placar final
echo "\nVocê jogou $partidas partida(s) e venceu $vitorias.\n";
echo "Até a próxima!\n";
```

### Como o jogo funciona

A Figura 4.3 resume a lógica do jogo. Em itálico, a estrutura do PHP responsável por cada parte.

![Figura 4.3 – Fluxograma do jogo de adivinhação](../figuras/cap04/fluxo-adivinhacao.png)

*Fonte: elaborada pelo autor (2026).*

O jogo usa todas as estruturas deste capítulo:

1. **`do-while` externo:** cada volta é uma partida. Ele roda pelo menos uma vez e repete enquanto o jogador responder `s`.
2. **`match` da dificuldade:** cada opção devolve dois valores ao mesmo tempo, o número máximo e o limite de tentativas. A linha `[$maximo, $limiteTentativas] = match (...)` guarda cada um na sua variável. Essa técnica, chamada de **desestruturação**, será explicada no Capítulo 5, assim como a função `in_array()`, que verifica se a opção está na lista de opções válidas.
3. **`while` das tentativas:** repete enquanto o jogador ainda tiver tentativas.
4. **`continue` na validação:** se o jogador digitar algo que não seja um número, ou um número fora da faixa, o jogo avisa e pula para a próxima volta **sem contar a tentativa**. A função `ctype_digit()` verifica se o texto tem só algarismos.
5. **`break` no acerto:** quando o palpite é igual ao número secreto, não há motivo para continuar perguntando.
6. **`match (true)` das dicas:** a função `abs()` calcula a distância entre o palpite e o número secreto, sem sinal, e o `match` escolhe a "temperatura" conforme essa distância.

### Jogando

```bash
docker compose exec php php cap04/projeto/adivinhacao.php
```

A Figura 4.4 mostra uma partida no nível difícil. O que o jogador digitou aparece destacado.

![Figura 4.4 – Uma partida do jogo de adivinhação](../figuras/cap04/terminal-adivinhacao.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** a melhor estratégia para este jogo é sempre chutar o meio da faixa que sobrou: 250, depois 125 ou 375, e assim por diante. Cada palpite corta as possibilidades pela metade. Essa ideia se chama **busca binária**, e é por causa dela que 9 tentativas bastam para qualquer número de 1 a 500, já que 2 elevado a 9 é 512. Você vai reencontrar essa ideia sempre que falar em desempenho de buscas, inclusive nos índices do PostgreSQL, no Capítulo 9.

## Resumo

- `if`, `elseif` e `else` executam blocos diferentes conforme condições. Use sempre chaves.
- `match`, do PHP 8.0, escolhe um valor conforme outro valor. Ele é estrito, não precisa de `break` e avisa quando um caso não foi previsto. `match (true)` permite usar condições.
- O `switch` é a forma antiga. Cuidado com o `break` esquecido.
- `while` repete enquanto uma condição for verdadeira, e `do-while` executa pelo menos uma vez.
- `for` repete um número conhecido de vezes, e `foreach` percorre listas.
- `continue` pula para a próxima volta, e `break` sai do laço.
- Use `random_int()` para sorteios.

## Exercícios

1. Calcule o IMC (fórmula do Capítulo 3) e use `if`, `elseif` e `else` para classificá-lo: abaixo de 18,5 é "Abaixo do peso"; abaixo de 25, "Peso normal"; abaixo de 30, "Sobrepeso"; a partir de 30, "Obesidade".
2. Use `date('w')` e um `match` para mostrar o nome do dia da semana em português, como "Hoje é sábado".
3. Com um `for`, calcule a soma de todos os números de 1 a 100 e, no mesmo laço, a soma só dos números pares.
4. Escreva o clássico FizzBuzz com um `while`: mostre os números de 1 a 30, mas troque os múltiplos de 3 por "Fizz", os de 5 por "Buzz" e os de 3 e 5 ao mesmo tempo por "FizzBuzz". Dica: use `match (true)` e teste o caso "FizzBuzz" primeiro.
5. Desafio: acrescente ao jogo de adivinhação um **recorde**, o menor número de tentativas em uma vitória. Avise o jogador quando ele bater o recorde e mostre o recorde no placar final. Dica: comece com `$recorde = null;`.

As respostas estão na pasta `codigo/cap04/respostas` do repositório.

## Referências

PHP FRAMEWORK INTEROP GROUP. **PSR-12**: Extended Coding Style. [*S. l.*], 2026. Disponível em: https://www.php-fig.org/psr/psr-12/. Acesso em: 5 dez. 2026.

PHP GROUP. **Estruturas de controle**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.control-structures.php. Acesso em: 5 dez. 2026.

PHP GROUP. **random_int**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/function.random-int.php. Acesso em: 5 dez. 2026.

PHP GROUP. **match**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/control-structures.match.php. Acesso em: 5 dez. 2026.

TOVILO, Ilija. **Match expression v2**. PHP RFC. [*S. l.*], 2020. Disponível em: https://wiki.php.net/rfc/match_expression_v2. Acesso em: 5 dez. 2026.
