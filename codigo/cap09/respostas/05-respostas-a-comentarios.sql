-- Exercício 5 (desafio): respostas a comentários, em qualquer nível

-- Cada comentário pode responder a outro comentário (a tabela aponta para ela mesma)
ALTER TABLE comentarios
    ADD COLUMN resposta_a bigint REFERENCES comentarios (id) ON DELETE CASCADE;

INSERT INTO comentarios (post_id, nome, email, conteudo, aprovado, resposta_a) VALUES
    (1, 'Maria Silva', 'maria@exemplo.com', 'Obrigada, Ana!', true, 1);
INSERT INTO comentarios (post_id, nome, email, conteudo, aprovado, resposta_a)
SELECT 1, 'Ana Souza', 'ana@exemplo.com', 'De nada! Ansiosa pelo próximo.', true, id
FROM comentarios WHERE conteudo = 'Obrigada, Ana!';

-- WITH RECURSIVE: começa pelos comentários de primeiro nível e,
-- a cada volta, busca as respostas dos que já encontrou
-- (a mesma ideia da função mostrarArvore() do Capítulo 6)
WITH RECURSIVE arvore AS (
    SELECT id, nome, conteudo, criado_em, 0 AS nivel, ARRAY[id] AS caminho
    FROM comentarios
    WHERE post_id = 1 AND aprovado AND resposta_a IS NULL

    UNION ALL

    SELECT c.id, c.nome, c.conteudo, c.criado_em, a.nivel + 1, a.caminho || c.id
    FROM comentarios c
    JOIN arvore a ON c.resposta_a = a.id
    WHERE c.aprovado
)
SELECT repeat('    ', nivel) || nome || ': ' || conteudo AS comentario
FROM arvore
ORDER BY caminho;

-- Desfaz a alteração
DELETE FROM comentarios WHERE resposta_a IS NOT NULL;
ALTER TABLE comentarios DROP COLUMN resposta_a;
