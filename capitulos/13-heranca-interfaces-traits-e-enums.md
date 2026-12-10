# Capítulo 13: Herança, interfaces, traits e enums

Neste capítulo, você vai:

- usar a herança com critério e saber quando a composição é a melhor escolha;
- criar classes abstratas que definem o roteiro de um algoritmo;
- escrever interfaces, os contratos que permitem trocar uma implementação por outra;
- substituir cadeias de `if` e `switch` por polimorfismo;
- reaproveitar código entre classes sem parentesco com traits;
- trocar constantes soltas por enums, com métodos e regras de transição;
- conhecer os **atributos** do PHP 8, que substituíram as antigas *annotations* escritas em comentários, usar os atributos nativos e criar os seus, lidos com a Reflection;
- ver técnicas avançadas: interfaces com propriedades e coleções tipadas que se comportam como arrays;
- construir o sistema de notificações do blog, com canais descobertos por atributos.

**Pré-requisitos:** Capítulos 1 a 12, principalmente os Capítulos 11 e 12, sobre orientação a objetos. Um arquivo do projeto usa o banco do blog, criado no Capítulo 9.

**Código do capítulo:** pasta `codigo/cap13` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap13` para dentro de `ambiente-nginx` e rode os exemplos no contêiner do PHP:

```bash
docker compose exec php php cap13/exemplos/01-heranca-e-composicao.php
```

Como no capítulo anterior, cada recurso recente traz a versão do PHP em que apareceu. Os exemplos foram testados no PHP 8.6.

## 13.1 Herança e composição

No Capítulo 11, você viu a herança pela primeira vez: uma classe filha declarada com `extends` recebe as propriedades e os métodos da classe-mãe, pode acrescentar os seus e pode substituir os herdados (PHP GROUP, 2026a). Três detalhes completam esse quadro:

- membros `protected` são visíveis para a própria classe e para as filhas, mas não para quem está de fora. O mesmo vale para a escrita com `protected(set)`, do PHP 8.4;
- dentro da filha, `parent::metodo()` chama a versão da mãe. É comum no construtor: `parent::__construct($titulo)`;
- uma classe `final` não pode ter filhas, e um método `final` não pode ser substituído. As entidades do Capítulo 12 já eram `final`.

A herança é poderosa, mas tem um preço: a filha recebe **tudo** o que a mãe tem, para sempre. Por isso, antes de escrever `extends`, faça a pergunta do Capítulo 11: a filha **é um** tipo da mãe, em todas as situações? O exemplo a seguir mostra o que acontece quando a resposta é "mais ou menos". Uma pilha é uma lista em que só se mexe no topo: o último item que entra é o primeiro que sai. Ela foi criada herdando de `ArrayObject`, uma classe do PHP que se comporta como um array:

```php
<?php

declare(strict_types=1);

// HERANÇA MAL USADA: uma pilha "é um" ArrayObject?
// Ela herda TODOS os métodos da mãe, inclusive os que quebram a regra da pilha.
class PilhaHerdada extends ArrayObject
{
    public function empilhar(string $item): void
    {
        $this->append($item);
    }

    public function desempilhar(): ?string
    {
        $itens = $this->getArrayCopy();
        $topo = array_pop($itens);
        $this->exchangeArray($itens);

        return $topo;
    }
}

$pilha = new PilhaHerdada();
$pilha->empilhar('a');
$pilha->empilhar('b');
$pilha[0] = 'z';           // método herdado: mexe no FUNDO da pilha!
$pilha->offsetUnset(1);    // outro: remove do meio
echo 'Herdada: ' . implode(', ', $pilha->getArrayCopy()) . "\n";

// COMPOSIÇÃO: a pilha "tem um" array, e só expõe o que faz sentido
final class Pilha implements Countable
{
    /** @var list<string> */
    private array $itens = [];

    public function empilhar(string $item): void
    {
        $this->itens[] = $item;
    }

    public function desempilhar(): ?string
    {
        return array_pop($this->itens);
    }

    public function topo(): ?string
    {
        return array_last($this->itens);
    }

    public function count(): int
    {
        return count($this->itens);
    }
}

$pilha = new Pilha();
$pilha->empilhar('a');
$pilha->empilhar('b');
$pilha->empilhar('c');
echo "Composta: topo {$pilha->topo()}, " . count($pilha) . " itens; desempilhei {$pilha->desempilhar()}\n";

try {
    $pilha[0] = 'z';
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
Herdada: z
Composta: topo c, 3 itens; desempilhei c
Erro: Cannot use object of type Pilha as array
```

A `PilhaHerdada` ganhou os dois métodos que queríamos e mais de vinte que não queríamos. Com `$pilha[0] = 'z'`, alguém trocou o item do fundo, coisa que uma pilha nunca deveria permitir. A classe `Pilha`, por outro lado, **tem** um array privado e só oferece o que faz sentido. Isso se chama **composição**: em vez de herdar de uma classe, o objeto guarda outro objeto (ou um valor) e o usa por dentro. A Figura 13.1 compara os dois desenhos.

![Figura 13.1 – Herança expõe tudo; composição expõe só o necessário](../figuras/cap13/heranca-x-composicao.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** "prefira a composição à herança" é um dos conselhos mais antigos da orientação a objetos (GAMMA *et al.*, 2000). Use a herança quando a relação "é um" for verdadeira sempre e a mãe tiver sido pensada para ter filhas. Nos outros casos, componha. Marque como `final` as classes que não foram pensadas para herança.

## 13.2 Classes abstratas

Uma **classe abstrata** é uma classe incompleta de propósito: ela não pode virar objeto, só servir de base (PHP GROUP, 2026b). Ela pode ter **métodos abstratos**, que só têm a assinatura, sem corpo. Cada filha concreta é obrigada a escrevê-los.

O uso mais comum é o roteiro fixo com etapas variáveis. No exemplo, todo exportador segue os mesmos passos: se não há dados, mostra um aviso; se há, escreve o cabeçalho e depois uma linha por registro. O que muda é **como** cada etapa é escrita em CSV ou em Markdown:

```php
<?php

declare(strict_types=1);

/**
 * Classe abstrata: não pode ser instanciada; serve de base para as filhas.
 * O método exportar() define o roteiro (o "molde do algoritmo"),
 * e cada filha preenche só as etapas que mudam.
 */
abstract class Exportador
{
    /** @param list<array<string, string|int>> $linhas */
    final public function exportar(array $linhas): string
    {
        if ($linhas === []) {
            return $this->vazio();
        }

        $saida = $this->cabecalho(array_keys($linhas[0]));
        foreach ($linhas as $linha) {
            $saida .= $this->linha($linha);
        }

        return $saida;
    }

    // Etapas que toda filha É OBRIGADA a escrever
    abstract protected function cabecalho(array $colunas): string;

    abstract protected function linha(array $valores): string;

    // Etapa com comportamento padrão, que a filha PODE trocar
    protected function vazio(): string
    {
        return "(nenhum dado)\n";
    }
}

final class ExportadorCsv extends Exportador
{
    protected function cabecalho(array $colunas): string
    {
        return implode(';', $colunas) . "\n";
    }

    protected function linha(array $valores): string
    {
        return implode(';', $valores) . "\n";
    }
}

final class ExportadorMarkdown extends Exportador
{
    protected function cabecalho(array $colunas): string
    {
        return '| ' . implode(' | ', $colunas) . " |\n" . str_repeat('|---', count($colunas)) . "|\n";
    }

    protected function linha(array $valores): string
    {
        return '| ' . implode(' | ', $valores) . " |\n";
    }

    #[\Override]
    protected function vazio(): string
    {
        return "_Nenhum post encontrado._\n";
    }
}

$posts = [
    ['titulo' => 'Novidades do PHP 8.6', 'visitas' => 1520],
    ['titulo' => 'Docker para quem está começando', 'visitas' => 980],
];

foreach ([new ExportadorCsv(), new ExportadorMarkdown()] as $exportador) {
    echo $exportador->exportar($posts) . "\n";
}
echo (new ExportadorMarkdown())->exportar([]);

try {
    new Exportador();
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
titulo;visitas
Novidades do PHP 8.6;1520
Docker para quem está começando;980

| titulo | visitas |
|---|---|
| Novidades do PHP 8.6 | 1520 |
| Docker para quem está começando | 980 |

_Nenhum post encontrado._
Erro: Cannot instantiate abstract class Exportador
```

O método `exportar()` é `final`: as filhas não podem mudar o roteiro, só preencher as etapas. `cabecalho()` e `linha()` são abstratos, e o PHP recusa uma filha que se esqueça de algum deles. Já `vazio()` tem uma versão padrão, que a filha pode trocar, como faz o `ExportadorMarkdown`. A Figura 13.2 separa o que é da mãe e o que é das filhas. Esse desenho tem nome: **Template Method** (GAMMA *et al.*, 2000), um dos padrões de projeto que o Capítulo 18 vai detalhar.

![Figura 13.2 – O roteiro fica na classe-mãe; as etapas, nas filhas](../figuras/cap13/template-method.png)

*Fonte: elaborada pelo autor (2026).*

O atributo `#[\Override]`, acima do `vazio()` do `ExportadorMarkdown`, avisa ao PHP que aquele método substitui um da mãe. Você vai entender por que ele é útil na Seção 13.7.

## 13.3 Interfaces: contratos

Uma **interface** diz **quais** métodos uma classe precisa ter, sem dizer **como** eles funcionam (PHP GROUP, 2026c). Uma classe que declara `implements` assina o contrato e precisa escrever todos os métodos dele. Diferente da herança, uma classe pode implementar várias interfaces, e classes sem nenhum parentesco podem implementar a mesma.

O exemplo cria um contrato de cache, uma memória rápida para guardar resultados caros de calcular, e duas implementações: uma em memória e outra em arquivos:

```php
<?php

declare(strict_types=1);

/**
 * Uma interface é um contrato: diz QUE métodos existem, não COMO funcionam.
 */
interface Cache
{
    public const int VALIDADE_PADRAO = 3600; // em segundos

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void;

    public function buscar(string $chave): mixed;
}

final class CacheEmMemoria implements Cache, Countable
{
    /** @var array<string, array{valor: mixed, expiraEm: int}> */
    private array $itens = [];

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void
    {
        $this->itens[$chave] = ['valor' => $valor, 'expiraEm' => time() + $segundos];
    }

    public function buscar(string $chave): mixed
    {
        $item = $this->itens[$chave] ?? null;

        return $item !== null && $item['expiraEm'] > time() ? $item['valor'] : null;
    }

    public function count(): int
    {
        return count($this->itens);
    }
}

final class CacheEmArquivo implements Cache
{
    public function __construct(
        private readonly string $pasta,
    ) {
        is_dir($pasta) || mkdir($pasta, recursive: true);
    }

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void
    {
        $conteudo = json_encode(['valor' => $valor, 'expiraEm' => time() + $segundos]);
        file_put_contents($this->caminho($chave), $conteudo);
    }

    public function buscar(string $chave): mixed
    {
        $arquivo = $this->caminho($chave);
        if (!is_file($arquivo)) {
            return null;
        }

        $item = json_decode(file_get_contents($arquivo), true);

        return $item['expiraEm'] > time() ? $item['valor'] : null;
    }

    private function caminho(string $chave): string
    {
        return $this->pasta . '/' . hash('xxh3', $chave) . '.json';
    }
}

/**
 * Esta função depende do CONTRATO, não de uma classe específica.
 * Ela funciona com qualquer cache, inclusive um que ainda não foi escrito.
 */
function postsMaisLidos(Cache $cache): array
{
    $emCache = $cache->buscar('posts-mais-lidos');
    if ($emCache !== null) {
        return ['origem' => 'cache', 'posts' => $emCache];
    }

    $posts = ['Novidades do PHP 8.6', 'Arrays em PHP']; // imagine uma consulta lenta
    $cache->guardar('posts-mais-lidos', $posts, 60);

    return ['origem' => 'banco', 'posts' => $posts];
}

foreach ([new CacheEmMemoria(), new CacheEmArquivo(sys_get_temp_dir() . '/cache-livro-' . getmypid())] as $cache) {
    $primeira = postsMaisLidos($cache);
    $segunda = postsMaisLidos($cache);
    printf("%-15s 1ª vez: %s, 2ª vez: %s\n", $cache::class, $primeira['origem'], $segunda['origem']);
}

$memoria = new CacheEmMemoria();
$memoria->guardar('a', 1);
var_dump($memoria instanceof Cache, $memoria instanceof Countable, count($memoria));
echo 'Validade padrão: ' . Cache::VALIDADE_PADRAO . " s\n";
```

Resultado:

```text
CacheEmMemoria  1ª vez: banco, 2ª vez: cache
CacheEmArquivo  1ª vez: banco, 2ª vez: cache
bool(true)
bool(true)
int(1)
Validade padrão: 3600 s
```

O ponto mais importante está na função `postsMaisLidos()`: ela recebe um `Cache`, não um `CacheEmMemoria` nem um `CacheEmArquivo`. Ela depende do **contrato**, e por isso funciona com as duas classes e com qualquer outra escrita no futuro, como um cache no Redis. A Figura 13.3 mostra essa relação.

![Figura 13.3 – Duas implementações do mesmo contrato](../figuras/cap13/interface-cache.png)

*Fonte: elaborada pelo autor (2026).*

Alguns detalhes:

- interfaces podem ter constantes, como `VALIDADE_PADRAO`, que as classes herdam;
- `CacheEmMemoria` implementa também `Countable`, uma interface do próprio PHP. Por isso, `count($memoria)` funciona;
- `instanceof` confere se um objeto cumpre um contrato. Um objeto pode ser de várias "famílias" ao mesmo tempo.

> **Boa prática:** dê às interfaces nomes que descrevem um papel (`Cache`, `Notificador`, `RegraDeDesconto`), e não nomes como `ICache` ou `CacheInterface`. Quem usa o contrato não precisa saber que é uma interface.

### Classe abstrata ou interface?

As duas definem o que as filhas precisam ter, mas servem para coisas diferentes:

| | Classe abstrata | Interface |
|---|---|---|
| Uma classe pode ter… | só uma mãe | várias |
| Pode ter código pronto? | sim | não (só assinaturas e constantes) |
| Pode ter estado (propriedades com valor)? | sim | não; desde o PHP 8.4, pode **exigir** propriedades |
| Bom para… | compartilhar código entre parentes | definir um papel que classes diferentes cumprem |

Na dúvida, comece pela interface. Se várias implementações repetirem o mesmo código, uma classe abstrata (ou um trait, da Seção 13.5) pode entrar depois, por baixo da interface.

## 13.4 Polimorfismo na prática

**Polimorfismo** é a capacidade de objetos diferentes responderem à mesma mensagem, cada um do seu jeito. Ele é o que permite trocar um `switch` que cresce a cada regra nova por uma lista de objetos:

```php
<?php

declare(strict_types=1);

// ANTES: um switch que cresce a cada regra nova
function descontoComSwitch(string $tipo, int $totalEmCentavos): int
{
    switch ($tipo) {
        case 'cupom10':
            return intdiv($totalEmCentavos, 10);
        case 'frete':
            return $totalEmCentavos >= 200_00 ? 25_00 : 0;
        default:
            return 0;
    }
}

// DEPOIS: cada regra é uma classe; a lista de regras pode crescer sem mexer em nada
interface RegraDeDesconto
{
    public function descricao(): string;

    public function calcular(int $totalEmCentavos): int;
}

final readonly class CupomPercentual implements RegraDeDesconto
{
    public function __construct(
        private string $codigo,
        private int $percentual,
    ) {
    }

    public function descricao(): string
    {
        return "Cupom {$this->codigo} ({$this->percentual}%)";
    }

    public function calcular(int $totalEmCentavos): int
    {
        return intdiv($totalEmCentavos * $this->percentual, 100);
    }
}

final readonly class FreteGratis implements RegraDeDesconto
{
    public function __construct(
        private int $minimoEmCentavos,
        private int $freteEmCentavos,
    ) {
    }

    public function descricao(): string
    {
        return 'Frete grátis acima de R$ ' . number_format($this->minimoEmCentavos / 100, 2, ',', '.');
    }

    public function calcular(int $totalEmCentavos): int
    {
        return $totalEmCentavos >= $this->minimoEmCentavos ? $this->freteEmCentavos : 0;
    }
}

final readonly class LeveTresPagueDois implements RegraDeDesconto
{
    public function __construct(
        private int $precoUnitarioEmCentavos,
        private int $quantidade,
    ) {
    }

    public function descricao(): string
    {
        return 'Leve 3, pague 2';
    }

    public function calcular(int $totalEmCentavos): int
    {
        return intdiv($this->quantidade, 3) * $this->precoUnitarioEmCentavos;
    }
}

$total = 3 * 89_90;
$regras = [
    new CupomPercentual('LIVRO10', 10),
    new FreteGratis(200_00, 25_00),
    new LeveTresPagueDois(89_90, 3),
];

echo 'Total: ' . number_format($total / 100, 2, ',', '.') . "\n";
$descontoTotal = 0;
foreach ($regras as $regra) {
    $desconto = $regra->calcular($total);
    $descontoTotal += $desconto;
    echo '  - ' . mb_str_pad($regra->descricao(), 36) . 'R$ ' . str_pad(number_format($desconto / 100, 2, ',', '.'), 6, ' ', STR_PAD_LEFT) . "\n";
}
echo 'A pagar: ' . number_format(($total - $descontoTotal) / 100, 2, ',', '.') . "\n";
echo 'Com o switch, o cupom daria: ' . descontoComSwitch('cupom10', $total) . " centavos\n";
```

Resultado:

```text
Total: 269,70
  - Cupom LIVRO10 (10%)                 R$  26,97
  - Frete grátis acima de R$ 200,00     R$  25,00
  - Leve 3, pague 2                     R$  89,90
A pagar: 127,83
Com o switch, o cupom daria: 2697 centavos
```

Na versão com `switch`, cada regra nova exige mudar a função, e o risco de quebrar uma regra antiga aumenta. Na versão polimórfica, uma regra nova é uma classe nova, e o laço que calcula o desconto não muda. Cada regra também guarda os próprios dados (o código do cupom, o valor mínimo do frete), o que o `switch` não consegue. Esse princípio, aberto para extensão e fechado para modificação, volta no Capítulo 17, sobre SOLID.

> **Cuidado:** polimorfismo não é desculpa para criar uma classe para cada `if`. Se há duas ou três opções que quase nunca mudam, um `match` resolve. A troca compensa quando as variações crescem, têm dados próprios ou vêm de fora, como cupons cadastrados no banco.

## 13.5 Traits: reaproveitando código sem herança

Às vezes, classes sem nenhum parentesco precisam do mesmo código: datas de criação e de atualização, geração de slug, formatação para log. Herança não serve, porque uma `Categoria` não "é um" `Comentario`. Para isso existem os **traits**: pacotes de propriedades e métodos que o PHP copia para dentro das classes que os usam com `use` (PHP GROUP, 2026d).

```php
<?php

declare(strict_types=1);

// Um trait é um pacote de código "copiado" para dentro das classes que o usam
trait TemDatas
{
    public private(set) ?DateTimeImmutable $criadoEm = null;
    public private(set) ?DateTimeImmutable $atualizadoEm = null;

    public function registrarCriacao(DateTimeImmutable $agora): void
    {
        $this->criadoEm = $agora;
        $this->atualizadoEm = $agora;
    }

    public function tocar(DateTimeImmutable $agora): void
    {
        $this->atualizadoEm = $agora;
    }
}

trait TemSlug
{
    // Constantes em traits: PHP 8.2
    public const int TAMANHO_MAXIMO_DO_SLUG = 60;

    // O trait exige que a classe saiba dizer de onde vem o slug
    abstract protected function textoDoSlug(): string;

    public function slug(): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $this->textoDoSlug())), '-'));

        return substr($slug, 0, self::TAMANHO_MAXIMO_DO_SLUG);
    }
}

trait FormataParaLog
{
    public function descricao(): string
    {
        return static::class . ' #' . spl_object_id($this);
    }
}

trait FormataParaTela
{
    abstract public function rotulo(): string;

    public function descricao(): string
    {
        return "«{$this->rotulo()}»";
    }
}

final class Categoria
{
    use TemDatas, TemSlug;

    public function __construct(
        public string $nome,
    ) {
    }

    protected function textoDoSlug(): string
    {
        return $this->nome;
    }
}

final class Comentario
{
    // Dois traits com um método descricao(): escolhemos qual vale
    // e damos outro nome ao que ficou de fora
    use TemDatas, FormataParaLog, FormataParaTela {
        FormataParaTela::descricao insteadof FormataParaLog;
        FormataParaLog::descricao as descricaoTecnica;
    }

    public function __construct(
        public string $texto,
    ) {
    }

    public function rotulo(): string
    {
        return "Comentário: {$this->texto}";
    }
}

$agora = new DateTimeImmutable('2026-12-10 09:00');

$categoria = new Categoria('Orientação a Objetos');
$categoria->registrarCriacao($agora);
$categoria->tocar($agora->modify('+2 hours'));
echo "{$categoria->nome} → /{$categoria->slug()} | criada {$categoria->criadoEm->format('H:i')}, atualizada {$categoria->atualizadoEm->format('H:i')}\n";

$comentario = new Comentario('Ótimo post');
$comentario->registrarCriacao($agora);
echo $comentario->descricao() . ' | ' . $comentario->descricaoTecnica() . "\n";

echo 'Traits da Categoria: ' . implode(', ', class_uses($categoria)) . "\n";
var_dump($categoria instanceof TemDatas); // trait não é tipo: sempre false
```

Resultado:

```text
Orientação a Objetos → /orientacao-a-objetos | criada 09:00, atualizada 11:00
«Comentário: Ótimo post» | Comentario #4
Traits da Categoria: TemDatas, TemSlug
bool(false)
```

O que o exemplo mostra:

- um trait pode ter propriedades (inclusive com `private(set)`), métodos e, desde o PHP 8.2, constantes;
- um trait pode exigir algo da classe com um método abstrato, como `textoDoSlug()` em `TemSlug`;
- quando dois traits trazem métodos com o mesmo nome, a classe resolve o conflito: `insteadof` escolhe qual vale e `as` dá outro nome ao que ficou de fora;
- um trait **não é um tipo**: `instanceof TemDatas` é sempre `false`, e não dá para usar um trait como tipo de parâmetro. Quando você precisar de um tipo, crie uma interface; o trait pode ser a implementação pronta dela.

A Figura 13.4 mostra o que cada classe recebeu.

![Figura 13.4 – Os traits são copiados para dentro das classes](../figuras/cap13/traits.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** traits são cômodos, e por isso fáceis de abusar. Uma classe com cinco traits esconde de onde vem cada método. Use-os para pedaços pequenos e independentes, e prefira a composição para comportamentos com regras próprias.

## 13.6 Enums

Até o Capítulo 12, o status de um post era uma string guardada em constantes: `Post::RASCUNHO` e `Post::PUBLICADO`. Nada impedia um `'publicadoo'` com erro de digitação de chegar ao banco. O **enum**, do PHP 8.1, cria um tipo com uma lista fechada de valores possíveis (PHP GROUP, 2026e):

```php
<?php

declare(strict_types=1);

// Enum "puro": um tipo com uma lista fechada de valores (PHP 8.1)
enum Naipe
{
    case Copas;
    case Espadas;
}

// Enum "com valor" (backed): cada caso tem um int ou string, ótimo para o banco
enum StatusDoPost: string
{
    case Rascunho = 'rascunho';
    case Revisao = 'revisao';
    case Publicado = 'publicado';

    // Constantes podem apontar para casos
    public const self INICIAL = self::Rascunho;

    // Enums podem ter métodos...
    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::Revisao => 'Em revisão',
            self::Publicado => 'Publicado',
        };
    }

    public function podeIrPara(self $novo): bool
    {
        return match ($this) {
            self::Rascunho => $novo === self::Revisao,
            self::Revisao => in_array($novo, [self::Rascunho, self::Publicado], true),
            self::Publicado => $novo === self::Rascunho,
        };
    }

    // ...e métodos estáticos
    public static function opcoesParaSelect(): array
    {
        return array_column(
            array_map(fn (self $s) => [$s->value, $s->rotulo()], self::cases()),
            1,
            0,
        );
    }
}

$status = StatusDoPost::INICIAL;
echo "{$status->name} / {$status->value} / {$status->rotulo()}\n";

// Do banco para o enum: from() lança erro se o valor não existe; tryFrom() devolve null
$doBanco = StatusDoPost::from('publicado');
var_dump($doBanco === StatusDoPost::Publicado);
var_dump(StatusDoPost::tryFrom('arquivado'));

try {
    StatusDoPost::from('arquivado');
} catch (ValueError $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}

// Transições permitidas
foreach (StatusDoPost::cases() as $de) {
    $destinos = array_filter(StatusDoPost::cases(), $de->podeIrPara(...));
    echo mb_str_pad($de->rotulo(), 11) . ' → ' . implode(', ', array_map(fn ($s) => $s->rotulo(), $destinos)) . "\n";
}

print_r(StatusDoPost::opcoesParaSelect());

// Um enum é um tipo: o parâmetro só aceita casos dele
function mudarStatus(StatusDoPost $atual, StatusDoPost $novo): StatusDoPost
{
    return $atual->podeIrPara($novo) ? $novo : throw new LogicException("De {$atual->rotulo()} para {$novo->rotulo()} não pode.");
}

try {
    mudarStatus(StatusDoPost::Rascunho, StatusDoPost::Publicado);
} catch (LogicException $erro) {
    echo $erro->getMessage() . "\n";
}

var_dump(Naipe::Copas instanceof UnitEnum, StatusDoPost::Rascunho instanceof BackedEnum);
```

Resultado:

```text
Rascunho / rascunho / Rascunho
bool(true)
NULL
Erro: "arquivado" is not a valid backing value for enum StatusDoPost
Rascunho    → Em revisão
Em revisão  → Rascunho, Publicado
Publicado   → Rascunho
Array
(
    [rascunho] => Rascunho
    [revisao] => Em revisão
    [publicado] => Publicado
)
De Rascunho para Publicado não pode.
bool(true)
bool(true)
```

Há dois tipos de enum:

- o **puro**, como `Naipe`, que só tem os casos (`Naipe::Copas`);
- o **com valor** (*backed enum*), como `StatusDoPost: string`, em que cada caso tem um `int` ou uma `string`. É o tipo certo para gravar no banco ou mandar em JSON: `->value` dá o valor e `->name`, o nome do caso.

Para transformar o valor que vem do banco em enum, há dois métodos. `from()` lança um `ValueError` se o valor não existe; use-o quando um valor estranho for um defeito. `tryFrom()` devolve `null`; use-o com dados de fora, como um formulário. `cases()` lista todos os casos, o que ajuda a montar um `<select>`.

Enums podem ter métodos, métodos estáticos, constantes e implementar interfaces. O `match` combina muito bem com eles: se um caso novo for criado e não for tratado no `match`, o PHP lança um erro quando aquele caso aparecer. Com `podeIrPara()`, o próprio enum guarda as transições permitidas, que a Figura 13.5 desenha.

![Figura 13.5 – As transições permitidas entre os status do post](../figuras/cap13/enum-estados.png)

*Fonte: elaborada pelo autor (2026).*

> **Novidade do PHP 8.1:** enums são objetos únicos: só existe um `StatusDoPost::Publicado` na memória, por isso `===` funciona para compará-los. Eles não podem ser criados com `new`, nem ter propriedades além de `name` e `value`.

## 13.7 Atributos: o fim das annotations em comentários

Durante anos, frameworks e bibliotecas PHP usaram **annotations**: informações extras escritas dentro de comentários de documentação (*docblocks*), como `@Route("/posts")` acima de um método. O PHP não entendia nada daquilo; para ele, era só um comentário. Uma biblioteca separada lia o texto do comentário e o interpretava. Um erro de digitação passava em silêncio.

O PHP 8.0 trouxe uma solução da própria linguagem: os **atributos** (EBERLEI; SCHRÖDER, 2020). Eles usam a sintaxe `#[...]` e podem ser colocados em classes, métodos, funções, propriedades, constantes e parâmetros (PHP GROUP, 2026f). A Figura 13.6 compara os dois jeitos.

![Figura 13.6 – Annotation em comentário e atributo do PHP 8](../figuras/cap13/annotation-x-atributo.png)

*Fonte: elaborada pelo autor (2026).*

Um atributo é uma etiqueta: ele **não muda** o que o código faz. Ele só acrescenta informação que alguém pode ler depois. Quem lê pode ser o próprio PHP, no caso dos atributos nativos, ou o seu código, com a Reflection, no caso dos atributos que você criar.

### Atributos nativos

O PHP traz alguns atributos prontos (PHP GROUP, 2026g). O exemplo mostra três deles em ação:

```php
<?php

declare(strict_types=1);

// Para mostrar os avisos do PHP de forma curta, sem caminho de arquivo
set_error_handler(function (int $tipo, string $mensagem): bool {
    echo '  [' . match ($tipo) { E_USER_DEPRECATED, E_DEPRECATED => 'obsoleto', E_WARNING, E_USER_WARNING => 'aviso', default => 'erro' } . "] $mensagem\n";

    return true;
});

// #[\Deprecated] (PHP 8.4): marca algo como obsoleto; o PHP avisa quem usar
final class Formatador
{
    #[\Deprecated(message: 'use formatarData()', since: '2.0')]
    public static function dataBr(string $data): string
    {
        return self::formatarData(new DateTimeImmutable($data));
    }

    public static function formatarData(DateTimeImmutable $data): string
    {
        return $data->format('d/m/Y');
    }
}

echo "1. #[\\Deprecated]\n";
echo '  ' . Formatador::dataBr('2026-12-10') . "\n";

// #[\NoDiscard] (PHP 8.5): avisa quando o valor de retorno é ignorado
#[\NoDiscard('a nova data não substitui a antiga: guarde o retorno')]
function adiarUmDia(DateTimeImmutable $data): DateTimeImmutable
{
    return $data->modify('+1 day');
}

echo "2. #[\\NoDiscard]\n";
$prazo = new DateTimeImmutable('2026-12-10');
adiarUmDia($prazo);            // erro comum: achar que $prazo mudou
$prazo = adiarUmDia($prazo);   // certo
echo '  Prazo: ' . $prazo->format('d/m') . "\n";
(void) adiarUmDia($prazo);     // ignorando de propósito: sem aviso

// #[\SensitiveParameter] (PHP 8.2): esconde o valor nos rastros de erro
function conectarAoBanco(string $usuario, #[\SensitiveParameter] string $senha): never
{
    throw new RuntimeException('Servidor fora do ar');
}

echo "3. #[\\SensitiveParameter]\n";
try {
    conectarAoBanco('livro', 'livro123');
} catch (RuntimeException $erro) {
    $chamada = $erro->getTrace()[0];
    echo '  Argumentos no rastro do erro: ' . json_encode(array_map(
        fn ($a) => $a instanceof SensitiveParameterValue ? '[oculto]' : $a,
        $chamada['args'] ?? ['(desligado no php.ini)'],
    )) . "\n";
}

restore_error_handler();
```

Resultado:

```text
1. #[\Deprecated]
  [obsoleto] Method Formatador::dataBr() is deprecated since 2.0, use formatarData()
  10/12/2026
2. #[\NoDiscard]
  [aviso] The return value of function adiarUmDia() should either be used or intentionally ignored by casting it as (void), a nova data não substitui a antiga: guarde o retorno
  Prazo: 11/12
3. #[\SensitiveParameter]
  Argumentos no rastro do erro: ["livro","[oculto]"]
```

O primeiro, `#[\Deprecated]`, marca uma função, um método ou uma constante como obsoleta: o código continua funcionando, mas quem usa recebe um aviso com a mensagem e a versão. É o jeito de aposentar uma função aos poucos. O segundo, `#[\NoDiscard]`, avisa quando o retorno de uma função é ignorado, um erro comum com objetos imutáveis como o `DateTimeImmutable` (PHP GROUP, 2025). Para ignorar o retorno de propósito, use o *cast* `(void)`, também do PHP 8.5. O terceiro esconde o valor de um parâmetro nos rastros de erro, que podem acabar em um arquivo de log.

O atributo mais útil no dia a dia, porém, é o `#[\Override]`. Ele diz: "este método substitui um da classe-mãe ou de uma interface". Se não houver método com esse nome lá, o PHP para com um erro fatal antes de executar qualquer coisa:

```php
<?php

declare(strict_types=1);

abstract class Notificador
{
    abstract public function enviar(string $mensagem): void;
}

final class NotificadorPorEmail extends Notificador
{
    public function enviar(string $mensagem): void
    {
        echo "E-mail: $mensagem\n";
    }

    // #[\Override] (PHP 8.3): "este método substitui um da classe-mãe".
    // Um erro de digitação no nome agora é pego na hora, em vez de virar
    // um método novo que ninguém chama.
    #[\Override]
    public function enivar(string $mensagem): void
    {
        echo "E-mail (com erro de digitação): $mensagem\n";
    }
}

(new NotificadorPorEmail())->enviar('Olá');
```

Resultado:

```text
PHP Fatal error:  NotificadorPorEmail::enivar() has #[\Override] attribute, but no matching parent method exists in cap13/exemplos/07b-override-errado.php on line 21
Stack trace:
#0 {main}
```

Sem o atributo, o `enivar()` com erro de digitação seria só mais um método, que ninguém chamaria, e o bug ficaria escondido. O mesmo vale para quando a classe-mãe renomeia um método: todas as filhas com `#[\Override]` acusam o problema na hora.

A tabela resume os atributos nativos mais usados:

| Atributo | Desde | Onde | O que faz |
|---|---|---|---|
| `#[\Attribute]` | 8.0 | classe | transforma uma classe em atributo (Seção 13.8) |
| `#[\ReturnTypeWillChange]` | 8.1 | método | silencia o aviso de tipo de retorno em código antigo |
| `#[\AllowDynamicProperties]` | 8.2 | classe | permite propriedades dinâmicas (evite) |
| `#[\SensitiveParameter]` | 8.2 | parâmetro | esconde o valor nos rastros de erro |
| `#[\Override]` | 8.3 | método; constante (8.6) | exige que exista o mesmo membro na mãe ou na interface |
| `#[\Deprecated]` | 8.4 | função, método, constante | marca como obsoleto e avisa quem usa |
| `#[\NoDiscard]` | 8.5 | função, método | avisa quando o retorno é ignorado |

> **Boa prática:** use `#[\Override]` em todo método que substitui outro, inclusive os de interfaces como `Countable::count()`. O custo é uma linha; o ganho é transformar erros silenciosos em erros imediatos. No PHP 8.6, ele também vale para constantes de classe (PHP GROUP, 2026k).

## 13.8 Criando seus próprios atributos

Um atributo próprio é uma classe comum marcada com `#[Attribute]` (PHP GROUP, 2026i). O argumento diz onde ele pode ser usado (`TARGET_CLASS`, `TARGET_METHOD`, `TARGET_PROPERTY`, `TARGET_PARAMETER` e outros, combinados com `|`) e se ele pode se repetir no mesmo lugar (`IS_REPEATABLE`).

O exemplo a seguir faz o que frameworks como o Symfony e o Laravel fazem com rotas: em vez de uma lista de rotas em um arquivo separado, cada método do controlador diz qual endereço atende:

```php
<?php

declare(strict_types=1);

// 1. Um atributo é uma classe marcada com #[Attribute]
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Rota
{
    public function __construct(
        public string $metodo,
        public string $caminho,
        public ?string $nome = null,
    ) {
    }
}

// 2. Ele é usado como "etiqueta" em métodos, sem mudar o que eles fazem
final class PostController
{
    #[Rota('GET', '/')]
    #[Rota('GET', '/posts', nome: 'posts.lista')]
    public function lista(): string
    {
        return 'Lista de posts';
    }

    #[Rota('GET', '/posts/{slug}', nome: 'posts.ver')]
    public function ver(string $slug): string
    {
        return "Post: $slug";
    }

    #[Rota('POST', '/posts/{slug}/comentarios')]
    public function comentar(string $slug): string
    {
        return "Comentário recebido no post $slug";
    }

    // Sem atributo: não vira rota
    public function auxiliar(): void
    {
    }
}

// 3. Quem dá sentido à etiqueta é o código que a lê, com a Reflection
final class Roteador
{
    /** @var list<array{rota: Rota, padrao: string, acao: array{object, string}}> */
    private array $rotas = [];

    public function registrar(object $controller): void
    {
        foreach (new ReflectionObject($controller)->getMethods() as $metodo) {
            foreach ($metodo->getAttributes(Rota::class) as $atributo) {
                $rota = $atributo->newInstance(); // cria o objeto Rota com os argumentos
                $padrao = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>[a-z0-9-]+)', $rota->caminho) . '$#';
                $this->rotas[] = ['rota' => $rota, 'padrao' => $padrao, 'acao' => [$controller, $metodo->getName()]];
            }
        }
    }

    public function atender(string $metodo, string $caminho): string
    {
        foreach ($this->rotas as ['rota' => $rota, 'padrao' => $padrao, 'acao' => $acao]) {
            if ($rota->metodo === $metodo && preg_match($padrao, $caminho, $partes)) {
                $parametros = array_filter($partes, is_string(...), ARRAY_FILTER_USE_KEY);

                return $acao(...$parametros);
            }
        }

        return '404 Não encontrado';
    }

    public function listar(): void
    {
        foreach ($this->rotas as ['rota' => $r, 'acao' => [, $nomeDoMetodo]]) {
            echo rtrim(sprintf("  %-5s %-28s → %-11s %s", $r->metodo, $r->caminho, $nomeDoMetodo . '()', $r->nome ?? '')) . "\n";
        }
    }
}

$roteador = new Roteador();
$roteador->registrar(new PostController());

echo "Rotas encontradas nos atributos:\n";
$roteador->listar();

echo "\nRequisições:\n";
foreach ([['GET', '/'], ['GET', '/posts/novidades-do-php-86'], ['POST', '/posts/novidades-do-php-86/comentarios'], ['DELETE', '/posts/x']] as [$metodo, $caminho]) {
    echo "  $metodo $caminho → " . $roteador->atender($metodo, $caminho) . "\n";
}
```

Resultado:

```text
Rotas encontradas nos atributos:
  GET   /                            → lista()
  GET   /posts                       → lista()     posts.lista
  GET   /posts/{slug}                → ver()       posts.ver
  POST  /posts/{slug}/comentarios    → comentar()

Requisições:
  GET / → Lista de posts
  GET /posts/novidades-do-php-86 → Post: novidades-do-php-86
  POST /posts/novidades-do-php-86/comentarios → Comentário recebido no post novidades-do-php-86
  DELETE /posts/x → 404 Não encontrado
```

O atributo sozinho não faz nada: `#[Rota('GET', '/')]` acima de `lista()` não muda o método. Quem dá sentido à etiqueta é o `Roteador`, que lê os atributos com a **Reflection**, a parte do PHP que permite a um programa examinar as próprias classes (PHP GROUP, 2026h). A Figura 13.7 mostra os passos.

![Figura 13.7 – Como o roteador lê os atributos de rota](../figuras/cap13/atributo-reflection.png)

*Fonte: elaborada pelo autor (2026).*

1. `ReflectionObject` (ou `ReflectionClass`) dá acesso aos métodos do controlador;
2. `getAttributes(Rota::class)` devolve só os atributos daquele tipo, como objetos `ReflectionAttribute`;
3. `newInstance()` cria o objeto `Rota`, executando o construtor com os argumentos escritos no atributo. Só nesse momento o PHP confere se a classe `Rota` existe e se os argumentos estão certos.

Repare que os argumentos de um atributo são PHP de verdade: aceitam argumentos nomeados (`nome: 'posts.lista'`), constantes e casos de enum. Desde o PHP 8.1, também aceitam `new`, como `#[Valida(new Tamanho(max: 200))]`.

> **Cuidado:** a Reflection é poderosa, mas ler atributos a cada requisição tem custo. Frameworks leem uma vez e guardam o resultado em cache. Para os projetos deste livro, a diferença é desprezível.

## 13.9 POO na prática: exemplos avançados

Esta seção junta os recursos do capítulo em duas técnicas que você vai encontrar em bibliotecas modernas.

### Interfaces que exigem propriedades

Até o PHP 8.3, uma interface só podia exigir métodos. Quem queria garantir que um objeto tivesse um `titulo` precisava exigir um método `titulo()`, e as classes acabavam cheias de *getters*. Desde o PHP 8.4, interfaces podem exigir **propriedades**, dizendo se elas precisam ser legíveis (`{ get; }`), graváveis (`{ set; }`) ou as duas coisas (PHP GROUP, 2026j):

```php
<?php

declare(strict_types=1);

// PHP 8.4: interfaces podem exigir PROPRIEDADES, dizendo se elas precisam
// poder ser lidas ({ get; }), escritas ({ set; }) ou as duas coisas
interface Publicavel
{
    public string $titulo { get; }
    public string $url { get; }
    public ?DateTimeImmutable $publicadoEm { get; }
}

interface TemAutor
{
    public string $autor { get; }
}

// Cada classe cumpre o contrato do seu jeito: propriedade comum,
// readonly, private(set) ou virtual (hook get)
final class Post implements Publicavel, TemAutor
{
    public private(set) ?DateTimeImmutable $publicadoEm = null;

    public string $url {
        get => '/posts/' . $this->slug;
    }

    public function __construct(
        public readonly string $titulo,
        public readonly string $autor,
        private readonly string $slug,
    ) {
    }

    public function publicar(DateTimeImmutable $agora): void
    {
        $this->publicadoEm = $agora;
    }
}

final readonly class Pagina implements Publicavel
{
    public string $url;
    public ?DateTimeImmutable $publicadoEm;

    public function __construct(
        public string $titulo,
    ) {
        $this->url = '/' . strtolower($titulo);
        $this->publicadoEm = new DateTimeImmutable('2026-01-15');
    }
}

// Classes abstratas também podem ter propriedades abstratas
abstract class Midia implements Publicavel
{
    abstract public string $tipo { get; }

    public ?DateTimeImmutable $publicadoEm = null;

    public string $url {
        get => "/midias/{$this->tipo}/" . rawurlencode($this->titulo);
    }

    public function __construct(
        public readonly string $titulo,
    ) {
    }
}

final class Video extends Midia
{
    public string $tipo {
        get => 'video';
    }
}

/** @param list<Publicavel> $itens */
function mapaDoSite(array $itens): void
{
    foreach ($itens as $item) {
        $data = $item->publicadoEm?->format('d/m/Y') ?? 'não publicado';
        $autor = $item instanceof TemAutor ? " por {$item->autor}" : '';
        echo "  {$item->url} — {$item->titulo}{$autor} ($data)\n";
    }
}

$post = new Post('Novidades do PHP 8.6', 'Maria', 'novidades-do-php-86');
$post->publicar(new DateTimeImmutable('2026-11-20'));

mapaDoSite([$post, new Pagina('Sobre'), new Video('Instalando o Docker')]);
```

Resultado:

```text
  /posts/novidades-do-php-86 — Novidades do PHP 8.6 por Maria (20/11/2026)
  /sobre — Sobre (15/01/2026)
  /midias/video/Instalando%20o%20Docker — Instalando o Docker (não publicado)
```

Cada classe cumpre o contrato do seu jeito: o `Post` usa `readonly`, `private(set)` e uma propriedade virtual com hook; a `Pagina` é uma `readonly class`; e a `Midia` declara uma **propriedade abstrata**, `$tipo`, que cada filha precisa definir. A função `mapaDoSite()` não sabe nada disso. Ela só conhece `Publicavel`, e lê `$item->url` como uma propriedade comum. Combinado com o nullsafe do Capítulo 12, `$item->publicadoEm?->format(...)`, o código fica curto e seguro.

### Uma coleção tipada que se comporta como array

Arrays do PHP aceitam qualquer coisa. Uma **coleção tipada** é uma classe que guarda só objetos de um tipo e oferece operações com nomes do domínio. Implementando três interfaces do próprio PHP (PHP GROUP, 2026l), ela pode ser usada como um array: `IteratorAggregate` permite o `foreach`, `Countable` permite o `count()`, e `ArrayAccess` permite os colchetes:

```php
<?php

declare(strict_types=1);

final readonly class Post
{
    public function __construct(
        public string $titulo,
        public string $categoria,
        public int $visitas,
    ) {
    }
}

/**
 * Uma coleção que só aceita posts e se comporta como um array:
 * foreach (IteratorAggregate), count() (Countable) e [] (ArrayAccess).
 *
 * @implements IteratorAggregate<int, Post>
 * @implements ArrayAccess<int, Post>
 */
final class ColecaoDePosts implements IteratorAggregate, Countable, ArrayAccess
{
    /** @var list<Post> */
    private array $posts;

    public function __construct(Post ...$posts)
    {
        $this->posts = $posts; // o tipo do parâmetro variádico garante: só Post
    }

    // Métodos que devolvem NOVAS coleções podem ser encadeados
    public function filtrar(callable $criterio): self
    {
        return new self(...array_filter($this->posts, $criterio));
    }

    public function ordenarPor(callable $chave, SortDirection $direcao = SortDirection::Descending): self
    {
        $posts = $this->posts;
        usort($posts, fn (Post $a, Post $b): int => $direcao === SortDirection::Ascending
            ? $chave($a) <=> $chave($b)
            : $chave($b) <=> $chave($a));

        return new self(...$posts);
    }

    public function primeiros(int $quantidade): self
    {
        return new self(...array_slice($this->posts, 0, $quantidade));
    }

    /** @return array<string, self> */
    public function agruparPor(callable $chave): array
    {
        $grupos = [];
        foreach ($this->posts as $post) {
            $grupos[$chave($post)][] = $post;
        }

        return array_map(fn (array $posts): self => new self(...$posts), $grupos);
    }

    public function somar(callable $valor): int
    {
        return array_sum(array_map($valor, $this->posts));
    }

    // IteratorAggregate: um gerador (yield) entrega os posts um a um
    public function getIterator(): Generator
    {
        yield from $this->posts;
    }

    public function count(): int
    {
        return count($this->posts);
    }

    public function offsetExists(mixed $indice): bool
    {
        return isset($this->posts[$indice]);
    }

    public function offsetGet(mixed $indice): Post
    {
        return $this->posts[$indice] ?? throw new OutOfRangeException("Não há post na posição $indice.");
    }

    public function offsetSet(mixed $indice, mixed $valor): never
    {
        throw new LogicException('A coleção é imutável: use os métodos que devolvem uma nova coleção.');
    }

    public function offsetUnset(mixed $indice): never
    {
        throw new LogicException('A coleção é imutável.');
    }
}

$posts = new ColecaoDePosts(
    new Post('Novidades do PHP 8.6', 'PHP', 1520),
    new Post('Arrays em PHP', 'PHP', 870),
    new Post('Docker para iniciantes', 'Docker', 980),
    new Post('Índices no PostgreSQL', 'Banco de dados', 410),
    new Post('Enums na prática', 'PHP', 1105),
);

$visitas = fn (Post $p): int => $p->visitas;

echo "Top 3 de PHP:\n";
$top = $posts
    ->filtrar(fn (Post $p): bool => $p->categoria === 'PHP')
    ->ordenarPor($visitas)
    ->primeiros(3);
foreach ($top as $posicao => $post) {
    echo '  ' . ($posicao + 1) . ". {$post->titulo} ({$post->visitas})\n";
}

echo "\nVisitas por categoria:\n";
foreach ($posts->agruparPor(fn (Post $p) => $p->categoria) as $categoria => $grupo) {
    echo "  $categoria: " . count($grupo) . " post(s), {$grupo->somar($visitas)} visitas\n";
}

echo "\nO primeiro: {$posts[0]->titulo}\n";
try {
    $posts[] = new Post('Intruso', 'PHP', 0);
} catch (LogicException $erro) {
    echo "Erro: {$erro->getMessage()}\n";
}
try {
    new ColecaoDePosts(new Post('Ok', 'PHP', 1), 'não sou um post');
} catch (TypeError $erro) {
    echo 'Erro de tipo: só aceita Post' . "\n";
}
```

Resultado:

```text
Top 3 de PHP:
  1. Novidades do PHP 8.6 (1520)
  2. Enums na prática (1105)
  3. Arrays em PHP (870)

Visitas por categoria:
  PHP: 3 post(s), 3495 visitas
  Docker: 1 post(s), 980 visitas
  Banco de dados: 1 post(s), 410 visitas

O primeiro: Novidades do PHP 8.6
Erro: A coleção é imutável: use os métodos que devolvem uma nova coleção.
Erro de tipo: só aceita Post
```

O que vale notar:

- o construtor variádico `Post ...$posts` garante o tipo de cada item: passar uma string gera um `TypeError`;
- `filtrar()`, `ordenarPor()` e `primeiros()` devolvem **novas** coleções, por isso podem ser encadeados, como o construtor de consultas do Capítulo 12;
- `ordenarPor()` recebe a direção como o enum `SortDirection`, que o próprio PHP passou a oferecer na versão 8.6 (PHP GROUP, 2026k), com os casos `Ascending` e `Descending`. É mais claro que um `bool` ou uma string `'desc'`;
- `getIterator()` usa um gerador (`yield from`), que entrega um post de cada vez;
- `offsetSet()` e `offsetUnset()` têm o retorno `never`: eles sempre lançam uma exceção, porque a coleção é imutável.

## 13.10 Projeto prático: notificações do blog

Quando um leitor comenta um post, o autor precisa saber. Pode ser por e-mail, por uma mensagem em um sistema externo (como Slack ou Discord, que recebem *webhooks*) ou por um aviso no painel administrativo. E amanhã pode surgir outro canal. É o cenário ideal para tudo o que este capítulo mostrou:

- uma **interface**, `Notificador`, que todos os canais implementam;
- um **enum**, `PostStatus`, no lugar das constantes do `Post`;
- **atributos**: `#[Canal]` marca as classes que são canais, e `#[Configuracao]` diz, em cada parâmetro do construtor, de qual configuração vem o valor. Um registro descobre os canais e os monta sozinho, lendo esses atributos;
- **composição**: um notificador que junta vários canais (padrão *Composite*) e outro que acrescenta log a qualquer canal (padrão *Decorator*), com a ajuda de um **trait**.

### O desenho

A Figura 13.8 mostra as classes do projeto. Todos os canais, e também as classes que juntam ou envolvem canais, implementam a mesma interface. Por isso, o serviço `AvisoDeComentario` não sabe, nem precisa saber, para onde a notificação vai.

![Figura 13.8 – As classes do sistema de notificações](../figuras/cap13/diagrama-notificacoes.png)

*Fonte: elaborada pelo autor (2026).*

O projeto fica em `codigo/cap13/projeto`, com as classes do blog em `src/Blog` e as de notificação em `src/Notificacoes`. Como ainda não temos autoload (Capítulo 15), o arquivo `src/carregar.php` inclui todas elas com `require_once`.

### O status do post vira enum

O `PostStatus` guarda os dois valores que a coluna `posts.status` aceita, um rótulo para a tela e as transições permitidas:

```php
<?php

declare(strict_types=1);

/**
 * Os estados de um post. O valor (string) é o que fica gravado na coluna posts.status.
 */
enum PostStatus: string
{
    case Rascunho = 'rascunho';
    case Publicado = 'publicado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'em rascunho',
            self::Publicado => 'publicado',
        };
    }

    public function podeIrPara(self $novo): bool
    {
        return match ($this) {
            self::Rascunho => $novo === self::Publicado,
            self::Publicado => $novo === self::Rascunho,
        };
    }

    /** @return array<string, string> valor => rótulo, pronto para um <select> */
    public static function opcoes(): array
    {
        return array_column(
            array_map(fn (self $s) => [$s->value, ucfirst($s->rotulo())], self::cases()),
            1,
            0,
        );
    }
}
```

No `Post`, as constantes saíram. A propriedade `status` passou a ser do tipo `PostStatus`, o `reconstituir()` converte a coluna com `PostStatus::from()`, e um método privado, `mudarPara()`, consulta o enum antes de toda mudança. As partes que mudaram em relação ao Capítulo 12:

```php
public private(set) PostStatus $status = PostStatus::Rascunho;

public bool $estaPublicado {
    get => $this->status === PostStatus::Publicado;
}

// em reconstituir():
$post->status = PostStatus::from($linha['status']);

private function mudarPara(PostStatus $novo): void
{
    if (!$this->status->podeIrPara($novo)) {
        throw new LogicException("Um post {$this->status->rotulo()} não pode ir para {$novo->rotulo()}.");
    }

    $this->status = $novo;
}
```

O arquivo completo está em `projeto/src/Blog/Post.php`. Com o enum, o script `bin/listar-posts.php` agrupa os posts do banco por status usando o próprio `PostStatus::cases()`, e passa `PostStatus::Publicado->value` como parâmetro nas consultas.

### O contrato e a mensagem

A notificação é um objeto imutável, e o contrato tem um único método:

```php
<?php

declare(strict_types=1);

final readonly class Notificacao
{
    public function __construct(
        public string $destinatario,
        public string $assunto,
        public string $mensagem,
        public string $link,
        public DateTimeImmutable $criadaEm,
    ) {
    }
}
```

```php
<?php

declare(strict_types=1);

/**
 * O contrato de todo canal de notificação.
 */
interface Notificador
{
    /**
     * @throws FalhaAoNotificar quando o canal não consegue entregar
     */
    public function enviar(Notificacao $notificacao): void;
}
```

### Os atributos do projeto

Dois atributos bem simples. `Canal` vai em classes; `Configuracao`, em parâmetros:

```php
<?php

declare(strict_types=1);

/**
 * Marca uma classe como canal de notificação.
 * Faz o papel que, antes do PHP 8, seria de uma annotation em comentário: @Canal("email").
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Canal
{
    public function __construct(
        public string $nome,
        public string $descricao,
    ) {
    }
}
```

```php
<?php

declare(strict_types=1);

/**
 * Marca um parâmetro do construtor com a chave de configuração que o preenche.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Configuracao
{
    public function __construct(
        public string $chave,
    ) {
    }
}
```

### Os canais

O canal de e-mail precisa de um remetente e da senha do servidor de e-mail. Cada parâmetro diz de onde vem o valor, e a senha também leva `#[\SensitiveParameter]`. Um parâmetro pode ter vários atributos:

```php
<?php

declare(strict_types=1);

#[Canal('email', 'E-mail para o autor do post')]
final class NotificadorPorEmail implements Notificador
{
    /** @var list<string> as mensagens "enviadas" (aqui o envio é simulado) */
    public private(set) array $caixaDeSaida = [];

    public function __construct(
        #[Configuracao('email.remetente')] private string $remetente,
        #[Configuracao('email.senha_smtp')] #[\SensitiveParameter] private string $senhaSmtp,
    ) {
        if (filter_var($remetente, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("Remetente inválido: $remetente");
        }
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        // Envio simulado. No blog final (Parte 6), aqui entra uma biblioteca de SMTP.
        $this->caixaDeSaida[] = <<<MENSAGEM
            De: {$this->remetente}
            Para: {$notificacao->destinatario}
            Assunto: {$notificacao->assunto}

            {$notificacao->mensagem}
            Responder: {$notificacao->link}
            MENSAGEM;
    }

    public function __debugInfo(): array
    {
        return ['remetente' => $this->remetente, 'senhaSmtp' => '***', 'enviadas' => count($this->caixaDeSaida)];
    }
}
```

Neste capítulo, o envio é simulado: as mensagens ficam em `caixaDeSaida`, que só a própria classe altera (`private(set)`). O webhook segue a mesma ideia e monta o JSON que seria enviado:

```php
<?php

declare(strict_types=1);

#[Canal('webhook', 'POST em JSON para um endereço (Slack, Discord, outro sistema)')]
final class NotificadorPorWebhook implements Notificador
{
    /** @var list<array{url: string, cabecalhos: list<string>, corpo: string}> */
    public private(set) array $requisicoes = [];

    public function __construct(
        #[Configuracao('webhook.url')] private string $url,
        #[Configuracao('webhook.token')] #[\SensitiveParameter] private string $token,
    ) {
        if (!str_starts_with($url, 'https://')) {
            throw new InvalidArgumentException('O webhook precisa de um endereço https://');
        }
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $corpo = json_encode([
            'evento' => 'comentario.recebido',
            'texto' => "{$notificacao->assunto}: {$notificacao->mensagem}",
            'link' => $notificacao->link,
            'quando' => $notificacao->criadaEm->format(DATE_ATOM),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // O envio real, com uma requisição HTTP, aparece no Capítulo 22.
        // Aqui guardamos a requisição que seria feita.
        $this->requisicoes[] = [
            'url' => $this->url,
            'cabecalhos' => ['Content-Type: application/json', "Authorization: Bearer {$this->token}"],
            'corpo' => $corpo,
        ];
    }
}
```

O canal do painel guarda os avisos e, implementando `Countable` e `IteratorAggregate`, pode ser contado e percorrido com `foreach`:

```php
<?php

declare(strict_types=1);

/**
 * Guarda os avisos para o sininho do painel administrativo.
 * (No blog final eles vão para uma tabela; por enquanto, ficam na memória.)
 *
 * @implements IteratorAggregate<int, Notificacao>
 */
#[Canal('painel', 'Aviso no painel administrativo')]
final class NotificadorNoPainel implements Notificador, Countable, IteratorAggregate
{
    /** @var list<Notificacao> */
    private array $avisos = [];

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->avisos[] = $notificacao;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->avisos);
    }

    #[\Override]
    public function getIterator(): Iterator
    {
        yield from $this->avisos;
    }
}
```

### Vários canais como se fossem um

O `NotificadorMultiplo` implementa `Notificador` e guarda uma lista de notificadores. Se um canal falhar com `FalhaAoNotificar`, a falha é anotada e os outros canais continuam recebendo:

```php
<?php

declare(strict_types=1);

/**
 * Composite: vários canais vistos como um só Notificador.
 * Se um canal falhar, os outros ainda recebem a notificação.
 */
final class NotificadorMultiplo implements Notificador
{
    /** @var list<Notificador> */
    private array $canais;

    /** @var list<string> */
    public private(set) array $falhas = [];

    public function __construct(Notificador ...$canais)
    {
        $this->canais = $canais;
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        foreach ($this->canais as $canal) {
            try {
                $canal->enviar($notificacao);
            } catch (FalhaAoNotificar $erro) {
                $this->falhas[] = get_debug_type($canal) . ': ' . $erro->getMessage();
            }
        }
    }
}
```

O `NotificadorComLog` envolve qualquer notificador e registra cada envio. O registro em si vem do trait `RegistraEmLog`, que outras classes podem reaproveitar:

```php
<?php

declare(strict_types=1);

/**
 * Trait com o registro de log que qualquer classe pode reaproveitar.
 */
trait RegistraEmLog
{
    /** @var list<string> */
    public private(set) array $log = [];

    private function registrar(string $mensagem, DateTimeImmutable $quando): void
    {
        $this->log[] = '[' . $quando->format('d/m H:i') . '] ' . $mensagem;
    }
}
```

```php
<?php

declare(strict_types=1);

/**
 * Decorator: envolve outro Notificador e registra cada envio, sem mudar o original.
 */
final class NotificadorComLog implements Notificador
{
    use RegistraEmLog;

    public function __construct(
        private Notificador $original,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->original->enviar($notificacao);
        $this->registrar("Enviado para {$notificacao->destinatario}: {$notificacao->assunto}", $notificacao->criadaEm);
    }
}
```

Como os dois também são `Notificador`, eles podem ser combinados à vontade: um log em volta de um múltiplo, um múltiplo com um canal que tem log, e assim por diante.

### O registro de canais

Aqui os atributos mostram sua força. O `RegistroDeCanais` recebe uma lista de classes e a configuração. Ele lê o `#[Canal]` de cada classe e, ao criar um canal, lê o `#[Configuracao]` de cada parâmetro do construtor para buscar o valor certo:

```php
<?php

declare(strict_types=1);

/**
 * Descobre os canais pelo atributo #[Canal] e monta cada um
 * preenchendo os parâmetros marcados com #[Configuracao].
 */
final class RegistroDeCanais
{
    /** @var array<string, ReflectionClass<Notificador>> nome do canal => classe */
    private array $classes = [];

    /**
     * @param list<class-string> $classes classes candidatas
     * @param array<string, string> $configuracao chave => valor (normalmente vindo do .env)
     */
    public function __construct(
        array $classes,
        #[\SensitiveParameter] private array $configuracao,
    ) {
        foreach ($classes as $classe) {
            $reflexao = new ReflectionClass($classe);
            $atributos = $reflexao->getAttributes(Canal::class);

            if ($atributos === []) {
                continue; // não é um canal: ignorada
            }

            if (!$reflexao->implementsInterface(Notificador::class)) {
                throw new LogicException("$classe tem #[Canal], mas não implementa Notificador.");
            }

            $canal = $atributos[0]->newInstance();
            $this->classes[$canal->nome] = $reflexao;
        }
    }

    /** @return array<string, string> nome => descrição */
    public function disponiveis(): array
    {
        return array_map(
            fn (ReflectionClass $r): string => $r->getAttributes(Canal::class)[0]->newInstance()->descricao,
            $this->classes,
        );
    }

    public function criar(string $nome): Notificador
    {
        $reflexao = $this->classes[$nome]
            ?? throw new InvalidArgumentException("Canal desconhecido: $nome. Opções: " . implode(', ', array_keys($this->classes)));

        $argumentos = [];

        foreach ($reflexao->getConstructor()?->getParameters() ?? [] as $parametro) {
            $chave = array_first($parametro->getAttributes(Configuracao::class))?->newInstance()->chave
                ?? throw new LogicException("O parâmetro \${$parametro->name} de {$reflexao->name} não tem #[Configuracao].");

            $argumentos[$parametro->name] = $this->configuracao[$chave]
                ?? throw new LogicException("Falta a configuração '$chave' para o canal $nome.");
        }

        return $reflexao->newInstanceArgs($argumentos); // argumentos nomeados (chaves do array)
    }

    public function criarVarios(string ...$nomes): NotificadorMultiplo
    {
        return new NotificadorMultiplo(...array_map($this->criar(...), $nomes));
    }
}
```

A Figura 13.9 mostra a sequência para o canal de e-mail.

![Figura 13.9 – O registro montando um canal a partir dos atributos](../figuras/cap13/registro-criar.png)

*Fonte: elaborada pelo autor (2026).*

Alguns detalhes:

- classes sem `#[Canal]` são ignoradas, e uma classe com `#[Canal]` que não implementa `Notificador` gera um erro claro;
- `array_first()`, do PHP 8.5, pega o primeiro atributo `Configuracao` do parâmetro, se houver, e o nullsafe `?->` evita erro quando não há nenhum;
- `newInstanceArgs()` recebe um array com chaves de texto, que viram **argumentos nomeados**. Por isso, a ordem dos parâmetros não importa;
- a própria configuração entra no construtor marcada com `#[\SensitiveParameter]`, porque contém senhas.

Para criar um canal novo, basta escrever a classe com os atributos e incluí-la na lista. Nenhuma linha do registro ou do serviço muda. O Exercício 3 pede exatamente isso.

### O serviço

O `AvisoDeComentario` recebe um `Notificador` no construtor e só avisa se o post estiver publicado:

```php
<?php

declare(strict_types=1);

/**
 * Serviço que avisa o autor de um post quando chega um comentário.
 * Ele depende da interface Notificador, e não de um canal específico.
 */
final class AvisoDeComentario
{
    public function __construct(
        private Notificador $notificador,
        private string $enderecoDoBlog,
    ) {
    }

    /**
     * Devolve true se a notificação foi enviada.
     */
    public function avisar(Post $post, Usuario $autor, Comentario $comentario): bool
    {
        // Rascunhos não recebem comentários públicos: nada a avisar
        if (!$post->estaPublicado) {
            return false;
        }

        $this->notificador->enviar(new Notificacao(
            destinatario: $autor->email,
            assunto: "Novo comentário em \"{$post->titulo}\"",
            mensagem: "{$comentario->autor} escreveu: " . resumirTexto($comentario->texto, 80),
            link: "{$this->enderecoDoBlog}/{$post->slug}#comentarios",
            criadaEm: $comentario->recebidoEm,
        ));

        return true;
    }
}
```

### Tudo junto

O `demo.php` descobre os canais, monta cada um, junta todos (inclusive um canal de SMS fora do ar, escrito como **classe anônima**) e envolve o conjunto com log:

```php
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
```

A Figura 13.10 mostra o resultado. O comentário no rascunho não gerou aviso; o do post publicado chegou aos três canais que funcionam, a falha do SMS foi anotada sem interromper os outros, e os erros de configuração aparecem com mensagens claras.

![Figura 13.10 – O sistema de notificações em ação](../figuras/cap13/terminal-demo.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** repare que o `demo.php` é o único lugar que conhece as classes concretas. O serviço conhece só a interface, e os canais não sabem que estão sendo combinados. Montar os objetos em um único ponto e entregá-los prontos para quem precisa é a **injeção de dependências**, que o blog final vai usar em todas as camadas.

## Resumo

- Use a **herança** quando a relação "é um" for sempre verdadeira; nos outros casos, prefira a **composição**. Marque como `final` as classes que não foram pensadas para ter filhas.
- **Classes abstratas** não viram objetos e podem obrigar as filhas a escrever métodos; servem bem para um roteiro fixo com etapas variáveis.
- **Interfaces** são contratos. Dependa delas, e não de classes concretas, para poder trocar implementações. Desde o PHP 8.4, elas podem exigir propriedades.
- **Polimorfismo** troca cadeias de `switch` por objetos que respondem à mesma mensagem do seu jeito.
- **Traits** copiam código para dentro de classes sem parentesco; não são tipos.
- **Enums** (PHP 8.1) criam tipos com valores fechados. Use `from()` e `tryFrom()` para converter valores do banco ou de formulários, e métodos para guardar as regras.
- **Atributos** (PHP 8.0) substituíram as annotations em comentários: são sintaxe da linguagem, lidos com a Reflection. Use os nativos, principalmente `#[\Override]`, e crie os seus com `#[Attribute]`.
- O blog ganhou o enum `PostStatus` e um sistema de notificações com canais descobertos por atributos, combinados com os padrões Composite e Decorator.

## Exercícios

1. No Exercício 2 do Capítulo 11, a `Revista` herdava de `Livro` e acabava com um autor que não fazia sentido. Refaça o exercício com uma interface `ItemDoAcervo`, que exige as propriedades `codigo` e `titulo` e o método `prazoEmDias()`, implementada por `Livro` (14 dias) e `Revista` (3 dias). O `Emprestimo` deve depender só da interface.
2. Transforme os papéis do `Usuario` em um enum `Papel` com os casos `Admin`, `Editor` e `Autor`. Crie um segundo enum, `Permissao`, e um método `pode(Permissao)` em `Papel`. Mostre uma tabela de quem pode o quê e converta valores vindos do banco, tratando um papel desconhecido.
3. Crie um canal `NotificadorEmArquivo`, que grava cada notificação como uma linha JSON em um arquivo, com o caminho vindo de `#[Configuracao('arquivo.caminho')]`. Use-o com o `RegistroDeCanais` sem mudar nenhuma linha dele.
4. Crie um atributo `#[Comando(nome, descricao)]` para métodos e uma classe `Console` que descobre os comandos de um objeto, mostra uma ajuda montada a partir dos atributos e executa o comando pedido, passando os argumentos restantes.
5. Desafio: crie o decorator `NotificadorComHorarioSilencioso`, que segura as notificações entre 22h e 7h e as entrega todas com um método `liberarPendentes($agora)`. Cuidado: a faixa de horário atravessa a meia-noite.

As respostas estão na pasta `codigo/cap13/respostas` do repositório.

## Referências

EBERLEI, B.; SCHRÖDER, M. **PHP RFC**: attributes v2. [*S. l.*]: PHP Group, 9 mar. 2020. Disponível em: https://wiki.php.net/rfc/attributes_v2. Acesso em: 10 dez. 2026.

GAMMA, E. *et al.* **Padrões de projeto**: soluções reutilizáveis de software orientado a objetos. Porto Alegre: Bookman, 2000.

PHP GROUP. **PHP 8.5 released!** [*S. l.*], 20 nov. 2025. Disponível em: https://www.php.net/releases/8.5/pt_BR.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Object inheritance**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.inheritance.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Class abstraction**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.abstract.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Object interfaces**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.interfaces.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Traits**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.traits.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Enumerations**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/language.enumerations.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Visão geral dos atributos**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/language.attributes.overview.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Atributos predefinidos**. Manual do PHP. [*S. l.*], 2026g. Disponível em: https://www.php.net/manual/pt_BR/reserved.attributes.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Lendo atributos com a API Reflection**. Manual do PHP. [*S. l.*], 2026h. Disponível em: https://www.php.net/manual/pt_BR/language.attributes.reflection.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Declarando classes de atributos**. Manual do PHP. [*S. l.*], 2026i. Disponível em: https://www.php.net/manual/pt_BR/language.attributes.classes.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Migrating from PHP 8.3.x to PHP 8.4.x**: new features. Manual do PHP. [*S. l.*], 2026j. Disponível em: https://www.php.net/manual/pt_BR/migration84.new-features.php. Acesso em: 10 dez. 2026.

PHP GROUP. **PHP 8.6 released!** [*S. l.*], 19 nov. 2026k. Disponível em: https://www.php.net/releases/8.6/pt_BR.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Predefined interfaces and classes**. Manual do PHP. [*S. l.*], 2026l. Disponível em: https://www.php.net/manual/pt_BR/reserved.interfaces.php. Acesso em: 10 dez. 2026.
