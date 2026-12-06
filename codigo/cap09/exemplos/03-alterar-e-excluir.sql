-- Capítulo 9, exemplo 3: alterando e excluindo dados

-- Aumenta em 10% o preço dos livros de Machado de Assis
UPDATE livros
SET preco_centavos = round(preco_centavos * 1.10)
WHERE autor = 'Machado de Assis'
RETURNING titulo, old.preco_centavos AS antes, new.preco_centavos AS depois;

-- Marca como indisponível
UPDATE livros SET disponivel = false WHERE titulo = 'O Cortiço';

-- Exclui uma linha
DELETE FROM livros WHERE titulo = 'Livro sem ISBN' RETURNING id, titulo;

-- As regras da tabela protegem os dados: este comando falha
INSERT INTO livros (titulo, autor, preco_centavos) VALUES ('Preço negativo', 'Teste', -100);

-- E este também, porque o ISBN já existe
INSERT INTO livros (titulo, autor, isbn, preco_centavos) VALUES ('Cópia', 'Teste', '978-85-0000-001-1', 100);

-- Uma transação: ou tudo, ou nada
BEGIN;
DELETE FROM livros;                          -- ops! esquecemos o WHERE
SELECT count(*) AS livros_restantes FROM livros;
ROLLBACK;                                    -- desfaz tudo desde o BEGIN
SELECT count(*) AS livros_depois_do_rollback FROM livros;
