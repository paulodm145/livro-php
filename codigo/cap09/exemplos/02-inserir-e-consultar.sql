-- Capítulo 9, exemplo 2: inserindo e consultando dados

INSERT INTO livros (titulo, autor, isbn, paginas, preco_centavos, publicado_em)
VALUES
    ('Dom Casmurro', 'Machado de Assis', '978-85-0000-001-1', 256, 2990, '1899-01-01'),
    ('O Cortiço', 'Aluísio Azevedo', '978-85-0000-002-8', 304, 3490, '1890-01-01'),
    ('Memórias Póstumas de Brás Cubas', 'Machado de Assis', '978-85-0000-003-5', 208, 2790, '1881-01-01'),
    ('Vidas Secas', 'Graciliano Ramos', '978-85-0000-004-2', 176, 3990, '1938-01-01'),
    ('A Hora da Estrela', 'Clarice Lispector', '978-85-0000-005-9', 96, 3290, '1977-01-01')
RETURNING id, titulo;

-- Todas as colunas de todas as linhas
SELECT * FROM livros;

-- Só algumas colunas, com um filtro e em ordem
SELECT titulo, paginas
FROM livros
WHERE autor = 'Machado de Assis'
ORDER BY paginas DESC;

-- Condições combinadas e cálculos
SELECT titulo, (preco_centavos / 100.0)::numeric(10, 2) AS preco
FROM livros
WHERE paginas < 250 AND preco_centavos <= 3500
ORDER BY preco;

-- Busca por parte do texto, sem diferenciar maiúsculas (ILIKE é do PostgreSQL)
SELECT titulo FROM livros WHERE titulo ILIKE '%da%';

-- Os 2 mais baratos
SELECT titulo, preco_centavos FROM livros ORDER BY preco_centavos LIMIT 2;

-- Valores que faltam: use IS NULL, nunca = NULL
INSERT INTO livros (titulo, autor, preco_centavos) VALUES ('Livro sem ISBN', 'Autor Desconhecido', 1000);
SELECT titulo, isbn FROM livros WHERE isbn IS NULL;
