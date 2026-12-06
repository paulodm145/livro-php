# Capítulo 3: Variáveis, tipos e operadores

Neste capítulo, você vai:

- criar variáveis e entender as regras para dar nome a elas;
- conhecer os tipos básicos do PHP: inteiro, decimal, texto, lógico e nulo;
- trabalhar com textos usando aspas simples, aspas duplas, heredoc e nowdoc;
- entender como o PHP converte tipos e por que `===` é mais seguro que `==`;
- usar operadores aritméticos, de comparação, lógicos e de atribuição;
- criar constantes e ligar a verificação estrita de tipos;
- construir um conversor de unidades que roda no terminal.

**Pré-requisitos:** Capítulos 1 e 2. O ambiente do Capítulo 2 precisa estar no ar.

**Código do capítulo:** pasta `codigo/cap03` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap03` para dentro da pasta do ambiente (`ambiente-nginx`) e rode os exemplos pelo contêiner do PHP:

```bash
docker compose exec php php cap03/exemplos/01-variaveis.php
```

Daqui em diante, os exemplos de terminal mostram só o comando `php arquivo.php`. Lembre-se de colocar `docker compose exec php` antes dele.

## 3.1 Variáveis

Uma **variável** é um nome que guarda um valor. No PHP, todo nome de variável começa com o sinal `$`:

```php
<?php

$nome = 'Ana';
$idade = 28;
$altura = 1.65;
$estudante = true;

echo $nome . "\n";
echo $idade . "\n";

// O valor de uma variável pode mudar
$idade = 29;
echo $idade . "\n";

// Nomes diferenciam maiúsculas de minúsculas
$cidade = 'Vitória';
$Cidade = 'Serra';
echo $cidade . ' e ' . $Cidade . "\n";
```

Resultado:

```text
Ana
28
29
Vitória e Serra
```

O sinal de igual (`=`) é o **operador de atribuição**: ele guarda o valor da direita na variável da esquerda. Não confunda com a ideia de igualdade da matemática. `$idade = 29` significa "a partir de agora, `$idade` vale 29".

As regras para nomes de variáveis são poucas (PHP GROUP, 2026a):

- o nome começa com `$`, seguido de uma letra ou de um sublinhado (`_`);
- depois, pode ter letras, números e sublinhados;
- maiúsculas e minúsculas fazem diferença: `$cidade` e `$Cidade` são duas variáveis distintas.

> **Boa prática:** use nomes que digam o que a variável guarda, como `$precoTotal` em vez de `$pt` ou `$x`. Este livro segue o padrão *camelCase*: a primeira palavra em minúsculas e as seguintes começando com maiúscula. Evite acentos em nomes de variáveis, mesmo que o PHP aceite.

## 3.2 Os tipos básicos

Todo valor no PHP tem um **tipo**, que diz que espécie de dado ele é. Os cinco tipos que você vai usar o tempo todo são estes:

| Tipo | Nome no PHP | Exemplos | Para que serve |
| --- | --- | --- | --- |
| Inteiro | `int` | `42`, `-7`, `1_000_000` | Contagens, idades, quantidades |
| Decimal | `float` | `3.14`, `-0.5`, `1.2e3` | Preços, medidas, médias |
| Texto | `string` | `'PHP'`, `"Olá"` | Nomes, mensagens, qualquer texto |
| Lógico | `bool` | `true`, `false` | Respostas de sim ou não |
| Nulo | `null` | `null` | Ausência de valor |

Existem outros tipos, como `array` (Capítulo 5) e os objetos (Capítulo 12). Por enquanto, estes cinco bastam. A Figura 3.1 mostra como os tipos se organizam.

![Figura 3.1 – Os tipos do PHP](../figuras/cap03/tipos-do-php.png)

*Fonte: elaborada pelo autor (2026).*

O PHP descobre o tipo sozinho, a partir do valor. Para ver o tipo e o valor de uma variável, use a função `var_dump()`, a melhor amiga de quem está aprendendo:

```php
<?php

$inteiro = 42;
$decimal = 3.14;
$texto = 'PHP';
$logico = false;
$nada = null;

var_dump($inteiro, $decimal, $texto, $logico, $nada);

echo gettype($decimal) . "\n";
echo get_debug_type($decimal) . "\n";

// Inteiros em outras bases e com separador de milhar
$milhao = 1_000_000;
$hexadecimal = 0xFF;
$binario = 0b1010;
var_dump($milhao, $hexadecimal, $binario);

// O cuidado com números decimais
var_dump(0.1 + 0.2 == 0.3);
var_dump(round(0.1 + 0.2, 2) == 0.3);
```

Resultado:

```text
int(42)
float(3.14)
string(3) "PHP"
bool(false)
NULL
double
float
int(1000000)
int(255)
int(10)
bool(false)
bool(true)
```

Alguns detalhes desse resultado merecem atenção:

- `string(3) "PHP"` mostra o tipo, o tamanho em bytes e o valor.
- A função antiga `gettype()` chama o tipo decimal de `double`, um nome herdado da linguagem C. A função `get_debug_type()`, criada no PHP 8.0, usa os mesmos nomes que você escreve no código, como `float`. Prefira a segunda.
- O sublinhado em `1_000_000` serve só para facilitar a leitura. O PHP o ignora.
- `0xFF` (hexadecimal) e `0b1010` (binário) são outras formas de escrever inteiros, comuns em cores e em permissões de arquivos.

> **Cuidado:** `0.1 + 0.2 == 0.3` dá `false`. Isso não é um defeito do PHP: quase todas as linguagens guardam decimais em binário, e alguns números, como 0,1, não têm representação exata. O resultado real da soma é algo como 0,30000000000000004 (PHP GROUP, 2026b). Para comparar decimais, arredonde antes com `round()`. Para dinheiro, a solução mais segura é guardar os valores em centavos, como inteiros. Você vai aplicar essa técnica no Capítulo 9.

## 3.3 Strings: trabalhando com textos

Um texto no PHP se chama **string**. Há quatro formas de escrever uma string, e cada uma tem o seu uso:

```php
<?php

$linguagem = 'PHP';
$versao = 8.6;

// Aspas simples: o texto é usado exatamente como está
echo 'Aprendendo $linguagem\n';
echo "\n";

// Aspas duplas: variáveis e sequências como \n são interpretadas
echo "Aprendendo $linguagem $versao\n";
echo "Versão entre chaves: {$linguagem}-{$versao}\n";

// Concatenação com o ponto
echo 'Linguagem: ' . $linguagem . "\n";

// Heredoc: texto de várias linhas, com variáveis
$produto = 'Livro de PHP';
$preco = 59.9;
$mensagem = <<<TEXTO
    Produto: $produto
    Preço: R$ $preco
    Obrigado pela compra!
    TEXTO;
echo $mensagem . "\n";

// Nowdoc: várias linhas, sem interpretar variáveis
$exemplo = <<<'CODIGO'
    echo $nome;
    CODIGO;
echo $exemplo . "\n";
```

Resultado:

```text
Aprendendo $linguagem\n
Aprendendo PHP 8.6
Versão entre chaves: PHP-8.6
Linguagem: PHP
Produto: Livro de PHP
Preço: R$ 59.9
Obrigado pela compra!
echo $nome;
```

- **Aspas simples** (`'...'`): o texto sai exatamente como foi escrito. `$linguagem` e `\n` aparecem literalmente.
- **Aspas duplas** (`"..."`): o PHP troca as variáveis pelos seus valores e interpreta sequências especiais, como `\n` (quebra de linha) e `\t` (tabulação). Quando a variável fica colada em outro texto, coloque-a entre chaves: `{$linguagem}-{$versao}`.
- **Heredoc** (`<<<NOME`): um texto de várias linhas que se comporta como aspas duplas. Ele termina na linha com o mesmo nome usado na abertura. A indentação dessa linha final é removida de todas as linhas do texto, por isso o resultado sai sem os espaços do começo.
- **Nowdoc** (`<<<'NOME'`, com o nome entre aspas simples): igual ao heredoc, mas se comporta como aspas simples. É útil para mostrar trechos de código.

> **Boa prática:** use aspas simples quando o texto não tiver variáveis. Assim, quem lê o código sabe na hora que nada ali vai ser substituído.

### Funções úteis para strings

O PHP tem dezenas de funções para textos. Estas são as que você vai usar com mais frequência:

```php
<?php

$frase = '  Olá, mundo  ';
echo strlen('Olá') . "\n";                  // 4
echo mb_strlen('Olá') . "\n";               // 3
echo mb_strtoupper('ação') . "\n";          // AÇÃO
echo trim($frase) . "|\n";                  // Olá, mundo|
echo str_replace('mundo', 'PHP', $frase) . "\n";
echo str_contains('Olá, mundo', 'mundo') ? "Contém\n" : "Não contém\n";
```

Repare que `strlen('Olá')` devolve **4**, e não 3. Isso acontece porque `strlen()` conta **bytes**, e a letra "á" ocupa dois bytes na codificação UTF-8, usada pela web. As funções com o prefixo `mb_` (de *multibyte*) contam **caracteres** e tratam acentos corretamente (PHP GROUP, 2026c).

> **Cuidado:** em português, use sempre as versões `mb_` das funções de texto: `mb_strlen()`, `mb_strtoupper()`, `mb_strtolower()`, `mb_substr()`. As versões sem o prefixo quebram palavras acentuadas. A extensão `mbstring`, que traz essas funções, foi instalada no ambiente do Capítulo 2.

| Função | O que faz | Exemplo | Resultado |
| --- | --- | --- | --- |
| `mb_strlen()` | Conta os caracteres | `mb_strlen('ação')` | `4` |
| `mb_strtoupper()` | Converte para maiúsculas | `mb_strtoupper('ação')` | `'AÇÃO'` |
| `mb_strtolower()` | Converte para minúsculas | `mb_strtolower('PHP')` | `'php'` |
| `trim()` | Remove espaços do início e do fim | `trim('  oi ')` | `'oi'` |
| `str_replace()` | Troca um trecho por outro | `str_replace('a', 'o', 'casa')` | `'coso'` |
| `str_contains()` | Verifica se contém um trecho | `str_contains('PHP 8', '8')` | `true` |
| `str_starts_with()` | Verifica o início | `str_starts_with('PHP 8', 'PHP')` | `true` |
| `mb_substr()` | Pega um pedaço | `mb_substr('Programação', 0, 4)` | `'Prog'` |

As funções `str_contains()`, `str_starts_with()` e `str_ends_with()` surgiram no PHP 8.0. Antes delas, era preciso usar `strpos()`, com resultados confusos.

## 3.4 Conversão de tipos

O PHP é uma linguagem de **tipagem dinâmica**: uma variável não tem um tipo fixo, e o PHP converte valores automaticamente quando precisa. Essa conversão automática se chama *type juggling* (PHP GROUP, 2026d):

```php
<?php

// Conversão automática (type juggling)
var_dump('10' + 5);         // int(15)
var_dump('3.5' * 2);        // float(7)
var_dump(10 . ' reais');    // string(8) "10 reais"
```

O operador `+` só faz sentido com números, então o PHP converte `'10'` em `10`. Já o `.` só faz sentido com textos, então o número `10` vira `'10'`.

Você também pode converter um valor de propósito, colocando o tipo desejado entre parênteses. Essa técnica se chama **casting**:

```php
<?php

var_dump((int) '42');        // int(42)
var_dump((int) 9.99);        // int(9): o decimal é cortado, não arredondado
var_dump((float) '1.5');     // float(1.5)
var_dump((string) 100);      // string(3) "100"
var_dump((bool) 0);          // bool(false)
var_dump((bool) '0');        // bool(false)
var_dump((bool) '');         // bool(false)
var_dump((bool) 'false');    // bool(true)
```

O último resultado surpreende muita gente: o texto `'false'` vira `true`. A regra é que só alguns valores viram `false` quando convertidos para lógico: `0`, `0.0`, `''` (texto vazio), `'0'`, `null` e o array vazio. Todo o resto vira `true`.

Antes de converter, você pode verificar se o valor é do tipo esperado:

```php
<?php

var_dump(is_numeric('12.5'));         // bool(true)
var_dump(is_numeric('12,5'));         // bool(false): o PHP usa ponto, não vírgula
var_dump(is_int(5), is_string('5'));  // bool(true) bool(true)
```

> **Cuidado:** o PHP usa o **ponto** como separador decimal, como o inglês. `'12,5'` não é considerado um número. Quando o usuário digitar valores no formato brasileiro, troque a vírgula pelo ponto antes de converter, como você vai fazer no projeto deste capítulo.

## 3.5 Comparação: `==` ou `===`?

O PHP tem dois operadores de igualdade, e a diferença entre eles é uma das lições mais importantes deste capítulo:

```php
<?php

// == compara valores depois de converter os tipos
var_dump(1 == '1');        // bool(true)
var_dump('1' == '01');     // bool(true)
var_dump(100 == '1e2');    // bool(true)
var_dump(null == false);   // bool(true)

// === compara valor e tipo
var_dump(1 === '1');       // bool(false)
var_dump(1 === 1);         // bool(true)
```

- `==` (**igualdade**) converte os dois lados antes de comparar. Por isso, `'1'` e `'01'` são considerados iguais: os dois viram o número 1.
- `===` (**identidade**) só devolve `true` quando o valor **e** o tipo são iguais. Não há conversão nenhuma.

O mesmo vale para a diferença: `!=` converte, e `!==` não converte.

> **Boa prática:** use sempre `===` e `!==`, a não ser que você tenha um motivo claro para usar a conversão. Comparações com `==` são uma fonte comum de erros difíceis de encontrar e, em alguns casos, de falhas de segurança.

> **Novidade do PHP 8.0:** até o PHP 7, a comparação `'abc' == 0` dava `true`, porque o texto era convertido em 0. A partir do PHP 8.0, um texto que não é número é comparado como texto, e o resultado é `false` (POPOV, 2019). Se você encontrar códigos antigos que dependem do comportamento anterior, saiba que eles mudaram de resultado.

### Os outros operadores de comparação

| Operador | Nome | Exemplo | Resultado |
| --- | --- | --- | --- |
| `===` | Idêntico | `5 === 5` | `true` |
| `!==` | Não idêntico | `5 !== '5'` | `true` |
| `<` | Menor que | `3 < 5` | `true` |
| `>` | Maior que | `3 > 5` | `false` |
| `<=` | Menor ou igual | `5 <= 5` | `true` |
| `>=` | Maior ou igual | `4 >= 5` | `false` |
| `<=>` | Nave espacial | `1 <=> 2` | `-1` |

O operador `<=>`, chamado de **nave espacial** por causa do formato, devolve `-1` se o lado esquerdo for menor, `0` se forem iguais e `1` se o esquerdo for maior. Ele será muito útil para ordenar listas no Capítulo 5.

## 3.6 Operadores

### Aritméticos e de atribuição

```php
<?php

$a = 17;
$b = 5;

echo $a + $b . "\n";        // 22   soma
echo $a - $b . "\n";        // 12   subtração
echo $a * $b . "\n";        // 85   multiplicação
echo $a / $b . "\n";        // 3.4  divisão
echo intdiv($a, $b) . "\n"; // 3    divisão inteira
echo $a % $b . "\n";        // 2    resto da divisão
echo $a ** 2 . "\n";        // 289  potência

$total = 100;
$total += 50;               // o mesmo que $total = $total + 50
$total -= 20;
$total *= 2;
echo $total . "\n";         // 260

$texto = 'PHP';
$texto .= ' 8.6';           // o mesmo que $texto = $texto . ' 8.6'
echo $texto . "\n";         // PHP 8.6

$contador = 0;
$contador++;                // soma 1
$contador++;
$contador--;                // subtrai 1
echo $contador . "\n";      // 1
```

O operador `%` (**módulo**) devolve o resto de uma divisão inteira: 17 dividido por 5 dá 3, com resto 2. Ele é muito usado para saber se um número é par (`$n % 2 === 0`) e para converter unidades, como segundos em minutos.

### Lógicos

Os operadores lógicos combinam valores `true` e `false`:

```php
<?php

$temIngresso = true;
$maiorDeIdade = false;

var_dump($temIngresso && $maiorDeIdade);  // bool(false): E, os dois precisam ser verdadeiros
var_dump($temIngresso || $maiorDeIdade);  // bool(true):  OU, basta um ser verdadeiro
var_dump(!$maiorDeIdade);                 // bool(true):  NÃO, inverte o valor
```

### Ternário e coalescência nula

O **operador ternário** escolhe entre dois valores conforme uma condição. Você já o viu no Capítulo 1:

```php
<?php

$idade = 20;
echo ($idade >= 18 ? 'Adulto' : 'Menor') . "\n";  // Adulto
```

Leia assim: "a condição é verdadeira? Se sim, use o primeiro valor; se não, o segundo".

O operador de **coalescência nula** (`??`) devolve o valor da esquerda se ele existir e não for `null`; caso contrário, devolve o da direita. Ele é perfeito para valores padrão:

```php
<?php

$apelido = null;
echo ($apelido ?? 'Sem apelido') . "\n";  // Sem apelido

$config = null;
$config ??= 'padrão';                     // atribui só se $config for null
echo $config . "\n";                      // padrão
```

Você vai usar muito o `??` a partir do Capítulo 7, para ler dados de formulários que podem não ter sido enviados.

### Limitando um valor com `clamp()`

```php
<?php

echo clamp(150, 0, 100) . "\n";   // 100
echo clamp(-10, 0, 100) . "\n";   // 0
echo clamp(42, 0, 100) . "\n";    // 42
```

A função `clamp()` mantém um valor dentro de um intervalo. Se ele passar do máximo, devolve o máximo; se ficar abaixo do mínimo, devolve o mínimo. É útil para notas, porcentagens e quantidades em estoque.

> **Novidade do PHP 8.6:** `clamp()` é uma das funções novas do PHP 8.6 (PHP.WATCH, 2026). Em versões anteriores, o mesmo resultado exige `max($minimo, min($maximo, $valor))`. Repare que o tipo do resultado acompanha o limite usado: `clamp(-2.5, 0, 10)` devolve o inteiro `0`, e não o decimal `0.0`.

## 3.7 Constantes

Uma **constante** é um nome para um valor que nunca muda durante a execução. Ela não leva `$` e, por convenção, é escrita em letras maiúsculas:

```php
<?php

const TAXA_ENTREGA = 12.5;
const NOME_LOJA = 'Livraria PHP';

echo NOME_LOJA . "\n";
echo 'Entrega: R$ ' . TAXA_ENTREGA . "\n";

// Constantes que o PHP já oferece
echo PHP_VERSION . "\n";   // 8.6.0
echo PHP_INT_MAX . "\n";   // 9223372036854775807
echo M_PI . "\n";          // 3.1415926535898
echo PHP_EOL;              // quebra de linha do sistema
```

Se você tentar mudar o valor de uma constante, o PHP mostra um erro. Isso é bom: valores como taxas, limites e fatores de conversão ficam protegidos contra mudanças acidentais. `PHP_INT_MAX` mostra o maior inteiro possível em um sistema de 64 bits, e `PHP_EOL` é a quebra de linha correta para o sistema operacional.

> **Boa prática:** quando um número aparece no meio do código sem explicação, como `* 0.621371`, quem lê não sabe o que ele significa. Esse tipo de valor tem até nome: **número mágico**. Troque-o por uma constante com nome claro, como `KM_PARA_MILHAS`. O projeto deste capítulo faz isso.

## 3.8 Tipos estritos com `declare(strict_types=1)`

Você já viu que o PHP converte tipos automaticamente. Isso também acontece quando você chama uma função: se ela espera um inteiro e recebe o texto `'3'`, o PHP converte sem avisar. A primeira linha abaixo liga o **modo estrito**, que desliga essa conversão nas chamadas de função:

```php
<?php

declare(strict_types=1);

// Com strict_types ligado, o PHP não converte tipos ao chamar funções
echo str_repeat('=', 3) . "\n";
echo str_repeat('=', '3') . "\n";
```

Resultado:

```text
===

Fatal error: Uncaught TypeError: str_repeat(): Argument #2 ($times) must be of type int, string given
```

A primeira chamada funciona. A segunda passa o texto `'3'` onde a função espera um inteiro, e o PHP para com um erro que diz exatamente o que está errado (PHP GROUP, 2026e). Sem a linha `declare`, o PHP converteria `'3'` em `3` silenciosamente.

Parece pior receber um erro, mas não é. O erro aparece **na hora e no lugar exato** do problema, em vez de um resultado estranho aparecer muito depois, longe da causa.

> **Boa prática:** comece todos os seus arquivos PHP com `declare(strict_types=1);`, logo depois do `<?php`. Todos os códigos do livro seguem essa regra a partir daqui.

## 3.9 Projeto prático: conversor de unidades

Agora você vai juntar tudo em um programa de terminal. Ele pede um número e mostra a conversão para seis unidades diferentes, com os resultados no formato brasileiro.

Crie o arquivo `cap03/projeto/conversor.php`:

```php
<?php

declare(strict_types=1);

// Fatores de conversão
const KM_PARA_MILHAS = 0.621371;
const METROS_PARA_PES = 3.28084;
const KG_PARA_LIBRAS = 2.20462;
const LITROS_PARA_GALOES = 0.264172;
const ZERO_ABSOLUTO_CELSIUS = -273.15;

echo "=== Conversor de unidades ===\n\n";

// 1. Lê o valor digitado. Aceita vírgula ou ponto como separador decimal.
$entrada = readline('Digite um valor: ');
$entrada = str_replace(',', '.', trim((string) $entrada));

if (!is_numeric($entrada)) {
    echo "\"$entrada\" não é um número válido.\n";
    exit(1);
}

$valor = (float) $entrada;

// 2. Faz as conversões
$milhas = $valor * KM_PARA_MILHAS;
$pes = $valor * METROS_PARA_PES;
$libras = $valor * KG_PARA_LIBRAS;
$galoes = $valor * LITROS_PARA_GALOES;
$fahrenheit = $valor * 9 / 5 + 32;
$kelvin = $valor - ZERO_ABSOLUTO_CELSIUS;

// 3. Formata os números no padrão brasileiro: 1.234,56
$valorBr = number_format($valor, 2, ',', '.');
$milhasBr = number_format($milhas, 2, ',', '.');
$pesBr = number_format($pes, 2, ',', '.');
$librasBr = number_format($libras, 2, ',', '.');
$galoesBr = number_format($galoes, 2, ',', '.');
$fahrenheitBr = number_format($fahrenheit, 2, ',', '.');
$kelvinBr = number_format($kelvin, 2, ',', '.');

// 4. Mostra o resultado
echo <<<RESULTADO

    Distância:    $valorBr km  =  $milhasBr milhas
    Comprimento:  $valorBr m   =  $pesBr pés
    Massa:        $valorBr kg  =  $librasBr libras
    Volume:       $valorBr L   =  $galoesBr galões (EUA)
    Temperatura:  $valorBr °C  =  $fahrenheitBr °F  =  $kelvinBr K

    RESULTADO;

// 5. Um aviso, usando o operador ternário
$aviso = $valor < ZERO_ABSOLUTO_CELSIUS
    ? "Atenção: $valorBr °C está abaixo do zero absoluto, o que é fisicamente impossível."
    : 'A temperatura está acima do zero absoluto.';

echo PHP_EOL . $aviso . PHP_EOL;
```

Veja como cada parte usa o que você aprendeu:

1. **Constantes** guardam os fatores de conversão, então nenhum número mágico aparece no meio das contas.
2. A função `readline()` mostra uma pergunta e espera o usuário digitar algo e apertar Enter. O `trim()` remove espaços, e o `str_replace()` troca a vírgula pelo ponto, para aceitar o formato brasileiro.
3. O `is_numeric()` verifica se o texto digitado é um número. Se não for, o programa avisa e termina com `exit(1)`. O número 1 indica ao terminal que o programa acabou com erro. O `if` será explicado em detalhes no próximo capítulo.
4. O **casting** `(float)` converte o texto em número, e os **operadores aritméticos** fazem as contas.
5. A função `number_format()` formata cada número com duas casas decimais, vírgula como separador decimal e ponto como separador de milhar (PHP GROUP, 2026f).
6. Um **heredoc** monta a tabela de resultados, e um **ternário** escolhe a mensagem final.

Rode o programa:

```bash
docker compose exec php php cap03/projeto/conversor.php
```

A Figura 3.2 mostra o programa em uso. O que o usuário digitou aparece destacado.

![Figura 3.2 – O conversor de unidades em uso](../figuras/cap03/terminal-conversor.png)

*Fonte: elaborada pelo autor (2026).*

Teste também com um valor decimal com vírgula, como `2,5`, com um número negativo, como `-300`, e com um texto, como `abc`, para ver a validação funcionando.

## Resumo

- Variáveis começam com `$` e diferenciam maiúsculas de minúsculas. Use nomes claros, em *camelCase*.
- Os tipos básicos são `int`, `float`, `string`, `bool` e `null`. Use `var_dump()` para ver o tipo e o valor.
- Decimais não são exatos. Arredonde antes de comparar e guarde dinheiro em centavos.
- Strings podem usar aspas simples, aspas duplas, heredoc ou nowdoc. Para textos com acento, use as funções `mb_`.
- O PHP converte tipos automaticamente. Use `===` e `!==` para comparar sem conversão.
- O `??` fornece valores padrão, e o `clamp()`, novo no PHP 8.6, limita um valor a um intervalo.
- Constantes guardam valores fixos e evitam números mágicos.
- `declare(strict_types=1);` desliga a conversão automática nas chamadas de função e deve abrir todos os seus arquivos.

## Exercícios

1. Crie variáveis para o nome de um produto, o preço unitário e a quantidade comprada. Calcule o total e mostre um resumo do pedido usando heredoc, com o total no formato `R$ 74,70`.
2. Antes de rodar, anote se cada linha abaixo vai mostrar `true` ou `false`. Depois rode e confira.

    ```php
    var_dump('5' == 5);
    var_dump('5' === 5);
    var_dump(0 == false);
    var_dump('abc' == 0);
    var_dump('10' == '1e1');
    var_dump(1.0 === 1);
    ```

3. Calcule o índice de massa corporal (IMC) de uma pessoa com 72,5 kg e 1,75 m. A fórmula é o peso dividido pela altura ao quadrado. Mostre o resultado com uma casa decimal e vírgula.
4. O conversor não aceita valores com separador de milhar, como `1.234,5`. Altere a leitura para aceitar esse formato. Dica: remova os pontos antes de trocar a vírgula.
5. Desafio: use `clamp()` para garantir que uma nota digitada fique entre 0 e 10. Depois, use `intdiv()` e `%` para converter 7.384 segundos em horas, minutos e segundos, mostrando `2h 3min 4s`.

As respostas estão na pasta `codigo/cap03/respostas` do repositório.

## Referências

PHP GROUP. **Variáveis**: básico. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.variables.basics.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Números de ponto flutuante**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/language.types.float.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Multibyte String**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/book.mbstring.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Conversão automática de tipos**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/language.types.type-juggling.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Declarações de tipo**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/language.types.declarations.php. Acesso em: 5 dez. 2026.

PHP GROUP. **number_format**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/function.number-format.php. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.6**. [*S. l.*], 2026. Disponível em: https://php.watch/versions/8.6. Acesso em: 5 dez. 2026.

POPOV, Nikita. **Saner string to number comparisons**. PHP RFC. [*S. l.*], 2019. Disponível em: https://wiki.php.net/rfc/string_to_number_comparison. Acesso em: 5 dez. 2026.
