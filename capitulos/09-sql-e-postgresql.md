# Capítulo 9: SQL e PostgreSQL

Neste capítulo, você vai:

- entender como um banco de dados relacional organiza as informações em tabelas;
- usar o `psql`, o terminal do PostgreSQL, e o pgAdmin, a sua interface gráfica;
- criar tabelas com tipos e regras que protegem os dados;
- inserir, consultar, alterar e excluir dados com SQL;
- agrupar e resumir dados com funções de agregação;
- ligar tabelas com chaves estrangeiras e juntá-las em consultas com `JOIN`;
- acelerar consultas com índices;
- modelar o banco de dados do blog: usuários, posts, categorias, tags e comentários.

**Pré-requisitos:** Capítulos 1 a 8. O ambiente do Capítulo 2 precisa estar no ar.

**Código do capítulo:** pasta `codigo/cap09` do repositório do livro.

## Como rodar os exemplos deste capítulo

Este capítulo quase não tem PHP: é a vez do SQL, a linguagem dos bancos de dados. No próximo capítulo, você vai juntar os dois.

O contêiner `db` do ambiente já tem o PostgreSQL 19 rodando, com o banco `livro` criado a partir do `.env`. Para abrir o terminal do PostgreSQL, rode, na pasta `ambiente-nginx`:

```bash
docker compose exec db psql -U livro -d livro
```

Copie a pasta `cap09` para dentro de `ambiente-nginx`, como nos capítulos anteriores. Para executar um arquivo `.sql` inteiro, envie o arquivo para o `psql` pela entrada padrão:

```bash
docker compose exec -T db psql -U livro -d livro < cap09/exemplos/01-criar-tabela.sql
```

O `-T` desliga o modo interativo do terminal, necessário quando a entrada vem de um arquivo. No PowerShell do Windows, que não aceita o `<`, use `Get-Content cap09/exemplos/01-criar-tabela.sql | docker compose exec -T db psql -U livro -d livro`.

Os exemplos das seções 9.3 a 9.9 formam uma sequência: cada arquivo usa as tabelas criadas pelos anteriores. Rode-os na ordem.

## 9.1 O que é um banco de dados relacional

No Capítulo 8, você guardou as mensagens de contato em um arquivo JSON. Funciona, mas tem limites: para encontrar uma mensagem, o PHP precisa ler o arquivo inteiro; dois envios ao mesmo tempo exigem travas; e nada impede que um erro no código grave uma mensagem sem e-mail ou com uma data inválida.

Um **sistema gerenciador de banco de dados** (SGBD) resolve esses problemas. Ele guarda os dados de forma organizada, encontra o que você pede rapidamente, atende muitos acessos ao mesmo tempo e recusa dados que não seguem as regras que você definiu.

O PostgreSQL é um SGBD **relacional**, de código aberto, com mais de 35 anos de desenvolvimento (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026a). Em um banco relacional, os dados ficam em **tabelas**, parecidas com planilhas, como mostra a Figura 9.1.

![Figura 9.1 – As partes de uma tabela](../figuras/cap09/anatomia-tabela.png)

*Fonte: elaborada pelo autor (2026).*

- Cada **coluna** tem um nome e um **tipo**, que define que espécie de valor ela aceita: texto, número, data.
- Cada **linha**, ou **registro**, é um item: um livro, um usuário, um post.
- A **chave primária** é a coluna que identifica cada linha. Ela nunca se repete e nunca fica vazia. Na maioria das tabelas, é um número sequencial chamado `id`.

A palavra "relacional" vem da forma como as tabelas se ligam entre si, que você vai ver na seção 9.7. A linguagem usada para conversar com o banco é o **SQL** (*Structured Query Language*), padronizada pela ISO e usada, com pequenas variações, por todos os bancos relacionais.

## 9.2 Conversando com o PostgreSQL: o `psql`

Abra o `psql` com o comando da seção anterior. O cursor muda para `livro=#`, indicando que você está conectado ao banco `livro`. A partir daí, você pode digitar comandos SQL, sempre terminados com ponto e vírgula, ou **metacomandos** do `psql`, que começam com uma barra invertida e não precisam de ponto e vírgula. A Figura 9.2 mostra uma sessão no fim deste capítulo, já com as tabelas criadas.

![Figura 9.2 – Uma sessão no psql](../figuras/cap09/terminal-psql.png)

*Fonte: elaborada pelo autor (2026).*

Os metacomandos mais úteis são:

| Comando | O que faz |
| --- | --- |
| `\dt` | Lista as tabelas |
| `\d nome` | Mostra a estrutura de uma tabela |
| `\x` | Liga ou desliga a exibição vertical, útil para linhas largas |
| `\i arquivo.sql` | Executa um arquivo (o caminho é dentro do contêiner) |
| `\timing` | Mostra quanto tempo cada comando levou |
| `\?` | Ajuda dos metacomandos |
| `\h CREATE TABLE` | Ajuda de um comando SQL |
| `\q` | Sai do `psql` |

> **Boa prática:** escreva as palavras-chave do SQL em maiúsculas (`SELECT`, `FROM`, `WHERE`) e os nomes de tabelas e colunas em minúsculas, com sublinhados (`preco_centavos`). O banco não diferencia maiúsculas nessas palavras, mas a convenção deixa claro o que é comando e o que é dado. Nomes sem acentos evitam problemas com outras ferramentas.

## 9.3 Criando tabelas

O comando `CREATE TABLE` cria uma tabela. Comandos que definem a estrutura do banco formam a parte do SQL chamada **DDL** (*Data Definition Language*). Vamos criar uma tabela de livros, que será usada nos exemplos das próximas seções:

```sql
DROP TABLE IF EXISTS livros CASCADE;

CREATE TABLE livros (
    id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    titulo         text        NOT NULL,
    autor          text        NOT NULL,
    isbn           varchar(17) UNIQUE,
    paginas        integer     CHECK (paginas > 0),
    preco_centavos integer     NOT NULL CHECK (preco_centavos >= 0),
    disponivel     boolean     NOT NULL DEFAULT true,
    publicado_em   date,
    criado_em      timestamptz NOT NULL DEFAULT now()
);

\d livros
```

Resultado:

```text
DROP TABLE
CREATE TABLE
                                      Table "public.livros"
     Column     |           Type           | Collation | Nullable |           Default            
----------------+--------------------------+-----------+----------+------------------------------
 id             | bigint                   |           | not null | generated always as identity
 titulo         | text                     |           | not null | 
 autor          | text                     |           | not null | 
 isbn           | character varying(17)    |           |          | 
 paginas        | integer                  |           |          | 
 preco_centavos | integer                  |           | not null | 
 disponivel     | boolean                  |           | not null | true
 publicado_em   | date                     |           |          | 
 criado_em      | timestamp with time zone |           | not null | now()
Indexes:
    "livros_pkey" PRIMARY KEY, btree (id)
    "livros_isbn_key" UNIQUE CONSTRAINT, btree (isbn)
Check constraints:
    "livros_paginas_check" CHECK (paginas > 0)
    "livros_preco_centavos_check" CHECK (preco_centavos >= 0)
```

Cada coluna tem um nome, um tipo e, opcionalmente, regras. Os tipos que você vai usar com mais frequência são estes:

| Tipo | Guarda | Exemplo |
| --- | --- | --- |
| `integer` | Inteiros de até cerca de 2 bilhões | `256` |
| `bigint` | Inteiros muito grandes | `9007199254740993` |
| `numeric(10, 2)` | Decimais exatos, com casas fixas | `1234.56` |
| `text` | Texto de qualquer tamanho | `'Dom Casmurro'` |
| `varchar(n)` | Texto de até `n` caracteres | `'978-85-0000-001-1'` |
| `boolean` | Verdadeiro ou falso | `true` |
| `date` | Uma data | `'2026-12-05'` |
| `timestamptz` | Data e hora, com fuso horário | `'2026-12-05 14:30-03'` |
| `uuid` | Identificador único universal | `uuidv7()` |
| `jsonb` | Um documento JSON | `'{"tema": "escuro"}'` |

E as regras, chamadas de **restrições** (*constraints*):

- `PRIMARY KEY` define a chave primária.
- `GENERATED ALWAYS AS IDENTITY` faz o banco gerar o `id` sozinho, em sequência: 1, 2, 3... É a forma moderna, do padrão SQL, de criar números automáticos.
- `NOT NULL` proíbe valores vazios.
- `UNIQUE` proíbe valores repetidos na coluna.
- `CHECK (...)` exige que uma condição seja verdadeira.
- `DEFAULT` define o valor usado quando nenhum é informado. `now()` é o momento atual.

Repare na coluna `preco_centavos`. No Capítulo 3, você viu que `0.1 + 0.2` não dá exatamente `0.3` com números decimais do tipo `float`. Guardar dinheiro em **centavos**, como inteiro, elimina esse problema: R$ 29,90 vira `2990`. A conversão para reais acontece só na hora de exibir. O tipo `numeric` também é exato e seria outra boa escolha; o que nunca se deve usar para dinheiro é `real` ou `double precision`.

E na coluna `criado_em`: o tipo `timestamptz` guarda o instante em UTC e converte para o fuso da sessão na hora de mostrar, exatamente a regra "guarde em UTC, exiba no fuso de quem lê" do Capítulo 8.

> **Novidade do PostgreSQL 18:** a função `uuidv7()` gera identificadores únicos que começam pelo horário de criação, e por isso ficam em ordem. Eles são úteis quando o `id` não pode ser um número previsível, como em URLs públicas, ou quando vários sistemas criam registros ao mesmo tempo. Neste livro, ficamos com os números sequenciais, mais fáceis de ler.

Para mudar uma tabela que já existe, use `ALTER TABLE`, como em `ALTER TABLE livros ADD COLUMN editora text;`. Para apagá-la, com todos os dados, `DROP TABLE livros;`.

## 9.4 Inserindo e consultando dados

Os comandos que manipulam os dados formam a **DML** (*Data Manipulation Language*). O primeiro é o `INSERT`:

```sql
INSERT INTO livros (titulo, autor, isbn, paginas, preco_centavos, publicado_em)
VALUES
    ('Dom Casmurro', 'Machado de Assis', '978-85-0000-001-1', 256, 2990, '1899-01-01'),
    ('O Cortiço', 'Aluísio Azevedo', '978-85-0000-002-8', 304, 3490, '1890-01-01'),
    ('Memórias Póstumas de Brás Cubas', 'Machado de Assis', '978-85-0000-003-5', 208, 2790, '1881-01-01'),
    ('Vidas Secas', 'Graciliano Ramos', '978-85-0000-004-2', 176, 3990, '1938-01-01'),
    ('A Hora da Estrela', 'Clarice Lispector', '978-85-0000-005-9', 96, 3290, '1977-01-01')
RETURNING id, titulo;
```

Resultado:

```text
 id |             titulo              
----+---------------------------------
  1 | Dom Casmurro
  2 | O Cortiço
  3 | Memórias Póstumas de Brás Cubas
  4 | Vidas Secas
  5 | A Hora da Estrela
(5 rows)

INSERT 0 5
```

Informamos as colunas e, para cada linha, os valores na mesma ordem. As colunas que ficaram de fora recebem o valor padrão: `id` é gerado, `disponivel` vira `true` e `criado_em` recebe o momento atual. Textos e datas vão entre **aspas simples**.

A cláusula `RETURNING`, do PostgreSQL, devolve dados das linhas inseridas. Ela é muito útil para descobrir o `id` gerado sem fazer outra consulta, e você vai usá-la no Capítulo 10.

Para consultar, use o `SELECT`. Ele tem a forma `SELECT colunas FROM tabela WHERE condição ORDER BY ordem LIMIT quantidade`, e só o `SELECT` e o `FROM` são obrigatórios:

```sql
SELECT titulo, paginas
FROM livros
WHERE autor = 'Machado de Assis'
ORDER BY paginas DESC;
```

Resultado:

```text
             titulo              | paginas 
---------------------------------+---------
 Dom Casmurro                    |     256
 Memórias Póstumas de Brás Cubas |     208
(2 rows)
```

`ORDER BY` ordena do menor para o maior (`ASC`, o padrão) ou do maior para o menor (`DESC`). As condições do `WHERE` usam os operadores de comparação de sempre, com uma diferença: a igualdade é um único `=`, e a diferença pode ser `<>` ou `!=`. Para combinar condições, use `AND`, `OR` e `NOT`:

```sql
SELECT titulo, (preco_centavos / 100.0)::numeric(10, 2) AS preco
FROM livros
WHERE paginas < 250 AND preco_centavos <= 3500
ORDER BY preco;
```

Resultado:

```text
             titulo              | preco 
---------------------------------+-------
 Memórias Póstumas de Brás Cubas | 27.90
 A Hora da Estrela               | 32.90
(2 rows)
```

Este exemplo mostra mais três recursos. Colunas podem ser **calculadas**: `preco_centavos / 100.0` converte centavos em reais (o `.0` força a divisão decimal; `2990 / 100` daria `29`, uma divisão inteira). O `::numeric(10, 2)` é uma **conversão de tipo** (*cast*), que arredonda para duas casas. E o `AS` dá um nome, ou **apelido**, à coluna calculada.

Outros filtros úteis:

```sql
-- Busca por parte do texto, sem diferenciar maiúsculas (ILIKE é do PostgreSQL)
SELECT titulo FROM livros WHERE titulo ILIKE '%da%';

-- Os 2 mais baratos
SELECT titulo, preco_centavos FROM livros ORDER BY preco_centavos LIMIT 2;
```

Resultado:

```text
      titulo       
-------------------
 Vidas Secas
 A Hora da Estrela
(2 rows)

             titulo              | preco_centavos 
---------------------------------+----------------
 Memórias Póstumas de Brás Cubas |           2790
 Dom Casmurro                    |           2990
(2 rows)
```

No `LIKE` e no `ILIKE`, o `%` significa "qualquer sequência de caracteres". `LIKE` diferencia maiúsculas e minúsculas; `ILIKE` não. O `LIMIT` limita a quantidade de linhas, e o `OFFSET` pula linhas: `LIMIT 10 OFFSET 20` traz a terceira página de dez resultados, como a paginação do Exercício 5 do Capítulo 8.

Por fim, o valor especial `NULL` representa a **ausência** de valor. Ele não é zero nem texto vazio, e não pode ser comparado com `=`:

```sql
INSERT INTO livros (titulo, autor, preco_centavos) VALUES ('Livro sem ISBN', 'Autor Desconhecido', 1000);

SELECT titulo, isbn FROM livros WHERE isbn IS NULL;
```

Resultado:

```text
INSERT 0 1
     titulo     | isbn 
----------------+------
 Livro sem ISBN | 
(1 row)
```

> **Cuidado:** `WHERE isbn = NULL` não encontra nada, nem dá erro. Qualquer comparação com `NULL` resulta em "desconhecido", que o `WHERE` trata como falso. Use sempre `IS NULL` e `IS NOT NULL`.

## 9.5 Alterando e excluindo dados

O `UPDATE` altera linhas que já existem, e o `DELETE` as remove. Os dois usam o mesmo `WHERE` do `SELECT` para escolher as linhas:

```sql
UPDATE livros
SET preco_centavos = round(preco_centavos * 1.10)
WHERE autor = 'Machado de Assis'
RETURNING titulo, old.preco_centavos AS antes, new.preco_centavos AS depois;
```

Resultado:

```text
             titulo              | antes | depois 
---------------------------------+-------+--------
 Dom Casmurro                    |  2990 |   3289
 Memórias Póstumas de Brás Cubas |  2790 |   3069
(2 rows)

UPDATE 2
```

```sql
DELETE FROM livros WHERE titulo = 'Livro sem ISBN' RETURNING id, titulo;
```

Resultado:

```text
 id |     titulo     
----+----------------
  6 | Livro sem ISBN
(1 row)

DELETE 1
```

> **Novidade do PostgreSQL 18:** o `RETURNING` de um `UPDATE` pode mostrar os valores de antes e de depois da alteração, com os prefixos `old.` e `new.`. Antes, ele só mostrava os novos valores.

> **Cuidado:** um `UPDATE` ou `DELETE` **sem `WHERE`** altera ou apaga **todas** as linhas da tabela, sem pedir confirmação. Antes de rodar um desses comandos, rode um `SELECT` com o mesmo `WHERE` e confira quais linhas serão afetadas.

As restrições criadas com a tabela agora mostram o seu valor. O banco recusa dados que quebram as regras, não importa de onde eles venham:

```sql
INSERT INTO livros (titulo, autor, preco_centavos) VALUES ('Preço negativo', 'Teste', -100);

INSERT INTO livros (titulo, autor, isbn, preco_centavos) VALUES ('Cópia', 'Teste', '978-85-0000-001-1', 100);
```

Resultado:

```text
ERROR:  new row for relation "livros" violates check constraint "livros_preco_centavos_check"
DETAIL:  Failing row contains (7, Preço negativo, Teste, null, null, -100, t, null, 2026-12-06 02:24:25.060449+00).
ERROR:  duplicate key value violates unique constraint "livros_isbn_key"
DETAIL:  Key (isbn)=(978-85-0000-001-1) already exists.
```

Validar no PHP, como você fez no Capítulo 7, continua necessário para mostrar mensagens amigáveis. Mas as restrições do banco são a última linha de defesa: valem para qualquer programa que gravar nele, inclusive para aquele seu script feito às pressas.

### Transações

Uma **transação** agrupa vários comandos em uma unidade: ou todos são aplicados, ou nenhum é. O exemplo clássico é uma transferência bancária, em que tirar o dinheiro de uma conta e colocar na outra precisam acontecer juntos. Também é uma ótima rede de segurança:

```sql
BEGIN;
DELETE FROM livros;                          -- ops! esquecemos o WHERE
SELECT count(*) AS livros_restantes FROM livros;
ROLLBACK;                                    -- desfaz tudo desde o BEGIN
SELECT count(*) AS livros_depois_do_rollback FROM livros;
```

Resultado:

```text
BEGIN
DELETE 5
 livros_restantes 
------------------
                0
(1 row)

ROLLBACK
 livros_depois_do_rollback 
---------------------------
                         5
(1 row)
```

`BEGIN` inicia a transação. `COMMIT` confirma as alterações, e `ROLLBACK` desfaz todas elas. Enquanto a transação não termina, as outras conexões ao banco não veem as alterações. No Capítulo 10, você vai usar transações a partir do PHP.

## 9.6 Resumindo dados: agregação

As **funções de agregação** transformam várias linhas em um único valor, como o `array_reduce()` do Capítulo 5:

```sql
SELECT
    count(*)                                      AS total_de_livros,
    sum(paginas)                                  AS total_de_paginas,
    round(avg(preco_centavos) / 100.0, 2)         AS preco_medio,
    (min(preco_centavos) / 100.0)::numeric(10, 2) AS mais_barato,
    (max(preco_centavos) / 100.0)::numeric(10, 2) AS mais_caro
FROM livros;
```

Resultado:

```text
 total_de_livros | total_de_paginas | preco_medio | mais_barato | mais_caro 
-----------------+------------------+-------------+-------------+-----------
               5 |             1040 |       34.26 |       30.69 |     39.90
(1 row)
```

Com `GROUP BY`, o resumo é feito por grupo. O `HAVING` filtra os grupos, depois de agrupados; o `WHERE` filtra as linhas, antes:

```sql
SELECT autor, count(*) AS livros, sum(paginas) AS paginas
FROM livros
GROUP BY autor
ORDER BY livros DESC, autor;

SELECT autor, count(*) AS livros
FROM livros
GROUP BY autor
HAVING count(*) > 1;
```

Resultado:

```text
       autor       | livros | paginas 
-------------------+--------+---------
 Machado de Assis  |      2 |     464
 Aluísio Azevedo   |      1 |     304
 Clarice Lispector |      1 |      96
 Graciliano Ramos  |      1 |     176
(4 rows)

      autor       | livros 
------------------+--------
 Machado de Assis |      2
(1 row)
```

O PostgreSQL também tem centenas de funções para textos, números e datas. Algumas delas têm o mesmo nome que as do PHP:

```sql
SELECT
    upper(titulo)                      AS titulo,
    length(titulo)                     AS letras,
    extract(YEAR FROM publicado_em)    AS ano,
    to_char(criado_em, 'DD/MM/YYYY')   AS cadastrado_em
FROM livros
ORDER BY ano
LIMIT 3;
```

Resultado:

```text
             titulo              | letras | ano  | cadastrado_em 
---------------------------------+--------+------+---------------
 MEMÓRIAS PÓSTUMAS DE BRÁS CUBAS |     31 | 1881 | 06/12/2026
 O CORTIÇO                       |      9 | 1890 | 06/12/2026
 DOM CASMURRO                    |     12 | 1899 | 06/12/2026
(3 rows)
```

## 9.7 Relacionamentos e chaves estrangeiras

Imagine que a nossa livraria também empresta livros. Poderíamos acrescentar à tabela `livros` colunas com o nome e o e-mail de quem pegou cada livro, mas logo surgiriam problemas: e se a mesma pessoa pegar dez livros? O e-mail dela seria repetido dez vezes, e uma mudança de e-mail exigiria alterar dez linhas.

A solução relacional é separar cada assunto em sua tabela e **ligar** as tabelas. A Figura 9.3 mostra o modelo: leitores em uma tabela, livros em outra e, entre elas, uma tabela de empréstimos que aponta para as duas.

![Figura 9.3 – Diagrama do modelo de empréstimos](../figuras/cap09/der-biblioteca.png)

*Fonte: elaborada pelo autor (2026).*

Esse desenho se chama **diagrama entidade-relacionamento** (DER). As linhas entre as tabelas mostram as ligações: um leitor pode ter **vários** empréstimos (o "pé de galinha" do lado de `emprestimos`), mas cada empréstimo é de **um** leitor. Essa é uma relação **um para muitos**, ou **1:N**.

A ligação é feita por uma **chave estrangeira** (*foreign key*): uma coluna que guarda a chave primária de outra tabela. Em `emprestimos`, `leitor_id` guarda o `id` de um leitor, e `livro_id`, o `id` de um livro:

```sql
DROP TABLE IF EXISTS emprestimos;
DROP TABLE IF EXISTS leitores;

CREATE TABLE leitores (
    id    bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome  text NOT NULL,
    email text NOT NULL UNIQUE
);

CREATE TABLE emprestimos (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    leitor_id     bigint NOT NULL REFERENCES leitores (id) ON DELETE CASCADE,
    livro_id      bigint NOT NULL REFERENCES livros (id) ON DELETE RESTRICT,
    emprestado_em date NOT NULL DEFAULT current_date,
    devolvido_em  date
);
```

Resultado:

```text
DROP TABLE
DROP TABLE
CREATE TABLE
CREATE TABLE
```

`REFERENCES leitores (id)` cria a chave estrangeira. A partir daí, o banco garante que todo empréstimo aponta para um leitor que existe. A cláusula `ON DELETE` diz o que fazer quando alguém tenta excluir a linha apontada:

| Opção | Ao excluir o leitor... |
| --- | --- |
| `RESTRICT` (ou `NO ACTION`, o padrão) | A exclusão é recusada enquanto houver empréstimos dele. |
| `CASCADE` | Os empréstimos dele são excluídos junto. |
| `SET NULL` | Os empréstimos ficam com `leitor_id` vazio (a coluna precisa aceitar `NULL`). |

Escolhemos `CASCADE` para os leitores e `RESTRICT` para os livros: excluir um leitor apaga o histórico dele, mas um livro emprestado não pode sumir do acervo. O arquivo `05-relacionamentos.sql` cadastra três leitores e três empréstimos e mostra as duas regras em ação.

### Muitos para muitos

E se a relação for de muitos para muitos? No blog, um post tem várias tags, e uma tag aparece em vários posts. Nenhuma das duas tabelas pode guardar a chave da outra em uma coluna só. A solução é uma **tabela de ligação**, em que cada linha diz "este post tem esta tag", como mostra a Figura 9.4. Você vai criá-la no projeto deste capítulo.

![Figura 9.4 – Uma relação muitos para muitos com a tabela de ligação post_tag](../figuras/cap09/n-para-n.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** separar os dados em tabelas, sem repetir a mesma informação em vários lugares, é o que se chama **normalização** (DATE, 2004). A regra prática é: cada informação fica guardada em um só lugar, e as outras tabelas apontam para ela.

## 9.8 Juntando tabelas: JOIN

Com os dados separados, como mostrar o nome do leitor ao lado do título do livro? Com um `JOIN`, que junta as linhas de duas tabelas a partir de uma condição. A Figura 9.5 mostra os dois tipos mais usados.

![Figura 9.5 – INNER JOIN e LEFT JOIN](../figuras/cap09/joins.png)

*Fonte: elaborada pelo autor (2026).*

O `JOIN` (ou `INNER JOIN`) traz só as combinações que têm par nas duas tabelas:

```sql
SELECT l.nome AS leitor, b.titulo AS livro, e.emprestado_em, e.devolvido_em
FROM emprestimos e
JOIN leitores l ON l.id = e.leitor_id
JOIN livros b ON b.id = e.livro_id
ORDER BY e.emprestado_em;
```

Resultado:

```text
   leitor   |       livro       | emprestado_em | devolvido_em 
------------+-------------------+---------------+--------------
 Ana Souza  | Vidas Secas       | 2026-11-02    | 2026-11-16
 Ana Souza  | Dom Casmurro      | 2026-11-20    | 
 Bruno Lima | A Hora da Estrela | 2026-12-01    | 
(3 rows)
```

As letras depois dos nomes das tabelas (`e`, `l`, `b`) são apelidos, que deixam a consulta mais curta. O `ON` diz como as linhas se combinam: o `leitor_id` do empréstimo deve ser igual ao `id` do leitor.

O `LEFT JOIN` traz **todas** as linhas da tabela da esquerda, mesmo as que não têm par. Nesse caso, as colunas da direita vêm com `NULL`. É o que precisamos para contar os empréstimos de cada leitor, inclusive de quem nunca pegou um livro:

```sql
SELECT l.nome, count(e.id) AS emprestimos
FROM leitores l
LEFT JOIN emprestimos e ON e.leitor_id = l.id
GROUP BY l.nome
ORDER BY emprestimos DESC, l.nome;
```

Resultado:

```text
     nome     | emprestimos 
--------------+-------------
 Ana Souza    |           2
 Bruno Lima   |           1
 Carla Mendes |           0
(3 rows)
```

Com um `JOIN` comum, Carla não apareceria no resultado. Repare também no `count(e.id)`: ele conta só os valores que não são `NULL`, por isso dá zero para Carla. Um `count(*)` daria 1, porque conta a linha.

Agora as regras das chaves estrangeiras:

```sql
-- Não existe leitor com id 999
INSERT INTO emprestimos (leitor_id, livro_id) VALUES (999, 1);

-- ON DELETE RESTRICT: não dá para excluir um livro emprestado
DELETE FROM livros WHERE titulo = 'Dom Casmurro';

-- ON DELETE CASCADE: excluir o leitor exclui os empréstimos dele
DELETE FROM leitores WHERE nome = 'Bruno Lima';
SELECT count(*) AS emprestimos_restantes FROM emprestimos;
```

Resultado:

```text
DELETE 1
 emprestimos_restantes 
-----------------------
                     2
(1 row)

ERROR:  insert or update on table "emprestimos" violates foreign key constraint "emprestimos_leitor_id_fkey"
DETAIL:  Key (leitor_id)=(999) is not present in table "leitores".
ERROR:  update or delete on table "livros" violates RESTRICT setting of foreign key constraint "emprestimos_livro_id_fkey" on table "emprestimos"
DETAIL:  Key (id)=(1) is referenced from table "emprestimos".
```

## 9.9 Índices: encontrando dados rapidamente

Para encontrar as linhas de um `WHERE`, o banco pode ler a tabela inteira, linha por linha. Com mil linhas, isso é instantâneo. Com milhões, fica lento. Um **índice** é uma estrutura auxiliar, mantida em ordem, que leva o banco direto às linhas procuradas, como o índice remissivo no fim de um livro.

O tipo de índice padrão do PostgreSQL, o **B-tree**, usa a mesma ideia da busca binária do jogo de adivinhação do Capítulo 4: como os valores estão em ordem, cada passo descarta metade das possibilidades. Por isso, encontrar um valor entre milhões leva poucos passos.

O exemplo a seguir cria uma tabela com 500 mil acessos e compara a mesma consulta antes e depois do índice. O comando `EXPLAIN ANALYZE` executa a consulta e mostra o **plano de execução**: o caminho que o banco escolheu e quanto tempo levou.

```sql
DROP TABLE IF EXISTS acessos;

CREATE TABLE acessos (
    id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pagina     text        NOT NULL,
    acessou_em timestamptz NOT NULL
);

-- generate_series() cria 500 mil linhas de teste
INSERT INTO acessos (pagina, acessou_em)
SELECT
    '/posts/post-' || (n % 1000),
    random('2026-01-01'::timestamptz, '2026-12-31'::timestamptz)
FROM generate_series(1, 500000) AS n;

ANALYZE acessos;
```

```sql
EXPLAIN (ANALYZE, COSTS OFF, BUFFERS OFF) SELECT count(*) FROM acessos WHERE pagina = '/posts/post-42';
```

Resultado:

```text
                                           QUERY PLAN                                           
------------------------------------------------------------------------------------------------
 Finalize Aggregate (actual time=22.193..26.019 rows=1.00 loops=1)
   ->  Gather (actual time=22.063..26.009 rows=3.00 loops=1)
         Workers Planned: 2
         Workers Launched: 2
         ->  Partial Aggregate (actual time=18.573..18.574 rows=1.00 loops=3)
               ->  Parallel Seq Scan on acessos (actual time=0.175..18.542 rows=166.67 loops=3)
                     Filter: (pagina = '/posts/post-42'::text)
                     Rows Removed by Filter: 166500
 Planning Time: 0.700 ms
 Execution Time: 26.142 ms
(10 rows)
```

`Seq Scan` (*sequential scan*) significa que o banco leu a tabela inteira. Ele até dividiu o trabalho entre processos (`Parallel`, `Workers`), mas precisou descartar quase 500 mil linhas (`Rows Removed by Filter`). Agora com o índice:

```sql
CREATE INDEX acessos_pagina_idx ON acessos (pagina);

EXPLAIN (ANALYZE, COSTS OFF, BUFFERS OFF) SELECT count(*) FROM acessos WHERE pagina = '/posts/post-42';
```

Resultado:

```text
CREATE INDEX
                                                QUERY PLAN                                                
----------------------------------------------------------------------------------------------------------
 Aggregate (actual time=0.080..0.081 rows=1.00 loops=1)
   ->  Index Only Scan using acessos_pagina_idx on acessos (actual time=0.033..0.061 rows=500.00 loops=1)
         Index Cond: (pagina = '/posts/post-42'::text)
         Heap Fetches: 0
         Index Searches: 1
 Planning Time: 0.420 ms
 Execution Time: 0.140 ms
(7 rows)
```

O banco passou a usar o índice (`Index Only Scan`), e o tempo de execução caiu de alguns milissegundos para uma fração de milissegundo. Os números exatos variam de computador para computador, mas a diferença costuma ser de dezenas ou centenas de vezes, e cresce junto com a tabela.

> **Novidade do PostgreSQL 19:** a função `random()` ganhou versões que sorteiam datas e horários dentro de um intervalo, como em `random('2026-01-01'::timestamptz, '2026-12-31'::timestamptz)`. Ela é ótima para gerar dados de teste realistas, como fizemos aqui.

Quando criar índices?

- A chave primária e as colunas `UNIQUE` ganham um índice automaticamente.
- Crie índices para colunas usadas com frequência em `WHERE`, em `JOIN` e em `ORDER BY`, como as chaves estrangeiras.
- Não crie índices "por garantia". Cada índice ocupa espaço e precisa ser atualizado a cada `INSERT`, `UPDATE` e `DELETE`, o que deixa as gravações mais lentas.

> **Boa prática:** antes de criar um índice, meça. Rode a consulta com `EXPLAIN ANALYZE`, crie o índice e rode de novo. Se o plano não mudou, o índice não está ajudando.

## 9.10 Uma interface gráfica: o pgAdmin

O `psql` resolve tudo, mas uma interface gráfica ajuda a explorar o banco, ver a estrutura das tabelas e editar dados. O **pgAdmin** é a ferramenta oficial da comunidade PostgreSQL e roda no navegador (PGADMIN DEVELOPMENT TEAM, 2026).

Para acrescentá-lo ao ambiente sem mexer no `compose.yaml` do Capítulo 2, use um recurso do Docker Compose: se a pasta tiver um arquivo `compose.override.yaml`, ele é **juntado** ao `compose.yaml` automaticamente. Copie os dois arquivos da pasta `cap09/pgadmin` para a pasta `ambiente-nginx`:

```yaml
# Acrescenta o pgAdmin ao ambiente do Capítulo 2.
# Copie este arquivo e o servers.json para a pasta ambiente-nginx.
# O Docker Compose junta este arquivo ao compose.yaml automaticamente.
services:
  pgadmin:
    image: dpage/pgadmin4:9
    ports:
      - "5050:80"
    environment:
      PGADMIN_DEFAULT_EMAIL: admin@exemplo.com
      PGADMIN_DEFAULT_PASSWORD: admin123
      # Entra direto, sem pedir a senha mestra a cada login (só em desenvolvimento)
      PGADMIN_CONFIG_MASTER_PASSWORD_REQUIRED: "False"
      # Escuta só em IPv4: evita erro em máquinas sem IPv6
      PGADMIN_LISTEN_ADDRESS: 0.0.0.0
    volumes:
      - ./servers.json:/pgadmin4/servers.json:ro
      - dados-pgadmin:/var/lib/pgadmin
    depends_on:
      - db

volumes:
  dados-pgadmin:
```

O arquivo `servers.json` cadastra a conexão com o banco, para que você não precise configurá-la à mão:

```json
{
  "Servers": {
    "1": {
      "Name": "Livro PHP",
      "Group": "Servers",
      "Host": "db",
      "Port": 5432,
      "MaintenanceDB": "livro",
      "Username": "livro",
      "SSLMode": "prefer"
    }
  }
}
```

Suba o ambiente de novo com `docker compose up -d` e abra `http://localhost:5050`. Entre com o e-mail e a senha do `compose.override.yaml`. Na árvore à esquerda, abra **Servers** e **Livro PHP**. O pgAdmin vai pedir a senha do banco, que é a do `.env` (`livro123`). Para escrever consultas, selecione o banco `livro` e abra o menu **Tools > Query Tool**. A Figura 9.6 mostra uma consulta no banco do blog que você vai criar na próxima seção.

![Figura 9.6 – O pgAdmin com uma consulta no banco do blog](../figuras/cap09/tela-pgadmin.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** o pgAdmin dá acesso total ao banco. As senhas `admin123` e `livro123` servem só para o seu computador. Em um servidor publicado, nunca exponha o pgAdmin nem a porta do PostgreSQL para a internet.

## 9.11 Projeto prático: o banco de dados do blog

Chegou a hora de modelar o banco do blog que você vai construir na Parte 6. O blog precisa de:

- **usuários**, que escrevem os posts e acessam o painel;
- **categorias**, cada post em uma;
- **posts**, com título, texto, situação (rascunho ou publicado) e data de publicação;
- **tags**, várias por post;
- **comentários** dos leitores, que só aparecem depois de aprovados.

A Figura 9.7 mostra o modelo completo.

![Figura 9.7 – Diagrama entidade-relacionamento do banco do blog](../figuras/cap09/der-blog.png)

*Fonte: elaborada pelo autor (2026).*

O projeto tem três arquivos, que devem ser executados em ordem:

```
cap09/projeto/
├── 01-esquema.sql     cria as tabelas e os índices
├── 02-dados.sql       insere dados de exemplo
└── 03-consultas.sql   as consultas que o blog vai usar
```

### O esquema

```sql
-- Capítulo 9, projeto: o banco de dados do blog
-- Rode com: docker compose exec -T db psql -U livro -d livro < cap09/projeto/01-esquema.sql

DROP TABLE IF EXISTS comentarios, post_tag, tags, posts, categorias, usuarios;

-- Quem escreve no blog
CREATE TABLE usuarios (
    id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome       text        NOT NULL,
    email      text        NOT NULL UNIQUE,
    senha_hash text        NOT NULL,
    papel      text        NOT NULL DEFAULT 'autor' CHECK (papel IN ('admin', 'autor')),
    criado_em  timestamptz NOT NULL DEFAULT now()
);

-- Cada post pertence a uma categoria (ou a nenhuma)
CREATE TABLE categorias (
    id   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL,
    slug text NOT NULL UNIQUE
);

CREATE TABLE posts (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    autor_id      bigint      NOT NULL REFERENCES usuarios (id) ON DELETE RESTRICT,
    categoria_id  bigint      REFERENCES categorias (id) ON DELETE SET NULL,
    titulo        text        NOT NULL,
    slug          text        NOT NULL UNIQUE,
    resumo        text,
    conteudo      text        NOT NULL,
    status        text        NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho', 'publicado')),
    publicado_em  timestamptz,
    criado_em     timestamptz NOT NULL DEFAULT now(),
    atualizado_em timestamptz NOT NULL DEFAULT now(),
    -- Um post publicado precisa ter data de publicação
    CHECK (status = 'rascunho' OR publicado_em IS NOT NULL)
);

-- Um post tem várias tags, e uma tag aparece em vários posts (N:N)
CREATE TABLE tags (
    id   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL UNIQUE,
    slug text NOT NULL UNIQUE
);

-- Tabela de ligação: cada linha diz "este post tem esta tag"
CREATE TABLE post_tag (
    post_id bigint NOT NULL REFERENCES posts (id) ON DELETE CASCADE,
    tag_id  bigint NOT NULL REFERENCES tags (id) ON DELETE CASCADE,
    PRIMARY KEY (post_id, tag_id)
);

CREATE TABLE comentarios (
    id        bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    post_id   bigint      NOT NULL REFERENCES posts (id) ON DELETE CASCADE,
    nome      text        NOT NULL,
    email     text        NOT NULL,
    conteudo  text        NOT NULL,
    aprovado  boolean     NOT NULL DEFAULT false,
    criado_em timestamptz NOT NULL DEFAULT now()
);

-- Índices para as consultas mais frequentes do blog
CREATE INDEX posts_publicados_idx ON posts (status, publicado_em DESC);
CREATE INDEX posts_categoria_idx ON posts (categoria_id);
CREATE INDEX post_tag_tag_idx ON post_tag (tag_id);
CREATE INDEX comentarios_post_idx ON comentarios (post_id);
```

As principais decisões do modelo:

- **`slug` único em posts, categorias e tags.** O slug é o pedaço da URL que identifica o post, como `/posts/novidades-do-php-86`. A função `gerarSlug()` do Capítulo 6 vai criá-lo a partir do título. O `UNIQUE` garante que dois posts não terão o mesmo endereço.
- **Situação do post com `CHECK`.** A coluna `status` só aceita `'rascunho'` ou `'publicado'`. No Capítulo 13, esses valores vão virar um *enum* do PHP.
- **Uma regra entre colunas.** O `CHECK` no fim da tabela `posts` envolve duas colunas: um post publicado precisa ter data de publicação. Regras assim só são possíveis no nível da tabela.
- **`ON DELETE` diferente em cada ligação.** Excluir um usuário que tem posts é recusado (`RESTRICT`): primeiro é preciso decidir o que fazer com os posts. Excluir uma categoria deixa os posts sem categoria (`SET NULL`). Excluir um post exclui os comentários e as ligações com tags (`CASCADE`).
- **Chave primária composta em `post_tag`.** A chave é o par `(post_id, tag_id)`, o que impede que a mesma tag seja ligada duas vezes ao mesmo post.
- **`senha_hash`, e não `senha`.** O banco nunca guarda a senha, só um *hash* dela, gerado com `password_hash()`, como no Exercício 2 do Capítulo 7. O Capítulo 19 explica por quê.
- **Índices pensados nas consultas.** A página inicial busca posts publicados em ordem de data; o índice `posts_publicados_idx`, com as duas colunas, atende exatamente essa consulta. As chaves estrangeiras usadas nos `JOIN`s também ganharam índices.

### Os dados de exemplo

O arquivo `02-dados.sql` cadastra dois usuários, três categorias, cinco posts (um deles ainda em rascunho), seis tags e cinco comentários. Um trecho merece atenção: a ligação entre posts e tags.

```sql
INSERT INTO post_tag (post_id, tag_id)
SELECT p.id, t.id
FROM (VALUES
    ('novidades-do-php-86', 'php'),
    ('novidades-do-php-86', 'php-86'),
    ('docker-para-quem-esta-comecando', 'docker'),
    -- ...
) AS ligacao (post_slug, tag_slug)
JOIN posts p ON p.slug = ligacao.post_slug
JOIN tags t ON t.slug = ligacao.tag_slug;
```

Em vez de escrever os números dos posts e das tags, que poderiam mudar, a consulta usa os slugs. O `VALUES` cria uma pequena tabela temporária com os pares, e os `JOIN`s trocam cada slug pelo `id` correspondente. Um `INSERT` aceita um `SELECT` no lugar do `VALUES`, e todas as linhas do resultado são inseridas.

### As consultas do blog

O arquivo `03-consultas.sql` reúne as consultas que as páginas do blog vão precisar. A mais completa é a da página inicial:

```sql
SET timezone = 'America/Sao_Paulo';

SELECT
    p.titulo,
    u.nome                                   AS autor,
    c.nome                                   AS categoria,
    to_char(p.publicado_em, 'DD/MM/YYYY')    AS publicado,
    (SELECT string_agg(t.nome, ', ' ORDER BY t.nome)
       FROM post_tag pt JOIN tags t ON t.id = pt.tag_id
      WHERE pt.post_id = p.id)               AS tags,
    (SELECT count(*) FROM comentarios co
      WHERE co.post_id = p.id AND co.aprovado) AS comentarios
FROM posts p
JOIN usuarios u ON u.id = p.autor_id
LEFT JOIN categorias c ON c.id = p.categoria_id
WHERE p.status = 'publicado'
ORDER BY p.publicado_em DESC
LIMIT 10;
```

Resultado:

```text
SET
             titulo              |    autor     |   categoria    | publicado  |        tags        | comentarios 
---------------------------------+--------------+----------------+------------+--------------------+-------------
 Arrays em PHP: guia prático     | João Pereira | PHP            | 03/12/2026 | iniciantes, php    |           1
 Por que escolhi o PostgreSQL    | João Pereira | Banco de dados | 01/12/2026 | postgresql, sql    |           0
 Docker para quem está começando | Maria Silva  | Docker         | 25/11/2026 | docker, iniciantes |           1
 Novidades do PHP 8.6            | Maria Silva  | PHP            | 20/11/2026 | php, php 8.6       |           2
(4 rows)
```

- `SET timezone` faz a sessão mostrar as datas no horário de Brasília. Os dados continuam gravados em UTC.
- O `LEFT JOIN` com categorias garante que um post sem categoria continue aparecendo.
- As duas colunas entre parênteses são **subconsultas**: um `SELECT` dentro de outro, executado para cada post. A primeira junta os nomes das tags em um texto só, com `string_agg()`, o `implode()` do SQL. A segunda conta os comentários aprovados. O rascunho e o comentário de spam, que não foi aprovado, ficaram de fora.

Mais duas consultas do arquivo: os posts de uma tag e o arquivo mensal, que agrupa os posts por mês com `date_trunc()`:

```sql
SELECT p.titulo
FROM posts p
JOIN post_tag pt ON pt.post_id = p.id
JOIN tags t ON t.id = pt.tag_id
WHERE t.slug = 'iniciantes' AND p.status = 'publicado'
ORDER BY p.publicado_em DESC;

SELECT to_char(date_trunc('month', publicado_em), 'MM/YYYY') AS mes, count(*) AS posts
FROM posts
WHERE status = 'publicado'
GROUP BY date_trunc('month', publicado_em)
ORDER BY date_trunc('month', publicado_em) DESC;
```

Resultado:

```text
             titulo              
---------------------------------
 Arrays em PHP: guia prático
 Docker para quem está começando
(2 rows)

   mes   | posts 
---------+-------
 12/2026 |     2
 11/2026 |     2
(2 rows)
```

Por fim, um problema que o painel do blog vai ter: ao salvar um post com as tags "docker" e "nginx", é preciso usar a tag "docker", que já existe, e criar a "nginx", que é nova. Em versões anteriores do PostgreSQL, isso exigia consultar primeiro e inserir depois, ou truques com `ON CONFLICT DO UPDATE`. O PostgreSQL 19 resolve em um comando:

```sql
INSERT INTO tags (nome, slug) VALUES ('docker', 'docker'), ('nginx', 'nginx')
ON CONFLICT (slug) DO SELECT
RETURNING id, nome;
```

Resultado:

```text
 id |  nome  
----+--------
  3 | docker
  8 | nginx
(2 rows)

INSERT 0 2
```

> **Novidade do PostgreSQL 19:** com `ON CONFLICT ... DO SELECT`, quando a linha inserida esbarra em uma restrição `UNIQUE`, o banco não insere nada nem dá erro: devolve no `RETURNING` a linha que já existia. O resultado traz os `id`s das duas tags, a antiga e a nova, prontos para gravar em `post_tag` (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026b). Repare que o `id` da tag nova não é 7: a tentativa de inserir "docker" também consumiu um número da sequência. Os `id`s gerados nunca voltam atrás, por isso podem ter "buracos", o que é normal.

### Testando o projeto

1. Rode os três arquivos em ordem, com o comando do início do capítulo.
2. No `psql`, use `\dt` para listar as tabelas e `\d posts` para ver a estrutura de `posts`, com as chaves estrangeiras e os índices.
3. Tente inserir um post com o `slug` de outro, um post publicado sem data e um comentário para um post que não existe. Os três comandos devem ser recusados.
4. Exclua a categoria "Docker" e confira que o post dela continua existindo, com `categoria_id` vazio. Depois, rode `02-dados.sql` de novo para restaurar os dados (o `01-esquema.sql` recria as tabelas do zero).
5. Abra o pgAdmin e explore as tabelas pela árvore, em **Schemas > public > Tables**.

## Resumo

- Um banco relacional guarda os dados em tabelas, com colunas tipadas e linhas identificadas por uma chave primária.
- O `psql` é o terminal do PostgreSQL; o pgAdmin, a interface gráfica. Os dois rodam no ambiente Docker.
- `CREATE TABLE` define as colunas, os tipos e as restrições: `PRIMARY KEY`, `NOT NULL`, `UNIQUE`, `CHECK`, `DEFAULT` e `REFERENCES`.
- Guarde dinheiro em centavos (`integer`) ou em `numeric`, e datas com hora em `timestamptz`.
- `INSERT`, `SELECT`, `UPDATE` e `DELETE` manipulam os dados. `RETURNING` devolve as linhas afetadas.
- Nunca rode `UPDATE` ou `DELETE` sem `WHERE` sem ter certeza. Transações (`BEGIN`, `COMMIT`, `ROLLBACK`) agrupam comandos e permitem desfazer.
- `count()`, `sum()`, `avg()`, `min()` e `max()` resumem dados; `GROUP BY` agrupa, e `HAVING` filtra os grupos.
- Chaves estrangeiras ligam as tabelas e garantem que as ligações são válidas. `ON DELETE` define o que acontece com as linhas dependentes.
- Relações muitos para muitos usam uma tabela de ligação.
- `JOIN` traz as combinações com par; `LEFT JOIN` traz todas as linhas da esquerda.
- Índices aceleram as buscas, mas deixam as gravações mais lentas. Meça com `EXPLAIN ANALYZE`.

## Exercícios

Os exercícios usam o banco do blog. Rode antes os arquivos `01-esquema.sql` e `02-dados.sql`.

1. Liste os posts publicados da categoria de slug `php`, com o nome do autor e a data de publicação no formato `DD/MM/YYYY`, do mais novo para o mais antigo.
2. Monte a "nuvem de tags" do blog: todas as tags, com a quantidade de posts **publicados** de cada uma, inclusive as tags sem nenhum post. Dica: dois `LEFT JOIN`s, com a condição do status no `ON` do segundo, e não no `WHERE`. Pense no porquê.
3. Liste os autores com a quantidade de posts publicados de cada um e a data do post mais recente.
4. Acrescente à tabela `posts` uma coluna `visualizacoes`, um inteiro que não pode ser negativo e começa em zero. Escreva o `UPDATE` que soma uma visualização a um post e a consulta que mostra os três posts mais lidos.
5. Desafio: permita respostas a comentários, em qualquer nível, acrescentando a `comentarios` uma coluna `resposta_a` que aponta para outro comentário. Cadastre algumas respostas e escreva uma consulta que mostre os comentários de um post em forma de árvore, com as respostas indentadas abaixo do comentário respondido. Dica: pesquise sobre `WITH RECURSIVE`, que faz no SQL o mesmo que a função `mostrarArvore()` do Capítulo 6.

As respostas estão na pasta `codigo/cap09/respostas` do repositório. As respostas dos Exercícios 4 e 5 desfazem as alterações no fim, para não interferir nos próximos capítulos.

## Referências

DATE, C. J. **Introdução a sistemas de bancos de dados**. Tradução da 8. ed. americana. Rio de Janeiro: Elsevier, 2004.

PGADMIN DEVELOPMENT TEAM. **pgAdmin 4 documentation**: container deployment. [*S. l.*], 2026. Disponível em: https://www.pgadmin.org/docs/pgadmin4/latest/container_deployment.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **About PostgreSQL**. [*S. l.*], 2026a. Disponível em: https://www.postgresql.org/about/. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 released!** [*S. l.*], 19 nov. 2026b. Disponível em: https://www.postgresql.org/about/news/postgresql-19-released-3449/. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: the SQL language. [*S. l.*], 2026c. Disponível em: https://www.postgresql.org/docs/19/sql.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: data types. [*S. l.*], 2026d. Disponível em: https://www.postgresql.org/docs/19/datatype.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: constraints. [*S. l.*], 2026e. Disponível em: https://www.postgresql.org/docs/19/ddl-constraints.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: indexes. [*S. l.*], 2026f. Disponível em: https://www.postgresql.org/docs/19/indexes.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: INSERT. [*S. l.*], 2026g. Disponível em: https://www.postgresql.org/docs/19/sql-insert.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: psql. [*S. l.*], 2026h. Disponível em: https://www.postgresql.org/docs/19/app-psql.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 18 released!** [*S. l.*], 25 set. 2025. Disponível em: https://www.postgresql.org/about/news/postgresql-18-released-3142/. Acesso em: 6 dez. 2026.
