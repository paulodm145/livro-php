# Capítulo 8: Textos, datas, arquivos e JSON

Neste capítulo, você vai:

- formatar textos e números com `sprintf()`, `number_format()` e as funções `mb_` mais novas;
- encontrar, validar e trocar trechos de texto com expressões regulares;
- trabalhar com datas, horas, fusos horários e intervalos usando `DateTimeImmutable`;
- ler e gravar arquivos, inclusive no formato CSV, usado por planilhas;
- converter dados entre o PHP e o JSON, o formato de troca de dados da web;
- guardar as mensagens do formulário de contato em um arquivo JSON, listá-las e exportá-las para CSV.

**Pré-requisitos:** Capítulos 1 a 7. O ambiente do Capítulo 2 precisa estar no ar.

**Código do capítulo:** pasta `codigo/cap08` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap08` para dentro da pasta do ambiente (`ambiente-nginx`). Os exemplos das seções 8.1 a 8.8 rodam no terminal:

```bash
docker compose exec php php cap08/exemplos/01-formatando-textos.php
```

O projeto da seção 8.9 é uma aplicação web, como a do Capítulo 7:

```bash
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap08/projeto/public
```

Os resultados de datas e horas mostrados aqui foram gerados em 5 de dezembro de 2026, com o fuso `America/Sao_Paulo` definido no `php.ini` do Capítulo 2. Os seus vão mostrar o dia e a hora em que você rodar.

## 8.1 Formatando textos e números

No Capítulo 3, você juntou textos com o ponto e com variáveis entre aspas duplas. Quando o texto mistura muitas variáveis, números com casas decimais e alinhamentos, a função `sprintf()` deixa tudo mais claro. Ela recebe um **modelo** com marcadores e os valores que vão no lugar de cada marcador:

```php
<?php

declare(strict_types=1);

// sprintf() monta um texto a partir de um modelo com marcadores
$produto = 'Teclado';
$preco = 149.9;
$estoque = 7;

echo sprintf('%s custa R$ %.2f e há %d no estoque.', $produto, $preco, $estoque) . "\n";

// printf() faz o mesmo, mas já escreve na saída
printf("%05d\n", 42);            // completa com zeros: 00042
printf("%-10s|\n", 'PHP');       // alinha à esquerda em 10 posições
printf("%10s|\n", 'PHP');        // alinha à direita
printf("%.1f%%\n", 87.456);      // %% escreve o próprio sinal de porcentagem

// number_format() formata números no padrão brasileiro
echo number_format(1234567.891, 2, ',', '.') . "\n";  // 1.234.567,89

// Completar textos: str_pad() conta bytes, mb_str_pad() conta caracteres
echo str_pad('ação', 8, '.') . "|\n";     // ação..|
echo mb_str_pad('ação', 8, '.') . "|\n";  // ação....|

// Uma pequena tabela alinhada
$itens = ['Café' => 18.5, 'Pão de queijo' => 7.25, 'Suco' => 9.0];

foreach ($itens as $nome => $valor) {
    echo mb_str_pad($nome, 15, '.') . mb_str_pad(number_format($valor, 2, ',', '.'), 8, ' ', STR_PAD_LEFT) . "\n";
}

// Outras funções úteis
echo mb_ucfirst('árvore') . "\n";                 // Árvore
echo mb_trim('  espaços  ') . "|\n";              // espaços|
echo ucwords('maria da silva') . "\n";            // Maria Da Silva
echo wordwrap('O PHP é uma linguagem feita para a web.', 15, "\n", true) . "\n";
echo str_repeat('=-', 10) . "\n";
```

Resultado:

```text
Teclado custa R$ 149.90 e há 7 no estoque.
00042
PHP       |
       PHP|
87.5%
1.234.567,89
ação..|
ação....|
Café...........   18,50
Pão de queijo..    7,25
Suco...........    9,00
Árvore
espaços|
Maria Da Silva
O PHP é uma
linguagem feita
para a web.
=-=-=-=-=-=-=-=-=-=-
```

Os marcadores mais usados são estes:

| Marcador | Significado | Exemplo | Resultado |
| --- | --- | --- | --- |
| `%s` | Texto | `sprintf('%s!', 'Oi')` | `Oi!` |
| `%d` | Número inteiro | `sprintf('%d itens', 7)` | `7 itens` |
| `%.2f` | Decimal com 2 casas | `sprintf('%.2f', 3.14159)` | `3.14` |
| `%05d` | Inteiro com 5 posições, completado com zeros | `sprintf('%05d', 42)` | `00042` |
| `%10s` | Texto alinhado à direita em 10 posições | `sprintf('%10s', 'PHP')` | `       PHP` |
| `%-10s` | Texto alinhado à esquerda em 10 posições | `sprintf('%-10s', 'PHP')` | `PHP       ` |
| `%%` | O próprio sinal `%` | `sprintf('%d%%', 50)` | `50%` |

A função `printf()` funciona igual, mas escreve o resultado direto na saída, em vez de devolvê-lo.

Repare que `%.2f` usa o ponto como separador decimal, que é o padrão do PHP. Para mostrar valores no formato brasileiro, use `number_format()`, que recebe o número, as casas decimais, o separador decimal e o separador de milhar. Para moeda, a função `formatarMoeda()` que você escreveu no Capítulo 6, com a extensão `intl`, continua sendo a melhor escolha.

> **Novidade do PHP 8.3 e 8.4:** o exemplo mostra de novo o problema dos bytes do Capítulo 3. `str_pad()` conta bytes e completa `'ação'` com só dois pontos, porque "ç" e "ã" ocupam dois bytes cada. A função `mb_str_pad()`, do PHP 8.3, conta caracteres. O PHP 8.4 trouxe mais três funções que faltavam na família `mb_`: `mb_trim()` (com `mb_ltrim()` e `mb_rtrim()`), `mb_ucfirst()` e `mb_lcfirst()`.

> **Cuidado:** `ucwords()` também não foi feita para o português. Ela transforma "maria da silva" em "Maria Da Silva", com o "Da" maiúsculo, e não funciona com nomes que começam com letra acentuada. Para nomes de pessoas, deixe o texto como o usuário digitou.

## 8.2 Expressões regulares

Uma **expressão regular** (ou *regex*) é um padrão que descreve a forma de um texto. Com ela, você pergunta coisas como "este texto tem cinco algarismos, um hífen opcional e mais três algarismos?", que é a forma de um CEP. O PHP usa a sintaxe PCRE (*Perl Compatible Regular Expressions*), a mesma de muitas outras linguagens (PHP GROUP, 2026b).

O padrão fica entre dois delimitadores, geralmente barras: `/^\d{5}-?\d{3}$/`. Os símbolos mais usados são estes:

| Símbolo | Significado |
| --- | --- |
| `\d` | Um algarismo (0 a 9) |
| `\D` | Qualquer coisa que **não** seja algarismo |
| `\w` | Uma letra, algarismo ou sublinhado |
| `\s` | Um espaço, tabulação ou quebra de linha |
| `.` | Qualquer caractere |
| `[abc]` | Um dos caracteres da lista |
| `[^abc]` | Qualquer caractere **fora** da lista |
| `{5}` | Exatamente 5 vezes o item anterior |
| `{2,4}` | De 2 a 4 vezes |
| `+` | Uma ou mais vezes |
| `*` | Zero ou mais vezes |
| `?` | Opcional (zero ou uma vez) |
| `^` e `$` | Início e fim do texto |
| `( )` | Grupo, que captura o trecho encontrado |

Assim, `/^\d{5}-?\d{3}$/` se lê: no início do texto, cinco algarismos, um hífen opcional, três algarismos e o fim do texto.

```php
<?php

declare(strict_types=1);

// preg_match(): o texto segue o padrão?
$cep = '29101-010';

if (preg_match('/^\d{5}-?\d{3}$/', $cep) === 1) {
    echo "$cep é um CEP válido.\n";
}

// Grupos entre parênteses capturam pedaços do texto
preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', '05/12/2026', $partes);
print_r($partes);

// Grupos com nome deixam o resultado mais legível
preg_match('/^(?<dia>\d{2})\/(?<mes>\d{2})\/(?<ano>\d{4})$/', '05/12/2026', $data);
echo "Dia {$data['dia']}, mês {$data['mes']}, ano {$data['ano']}\n";

// preg_match_all(): todas as ocorrências
$texto = 'Fale com ana@exemplo.com ou com suporte@blog.dev.';
preg_match_all('/[\w.+-]+@[\w-]+\.[\w.]+\w/', $texto, $encontrados);
print_r($encontrados[0]);

// preg_replace(): troca o que combina com o padrão
echo preg_replace('/\D/', '', '(27) 99999-8888') . "\n";      // só os algarismos
echo preg_replace('/\s+/', ' ', "muitos    espaços\n\naqui") . "\n";

// preg_split(): quebra o texto onde o padrão aparece
print_r(preg_split('/[\s,;]+/', 'php, docker;postgres  nginx'));
```

Resultado:

```text
29101-010 é um CEP válido.
Array
(
    [0] => 05/12/2026
    [1] => 05
    [2] => 12
    [3] => 2026
)
Dia 05, mês 12, ano 2026
Array
(
    [0] => ana@exemplo.com
    [1] => suporte@blog.dev
)
27999998888
muitos espaços aqui
Array
(
    [0] => php
    [1] => docker
    [2] => postgres
    [3] => nginx
)
```

As quatro funções que você vai usar são:

- `preg_match()` devolve `1` se encontrar o padrão e `0` se não encontrar. Se você passar uma variável como terceiro argumento, ela recebe o que foi encontrado: a posição `0` tem o trecho inteiro, e as seguintes têm cada grupo. Com `(?<nome>...)`, o grupo ganha um nome e aparece também com essa chave.
- `preg_match_all()` encontra **todas** as ocorrências.
- `preg_replace()` troca cada ocorrência por outro texto. O padrão `/\D/` com o texto vazio é um jeito rápido de deixar só os algarismos de um telefone ou CPF.
- `preg_split()` quebra um texto onde o padrão aparece. É um `explode()` que aceita vários separadores.

Você já usou duas delas no Capítulo 6, na função `gerarSlug()`.

> **Boa prática:** expressões regulares são poderosas, mas difíceis de ler. Use-as quando o problema for mesmo um padrão, como CEPs, datas ou placas de carro. Para tarefas simples, prefira as funções de texto (`str_contains()`, `str_starts_with()`, `explode()`). E para e-mails e URLs, use `filter_var()`, como no Capítulo 7: o padrão completo de um e-mail válido é muito mais complicado do que parece, e o do exemplo acima serve só para encontrar e-mails em um texto, não para validá-los.

## 8.3 Datas e horas

O computador guarda o tempo como um número: o **timestamp**, que conta os segundos passados desde 1º de janeiro de 1970, à meia-noite, no horário UTC. A função `time()` devolve esse número, e a função `date()` o transforma em texto, conforme um formato.

Para a maior parte do trabalho, porém, o PHP oferece algo melhor: a classe `DateTimeImmutable`. Você ainda não estudou classes e objetos (isso começa no Capítulo 11), mas não precisa saber como elas funcionam por dentro para usá-las. Por enquanto, basta saber que:

- `new DateTimeImmutable('...')` cria um **objeto** que representa uma data e hora;
- o objeto tem **métodos**, que são funções chamadas com a seta: `$data->format('d/m/Y')`.

```php
<?php

declare(strict_types=1);

// Um timestamp é o número de segundos desde 01/01/1970 00:00 UTC
echo time() . "\n";

// date() formata o momento atual (ou um timestamp)
echo date('d/m/Y H:i:s') . "\n";
echo gmdate('d/m/Y H:i', 0) . "\n";  // 01/01/1970 00:00 (gmdate usa o horário UTC)

// DateTimeImmutable: uma data como objeto
$hoje = new DateTimeImmutable();
$lancamento = new DateTimeImmutable('2026-11-19 10:00');

echo $lancamento->format('d/m/Y \à\s H\hi') . "\n";   // 19/11/2026 às 10h00
echo $lancamento->format('l, j \d\e F') . "\n";        // em inglês: Thursday, 19 de November

// Imutável: modify() devolve uma NOVA data, sem alterar a original
$semanaQueVem = $hoje->modify('+7 days');
echo $hoje->format('d/m') . ' → ' . $semanaQueVem->format('d/m') . "\n";

// Comparando datas com os operadores de sempre
if ($lancamento < $hoje) {
    echo "O PHP 8.6 já foi lançado.\n";
}

// Lendo uma data digitada no formato brasileiro
$digitada = DateTimeImmutable::createFromFormat('!d/m/Y', '25/12/2026');
echo $digitada->format('Y-m-d') . "\n";  // 2026-12-25

// Cuidado: datas impossíveis "transbordam" para o mês seguinte
$estranha = DateTimeImmutable::createFromFormat('!d/m/Y', '31/02/2026');
echo $estranha->format('d/m/Y') . "\n";  // 03/03/2026
print_r(DateTimeImmutable::getLastErrors()['warnings']);

// Textos inválidos lançam uma exceção (PHP 8.3)
try {
    new DateTimeImmutable('ontem à tarde');
} catch (DateMalformedStringException $erro) {
    echo 'Data inválida: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
1796521911
05/12/2026 22:51:51
01/01/1970 00:00
19/11/2026 às 10h00
Thursday, 19 de November
05/12 → 12/12
O PHP 8.6 já foi lançado.
2026-12-25
03/03/2026
Array
(
    [10] => The parsed date was invalid
)
Data inválida: Failed to parse time string (ontem à tarde) at position 0 (o): The timezone could not be found in the database
```

O método `format()` e a função `date()` usam as mesmas letras de formato:

| Letra | Significado | Exemplo |
| --- | --- | --- |
| `d` | Dia com dois algarismos | `05` |
| `j` | Dia sem zero à esquerda | `5` |
| `m` | Mês com dois algarismos | `12` |
| `Y` | Ano com quatro algarismos | `2026` |
| `H` | Hora de 00 a 23 | `14` |
| `i` | Minutos | `30` |
| `s` | Segundos | `00` |
| `N` | Dia da semana, de 1 (segunda) a 7 (domingo) | `6` |
| `l` e `F` | Nome do dia e do mês, **em inglês** | `Saturday`, `December` |

Para escrever uma letra que tem significado especial, como o "à" ou o "h" de "10h00", coloque uma barra invertida antes dela: `'H\hi'`. Para nomes de dias e meses em português, use a função `formatarData()` do Capítulo 6, que usa a extensão `intl`.

Alguns pontos importantes do exemplo:

- **Imutável quer dizer que não muda.** `modify('+7 days')` não altera `$hoje`: devolve uma data nova. Existe também a classe `DateTime`, cujos métodos alteram o próprio objeto, o que causa erros difíceis de encontrar quando a mesma data é usada em dois lugares. Prefira sempre `DateTimeImmutable`.
- **Datas podem ser comparadas** com `<`, `>` e `==`, como números.
- **`createFromFormat()`** lê uma data em um formato conhecido, como o brasileiro `d/m/Y`. O `!` no início do formato zera a hora. Sem ele, a data recebe a hora atual.
- **Datas impossíveis não dão erro.** O PHP transforma 31/02/2026 em 03/03/2026, "transbordando" os dias que sobram para o mês seguinte. Para recusar a data, confira os avisos com `DateTimeImmutable::getLastErrors()`, como faz o Exercício 2.

> **Novidade do PHP 8.3:** até o PHP 8.2, um texto inválido passado para `new DateTimeImmutable()` gerava um erro genérico. Desde o PHP 8.3, ele lança uma exceção específica, a `DateMalformedStringException`. O bloco `try`/`catch` do exemplo captura a exceção e mostra uma mensagem, em vez de deixar o programa parar. Você vai estudar exceções a fundo no Capítulo 14. O PHP 8.4 acrescentou outra facilidade: `DateTimeImmutable::createFromTimestamp()`, que cria uma data a partir de um timestamp.

## 8.4 Fusos horários

Às 20h em São Paulo, são 19h em Manaus e 23h em Lisboa. É o mesmo instante, visto de lugares diferentes. Todo objeto de data tem um **fuso horário**, e o PHP usa o fuso padrão definido no `php.ini` quando você não informa nenhum.

```php
<?php

declare(strict_types=1);

echo 'Fuso padrão: ' . date_default_timezone_get() . "\n";

$saoPaulo = new DateTimeZone('America/Sao_Paulo');
$manaus = new DateTimeZone('America/Manaus');
$lisboa = new DateTimeZone('Europe/Lisbon');

// O mesmo instante, visto de três lugares
$live = new DateTimeImmutable('2026-12-10 20:00', $saoPaulo);

foreach ([$saoPaulo, $manaus, $lisboa] as $fuso) {
    printf("%-18s %s\n", $fuso->getName(), $live->setTimezone($fuso)->format('d/m H:i'));
}

// Para guardar ou trocar dados, use UTC e o formato ISO 8601
$utc = $live->setTimezone(new DateTimeZone('UTC'));
echo $utc->format(DATE_ATOM) . "\n";   // 2026-12-10T23:00:00+00:00
echo $live->format(DATE_ATOM) . "\n";  // 2026-12-10T20:00:00-03:00

// Lendo de volta: o deslocamento (-03:00) faz parte do texto
$lida = new DateTimeImmutable('2026-12-10T23:00:00+00:00');
echo $lida->setTimezone($saoPaulo)->format('d/m/Y H:i') . "\n";  // 10/12/2026 20:00
```

Resultado:

```text
Fuso padrão: America/Sao_Paulo
America/Sao_Paulo  10/12 20:00
America/Manaus     10/12 19:00
Europe/Lisbon      10/12 23:00
2026-12-10T23:00:00+00:00
2026-12-10T20:00:00-03:00
10/12/2026 20:00
```

O método `setTimezone()` devolve o mesmo instante em outro fuso. O formato `DATE_ATOM` segue a norma **ISO 8601**: ano, mês, dia, a letra `T`, a hora e o deslocamento em relação ao UTC, como `-03:00`. Como o deslocamento faz parte do texto, qualquer programa, em qualquer lugar, consegue entender o instante exato.

A regra que evita quase todos os problemas com fusos é esta: **guarde em UTC e converta para o fuso de quem vai ler só na hora de exibir**. A Figura 8.1 mostra a ideia.

![Figura 8.1 – Guardar em UTC, exibir no fuso de quem lê](../figuras/cap08/utc-guardar-exibir.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** use sempre os nomes de fuso da base IANA, como `America/Sao_Paulo`, e não deslocamentos fixos, como `-03:00`. Os nomes levam em conta as mudanças de regras ao longo dos anos, como o fim do horário de verão no Brasil, em 2019. A lista completa está no manual do PHP (PHP GROUP, 2026e).

## 8.5 Intervalos e períodos

```php
<?php

declare(strict_types=1);

$inicio = new DateTimeImmutable('2026-12-05');
$natal = new DateTimeImmutable('2026-12-25');

// diff() devolve um DateInterval com a diferença
$falta = $inicio->diff($natal);
echo "Faltam {$falta->days} dias para o Natal.\n";

$nascimento = new DateTimeImmutable('1990-07-15');
$idade = $nascimento->diff($inicio);
echo "Idade: {$idade->y} anos, {$idade->m} meses e {$idade->d} dias.\n";

// add() e sub() recebem um DateInterval
// P = período, 1M = 1 mês, 10D = 10 dias, T2H = 2 horas
$vencimento = $inicio->add(new DateInterval('P1M10D'));
echo 'Vencimento: ' . $vencimento->format('d/m/Y') . "\n";

$lembrete = $vencimento->sub(new DateInterval('PT2H'));
echo 'Lembrete: ' . $lembrete->format('d/m/Y H:i') . "\n";

// Cuidado com o fim do mês
$janeiro = new DateTimeImmutable('2026-01-31');
echo $janeiro->modify('+1 month')->format('d/m') . "\n";                  // 03/03
echo $janeiro->modify('last day of next month')->format('d/m') . "\n";    // 28/02

// DatePeriod: todas as segundas-feiras de dezembro de 2026
$periodo = new DatePeriod(
    new DateTimeImmutable('first monday of december 2026'),
    new DateInterval('P1W'),
    new DateTimeImmutable('2027-01-01'),
);

foreach ($periodo as $segunda) {
    echo $segunda->format('d/m') . ' ';
}
echo "\n";
```

Resultado:

```text
Faltam 20 dias para o Natal.
Idade: 36 anos, 4 meses e 20 dias.
Vencimento: 15/01/2027
Lembrete: 14/01/2027 22:00
03/03
28/02
07/12 14/12 21/12 28/12
```

- `diff()` calcula a diferença entre duas datas e devolve um `DateInterval`. As propriedades `y`, `m` e `d` trazem anos, meses e dias, e `days` traz o total de dias.
- `add()` e `sub()` recebem um `DateInterval`, escrito em um formato curto da ISO 8601: `P` inicia o período, seguido de anos (`Y`), meses (`M`), semanas (`W`) e dias (`D`). As horas vêm depois de um `T`: `PT2H` são duas horas, `PT30M` são trinta minutos.
- `DatePeriod` gera as datas de um intervalo, passo a passo, e pode ser percorrido com `foreach`.

> **Cuidado:** somar meses perto do fim do mês tem uma surpresa. 31 de janeiro mais um mês daria 31 de fevereiro, que não existe, então o PHP transborda para 3 de março. Quando você precisar do último dia do mês seguinte, peça exatamente isso: `modify('last day of next month')`.

## 8.6 Lendo e gravando arquivos

Até aqui, tudo o que os seus programas guardaram sumiu quando eles terminaram. Gravar em arquivos é a forma mais simples de manter dados entre uma execução e outra.

```php
<?php

declare(strict_types=1);

$pasta = __DIR__ . '/saida';
$arquivo = $pasta . '/diario.txt';

// Cria a pasta, se ainda não existir
if (!is_dir($pasta)) {
    mkdir($pasta, 0775, recursive: true);
}

// file_put_contents(): grava um texto inteiro (substitui o conteúdo)
file_put_contents($arquivo, "Diário de estudos\n");

// FILE_APPEND acrescenta no fim; LOCK_EX trava o arquivo durante a escrita
file_put_contents($arquivo, date('d/m/Y') . ": estudei arquivos\n", FILE_APPEND | LOCK_EX);
file_put_contents($arquivo, date('d/m/Y') . ": estudei JSON\n", FILE_APPEND | LOCK_EX);

// file_get_contents(): lê o arquivo inteiro para uma string
echo file_get_contents($arquivo);

// file(): lê o arquivo como um array de linhas
$linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
echo 'O arquivo tem ' . count($linhas) . " linhas.\n";

// Informações sobre o arquivo
echo 'Existe? ' . (file_exists($arquivo) ? 'sim' : 'não') . "\n";
echo 'Tamanho: ' . filesize($arquivo) . " bytes\n";
echo 'Modificado em: ' . date('d/m/Y H:i', filemtime($arquivo)) . "\n";

// Para arquivos grandes, leia linha por linha com fopen() e fgets()
$recurso = fopen($arquivo, 'r');
$numero = 0;

while (($linha = fgets($recurso)) !== false) {
    $numero++;
    echo "$numero: " . rtrim($linha) . "\n";
}

fclose($recurso);

// Listando arquivos de uma pasta
print_r(glob($pasta . '/*.txt'));

// Apagando
unlink($arquivo);
echo 'Depois de unlink(): ' . (file_exists($arquivo) ? 'existe' : 'não existe') . "\n";
```

Resultado:

```text
Diário de estudos
05/12/2026: estudei arquivos
05/12/2026: estudei JSON
O arquivo tem 3 linhas.
Existe? sim
Tamanho: 73 bytes
Modificado em: 05/12/2026 22:51
1: Diário de estudos
2: 05/12/2026: estudei arquivos
3: 05/12/2026: estudei JSON
Array
(
    [0] => /var/www/html/cap08/exemplos/saida/diario.txt
)
Depois de unlink(): não existe
```

As funções que você vai usar com mais frequência são as duas primeiras:

- `file_put_contents($arquivo, $texto)` grava o texto, **substituindo** o conteúdo anterior. Com a opção `FILE_APPEND`, acrescenta no fim. Com `LOCK_EX`, trava o arquivo enquanto grava, para que duas gravações ao mesmo tempo não se misturem. As opções se combinam com `|`.
- `file_get_contents($arquivo)` lê o arquivo inteiro e devolve uma string.
- `file()` lê o arquivo e devolve um array, com uma linha em cada posição.

Essas funções carregam o arquivo inteiro na memória, o que não é problema para arquivos de alguns megabytes. Para arquivos grandes, como um log de vários gigabytes, abra o arquivo com `fopen()`, leia uma linha por vez com `fgets()` e feche com `fclose()`. O segundo argumento de `fopen()` é o **modo de abertura**:

| Modo | Abre para | Se o arquivo não existir | O conteúdo existente |
| --- | --- | --- | --- |
| `'r'` | Ler | Falha | É mantido |
| `'w'` | Gravar | É criado | É **apagado** |
| `'a'` | Acrescentar no fim | É criado | É mantido |
| `'c+'` | Ler e gravar | É criado | É mantido |

Outras funções úteis aparecem no exemplo: `is_dir()` e `file_exists()` verificam se algo existe; `mkdir()` cria pastas (com `recursive: true`, cria também as pastas intermediárias); `filesize()` e `filemtime()` dão o tamanho e a data da última alteração; `glob()` lista arquivos que seguem um padrão; e `unlink()` apaga um arquivo.

> **Boa prática:** monte os caminhos a partir de `__DIR__`, a constante que guarda a pasta do arquivo PHP atual. Um caminho relativo, como `'saida/diario.txt'`, depende da pasta de onde o programa foi chamado, e pode apontar para lugares diferentes no terminal e no navegador.

> **Cuidado:** nunca use um dado vindo do usuário para montar o caminho de um arquivo, como em `file_get_contents('textos/' . $_GET['pagina'])`. Um visitante poderia pedir `?pagina=../../.env` e ler o seu arquivo de senhas. Esse ataque se chama *path traversal*. Se o nome precisar vir do usuário, confira-o contra uma lista de nomes permitidos, como você fez com os assuntos do formulário no Capítulo 7.

## 8.7 Arquivos CSV

**CSV** (*comma-separated values*, ou valores separados por vírgula) é o formato mais simples de tabela: cada linha do arquivo é uma linha da tabela, e os valores são separados por um caractere. Qualquer planilha abre e grava CSV, o que o torna o formato preferido para importar e exportar dados (SHAFRANOVICH, 2005).

Parece fácil montar um CSV com `implode()`, mas não é. O que acontece se um valor tiver o próprio separador, ou aspas? As funções `fputcsv()` e `fgetcsv()` cuidam dessas regras:

```php
<?php

declare(strict_types=1);

$arquivo = __DIR__ . '/saida/produtos.csv';

if (!is_dir(dirname($arquivo))) {
    mkdir(dirname($arquivo), 0775, recursive: true);
}

$produtos = [
    ['Teclado mecânico', 349.90, 12],
    ['Mouse "gamer"', 189.00, 30],
    ['Monitor 27; 4K', 2199.99, 4],
];

// Gravando: fputcsv() cuida das aspas e dos separadores dentro dos textos
$saida = fopen($arquivo, 'w');
fputcsv($saida, ['produto', 'preco', 'estoque'], separator: ';', escape: '');

foreach ($produtos as $produto) {
    fputcsv($saida, $produto, separator: ';', escape: '');
}

fclose($saida);

echo file_get_contents($arquivo) . "\n";

// Lendo: fgetcsv() devolve cada linha como um array
$entrada = fopen($arquivo, 'r');
$cabecalho = fgetcsv($entrada, separator: ';', escape: '');

while (($linha = fgetcsv($entrada, separator: ';', escape: '')) !== false) {
    $registro = array_combine($cabecalho, $linha);
    echo mb_str_pad($registro['produto'], 18)
        . 'R$ ' . mb_str_pad(number_format((float) $registro['preco'], 2, ',', '.'), 9, ' ', STR_PAD_LEFT)
        . "  ({$registro['estoque']} un.)\n";
}

fclose($entrada);
```

Resultado:

```text
produto;preco;estoque
"Teclado mecânico";349.9;12
"Mouse ""gamer""";189;30
"Monitor 27; 4K";2199.99;4

Teclado mecânico  R$    349,90  (12 un.)
Mouse "gamer"     R$    189,00  (30 un.)
Monitor 27; 4K    R$  2.199,99  (4 un.)
```

Repare em como `fputcsv()` protegeu os valores difíceis: o produto com `;` no nome ficou entre aspas, e as aspas de `"gamer"` foram dobradas. Na leitura, `fgetcsv()` desfez tudo isso. A função `array_combine()`, do Capítulo 5, junta o cabeçalho com cada linha, criando um array associativo.

Usamos o ponto e vírgula como separador porque o Excel, no Brasil, espera esse caractere: como a vírgula é o nosso separador decimal, um CSV separado por vírgulas abre todo em uma coluna só.

> **Novidade do PHP 8.4:** as funções de CSV têm um parâmetro `escape`, com um mecanismo de escape próprio do PHP, que não faz parte do padrão CSV e gera arquivos que outros programas leem errado. O PHP 8.4 passou a emitir um aviso de descontinuação (*deprecated*) sempre que o parâmetro não é informado, porque o valor padrão vai mudar. Informe sempre `escape: ''`, que desliga o mecanismo e segue o padrão.

## 8.8 JSON

**JSON** (*JavaScript Object Notation*) é o formato de troca de dados da web. APIs respondem em JSON, arquivos de configuração usam JSON, e você vai usá-lo no Capítulo 22 para conversar com modelos de inteligência artificial. Ele representa listas e objetos com uma sintaxe muito parecida com a dos arrays do PHP (BRAY, 2017).

A conversão é feita por duas funções, como mostra a Figura 8.2.

![Figura 8.2 – A conversão entre arrays do PHP e JSON](../figuras/cap08/json-ida-e-volta.png)

*Fonte: elaborada pelo autor (2026).*

```php
<?php

declare(strict_types=1);

$post = [
    'titulo' => 'Novidades do PHP 8.6',
    'tags' => ['php', 'lançamento'],
    'publicado' => true,
    'comentarios' => 3,
    'url' => 'https://meublog.dev/posts/php-86',
];

// Do PHP para JSON
echo json_encode($post) . "\n\n";

// As opções que você vai usar quase sempre
$json = json_encode(
    $post,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
);
echo $json . "\n\n";

// Do JSON para o PHP: true pede arrays associativos em vez de objetos
$dados = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
echo $dados['titulo'] . ' (' . implode(', ', $dados['tags']) . ")\n";
var_dump($dados['publicado'], $dados['comentarios']);

// json_validate() confere a sintaxe sem montar o array (PHP 8.3)
var_dump(json_validate('{"ok": true}'));
var_dump(json_validate('{"ok": true,}'));

// JSON com erro: a exceção diz onde está o problema (posição no PHP 8.6)
try {
    json_decode("{\n  \"titulo\": \"Teste\",\n  \"tags\": [\"php\",]\n}", true, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $erro) {
    echo 'JSON inválido: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
{"titulo":"Novidades do PHP 8.6","tags":["php","lan\u00e7amento"],"publicado":true,"comentarios":3,"url":"https:\/\/meublog.dev\/posts\/php-86"}

{
    "titulo": "Novidades do PHP 8.6",
    "tags": [
        "php",
        "lançamento"
    ],
    "publicado": true,
    "comentarios": 3,
    "url": "https://meublog.dev/posts/php-86"
}

Novidades do PHP 8.6 (php, lançamento)
bool(true)
int(3)
bool(true)
bool(false)
JSON inválido: Syntax error near location 3:18
```

As opções de `json_encode()` que você vai usar quase sempre são estas:

| Opção | O que faz |
| --- | --- |
| `JSON_PRETTY_PRINT` | Quebra linhas e indenta, para pessoas lerem. |
| `JSON_UNESCAPED_UNICODE` | Mantém os acentos, em vez de `ç`. |
| `JSON_UNESCAPED_SLASHES` | Mantém as barras das URLs, em vez de `\/`. |
| `JSON_THROW_ON_ERROR` | Lança uma exceção se algo der errado. |

Em `json_decode()`, o segundo argumento `true` pede arrays associativos. Sem ele, os objetos do JSON viram objetos do PHP, que você vai conhecer no Capítulo 11.

Os tipos do JSON correspondem aos do PHP: textos, números, `true`, `false`, `null`, listas e objetos. Datas não existem no JSON: elas viajam como texto, de preferência no formato ISO 8601 da seção 8.4.

> **Cuidado:** sem a opção `JSON_THROW_ON_ERROR`, `json_decode()` devolve `null` quando o JSON é inválido, e o problema só aparece mais adiante, longe da causa. Use sempre a opção.

> **Novidade do PHP 8.3 e 8.6:** a função `json_validate()`, do PHP 8.3, confere se um texto é um JSON válido sem montar o array, o que economiza memória quando você só precisa saber se a sintaxe está certa. No PHP 8.6, as mensagens de erro de JSON passaram a dizer **onde** está o problema: "near location 3:18" significa linha 3, coluna 18, exatamente na vírgula que sobra antes do `]`.

## 8.9 Projeto prático: guardando as mensagens de contato

No Capítulo 7, as mensagens do formulário de contato se perdiam depois do envio. Agora vamos guardá-las em um arquivo JSON, criar uma página que lista as mensagens recebidas e permitir exportá-las para uma planilha. A Figura 8.3 mostra o caminho dos dados.

![Figura 8.3 – O caminho das mensagens no projeto](../figuras/cap08/fluxo-projeto.png)

*Fonte: elaborada pelo autor (2026).*

A pasta `cap08/projeto` começa como uma cópia do projeto do Capítulo 7 e ganha três arquivos:

```
cap08/projeto/
├── public/
│   ├── index.php          o formulário (agora salva a mensagem)
│   ├── mensagens.php      novo: lista as mensagens recebidas
│   └── exportar.php       novo: baixa as mensagens em CSV
├── src/
│   ├── web.php
│   ├── contato.php
│   └── mensagens.php      novo: ler, salvar e exportar mensagens
└── storage/
    ├── mensagens.json     criado no primeiro envio
    └── uploads/
```

### Lendo as mensagens

O arquivo `src/mensagens.php` começa pela função mais simples:

```php
/**
 * Lê todas as mensagens gravadas no arquivo JSON.
 *
 * @return list<array{id: int, nome: string, email: string, assunto: string, mensagem: string, anexo: ?string, recebidaEm: string}>
 */
function lerMensagens(string $arquivo): array
{
    if (!is_file($arquivo)) {
        return [];
    }

    $conteudo = file_get_contents($arquivo);

    if ($conteudo === false || trim($conteudo) === '') {
        return [];
    }

    return json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);
}
```

Se o arquivo ainda não existe, nenhuma mensagem foi enviada, e a função devolve uma lista vazia.

### Salvando uma mensagem com segurança

Gravar uma mensagem parece fácil: ler o arquivo, acrescentar a mensagem e gravar de novo. Mas imagine dois visitantes enviando o formulário no mesmo instante. A Figura 8.4 mostra o que pode acontecer.

![Figura 8.4 – Duas gravações ao mesmo tempo, sem trava](../figuras/cap08/corrida-sem-trava.png)

*Fonte: elaborada pelo autor (2026).*

Esse problema se chama **condição de corrida**. A opção `LOCK_EX` de `file_put_contents()` não resolve, porque ela só trava a gravação, e o problema começa na leitura. A solução é travar o arquivo **antes de ler** e só destravar **depois de gravar**, com a função `flock()`:

```php
/**
 * Acrescenta uma mensagem ao arquivo JSON e devolve a mensagem gravada.
 *
 * O arquivo fica travado do momento da leitura até o fim da escrita,
 * para que dois envios ao mesmo tempo não apaguem um ao outro.
 */
function salvarMensagem(array $dados, ?string $anexo, string $arquivo): array
{
    $recurso = fopen($arquivo, 'c+');  // abre para ler e escrever; cria se não existir

    if ($recurso === false || !flock($recurso, LOCK_EX)) {
        throw new RuntimeException("Não foi possível abrir $arquivo.");
    }

    try {
        $conteudo = stream_get_contents($recurso);
        $mensagens = trim($conteudo) === '' ? [] : json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);

        $ultima = array_last($mensagens);

        $mensagem = [
            'id' => ($ultima['id'] ?? 0) + 1,
            'nome' => $dados['nome'],
            'email' => $dados['email'],
            'assunto' => $dados['assunto'],
            'mensagem' => $dados['mensagem'],
            'anexo' => $anexo,
            // Guardamos em UTC, no formato ISO 8601; a conversão para o fuso
            // de quem lê acontece só na hora de exibir
            'recebidaEm' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
        ];

        $mensagens[] = $mensagem;

        $json = json_encode(
            $mensagens,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        // Volta ao início, apaga o conteúdo antigo e grava o novo
        ftruncate($recurso, 0);
        rewind($recurso);
        fwrite($recurso, $json . "\n");
        fflush($recurso);
    } finally {
        flock($recurso, LOCK_UN);
        fclose($recurso);
    }

    return $mensagem;
}
```

Acompanhe o que acontece:

1. `fopen($arquivo, 'c+')` abre o arquivo para leitura e escrita, criando-o se não existir, sem apagar o conteúdo.
2. `flock($recurso, LOCK_EX)` pede uma trava **exclusiva**. Se outro envio já tiver a trava, este espera a vez.
3. `stream_get_contents()` lê o conteúdo, e `json_decode()` o transforma em array.
4. A nova mensagem recebe o próximo número (`id`), calculado a partir da última mensagem com `array_last()`, do PHP 8.5, e a data de recebimento em UTC, no formato ISO 8601.
5. `ftruncate()` apaga o conteúdo antigo, `rewind()` volta ao início do arquivo, e `fwrite()` grava o JSON novo.
6. O bloco `finally` destrava e fecha o arquivo, aconteça o que acontecer. Se `json_decode()` lançar uma exceção por causa de um arquivo corrompido, o arquivo não fica travado para sempre.

Testamos essa função com 20 envios simultâneos: as 20 mensagens foram gravadas, cada uma com um número diferente.

No `public/index.php`, o comentário do Capítulo 7 que dizia "aqui a mensagem seria salva" virou uma chamada à função:

```php
salvarMensagem($dados, $anexo['arquivo'] ?? null, ARQUIVO_MENSAGENS);
```

Depois de alguns envios, o arquivo `storage/mensagens.json` fica assim:

```json
[
    {
        "id": 1,
        "nome": "Ana Souza",
        "email": "ana@exemplo.com",
        "assunto": "duvida",
        "mensagem": "Quando sai o capítulo sobre banco de dados?",
        "anexo": "b1336582149ec39a2946c6d23c62871e.pdf",
        "recebidaEm": "2026-12-06T01:49:31+00:00"
    },
    {
        "id": 2,
        "nome": "Bruno Lima",
        "email": "bruno@exemplo.com",
        "assunto": "orcamento",
        "mensagem": "Gostaria de um orçamento para um site institucional com blog, área de clientes e integração com pagamentos.",
        "anexo": null,
        "recebidaEm": "2026-12-06T01:49:32+00:00"
    }
]
```

> **Boa prática:** um arquivo JSON é ótimo para começar, mas não foi feito para muitos dados nem para muitos acessos ao mesmo tempo: a cada envio, o arquivo inteiro é lido e gravado de novo. No Capítulo 10, as mensagens vão para o PostgreSQL, que resolve esses problemas. Como o resto do código só conhece as funções `lerMensagens()` e `salvarMensagem()`, só elas vão precisar mudar.

### A lista de mensagens

A página `public/mensagens.php` lê as mensagens, coloca as mais recentes primeiro com `array_reverse()` e permite filtrar por assunto pela URL, como em `mensagens.php?assunto=duvida`:

```php
// As mais recentes primeiro
$mensagens = array_reverse(lerMensagens(ARQUIVO_MENSAGENS));

// Filtro opcional por assunto, vindo da URL: mensagens.php?assunto=duvida
$assunto = $_GET['assunto'] ?? '';

if (array_key_exists($assunto, ASSUNTOS)) {
    $mensagens = array_filter($mensagens, fn (array $m): bool => $m['assunto'] === $assunto);
}
```

Na tabela, a data de cada mensagem passa pela função `formatarRecebimento()`, que converte o horário UTC gravado para o fuso de São Paulo:

```php
/**
 * Converte a data gravada (UTC) para o fuso de quem vai ler.
 */
function formatarRecebimento(string $dataIso, string $fuso = 'America/Sao_Paulo'): string
{
    return (new DateTimeImmutable($dataIso))
        ->setTimezone(new DateTimeZone($fuso))
        ->format('d/m/Y H:i');
}
```

A mensagem é encurtada com `mb_strimwidth()`, que corta o texto em 80 caracteres e acrescenta reticências. A Figura 8.5 mostra a página.

![Figura 8.5 – A lista de mensagens recebidas](../figuras/cap08/tela-mensagens.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** esta página mostra dados pessoais de quem escreveu, e qualquer pessoa que souber o endereço consegue abri-la. Em um site publicado, ela precisa ficar atrás de um login, como o do Exercício 2 do Capítulo 7. O painel administrativo do blog, na Parte 6, terá autenticação de verdade.

### Exportando para CSV

A exportação usa a função `exportarCsv()`, que escreve as mensagens em um **recurso**: pode ser um arquivo aberto com `fopen()` ou, como aqui, a própria resposta enviada ao navegador.

```php
/**
 * Escreve as mensagens em formato CSV no recurso informado.
 *
 * @param resource $saida
 */
function exportarCsv(array $mensagens, $saida): void
{
    $opcoes = ['separator' => ';', 'enclosure' => '"', 'escape' => ''];

    fputcsv($saida, ['id', 'recebida em', 'nome', 'e-mail', 'assunto', 'mensagem', 'anexo'], ...$opcoes);

    foreach ($mensagens as $mensagem) {
        fputcsv($saida, [
            $mensagem['id'],
            formatarRecebimento($mensagem['recebidaEm']),
            protegerCelula($mensagem['nome']),
            protegerCelula($mensagem['email']),
            ASSUNTOS[$mensagem['assunto']] ?? $mensagem['assunto'],
            protegerCelula($mensagem['mensagem']),
            $mensagem['anexo'] ?? '',
        ], ...$opcoes);
    }
}
```

As opções de `fputcsv()` estão em um array, espalhado na chamada com `...$opcoes`. Desde o PHP 8.1, o operador de espalhamento aceita arrays com chaves de texto, que viram argumentos nomeados. Assim, as três opções são escritas uma vez só.

A página `public/exportar.php` junta tudo:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/contato.php';
require_once __DIR__ . '/../src/mensagens.php';

const ARQUIVO_MENSAGENS = __DIR__ . '/../storage/mensagens.json';

$nomeDoArquivo = 'mensagens-' . date('Y-m-d') . '.csv';

// Os cabeçalhos dizem ao navegador que a resposta é um arquivo para baixar
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nomeDoArquivo . '"');

$saida = fopen('php://output', 'w');

// O BOM faz o Excel reconhecer o arquivo como UTF-8 e mostrar os acentos
fwrite($saida, "\u{FEFF}");

exportarCsv(lerMensagens(ARQUIVO_MENSAGENS), $saida);

fclose($saida);
```

- Os dois cabeçalhos HTTP dizem ao navegador que a resposta é um arquivo CSV e que ele deve ser **baixado** com o nome informado, em vez de exibido.
- `php://output` é um recurso especial que escreve direto na resposta, como o `echo`.
- O caractere `\u{FEFF}`, chamado **BOM** (*byte order mark*), avisa o Excel de que o arquivo está em UTF-8. Sem ele, o Excel mostra "DÃºvida" em vez de "Dúvida".

A Figura 8.6 mostra o conteúdo do arquivo exportado.

![Figura 8.6 – O CSV exportado, visto no terminal](../figuras/cap08/terminal-exportar.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** quando uma planilha abre um CSV, uma célula que começa com `=`, `+`, `-` ou `@` é tratada como **fórmula**. Um visitante mal-intencionado poderia escrever uma fórmula no campo "nome" do formulário, e ela seria executada no computador de quem abrisse a planilha. Esse ataque se chama **injeção de CSV** (OWASP FOUNDATION, 2026). A função `protegerCelula()` evita o problema colocando um apóstrofo antes desses caracteres, o que faz a planilha tratar o conteúdo como texto:

```php
/**
 * Impede que uma planilha interprete o texto como fórmula (injeção de CSV).
 */
function protegerCelula(string $valor): string
{
    return preg_match('/^[=+\-@\t\r]/', $valor) === 1 ? "'" . $valor : $valor;
}
```

### Testando o projeto

1. Envie três ou quatro mensagens pelo formulário, com assuntos diferentes e pelo menos uma com anexo.
2. Abra `storage/mensagens.json` no editor e confira as mensagens gravadas.
3. Abra `http://localhost:8000/mensagens.php` e clique nos filtros de assunto.
4. Clique em "Exportar CSV" e abra o arquivo baixado em uma planilha. Os acentos devem aparecer corretamente, cada campo em sua coluna.
5. Envie uma mensagem com o nome `=1+1` e exporte de novo. Na planilha, a célula deve mostrar o texto `=1+1`, e não o resultado `2`.

## Resumo

- `sprintf()` e `printf()` montam textos a partir de modelos com marcadores, como `%s`, `%d` e `%.2f`. `number_format()` formata números no padrão brasileiro.
- Para textos com acentos, use as funções `mb_`. O PHP 8.3 trouxe `mb_str_pad()`, e o 8.4 trouxe `mb_trim()`, `mb_ucfirst()` e `mb_lcfirst()`.
- Expressões regulares descrevem padrões de texto. `preg_match()` verifica, `preg_replace()` troca e `preg_split()` quebra.
- Use `DateTimeImmutable` para datas. `format()` transforma em texto, `createFromFormat()` lê um formato conhecido, `modify()`, `add()` e `sub()` calculam novas datas, e `diff()` calcula diferenças.
- Guarde datas em UTC, no formato ISO 8601, e converta para o fuso de quem lê com `setTimezone()`.
- `file_get_contents()` e `file_put_contents()` leem e gravam arquivos inteiros. `fopen()`, `fgets()` e `fclose()` trabalham linha a linha.
- Para ler, alterar e gravar um arquivo que pode ser usado por dois processos ao mesmo tempo, trave-o com `flock()` antes de ler.
- `fputcsv()` e `fgetcsv()` cuidam das regras do CSV. Informe sempre `escape: ''`.
- `json_encode()` e `json_decode()` convertem entre arrays e JSON. Use sempre `JSON_THROW_ON_ERROR`.
- Nunca monte caminhos de arquivo com dados do usuário, e proteja as células de um CSV exportado contra fórmulas.

## Exercícios

1. Escreva a função `formatarCep(string $cep): ?string`, que aceita um CEP com ou sem pontos, hífen e espaços e devolve no formato `29101-010`, ou `null` se o CEP não tiver exatamente oito algarismos. Use `preg_replace()` e `preg_match()`.
2. Escreva um programa de terminal que receba uma data no formato `dd/mm/aaaa` e diga quantos dias faltam para ela, se ela já passou ou se é hoje. Recuse datas impossíveis, como `31/02/2027`. Dica: `DateTimeImmutable::getLastErrors()` e a propriedade `invert` do `DateInterval`, que vale `1` quando a diferença é negativa.
3. Escreva as funções `registrarAcesso(string $pagina, string $ip): void`, que acrescenta uma linha com a data em ISO 8601, o IP e a página em um arquivo `acessos.log`, e `ultimosAcessos(int $quantidade): array`, que devolve as últimas linhas do arquivo. Dica: `array_slice()` aceita posições negativas.
4. Dado um CSV de vendas com as colunas `data;produto;quantidade;preco`, gere um JSON com a quantidade vendida e o total de cada produto, além do total geral.
5. Desafio: crie uma versão da página de mensagens com um campo de busca, que procure o texto no nome, no e-mail e na mensagem, sem diferenciar maiúsculas e minúsculas, e com paginação de 5 mensagens por página, com links "Anterior" e "Próxima". Dicas: `mb_stripos()`, `array_slice()` e `http_build_query()`.

As respostas estão na pasta `codigo/cap08/respostas` do repositório. As quatro primeiras rodam no terminal, como em `docker compose exec php php cap08/respostas/01-cep.php`. A do Exercício 2 recebe a data como argumento: `docker compose exec php php cap08/respostas/02-contagem-regressiva.php 25/12/2026`. A do Exercício 5 é uma página web: sirva a pasta `cap08` inteira com `-t cap08` e abra `http://localhost:8000/respostas/05-mensagens-paginadas.php`.

## Referências

BRAY, Tim (ed.). **RFC 8259**: The JavaScript Object Notation (JSON) Data Interchange Format. [*S. l.*]: Internet Engineering Task Force, 2017. Disponível em: https://www.rfc-editor.org/rfc/rfc8259. Acesso em: 6 dez. 2026.

OWASP FOUNDATION. **CSV Injection**. OWASP. [*S. l.*], 2026. Disponível em: https://owasp.org/www-community/attacks/CSV_Injection. Acesso em: 6 dez. 2026.

PHP GROUP. **sprintf**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/function.sprintf.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Expressões regulares (compatíveis com Perl)**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/book.pcre.php. Acesso em: 6 dez. 2026.

PHP GROUP. **A classe DateTimeImmutable**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/class.datetimeimmutable.php. Acesso em: 6 dez. 2026.

PHP GROUP. **DateTimeInterface::format**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/datetime.format.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Lista de fusos horários suportados**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/timezones.php. Acesso em: 6 dez. 2026.

PHP GROUP. **A classe DateInterval**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/class.dateinterval.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Funções de sistema de arquivos**. Manual do PHP. [*S. l.*], 2026g. Disponível em: https://www.php.net/manual/pt_BR/ref.filesystem.php. Acesso em: 6 dez. 2026.

PHP GROUP. **flock**. Manual do PHP. [*S. l.*], 2026h. Disponível em: https://www.php.net/manual/pt_BR/function.flock.php. Acesso em: 6 dez. 2026.

PHP GROUP. **fputcsv**. Manual do PHP. [*S. l.*], 2026i. Disponível em: https://www.php.net/manual/pt_BR/function.fputcsv.php. Acesso em: 6 dez. 2026.

PHP GROUP. **JSON**. Manual do PHP. [*S. l.*], 2026j. Disponível em: https://www.php.net/manual/pt_BR/book.json.php. Acesso em: 6 dez. 2026.

PHP GROUP. **json_validate**. Manual do PHP. [*S. l.*], 2026k. Disponível em: https://www.php.net/manual/pt_BR/function.json-validate.php. Acesso em: 6 dez. 2026.

SHAFRANOVICH, Yakov. **RFC 4180**: Common Format and MIME Type for Comma-Separated Values (CSV) Files. [*S. l.*]: Internet Engineering Task Force, 2005. Disponível em: https://www.rfc-editor.org/rfc/rfc4180. Acesso em: 6 dez. 2026.
