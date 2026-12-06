# Capítulo 6: Funções

Neste capítulo, você vai:

- criar as suas próprias funções, com parâmetros e retorno tipados;
- usar valores padrão, argumentos nomeados, union types e parâmetros variádicos;
- entender o escopo das variáveis e a diferença entre passar por valor e por referência;
- escrever closures e arrow functions e passar funções como argumento;
- usar a sintaxe de callable de primeira classe, o operador pipe do PHP 8.5 e a aplicação parcial do PHP 8.6;
- resolver problemas com recursão;
- construir uma biblioteca de funções utilitárias que o blog vai usar.

**Pré-requisitos:** Capítulos 3 a 5.

**Código do capítulo:** pasta `codigo/cap06` do repositório do livro. Rode os exemplos com `docker compose exec php php cap06/exemplos/nome-do-arquivo.php`.

## 6.1 Por que criar funções

Você já usou dezenas de funções prontas do PHP, como `count()`, `trim()` e `array_map()`. Cada uma resolve um problema específico, tem um nome que diz o que faz e pode ser usada quantas vezes você quiser, sem que você precise saber como ela foi escrita por dentro.

Criar as suas próprias funções traz as mesmas vantagens para o seu código:

- **Evitar repetição.** Um trecho escrito uma vez pode ser chamado de vários lugares. Se ele tiver um erro, você corrige em um lugar só.
- **Dar nome às ideias.** `calcularFrete($pedido)` diz o que acontece. Vinte linhas de contas soltas, não.
- **Dividir para conquistar.** Um problema grande vira vários problemas pequenos, cada um em uma função fácil de entender e de testar.

## 6.2 Criando e chamando funções

```php
<?php

declare(strict_types=1);

// Definindo uma função
function saudar(string $nome): string
{
    return "Olá, $nome!";
}

// Chamando a função
echo saudar('Ana') . "\n";    // Olá, Ana!
echo saudar('Bruno') . "\n";  // Olá, Bruno!
```

Veja as partes de uma função:

- `function` é a palavra que inicia a definição.
- `saudar` é o **nome**. Use um verbo que descreva a ação, em *camelCase*.
- `(string $nome)` é a lista de **parâmetros**: os valores que a função recebe. Cada um tem um tipo e um nome.
- `: string` é o **tipo de retorno**: o tipo do valor que a função devolve.
- Entre as chaves fica o **corpo**, com o código que a função executa.
- `return` devolve o resultado para quem chamou.

Quando você chama `saudar('Ana')`, o valor `'Ana'` é chamado de **argumento**. Ele é entregue ao parâmetro `$nome`, e o corpo da função roda com esse valor. A Figura 6.1 mostra esse caminho.

![Figura 6.1 – Do argumento ao valor de retorno](../figuras/cap06/anatomia-funcao.png)

*Fonte: elaborada pelo autor (2026).*

Uma função que não devolve nada usa o tipo de retorno `void`:

```php
<?php

function mostrarLinha(int $tamanho): void
{
    echo str_repeat('-', $tamanho) . "\n";
}

mostrarLinha(20);  // --------------------
```

E o `return` encerra a função imediatamente, mesmo no meio do corpo:

```php
<?php

function ehPar(int $numero): bool
{
    if ($numero % 2 === 0) {
        return true;
    }

    return false;
}
```

> **Boa prática:** sempre declare o tipo de cada parâmetro e o tipo de retorno. Junto com o `declare(strict_types=1)`, os tipos funcionam como um contrato: quem chama a função sabe o que precisa passar e o que vai receber, e o PHP avisa na hora quando o contrato é quebrado (PHP GROUP, 2026a).

## 6.3 Parâmetros

### Valores padrão

Um parâmetro pode ter um valor padrão, usado quando o argumento não é informado. Parâmetros com valor padrão ficam sempre no fim da lista:

```php
<?php

function calcularPrecoFinal(float $preco, float $desconto = 0.0, float $frete = 15.0): float
{
    return $preco - $preco * $desconto + $frete;
}

echo calcularPrecoFinal(100.0) . "\n";       // 115
echo calcularPrecoFinal(100.0, 0.1) . "\n";  // 105
```

### Argumentos nomeados

E se você quiser informar o frete, mas manter o desconto padrão? Com argumentos posicionais, seria preciso repetir o `0.0` do desconto. Com **argumentos nomeados**, você diz o nome do parâmetro e pula o resto:

```php
<?php

echo calcularPrecoFinal(100.0, frete: 0.0) . "\n";                           // 100
echo calcularPrecoFinal(frete: 0.0, preco: 100.0, desconto: 0.2) . "\n";     // 80
```

Com nomes, a ordem não importa, e a chamada fica autoexplicativa. Compare `calcularPrecoFinal(100.0, 0.0, 0.0)` com `calcularPrecoFinal(100.0, frete: 0.0)`: no segundo caso, ninguém precisa abrir a função para saber o que aquele zero significa.

> **Novidade do PHP 8.0:** os argumentos nomeados surgiram no PHP 8.0. Eles funcionam com as suas funções e com as funções do próprio PHP, como `number_format(num: 1234.5, decimals: 2)`.

### Tipos que aceitam `null`

Um `?` antes do tipo indica que o parâmetro também aceita `null`:

```php
<?php

function apresentar(string $nome, ?string $apelido = null): string
{
    return $apelido === null ? $nome : "$nome ($apelido)";
}

echo apresentar('Carlos') . "\n";          // Carlos
echo apresentar('Carlos', 'Cadu') . "\n";  // Carlos (Cadu)
```

### Union types

Quando um parâmetro aceita mais de um tipo, separe-os com `|`:

```php
<?php

function dobrar(int|float $numero): int|float
{
    return $numero * 2;
}

var_dump(dobrar(4), dobrar(2.5));  // int(8) float(5)
```

Com `strict_types` ligado, passar um tipo que não está na lista gera um erro claro:

```text
TypeError: dobrar(): Argument #1 ($numero) must be of type int|float, string given
```

> **Novidade do PHP 8.0:** os union types (`int|float`) surgiram no PHP 8.0. O tipo especial `mixed`, que aceita qualquer valor, também. Use `mixed` só quando a função realmente aceitar qualquer coisa: quanto mais específico o tipo, mais o PHP consegue proteger você.

### Parâmetros variádicos

Um parâmetro com `...` na frente recebe **quantos argumentos forem passados**, reunidos em um array:

```php
<?php

function somar(int|float ...$numeros): int|float
{
    return array_sum($numeros);
}

echo somar(1, 2) . "\n";           // 3
echo somar(1, 2, 3, 4, 5) . "\n";  // 15
echo somar() . "\n";               // 0

// Espalhando um array como argumentos
$valores = [10, 20, 30];
echo somar(...$valores) . "\n";    // 60
```

O mesmo `...` aparece em dois papéis: na **definição**, ele junta os argumentos em um array; na **chamada**, ele espalha um array em argumentos, como o spread do Capítulo 5. O parâmetro variádico fica sempre por último:

```php
<?php

function montarFrase(string $separador, string ...$palavras): string
{
    return implode($separador, $palavras);
}

echo montarFrase(' > ', 'Início', 'Blog', 'PHP') . "\n";  // Início > Blog > PHP
```

## 6.4 Escopo: onde cada variável existe

Uma função tem o seu próprio **escopo**: as variáveis de fora não existem dentro dela, e as de dentro não existem fora.

```php
<?php

$mensagem = 'Sou global';

function tentarLer(): string
{
    // $mensagem não existe aqui dentro
    return isset($mensagem) ? 'Achei' : 'Não achei';
}

echo tentarLer() . "\n";  // Não achei
```

Isso não é uma limitação, é uma proteção. Se as funções enxergassem todas as variáveis do programa, qualquer função poderia alterar qualquer valor, e seria impossível saber de onde veio uma mudança. O jeito certo de entregar um valor a uma função é passá-lo como argumento:

```php
<?php

function ler(string $mensagem): string
{
    return "Recebi: $mensagem";
}

echo ler($mensagem) . "\n";  // Recebi: Sou global
```

A Figura 6.2 mostra a fronteira entre os dois escopos: os dados entram pelos parâmetros e saem pelo `return`.

![Figura 6.2 – O escopo global e o escopo de uma função](../figuras/cap06/escopo.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** o PHP tem a palavra `global`, que traz uma variável de fora para dentro da função. Evite-a. Uma função que depende de variáveis globais esconde as suas dependências e fica difícil de testar e de reutilizar. Tudo o que a função precisa deve entrar pelos parâmetros, e tudo o que ela produz deve sair pelo `return`.

### Variáveis estáticas

Uma variável `static` dentro de uma função guarda o valor entre uma chamada e outra:

```php
<?php

function proximoNumero(): int
{
    static $contador = 0;
    $contador++;

    return $contador;
}

echo proximoNumero() . ' ' . proximoNumero() . ' ' . proximoNumero() . "\n";  // 1 2 3
```

## 6.5 Por valor ou por referência

Por padrão, um argumento é passado **por valor**: a função recebe uma cópia, e o original não muda. Com `&` antes do parâmetro, ele é passado **por referência**, e a função altera a variável original:

```php
<?php

// Por valor: a função recebe uma cópia
function aumentarCopia(array $precos): array
{
    foreach ($precos as $i => $preco) {
        $precos[$i] = $preco * 1.1;
    }

    return $precos;
}

// Por referência: a função altera o original
function aumentarOriginal(array &$precos): void
{
    foreach ($precos as $i => $preco) {
        $precos[$i] = $preco * 1.1;
    }
}

$precos = [100.0, 200.0];

$novos = aumentarCopia($precos);
echo implode(', ', $precos) . ' | ' . implode(', ', $novos) . "\n";  // 100, 200 | 110, 220

aumentarOriginal($precos);
echo implode(', ', $precos) . "\n";  // 110, 220
```

> **Boa prática:** prefira a primeira forma, que devolve um resultado novo. Uma função que altera os próprios argumentos surpreende quem a usa. Funções como `sort()` trabalham por referência por motivos históricos, mas, no seu código, use `&` só quando houver um ganho claro.

## 6.6 Funções anônimas e closures

Uma função não precisa ter nome. Uma **função anônima** pode ser guardada em uma variável e chamada por ela:

```php
<?php

$dobrar = function (int $n): int {
    return $n * 2;
};

echo $dobrar(5) . "\n";  // 10
```

Repare no ponto e vírgula depois da chave: a função anônima é um **valor**, atribuído a uma variável como qualquer outro.

Funções anônimas também têm o seu próprio escopo. Para usar uma variável de fora, declare-a com `use`:

```php
<?php

$taxa = 0.1;

$comTaxa = function (float $valor) use ($taxa): float {
    return $valor + $valor * $taxa;
};

echo $comTaxa(100.0) . "\n";  // 110

$taxa = 0.5;
echo $comTaxa(100.0) . "\n";  // 110, e não 150
```

O `use` copia o valor **no momento em que a função é criada**. Mudar `$taxa` depois não afeta a função. Uma função que carrega consigo valores do lugar onde foi criada se chama **closure** (fechamento). No PHP, toda função anônima é um objeto da classe `Closure` (PHP GROUP, 2026b).

### Arrow functions

Você já usou as **arrow functions** no Capítulo 5. Elas são uma forma curta de escrever funções anônimas de uma linha só:

```php
<?php

$desconto = 0.2;
$comDesconto = fn (float $valor): float => $valor - $valor * $desconto;
echo $comDesconto(100.0) . "\n";  // 80
```

As diferenças em relação à forma longa são três:

- usam `fn` em vez de `function`;
- têm uma única expressão depois de `=>`, que é devolvida automaticamente, sem `return`;
- **capturam sozinhas** as variáveis de fora, sem precisar de `use`.

| | `function () use (...) { }` | `fn () => ...` |
| --- | --- | --- |
| Tamanho do corpo | Quantas linhas quiser | Uma expressão |
| `return` | Obrigatório | Automático |
| Variáveis de fora | Só as listadas no `use` | Todas, automaticamente |
| Quando usar | Lógica com várias etapas | Regras curtas, como em `array_map()` e `array_filter()` |

### Funções como argumento e como resultado

Como funções são valores, elas podem ser passadas para outras funções. O tipo `callable` indica um parâmetro que recebe "algo que pode ser chamado":

```php
<?php

function aplicarEmTodos(array $itens, callable $regra): array
{
    $resultado = [];

    foreach ($itens as $item) {
        $resultado[] = $regra($item);
    }

    return $resultado;
}

print_r(aplicarEmTodos([1, 2, 3], $dobrar));  // [2, 4, 6]
```

Essa é exatamente a ideia por trás de `array_map()`: uma função que recebe outra função.

Uma função também pode **criar e devolver** outra função:

```php
<?php

function criarMultiplicador(int $fator): Closure
{
    return fn (int $n): int => $n * $fator;
}

$triplicar = criarMultiplicador(3);
$decuplicar = criarMultiplicador(10);
echo $triplicar(7) . ' ' . $decuplicar(7) . "\n";  // 21 70
```

Cada chamada de `criarMultiplicador()` produz uma função nova, que "lembra" o seu próprio `$fator`. Esse tipo de função, que cria outras, se chama **fábrica**, e você vai reencontrar essa ideia no padrão Factory, no Capítulo 18.

## 6.7 Callables de primeira classe

Muitas vezes, a regra que você quer passar para `array_map()` já existe como função. Em vez de escrever `fn (string $s) => trim($s)`, use a sintaxe `nomeDaFuncao(...)`:

```php
<?php

$tamanho = strlen(...);
echo $tamanho('PHP') . "\n";  // 3

$nomes = ['  ana ', ' bruno', 'carla  '];
$limpos = array_map(trim(...), $nomes);               // ['ana', 'bruno', 'carla']
$maiusculos = array_map(mb_strtoupper(...), $limpos); // ['ANA', 'BRUNO', 'CARLA']
```

O `(...)` depois do nome não chama a função: ele cria uma `Closure` que aponta para ela. Funciona com as funções do PHP e com as suas:

```php
<?php

function ehMaiorDeIdade(int $idade): bool
{
    return $idade >= 18;
}

$idades = [12, 18, 25, 16, 40];
print_r(array_values(array_filter($idades, ehMaiorDeIdade(...))));  // [18, 25, 40]
```

> **Novidade do PHP 8.1:** a sintaxe de callable de primeira classe surgiu no PHP 8.1 (PHP GROUP, 2026c). Em códigos antigos, você vai ver a forma com o nome da função em uma string, como `array_map('trim', $nomes)`. Ela ainda funciona, mas a forma nova é verificada pelo PHP e reconhecida pelos editores de código.

## 6.8 O operador pipe

Quando você aplica várias funções em sequência, o código fica aninhado e precisa ser lido de dentro para fora:

```php
<?php

$titulo = '   Aprendendo PHP Moderno   ';

$resultado = mb_strtoupper(trim($titulo));
```

Para entender essa linha, você começa pelo meio: primeiro o `trim()`, depois o `mb_strtoupper()`. Com três ou quatro funções, fica confuso. O **operador pipe** (`|>`) resolve isso: ele passa o valor da esquerda como argumento para a função da direita, e as etapas ficam na ordem em que acontecem:

```php
<?php

$resultado = $titulo
    |> trim(...)
    |> mb_strtoupper(...);

echo $resultado . "\n";  // APRENDENDO PHP MODERNO
```

Leia como uma linha de montagem: pegue o título, tire os espaços, passe para maiúsculas (Figura 6.3).

![Figura 6.3 – O valor passando pelas etapas do pipe](../figuras/cap06/pipe.png)

*Fonte: elaborada pelo autor (2026).*

O lado direito do pipe precisa ser uma função que recebe **um único argumento**. Quando a etapa precisa de mais informação, use uma arrow function, **sempre entre parênteses**:

```php
<?php

$tags = ' PHP, docker ,php,  Postgres '
    |> (fn (string $s) => explode(',', $s))
    |> (fn (array $partes) => array_map(trim(...), $partes))
    |> (fn (array $partes) => array_map(mb_strtolower(...), $partes))
    |> array_unique(...);

echo implode(', ', $tags) . "\n";  // php, docker, postgres
```

É o mesmo tratamento de tags do Capítulo 5, mas agora cada etapa ocupa uma linha, na ordem natural.

> **Novidade do PHP 8.5:** o operador pipe surgiu no PHP 8.5 (GARFIELD, 2025). Os parênteses em volta da arrow function são obrigatórios. Sem eles, a arrow function "engoliria" o resto da cadeia.

## 6.9 Aplicação parcial de funções

Os parênteses e as arrow functions do exemplo anterior existem só para encaixar funções de vários parâmetros no pipe. O PHP 8.6 trouxe uma solução mais direta: a **aplicação parcial**. Você chama a função com alguns argumentos já preenchidos e coloca um `?` no lugar do que fica em aberto. O resultado é uma nova função, que recebe só o que faltou:

```php
<?php

$emReais = number_format(?, 2, ',', '.');
echo $emReais(1234.5) . "\n";  // 1.234,50
echo $emReais(99) . "\n";      // 99,00

$trocarEspacos = str_replace(' ', '-', ?);
echo $trocarEspacos('aprendendo php moderno') . "\n";  // aprendendo-php-moderno
```

`number_format(?, 2, ',', '.')` não chama a função: ele cria uma `Closure` que espera um número e, quando recebe, chama `number_format()` com esse número e os outros três argumentos já fixados.

A aplicação parcial combina com os argumentos nomeados:

```php
<?php

function precoFinal(float $preco, float $desconto = 0.0, float $frete = 15.0): float
{
    return $preco - $preco * $desconto + $frete;
}

$freteGratis = precoFinal(?, frete: 0.0);
echo $freteGratis(200.0) . "\n";  // 200

$blackFriday = precoFinal(?, desconto: 0.3, frete: 0.0);
echo $blackFriday(200.0) . "\n";  // 140
```

E o `...` deixa **todos** os argumentos restantes em aberto:

```php
<?php

$juntarComHifen = implode('-', ...);
echo $juntarComHifen(['a', 'b', 'c']) . "\n";  // a-b-c
```

Onde a aplicação parcial brilha de verdade é no pipe. Com ela, as etapas que precisavam de arrow functions entre parênteses ficam limpas:

```php
<?php

$slug = '  Aprendendo PHP Moderno  '
    |> trim(...)
    |> mb_strtolower(...)
    |> str_replace(' ', '-', ?);

echo $slug . "\n";  // aprendendo-php-moderno
```

> **Novidade do PHP 8.6:** a aplicação parcial de funções é a principal novidade de sintaxe do PHP 8.6 (GARFIELD; LE BLANC, 2025). O `?` marca exatamente um argumento em aberto, e o `...` marca todos os que sobraram (PHP GROUP, 2026d).

| Forma | Exemplo | Resultado |
| --- | --- | --- |
| Chamada normal | `trim($texto)` | O valor |
| Callable de primeira classe (8.1) | `trim(...)` | Uma `Closure` que recebe todos os argumentos |
| Aplicação parcial (8.6) | `str_replace(' ', '-', ?)` | Uma `Closure` que recebe só os que ficaram em aberto |

## 6.10 Recursão

Uma função **recursiva** chama a si mesma. O exemplo clássico é o fatorial, em que 5! = 5 × 4 × 3 × 2 × 1:

```php
<?php

function fatorial(int $n): int
{
    if ($n <= 1) {
        return 1;
    }

    return $n * fatorial($n - 1);
}

echo fatorial(5) . "\n";  // 120
```

Toda função recursiva tem duas partes: o **caso base**, que para a recursão (`$n <= 1`), e o **caso recursivo**, que resolve um pedaço do problema e chama a função para o resto. Sem o caso base, a função chamaria a si mesma para sempre, até o PHP esgotar a memória.

A Figura 6.4 mostra as chamadas de `fatorial(5)`. Cada chamada espera a seguinte terminar. Quando o caso base é alcançado, os resultados voltam, multiplicando-se pelo caminho.

![Figura 6.4 – As chamadas recursivas de fatorial(5)](../figuras/cap06/recursao-fatorial.png)

*Fonte: elaborada pelo autor (2026).*

O fatorial é didático, mas um `for` resolveria. A recursão mostra o seu valor com estruturas que têm níveis dentro de níveis, como pastas, comentários com respostas ou categorias com subcategorias:

```php
<?php

$categorias = [
    ['nome' => 'Programação', 'filhas' => [
        ['nome' => 'PHP', 'filhas' => [
            ['nome' => 'Laravel', 'filhas' => []],
            ['nome' => 'Symfony', 'filhas' => []],
        ]],
        ['nome' => 'JavaScript', 'filhas' => []],
    ]],
    ['nome' => 'Banco de dados', 'filhas' => [
        ['nome' => 'PostgreSQL', 'filhas' => []],
    ]],
];

function mostrarArvore(array $categorias, int $nivel = 0): void
{
    foreach ($categorias as $categoria) {
        echo str_repeat('  ', $nivel) . '- ' . $categoria['nome'] . "\n";
        mostrarArvore($categoria['filhas'], $nivel + 1);
    }
}

mostrarArvore($categorias);
```

```text
- Programação
  - PHP
    - Laravel
    - Symfony
  - JavaScript
- Banco de dados
  - PostgreSQL
```

A função não sabe quantos níveis a árvore tem, e nem precisa: ela mostra um nível e delega os filhos a si mesma. Aqui, o caso base é implícito: quando a lista de filhas está vazia, o `foreach` não roda, e a função termina.

## 6.11 Funções que nunca retornam: `never`

O tipo de retorno `never` indica uma função que **nunca termina normalmente**: ela sempre encerra o programa ou lança um erro.

```php
<?php

function encerrarComErro(string $mensagem): never
{
    fwrite(STDERR, "Erro: $mensagem\n");
    exit(1);
}

$arquivo = 'config.ini';

if (!file_exists($arquivo)) {
    encerrarComErro("o arquivo $arquivo não existe.");
}
```

O `never`, do PHP 8.1, documenta essa intenção e permite que o PHP e as ferramentas de análise de código, como o PHPStan do Capítulo 20, saibam que nada depois daquela chamada vai rodar. `STDERR` é o canal de erros do terminal, separado da saída normal.

## 6.12 Organizando funções em arquivos

Conforme o número de funções cresce, faz sentido guardá-las em arquivos separados e carregá-las onde forem necessárias. Para isso, use `require_once`:

```php
<?php

require_once __DIR__ . '/src/utilitarios.php';
```

- `require_once` carrega o arquivo uma única vez, mesmo que a linha seja executada de novo. Se o arquivo não existir, o programa para com um erro.
- `__DIR__` é uma constante com a pasta do arquivo atual. Usá-la garante que o caminho funcione de qualquer lugar de onde o script for chamado.

Existe também o `include`, que só mostra um aviso quando o arquivo não existe, e o programa continua. Para código, prefira sempre `require_once`: se uma função não foi carregada, é melhor parar logo. No Capítulo 15, o Composer vai fazer esse carregamento automaticamente, e você não vai mais precisar escrever `require_once`.

## 6.13 Projeto prático: biblioteca de utilitários

Agora você vai criar cinco funções que o blog da Parte 6 vai usar:

| Função | O que faz | Exemplo |
| --- | --- | --- |
| `gerarSlug()` | Cria o trecho amigável da URL de um post | `'Ação & Reação'` → `'acao-reacao'` |
| `resumirTexto()` | Corta um texto sem quebrar palavras, para listagens | `'Uma frase um pouco maior...'` → `'Uma frase um pouco...'` |
| `tempoDeLeitura()` | Estima os minutos de leitura de um post | 450 palavras → `3` |
| `formatarData()` | Escreve datas em português | `'5 de dezembro de 2026'` |
| `formatarMoeda()` | Formata valores em reais | `1234.5` → `'R$ 1.234,50'` |

### O arquivo de funções

Crie `cap06/projeto/src/utilitarios.php`:

```php
<?php

declare(strict_types=1);

/**
 * Transforma um texto em um "slug", o trecho de URL amigável.
 * Exemplo: "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
 */
function gerarSlug(string $texto, string $separador = '-'): string
{
    // Remove acentos e passa para minúsculas: "Ação" vira "acao"
    $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);

    // Troca tudo o que não for letra ou número pelo separador
    $slug = preg_replace('/[^a-z0-9]+/', $separador, $semAcentos);

    // Remove separadores sobrando no início e no fim
    return trim($slug, $separador);
}

/**
 * Corta um texto em um limite de caracteres sem quebrar palavras no meio.
 */
function resumirTexto(string $texto, int $limite = 160, string $sufixo = '...'): string
{
    // Remove tags HTML e junta espaços e quebras de linha repetidos
    $limpo = trim(preg_replace('/\s+/', ' ', strip_tags($texto)));

    if (mb_strlen($limpo) <= $limite) {
        return $limpo;
    }

    $cortado = mb_substr($limpo, 0, $limite);
    $ultimoEspaco = mb_strrpos($cortado, ' ');

    if ($ultimoEspaco !== false) {
        $cortado = mb_substr($cortado, 0, $ultimoEspaco);
    }

    // Tira pontuação solta no fim antes de acrescentar o sufixo
    return rtrim($cortado, ' .,;:!?-') . $sufixo;
}

/**
 * Estima o tempo de leitura de um texto, em minutos (no mínimo 1).
 */
function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
{
    $palavras = preg_split('/\s+/', trim(strip_tags($texto)), flags: PREG_SPLIT_NO_EMPTY);

    return max(1, (int) ceil(count($palavras) / $palavrasPorMinuto));
}

/**
 * Formata uma data por extenso em português.
 * O padrão segue a notação da biblioteca ICU: "d 'de' MMMM 'de' y" gera "5 de dezembro de 2026".
 */
function formatarData(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
{
    $formatador = new IntlDateFormatter(
        'pt_BR',
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        $data->getTimezone(),
        pattern: $padrao,
    );

    return $formatador->format($data);
}

/**
 * Formata um valor como moeda brasileira: 1234.5 vira "R$ 1.234,50".
 */
function formatarMoeda(float $valor): string
{
    $formatador = new NumberFormatter('pt_BR', NumberFormatter::CURRENCY);

    return $formatador->formatCurrency($valor, 'BRL');
}
```

Algumas funções usam recursos que ainda não foram explicados em detalhes:

- `transliterator_transliterate()`, `IntlDateFormatter` e `NumberFormatter` vêm da extensão `intl`, instalada no Capítulo 2. Ela conhece as regras de cada idioma, como os nomes dos meses em português e o formato da nossa moeda (PHP GROUP, 2026e).
- `preg_replace()` e `preg_split()` usam **expressões regulares**, padrões para encontrar trechos de texto. `/[^a-z0-9]+/` significa "um ou mais caracteres que não sejam letras de a a z nem algarismos", e `/\s+/` significa "um ou mais espaços, tabulações ou quebras de linha". Você vai ver expressões regulares com mais calma no Capítulo 8.
- `DateTimeInterface` é o tipo das datas no PHP. Datas são o assunto do Capítulo 8.
- Os comentários que começam com `/**` são **DocBlocks**, um padrão de documentação que os editores mostram quando você passa o mouse sobre a função.

Repare que nenhuma função usa `echo`. Todas recebem dados pelos parâmetros e devolvem o resultado pelo `return`. Por isso, elas servem tanto para o terminal quanto para uma página web ou para uma API, e podem ser testadas com facilidade.

### Usando as funções

Crie `cap06/projeto/demo.php`:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/src/utilitarios.php';

$titulo = 'Ação & Reação: 10 dicas de PHP 8.6!';
$conteudo = <<<HTML
    <p>O PHP 8.6 chegou com <strong>aplicação parcial de funções</strong>, um recurso que
    combina muito bem com o operador pipe do PHP 8.5.</p>
    <p>Neste post, você vai ver exemplos práticos de cada novidade e entender quando
    vale a pena usá-las no dia a dia.</p>
    HTML;
$publicadoEm = new DateTimeImmutable('2026-12-05 14:30', new DateTimeZone('America/Sao_Paulo'));

echo 'Slug: ' . gerarSlug($titulo) . "\n";
echo 'Resumo: ' . resumirTexto($conteudo, 80) . "\n";
echo 'Leitura: ' . tempoDeLeitura($conteudo) . " min\n";
echo 'Publicado em: ' . formatarData($publicadoEm) . "\n";
echo 'Data curta: ' . formatarData($publicadoEm, 'dd/MM/yyyy HH:mm') . "\n";
echo 'Dia da semana: ' . formatarData($publicadoEm, 'EEEE') . "\n";
echo 'Preço do curso: ' . formatarMoeda(1234.5) . "\n";

// As funções combinam bem com o pipe e a aplicação parcial
$urlDoPost = $titulo
    |> gerarSlug(...)
    |> sprintf('https://meublog.dev/posts/%s', ?);

echo "URL: $urlDoPost\n";
```

Resultado:

```text
Slug: acao-reacao-10-dicas-de-php-8-6
Resumo: O PHP 8.6 chegou com aplicação parcial de funções, um recurso que combina muito...
Leitura: 1 min
Publicado em: 5 de dezembro de 2026
Data curta: 05/12/2026 14:30
Dia da semana: sábado
Preço do curso: R$ 1.234,50
URL: https://meublog.dev/posts/acao-reacao-10-dicas-de-php-8-6
```

### Verificando as funções

Como saber se as funções continuam certas depois de uma alteração? Escrevendo verificações automáticas. Crie `cap06/projeto/testes.php`:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/src/utilitarios.php';

// Um verificador simples: compara o resultado com o esperado e mostra OK ou FALHOU
function verificar(string $descricao, mixed $obtido, mixed $esperado): bool
{
    $passou = $obtido === $esperado;
    $marca = $passou ? 'OK     ' : 'FALHOU ';

    echo $marca . $descricao . "\n";

    if (!$passou) {
        echo '       esperado: ' . var_export($esperado, true) . "\n";
        echo '       obtido:   ' . var_export($obtido, true) . "\n";
    }

    return $passou;
}

$resultados = [
    verificar('slug simples', gerarSlug('Olá Mundo'), 'ola-mundo'),
    verificar('slug com pontuação', gerarSlug('PHP 8.6: o que mudou?'), 'php-8-6-o-que-mudou'),
    verificar('slug com acentos', gerarSlug('Ação, Reação e Coração'), 'acao-reacao-e-coracao'),
    verificar('slug com separador', gerarSlug('Meu Post', '_'), 'meu_post'),
    verificar('slug sem sobras', gerarSlug('  --Olá!--  '), 'ola'),
    verificar('resumo curto fica igual', resumirTexto('Texto curto', 50), 'Texto curto'),
    verificar('resumo não corta palavra', resumirTexto('Uma frase um pouco maior que o limite', 20), 'Uma frase um pouco...'),
    verificar('resumo remove HTML', resumirTexto('<p>Olá <b>mundo</b></p>'), 'Olá mundo'),
    verificar('leitura mínima de 1 minuto', tempoDeLeitura('poucas palavras'), 1),
    verificar('leitura de 450 palavras', tempoDeLeitura(str_repeat('palavra ', 450)), 3),
    verificar('data por extenso', formatarData(new DateTimeImmutable('2026-01-15')), '15 de janeiro de 2026'),
    verificar('data em outro padrão', formatarData(new DateTimeImmutable('2026-01-15'), 'dd/MM/yyyy'), '15/01/2026'),
    verificar('moeda', formatarMoeda(1234.5), "R$\u{a0}1.234,50"),
];

$total = count($resultados);
$aprovados = count(array_filter($resultados));

echo "\n$aprovados de $total verificações passaram.\n";
exit($aprovados === $total ? 0 : 1);
```

```bash
docker compose exec php php cap06/projeto/testes.php
```

```text
OK     slug simples
OK     slug com pontuação
...
OK     moeda

13 de 13 verificações passaram.
```

Experimente quebrar uma função de propósito, por exemplo, trocando o separador padrão de `gerarSlug()` para `'_'`, e rode as verificações de novo. As linhas com `FALHOU` mostram exatamente o que mudou. No Capítulo 16, você vai trocar este verificador caseiro pelo PHPUnit, a ferramenta profissional de testes do PHP, mas a ideia é a mesma.

> **Cuidado:** repare no teste da moeda. O espaço entre `R$` e o número não é um espaço comum, mas um **espaço não separável** (`\u{a0}`), que impede a quebra de linha entre o símbolo e o valor. Se você comparar o resultado com `'R$ 1.234,50'` digitado no teclado, a verificação falha. Detalhes assim são o motivo de existirem testes.

## Resumo

- Funções têm nome, parâmetros, tipo de retorno e corpo. Declare sempre os tipos.
- Valores padrão, argumentos nomeados, `?tipo` e union types deixam as funções flexíveis e as chamadas legíveis.
- Parâmetros variádicos (`...$itens`) recebem quantos argumentos forem passados.
- Cada função tem o seu próprio escopo. Entregue os dados por parâmetros e evite `global`.
- Closures e arrow functions são funções anônimas. Arrow functions capturam as variáveis de fora sozinhas.
- `nomeDaFuncao(...)` cria uma `Closure` a partir de uma função existente (PHP 8.1).
- O pipe `|>` (PHP 8.5) encadeia funções na ordem em que são aplicadas. Arrow functions no pipe vão entre parênteses.
- A aplicação parcial (PHP 8.6) fixa alguns argumentos e deixa outros em aberto com `?` e `...`.
- Funções recursivas chamam a si mesmas e precisam de um caso base.
- `require_once __DIR__ . '/arquivo.php'` carrega funções de outro arquivo.

## Exercícios

1. Escreva `calcularMedia(float ...$notas): float`, que devolve a média das notas recebidas, ou `0.0` se nenhuma for passada. Teste com `calcularMedia(7.5, 8.0, 9.0)` e com um array espalhado.
2. Escreva `formatarTelefone(string $telefone): string`, que recebe só os algarismos de um telefone e devolve no formato `(27) 99999-8888` para celulares (11 dígitos) ou `(27) 3333-4444` para fixos (10 dígitos). Se o número tiver outro tamanho, devolva-o como veio. Dica: remova o que não for algarismo com `preg_replace('/\D/', '', $telefone)` e use `match` com `strlen()`.
3. Escreva `criarContador(int $inicio = 0): Closure`, que devolve uma função. Cada vez que essa função for chamada, ela deve devolver o próximo número: 1, 2, 3... Crie dois contadores independentes e mostre que um não interfere no outro. Dica: use `use (&$valor)`.
4. Use o operador pipe para transformar `'   OLÁ, MUNDO DO PHP   '` em `'Olá, mundo do php'`. Dica: a função `mb_ucfirst()`, do PHP 8.4, passa a primeira letra para maiúscula.
5. Desafio: acrescente duas funções à biblioteca de utilitários: `iniciais(string $nome): string`, que devolve `'PRB'` para `'Paulo Roberto Bolsanello'`, e `pluralizar(int $quantidade, string $singular, string $plural): string`, que devolve `'1 comentário'` ou `'5 comentários'`. Use `pluralizar()` junto com `tempoDeLeitura()` para mostrar "2 minutos de leitura".

As respostas estão na pasta `codigo/cap06/respostas` do repositório.

## Referências

GARFIELD, Larry. **Pipe operator v3**. PHP RFC. [*S. l.*], 2025. Disponível em: https://wiki.php.net/rfc/pipe-operator-v3. Acesso em: 5 dez. 2026.

GARFIELD, Larry; LE BLANC, Arnaud. **Partial Function Application v2**. PHP RFC. [*S. l.*], 2025. Disponível em: https://wiki.php.net/rfc/partial_function_application_v2. Acesso em: 5 dez. 2026.

PHP GROUP. **Funções definidas pelo usuário**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/functions.user-defined.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Funções anônimas**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/functions.anonymous.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Sintaxe de callable de primeira classe**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/functions.first_class_callable_syntax.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Partial function application**. PHP Manual. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/en/functions.partial-application.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Internationalization Functions (intl)**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/book.intl.php. Acesso em: 5 dez. 2026.
