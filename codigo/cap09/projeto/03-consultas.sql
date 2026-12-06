-- Capítulo 9, projeto: as consultas que o blog vai usar

-- Mostra as datas no horário de Brasília
SET timezone = 'America/Sao_Paulo';

-- 1. Página inicial: posts publicados, do mais novo para o mais antigo,
--    com autor, categoria, tags e quantidade de comentários aprovados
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

-- 2. Página de um post, buscado pelo slug da URL
SELECT p.id, p.titulo, p.conteudo, u.nome AS autor, p.publicado_em
FROM posts p
JOIN usuarios u ON u.id = p.autor_id
WHERE p.slug = 'novidades-do-php-86' AND p.status = 'publicado';

-- 3. Comentários aprovados de um post, em ordem cronológica
SELECT nome, conteudo, to_char(criado_em, 'DD/MM/YYYY HH24:MI') AS quando
FROM comentarios
WHERE post_id = 1 AND aprovado
ORDER BY criado_em;

-- 4. Posts de uma tag
SELECT p.titulo
FROM posts p
JOIN post_tag pt ON pt.post_id = p.id
JOIN tags t ON t.id = pt.tag_id
WHERE t.slug = 'iniciantes' AND p.status = 'publicado'
ORDER BY p.publicado_em DESC;

-- 5. Arquivo: quantidade de posts publicados por mês
SELECT to_char(date_trunc('month', publicado_em), 'MM/YYYY') AS mes, count(*) AS posts
FROM posts
WHERE status = 'publicado'
GROUP BY date_trunc('month', publicado_em)
ORDER BY date_trunc('month', publicado_em) DESC;

-- 6. Busca simples no título e no resumo
SELECT titulo FROM posts
WHERE status = 'publicado' AND (titulo ILIKE '%php%' OR resumo ILIKE '%php%');

-- 7. Uma tag nova ou existente, em um só comando (PostgreSQL 19)
--    Se a tag já existe, ON CONFLICT DO SELECT devolve a linha existente
INSERT INTO tags (nome, slug) VALUES ('docker', 'docker'), ('nginx', 'nginx')
ON CONFLICT (slug) DO SELECT
RETURNING id, nome;
