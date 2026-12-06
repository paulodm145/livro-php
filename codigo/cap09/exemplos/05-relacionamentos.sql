-- Capítulo 9, exemplo 5: chaves estrangeiras e JOINs

DROP TABLE IF EXISTS emprestimos;
DROP TABLE IF EXISTS leitores;

CREATE TABLE leitores (
    id    bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome  text NOT NULL,
    email text NOT NULL UNIQUE
);

-- Cada empréstimo pertence a um leitor e a um livro (relação 1:N com cada um)
CREATE TABLE emprestimos (
    id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    leitor_id    bigint NOT NULL REFERENCES leitores (id) ON DELETE CASCADE,
    livro_id     bigint NOT NULL REFERENCES livros (id) ON DELETE RESTRICT,
    emprestado_em date NOT NULL DEFAULT current_date,
    devolvido_em  date
);

INSERT INTO leitores (nome, email) VALUES
    ('Ana Souza', 'ana@exemplo.com'),
    ('Bruno Lima', 'bruno@exemplo.com'),
    ('Carla Mendes', 'carla@exemplo.com');

INSERT INTO emprestimos (leitor_id, livro_id, emprestado_em, devolvido_em)
SELECT l.id, b.id, '2026-11-20', NULL
FROM leitores l, livros b
WHERE l.nome = 'Ana Souza' AND b.titulo = 'Dom Casmurro';

INSERT INTO emprestimos (leitor_id, livro_id, emprestado_em, devolvido_em)
SELECT l.id, b.id, '2026-11-02', '2026-11-16'
FROM leitores l, livros b
WHERE l.nome = 'Ana Souza' AND b.titulo = 'Vidas Secas';

INSERT INTO emprestimos (leitor_id, livro_id, emprestado_em)
SELECT l.id, b.id, '2026-12-01'
FROM leitores l, livros b
WHERE l.nome = 'Bruno Lima' AND b.titulo = 'A Hora da Estrela';

-- INNER JOIN: só as linhas que têm par nas duas tabelas
SELECT l.nome AS leitor, b.titulo AS livro, e.emprestado_em, e.devolvido_em
FROM emprestimos e
JOIN leitores l ON l.id = e.leitor_id
JOIN livros b ON b.id = e.livro_id
ORDER BY e.emprestado_em;

-- LEFT JOIN: todos os leitores, mesmo quem nunca pegou um livro
SELECT l.nome, count(e.id) AS emprestimos
FROM leitores l
LEFT JOIN emprestimos e ON e.leitor_id = l.id
GROUP BY l.nome
ORDER BY emprestimos DESC, l.nome;

-- A chave estrangeira impede um empréstimo de um leitor que não existe
INSERT INTO emprestimos (leitor_id, livro_id) VALUES (999, 1);

-- ON DELETE RESTRICT: não dá para excluir um livro emprestado
DELETE FROM livros WHERE titulo = 'Dom Casmurro';

-- ON DELETE CASCADE: excluir o leitor exclui os empréstimos dele
DELETE FROM leitores WHERE nome = 'Bruno Lima';
SELECT count(*) AS emprestimos_restantes FROM emprestimos;
