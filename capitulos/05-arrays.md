# Capítulo 5: Arrays

Neste capítulo, você vai:

- criar arrays indexados, associativos e multidimensionais;
- adicionar, alterar, remover e verificar itens com segurança;
- usar desestruturação e o operador spread;
- buscar itens com `in_array()`, `array_search()` e as funções novas do PHP 8.4, como `array_find()` e `array_any()`;
- transformar dados com `array_map()`, `array_filter()`, `array_reduce()` e `array_column()`;
- combinar, fatiar e ordenar arrays, inclusive em português, com acentos;
- construir uma lista de tarefas completa no terminal.

**Pré-requisitos:** Capítulos 3 e 4.

**Código do capítulo:** pasta `codigo/cap05` do repositório do livro. Rode os exemplos com `docker compose exec php php cap05/exemplos/nome-do-arquivo.php`.

## 5.1 O que é um array

Até aqui, cada variável guardou um único valor. Mas os programas lidam o tempo todo com **coleções**: a lista de produtos de uma loja, os posts de um blog, as notas de uma turma. Para isso, o PHP tem o **array**, uma variável que guarda vários valores, cada um identificado por uma **chave** (PHP GROUP, 2026a).

O array é, de longe, a estrutura mais usada do PHP. Os dados que vêm de um formulário chegam como array. As linhas de uma consulta ao banco de dados chegam como arrays. As configurações de um projeto costumam ser arrays. Dominar os arrays e as suas funções é o que separa quem escreve PHP com dificuldade de quem escreve PHP com fluência.

## 5.2 Criando arrays

Existem dois tipos principais de array, e a diferença está nas chaves:

```php
<?php

declare(strict_types=1);

// Array indexado: as chaves são 0, 1, 2...
$cores = ['vermelho', 'verde', 'azul'];

echo $cores[0] . "\n";      // vermelho
echo $cores[2] . "\n";      // azul
echo count($cores) . "\n";  // 3

// Array associativo: você escolhe as chaves
$livro = [
    'titulo' => 'PHP Moderno',
    'paginas' => 420,
    'disponivel' => true,
];

echo $livro['titulo'] . "\n";  // PHP Moderno
```

- Em um **array indexado**, o PHP numera os itens automaticamente, **começando do zero**. O primeiro item é `$cores[0]`, e o último, em uma lista de três, é `$cores[2]`.
- Em um **array associativo**, cada valor tem um nome, como `'titulo'`. Ele funciona como uma ficha, em que cada campo tem um rótulo.

A Figura 5.1 mostra os dois arrays do exemplo: cada valor fica guardado junto da sua chave.

![Figura 5.1 – Um array indexado e um array associativo](../figuras/cap05/arrays-indexado-associativo.png)

*Fonte: elaborada pelo autor (2026).*

A função `count()` devolve o número de itens. Para ver o conteúdo inteiro de um array, use `print_r()`, mais fácil de ler, ou `var_dump()`, que também mostra os tipos:

```php
<?php

print_r($cores);
var_dump($livro);
```

```text
Array
(
    [0] => vermelho
    [1] => verde
    [2] => azul
)
array(3) {
  ["titulo"]=>
  string(11) "PHP Moderno"
  ["paginas"]=>
  int(420)
  ["disponivel"]=>
  bool(true)
}
```

> **Boa prática:** escreva arrays com colchetes, `[]`. Você vai encontrar a forma antiga, `array('a', 'b')`, em códigos mais velhos. Ela funciona, mas a forma curta é o padrão moderno. Quando um array ocupar várias linhas, deixe uma vírgula também depois do último item, como no exemplo do `$livro`. Assim, acrescentar um item no futuro mexe em uma linha só.

## 5.3 Adicionando, alterando e removendo itens

```php
<?php

declare(strict_types=1);

$compras = ['arroz', 'feijão'];

// Adicionando no fim
$compras[] = 'café';
array_push($compras, 'leite', 'pão');

// Adicionando no início
array_unshift($compras, 'açúcar');

// Alterando um item
$compras[1] = 'arroz integral';

print_r($compras);
```

```text
Array
(
    [0] => açúcar
    [1] => arroz integral
    [2] => feijão
    [3] => café
    [4] => leite
    [5] => pão
)
```

A forma `$compras[] = 'café'` acrescenta um item no fim. É a mais comum e a mais rápida. `array_push()` faz o mesmo e aceita vários itens de uma vez. `array_unshift()` acrescenta no início e renumera todos os outros.

Para remover itens:

```php
<?php

// Removendo do fim e do início
$ultimo = array_pop($compras);      // remove e devolve 'pão'
$primeiro = array_shift($compras);  // remove e devolve 'açúcar'
echo "Removidos: $primeiro e $ultimo\n";

// Removendo pela chave
unset($compras[1]);
print_r($compras);
```

```text
Removidos: açúcar e pão
Array
(
    [0] => arroz integral
    [2] => café
    [3] => leite
)
```

Repare no detalhe: depois do `unset()`, a chave 1 sumiu, e as outras **não foram renumeradas**. O array ficou com as chaves 0, 2 e 3. Se você precisar da numeração em sequência de novo, use `array_values()`, que devolve uma cópia com as chaves refeitas:

```php
<?php

$compras = array_values($compras);
// [0 => 'arroz integral', 1 => 'café', 2 => 'leite']
```

## 5.4 Chaves que podem não existir

Ler uma chave que não existe é um dos erros mais comuns em PHP. O resultado é um aviso (`Warning: Undefined array key`) e o valor `null`. Há três ferramentas para lidar com isso:

```php
<?php

declare(strict_types=1);

$usuario = ['nome' => 'Bia', 'email' => 'bia@exemplo.com', 'telefone' => null];

// Valor padrão com ??
echo ($usuario['cidade'] ?? 'Cidade não informada') . "\n";

// isset: a chave existe e o valor não é null
var_dump(isset($usuario['email']));     // bool(true)
var_dump(isset($usuario['telefone']));  // bool(false)

// array_key_exists: a chave existe, mesmo com valor null
var_dump(array_key_exists('telefone', $usuario));  // bool(true)
```

- `??` é o jeito mais curto de ler uma chave com valor padrão. Use-o sempre que a chave puder faltar.
- `isset()` responde se a chave existe **e** tem um valor diferente de `null`.
- `array_key_exists()` responde só se a chave existe, mesmo que o valor seja `null`.

A diferença entre os dois últimos aparece no `'telefone'`: a chave existe, mas vale `null`.

### Primeiro e último

```php
<?php

echo array_key_first($usuario) . "\n";  // nome
echo array_key_last($usuario) . "\n";   // telefone
echo array_first($usuario) . "\n";      // Bia
var_dump(array_last($usuario));         // NULL
```

> **Novidade do PHP 8.5:** as funções `array_first()` e `array_last()`, que devolvem o primeiro e o último **valor**, surgiram no PHP 8.5 (PHP.WATCH, 2026a). Antes, era preciso combinar `array_key_first()` com o acesso pela chave, ou usar funções como `reset()` e `end()`, que mexem no ponteiro interno do array.

### Lista ou não?

Um array é uma **lista** quando as chaves são exatamente 0, 1, 2 e assim por diante, sem buracos. A função `array_is_list()`, do PHP 8.1, faz essa verificação:

```php
<?php

var_dump(array_is_list(['a', 'b', 'c']));         // bool(true)
var_dump(array_is_list([1 => 'a', 2 => 'b']));    // bool(false)
```

Essa distinção vai importar no Capítulo 8, porque uma lista vira um array em JSON, e um array associativo vira um objeto.

## 5.5 Arrays dentro de arrays

Um item de um array pode ser outro array. É assim que se representa uma tabela, em que cada linha é um registro:

```php
<?php

declare(strict_types=1);

$produtos = [
    ['id' => 1, 'nome' => 'Teclado', 'preco' => 150.0, 'categoria' => 'Periféricos', 'estoque' => 12],
    ['id' => 2, 'nome' => 'Monitor', 'preco' => 899.9, 'categoria' => 'Monitores', 'estoque' => 0],
    ['id' => 3, 'nome' => 'Mouse', 'preco' => 79.9, 'categoria' => 'Periféricos', 'estoque' => 30],
    ['id' => 4, 'nome' => 'Webcam', 'preco' => 249.0, 'categoria' => 'Periféricos', 'estoque' => 5],
];

echo $produtos[1]['nome'] . "\n";  // Monitor

foreach ($produtos as $produto) {
    $preco = number_format($produto['preco'], 2, ',', '.');
    echo "{$produto['nome']}: R$ $preco\n";
}
```

```text
Monitor
Teclado: R$ 150,00
Monitor: R$ 899,90
Mouse: R$ 79,90
Webcam: R$ 249,00
```

Para chegar a um valor, encadeie as chaves: `$produtos[1]['nome']` significa "no item 1, a chave `nome`". Esse formato, uma **lista de arrays associativos**, é exatamente o que você vai receber do banco de dados no Capítulo 10. Por isso, a maioria dos exemplos deste capítulo usa essa lista de produtos.

Um array dentro de um array também representa uma grade, como um tabuleiro:

```php
<?php

$tabuleiro = [
    ['X', 'O', 'X'],
    [' ', 'X', 'O'],
    ['O', ' ', 'X'],
];

echo "Centro: {$tabuleiro[1][1]}\n";  // Centro: X
```

## 5.6 Desestruturação

**Desestruturar** é tirar valores de um array e guardá-los em variáveis, em uma única linha:

```php
<?php

declare(strict_types=1);

// Desestruturando uma lista
$coordenadas = [-20.3155, -40.3128];
[$latitude, $longitude] = $coordenadas;
echo "Lat: $latitude, Long: $longitude\n";

// Pulando posições
[, , $terceiro] = ['ouro', 'prata', 'bronze'];
echo $terceiro . "\n";  // bronze

// Desestruturando pelas chaves
$pessoa = ['nome' => 'Caio', 'idade' => 34, 'cidade' => 'Vila Velha'];
['nome' => $nome, 'cidade' => $cidade] = $pessoa;
echo "$nome mora em $cidade\n";  // Caio mora em Vila Velha

// Trocando dois valores sem variável auxiliar
$a = 1;
$b = 2;
[$a, $b] = [$b, $a];
echo "a = $a, b = $b\n";  // a = 2, b = 1
```

A desestruturação também funciona dentro do `foreach`, o que deixa laços sobre listas de arrays bem mais legíveis:

```php
<?php

$pontos = [[0, 0], [3, 4], [6, 8]];

foreach ($pontos as [$x, $y]) {
    echo "Ponto ($x, $y)\n";
}
```

Você já usou desestruturação no jogo do Capítulo 4, para receber os dois valores devolvidos pelo `match` da dificuldade.

## 5.7 O operador spread

O operador `...` (chamado de **spread**, "espalhar") abre um array dentro de outro:

```php
<?php

declare(strict_types=1);

$frutas = ['maçã', 'banana'];
$verduras = ['alface', 'couve'];

$feira = [...$frutas, 'tomate', ...$verduras];
// ['maçã', 'banana', 'tomate', 'alface', 'couve']
```

Com arrays associativos, ele é ótimo para combinar configurações. Quando a mesma chave aparece duas vezes, **vence a última**:

```php
<?php

$padrao = ['tema' => 'claro', 'idioma' => 'pt-BR', 'itensPorPagina' => 10];
$escolhas = ['tema' => 'escuro'];

$configuracao = [...$padrao, ...$escolhas];
// ['tema' => 'escuro', 'idioma' => 'pt-BR', 'itensPorPagina' => 10]
```

A função `array_merge($padrao, $escolhas)` dá o mesmo resultado. Já o operador `+` funciona ao contrário: ele mantém o valor do array da **esquerda** e só acrescenta as chaves que faltam. Por isso, `$escolhas + $padrao` também chega ao mesmo resultado.

> **Novidade do PHP 8.1:** até o PHP 8.0, o spread só aceitava arrays com chaves numéricas. Desde o PHP 8.1, ele também funciona com chaves de texto (PHP GROUP, 2026a).

## 5.8 Funções anônimas curtas: um aperitivo

Muitas funções de array recebem uma **regra** que diz o que fazer com cada item. Essa regra é escrita como uma pequena função sem nome, uma **arrow function**:

```php
fn (array $p) => $p['preco'] > 500
```

Leia assim: "dado um produto `$p`, responda se o preço dele é maior que 500". A palavra `fn` abre a função, entre parênteses vem o item que ela recebe e, depois da seta `=>`, o resultado que ela devolve. No Capítulo 6, você vai estudar funções a fundo. Para este capítulo, basta ler as arrow functions dessa forma.

## 5.9 Buscando itens

```php
<?php

declare(strict_types=1);

$numeros = [10, 25, 3, 42, 7, 18];

// Existe?
var_dump(in_array(42, $numeros, true));    // bool(true)
var_dump(in_array('42', $numeros, true));  // bool(false)

// Em que posição?
var_dump(array_search(3, $numeros, true));   // int(2)
var_dump(array_search(99, $numeros, true));  // bool(false)
```

- `in_array()` responde se um valor está no array.
- `array_search()` devolve a chave do valor, ou `false` se ele não existir.

> **Cuidado:** passe sempre `true` como terceiro argumento de `in_array()` e `array_search()`. Ele liga a comparação estrita (`===`). Sem ele, o PHP compara com `==`, e `in_array('42', $numeros)` daria `true`, misturando texto e número. E atenção ao resultado de `array_search()`: a chave encontrada pode ser `0`, que também é "falsa". Compare sempre com `=== false`.

### Buscando com uma condição: as funções do PHP 8.4

E se você não sabe o valor exato, mas sabe a **condição**? Por exemplo: "o primeiro produto com preço acima de 500". O PHP 8.4 trouxe quatro funções para isso (PHP.WATCH, 2026b):

```php
<?php

$produtos = [
    ['nome' => 'Teclado', 'preco' => 150.0, 'estoque' => 12],
    ['nome' => 'Monitor', 'preco' => 899.9, 'estoque' => 0],
    ['nome' => 'Mouse', 'preco' => 79.9, 'estoque' => 30],
];

// O primeiro item que atende à condição
$caro = array_find($produtos, fn (array $p) => $p['preco'] > 500);
echo $caro['nome'] . "\n";  // Monitor

// A chave desse item
$posicao = array_find_key($produtos, fn (array $p) => $p['nome'] === 'Mouse');
echo $posicao . "\n";  // 2

// Algum item atende? Todos atendem?
var_dump(array_any($produtos, fn (array $p) => $p['estoque'] === 0));  // bool(true)
var_dump(array_all($produtos, fn (array $p) => $p['preco'] < 1000));   // bool(true)
```

| Função | Pergunta que responde | Devolve |
| --- | --- | --- |
| `array_find()` | Qual é o primeiro item que atende? | O item, ou `null` |
| `array_find_key()` | Qual é a chave desse item? | A chave, ou `null` |
| `array_any()` | Algum item atende? | `true` ou `false` |
| `array_all()` | Todos os itens atendem? | `true` ou `false` |

> **Novidade do PHP 8.4:** antes dessas funções, cada uma dessas perguntas exigia um `foreach` com uma variável auxiliar e um `break`. Agora é uma linha. As quatro param de procurar assim que encontram a resposta, então são rápidas mesmo em listas grandes.

## 5.10 Transformando arrays: `map`, `filter` e `reduce`

Três funções resolvem a maior parte do trabalho com coleções. Entendê-las bem muda a forma como você escreve código. A Figura 5.2 resume o que cada uma faz com a mesma lista de números.

![Figura 5.2 – O que array_map, array_filter e array_reduce fazem](../figuras/cap05/map-filter-reduce.png)

*Fonte: elaborada pelo autor (2026).*

### `array_map()`: transformar cada item

`array_map()` aplica uma regra a cada item e devolve um **novo array** com os resultados, do mesmo tamanho do original:

```php
<?php

$nomesMaiusculos = array_map(fn (array $p) => mb_strtoupper($p['nome']), $produtos);
// ['TECLADO', 'MONITOR', 'MOUSE', 'WEBCAM']

$comDesconto = array_map(
    fn (array $p) => [...$p, 'preco' => round($p['preco'] * 0.9, 2)],
    $produtos,
);
echo $comDesconto[0]['preco'] . "\n";  // 135
```

O segundo exemplo combina `array_map()` com o spread: para cada produto, cria uma cópia com todos os campos (`...$p`) e troca só o preço. O array `$produtos` original não muda.

> **Cuidado:** a ordem dos argumentos é diferente entre as funções. `array_map()` recebe primeiro a regra e depois o array. `array_filter()` e `array_reduce()` recebem primeiro o array. Essa inconsistência é antiga e não vai mudar, então, na dúvida, consulte o manual.

### `array_filter()`: manter só alguns itens

`array_filter()` devolve um novo array só com os itens para os quais a regra responde `true`:

```php
<?php

$emEstoque = array_filter($produtos, fn (array $p) => $p['estoque'] > 0);
echo count($emEstoque) . " produtos em estoque\n";  // 3 produtos em estoque
print_r(array_keys($emEstoque));
```

```text
Array
(
    [0] => 0
    [1] => 2
    [2] => 3
)
```

Repare nas chaves: 0, 2 e 3. O `array_filter()` **mantém as chaves originais**, e o Monitor, que estava na posição 1, saiu. Se você precisar de uma lista numerada em sequência, envolva o resultado em `array_values()`.

### `array_reduce()`: juntar tudo em um único valor

`array_reduce()` percorre o array acumulando um resultado. A regra recebe o acumulado até agora e o item atual, e devolve o novo acumulado:

```php
<?php

$valorDoEstoque = array_reduce(
    $produtos,
    fn (float $total, array $p) => $total + $p['preco'] * $p['estoque'],
    0.0,
);
echo 'Valor do estoque: R$ ' . number_format($valorDoEstoque, 2, ',', '.') . "\n";
// Valor do estoque: R$ 5.442,00
```

O terceiro argumento, `0.0`, é o valor inicial do acumulado. A conta fica assim: começa em 0; soma 150 × 12 do teclado; soma 899,90 × 0 do monitor; e assim por diante.

As três funções juntas formam um vocabulário poderoso: **filtrar** o que interessa, **transformar** cada item e **reduzir** a um resultado. Muitas tarefas que exigiriam vários laços com variáveis auxiliares viram uma sequência dessas três chamadas.

### `array_column()`: extraindo uma coluna

Em uma lista de registros, `array_column()` extrai um campo de todos eles. É uma das funções mais úteis do PHP:

```php
<?php

$nomes = array_column($produtos, 'nome');
// ['Teclado', 'Monitor', 'Mouse', 'Webcam']

$precoPorNome = array_column($produtos, 'preco', 'nome');
// ['Teclado' => 150.0, 'Monitor' => 899.9, 'Mouse' => 79.9, 'Webcam' => 249.0]
```

Com o terceiro argumento, ela usa outro campo como chave. Isso transforma uma lista em um "dicionário", em que você busca o preço direto pelo nome: `$precoPorNome['Mouse']`.

### Somando e contando

```php
<?php

echo array_sum(array_column($produtos, 'estoque')) . " unidades\n";  // 47 unidades
print_r(array_count_values(array_column($produtos, 'categoria')));
```

```text
Array
(
    [Periféricos] => 3
    [Monitores] => 1
)
```

`array_sum()` soma os valores, e `array_count_values()` conta quantas vezes cada valor aparece. Combinadas com `array_column()`, elas respondem perguntas como "quantas unidades há em estoque?" e "quantos produtos há em cada categoria?".

## 5.11 Combinando e fatiando

```php
<?php

$turmaA = ['Ana', 'Bruno', 'Carla', 'Diego'];
$turmaB = ['Carla', 'Eduardo', 'Ana', 'Fábio'];

array_values(array_intersect($turmaA, $turmaB));   // ['Ana', 'Carla']: estão nas duas
array_values(array_diff($turmaA, $turmaB));        // ['Bruno', 'Diego']: só na turma A
array_values(array_unique([...$turmaA, ...$turmaB]));
// ['Ana', 'Bruno', 'Carla', 'Diego', 'Eduardo', 'Fábio']: todos, sem repetir

$campos = ['nome', 'email', 'cidade'];
$valores = ['Gabi', 'gabi@exemplo.com', 'Cariacica'];
array_combine($campos, $valores);
// ['nome' => 'Gabi', 'email' => 'gabi@exemplo.com', 'cidade' => 'Cariacica']

array_flip(['a' => 1, 'b' => 2]);  // [1 => 'a', 2 => 'b']
```

Para gerar e fatiar arrays:

```php
<?php

range(1, 5);              // [1, 2, 3, 4, 5]
range('a', 'e');          // ['a', 'b', 'c', 'd', 'e']
range(0, 100, 25);        // [0, 25, 50, 75, 100]
array_fill(0, 3, 'vazio');  // ['vazio', 'vazio', 'vazio']

$letras = range('a', 'h');
array_slice($letras, 2, 3);  // ['c', 'd', 'e']: a partir da posição 2, pega 3
array_chunk($letras, 3);     // [['a','b','c'], ['d','e','f'], ['g','h']]
```

`array_slice()` é a base da **paginação**: para mostrar a página 2 de uma lista com 10 itens por página, pegue `array_slice($itens, 10, 10)`. `array_chunk()` divide uma lista em grupos, útil para montar linhas de uma grade de produtos. No blog, a paginação será feita direto no banco, mas a ideia é a mesma.

## 5.12 Ordenando

O PHP tem uma família de funções de ordenação. Todas **alteram o próprio array** em vez de devolver um novo:

```php
<?php

$numeros = [42, 7, 18, 3, 25];

sort($numeros);    // 3, 7, 18, 25, 42
rsort($numeros);   // 42, 25, 18, 7, 3

$notas = ['Ana' => 8.5, 'Bruno' => 6.0, 'Carla' => 9.5];

asort($notas);    // pelos valores, mantendo as chaves: Bruno, Ana, Carla
arsort($notas);   // pelos valores, decrescente: Carla, Ana, Bruno
ksort($notas);    // pelas chaves: Ana, Bruno, Carla
```

| Função | Ordena por | Mantém as chaves? | Ordem |
| --- | --- | --- | --- |
| `sort()` | Valor | Não | Crescente |
| `rsort()` | Valor | Não | Decrescente |
| `asort()` | Valor | Sim | Crescente |
| `arsort()` | Valor | Sim | Decrescente |
| `ksort()` | Chave | Sim | Crescente |
| `krsort()` | Chave | Sim | Decrescente |
| `usort()` | Sua regra | Não | A que você definir |

> **Cuidado:** use `sort()` só em listas. Em um array associativo, como `$notas`, ela joga fora os nomes e deixa só as notas. Para associativos, use `asort()` ou `arsort()`.

### Ordenando textos em português

```php
<?php

$cidades = ['Vitória', 'Afonso Cláudio', 'Ecoporanga', 'Águia Branca'];
sort($cidades);
// ['Afonso Cláudio', 'Ecoporanga', 'Vitória', 'Águia Branca']
```

"Águia Branca" foi parar no fim. O `sort()` compara os **bytes** dos textos, e o "Á" vem depois de todas as letras sem acento na tabela de caracteres. Para ordenar na ordem alfabética do português, use a classe `Collator`, da extensão `intl`, instalada no ambiente do Capítulo 2 (PHP GROUP, 2026c):

```php
<?php

$collator = new Collator('pt_BR');
$collator->sort($cidades);
// ['Afonso Cláudio', 'Águia Branca', 'Ecoporanga', 'Vitória']
```

### Ordenando com a sua regra: `usort()`

Para ordenar uma lista de registros, use `usort()` com uma regra que compara dois itens. O operador `<=>` do Capítulo 3 foi feito para isso:

```php
<?php

usort($produtos, fn (array $a, array $b) => $a['preco'] <=> $b['preco']);
echo implode(', ', array_column($produtos, 'nome')) . "\n";
// Mouse, Teclado, Webcam, Monitor
```

Para ordenar do maior para o menor, inverta os lados: `$b['preco'] <=> $a['preco']`.

E para ordenar por **dois critérios**? Compare arrays com `<=>`. O PHP compara o primeiro elemento e, só em caso de empate, passa para o segundo:

```php
<?php

// Categoria (A-Z) e, dentro dela, preço (maior primeiro)
usort($produtos, fn (array $a, array $b) => [$a['categoria'], $b['preco']] <=> [$b['categoria'], $a['preco']]);
```

```text
Monitores - Monitor - 899.9
Periféricos - Webcam - 249
Periféricos - Teclado - 150
Periféricos - Mouse - 79.9
```

Repare na troca proposital de `$a` e `$b` no preço: a categoria fica crescente, e o preço, decrescente. Esse truque substitui um bloco de `if` com vários casos.

> **Cuidado:** como as funções de ordenação alteram o array original, copie-o antes se precisar das duas versões: `$ordenado = $original; sort($ordenado);`. No PHP, atribuir um array a outra variável cria uma cópia independente.

## 5.13 Arrays e textos

Duas funções fazem a ponte entre textos e arrays:

```php
<?php

$csv = 'PHP,PostgreSQL,Docker,Nginx';
$tecnologias = explode(',', $csv);    // ['PHP', 'PostgreSQL', 'Docker', 'Nginx']
echo implode(' + ', $tecnologias);    // PHP + PostgreSQL + Docker + Nginx
```

`explode()` quebra um texto em pedaços, usando um separador. `implode()` faz o caminho inverso. Juntas com as funções de array, elas resolvem muitos problemas de texto. Veja como limpar uma lista de tags digitada por um usuário, exatamente o que o blog vai precisar no Capítulo 25:

```php
<?php

$entrada = ' PHP, docker ,php,  Postgres, Docker ';
$tags = array_unique(array_map(
    fn (string $tag) => mb_strtolower(trim($tag)),
    explode(',', $entrada),
));
echo implode(', ', $tags) . "\n";  // php, docker, postgres
```

Leia de dentro para fora: o `explode()` separa nas vírgulas; o `array_map()` tira os espaços e passa tudo para minúsculas; o `array_unique()` remove as repetidas.

## 5.14 Alterando itens dentro do `foreach`

Dentro de um `foreach`, a variável do item é uma **cópia**. Alterá-la não muda o array:

```php
<?php

$precos = [10.0, 20.0, 30.0];

foreach ($precos as $preco) {
    $preco *= 2;
}
// $precos continua [10, 20, 30]

foreach ($precos as &$preco) {
    $preco *= 2;
}
unset($preco);
// $precos agora é [20, 40, 60]
```

O `&` antes da variável cria uma **referência**: `$preco` passa a apontar para o próprio item do array, e não para uma cópia.

> **Cuidado:** depois de um `foreach` com `&`, a variável continua apontando para o último item. Se você reutilizar o nome `$preco` mais adiante, vai alterar esse item sem querer. Por isso, sempre faça `unset($preco)` logo depois do laço. Na maioria dos casos, um `array_map()` resolve o mesmo problema sem esse risco.

## 5.15 Guia rápido das funções de array

| Para... | Use |
| --- | --- |
| Contar itens | `count()` |
| Acrescentar no fim / no início | `$a[] =`, `array_push()` / `array_unshift()` |
| Remover do fim / do início / pela chave | `array_pop()` / `array_shift()` / `unset()` |
| Ler uma chave com valor padrão | `$a['chave'] ?? 'padrão'` |
| Verificar se uma chave existe | `isset()`, `array_key_exists()` |
| Verificar se um valor existe | `in_array($v, $a, true)` |
| Achar a chave de um valor | `array_search($v, $a, true)` |
| Achar o primeiro item que atende a uma condição | `array_find()`, `array_find_key()` (8.4) |
| Saber se algum ou todos atendem | `array_any()`, `array_all()` (8.4) |
| Primeiro e último valor ou chave | `array_first()`, `array_last()` (8.5), `array_key_first()`, `array_key_last()` |
| Transformar cada item | `array_map()` |
| Manter só alguns itens | `array_filter()` |
| Reduzir a um valor | `array_reduce()`, `array_sum()`, `array_product()` |
| Extrair um campo de uma lista | `array_column()` |
| Contar repetições | `array_count_values()` |
| Juntar arrays | `[...$a, ...$b]`, `array_merge()` |
| Itens em comum / diferentes | `array_intersect()` / `array_diff()` |
| Remover repetidos | `array_unique()` |
| Refazer a numeração das chaves | `array_values()` |
| Pegar só as chaves | `array_keys()` |
| Gerar uma sequência | `range()`, `array_fill()` |
| Fatiar / dividir em grupos | `array_slice()` / `array_chunk()` |
| Ordenar | `sort()`, `asort()`, `ksort()`, `usort()` e as versões com `r` |
| Ordenar texto em português | `Collator::sort()` |
| Texto para array e vice-versa | `explode()` / `implode()` |

Fonte: PHP Group (2026b).

## 5.16 Projeto prático: lista de tarefas no terminal

Agora você vai construir uma lista de tarefas com menu, que permite adicionar, listar, buscar, concluir e remover tarefas e ver estatísticas. As tarefas ficam guardadas em um array, na memória, enquanto o programa roda. No Capítulo 8, você vai aprender a salvá-las em arquivo e, no Capítulo 10, no banco de dados.

Cada tarefa é um array associativo, e a lista é um array de tarefas, o mesmo formato da lista de produtos que você usou no capítulo todo.

Crie o arquivo `cap05/projeto/tarefas.php`:

```php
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
```

### O que cada opção usa

| Opção | Recursos do capítulo |
| --- | --- |
| 1 - Adicionar | `$tarefas[] =`, `array_key_exists()` para validar a prioridade |
| 2 - Listar todas | `usort()` com dois critérios e o enum `SortDirection` |
| 3 - Pendentes | `array_filter()` |
| 4 - Buscar | `array_filter()` com `mb_stripos()`, que busca sem diferenciar maiúsculas |
| 5 - Concluir | `array_find_key()` para achar a tarefa e alteração pela chave |
| 6 - Remover | `array_find_key()` e `unset()` |
| 7 - Estatísticas | `count()`, `array_column()`, `array_count_values()`, `array_any()`, `array_all()` |
| Exibição | desestruturação por chaves dentro do `foreach` |

Três detalhes merecem atenção:

- **O enum `SortDirection`.** O PHP 8.6 trouxe um enum com dois casos, `SortDirection::Ascending` (crescente) e `SortDirection::Descending` (decrescente), para padronizar a forma de indicar uma direção de ordenação (PHP.WATCH, 2026c). Aqui, ele guarda a escolha do usuário, e o `match` dentro do `usort()` aplica a regra certa. Você vai entender enums a fundo no Capítulo 13.
- **O desempate pelo `id`.** Nas duas direções, tarefas com a mesma prioridade aparecem na ordem em que foram criadas, porque o segundo critério é sempre `$a['id'] <=> $b['id']`.
- **A exibição compartilhada.** As opções 2, 3 e 4 só preparam a variável `$paraExibir`, e um único bloco no fim do laço mostra o resultado. Assim, o código de exibição não se repete três vezes. No Capítulo 6, você vai transformar blocos como esse em funções.

### Usando o programa

```bash
docker compose exec php php cap05/projeto/tarefas.php
```

A Figura 5.3 mostra um trecho de uso do programa, depois de cadastrar quatro tarefas e concluir a primeira. O que o usuário digitou aparece destacado.

![Figura 5.3 – A lista de tarefas em uso](../figuras/cap05/terminal-tarefas.png)

*Fonte: elaborada pelo autor (2026).*

## Resumo

- Arrays guardam vários valores, cada um com uma chave. Arrays indexados começam em 0, e arrays associativos usam chaves de texto.
- Uma lista de arrays associativos representa uma tabela, o mesmo formato que vem do banco de dados.
- Use `??`, `isset()` e `array_key_exists()` para lidar com chaves que podem faltar.
- Desestruturação e spread deixam o código mais curto e legível.
- Use `true` como terceiro argumento de `in_array()` e `array_search()`.
- `array_find()`, `array_find_key()`, `array_any()` e `array_all()`, do PHP 8.4, substituem laços de busca.
- `array_map()` transforma, `array_filter()` seleciona e `array_reduce()` acumula. `array_column()` extrai um campo de todos os registros.
- As funções de ordenação alteram o array. Use `usort()` com `<=>` para regras próprias e `Collator` para ordenar em português.

## Exercícios

1. Crie um array associativo com o nome e a nota de cinco alunos. Mostre a média da turma, o nome de quem tirou a maior e a menor nota e a lista dos aprovados (nota a partir de 7). Dica: `max()`, `min()` e `array_search()`.
2. Monte um carrinho de compras como uma lista de itens com produto, preço e quantidade. Use `array_map()` para calcular o subtotal de cada item e `array_sum()` para o total. Se o total passar de R$ 200, aplique 10% de desconto.
3. Dado um texto, mostre as três palavras que mais aparecem e quantas vezes cada uma aparece. Dica: `mb_strtolower()`, `explode()`, `array_count_values()`, `arsort()` e `array_slice()` com o quarto argumento `true`, que mantém as chaves.
4. Dada uma lista de produtos com nome e categoria, agrupe os nomes por categoria e mostre algo como `Periféricos (3): Teclado, Mouse, Webcam`. Dica: dentro do `foreach`, use `$grupos[$categoria][] = $nome;`.
5. Desafio: acrescente à lista de tarefas a opção "8 - Limpar concluídas", que remove de uma vez todas as tarefas concluídas e informa quantas foram removidas.

As respostas estão na pasta `codigo/cap05/respostas` do repositório.

## Referências

PHP GROUP. **Arrays**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.types.array.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Funções para arrays**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/ref.array.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Collator**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/class.collator.php. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.5**. [*S. l.*], 2026a. Disponível em: https://php.watch/versions/8.5. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.4**. [*S. l.*], 2026b. Disponível em: https://php.watch/versions/8.4. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.6**. [*S. l.*], 2026c. Disponível em: https://php.watch/versions/8.6. Acesso em: 5 dez. 2026.
