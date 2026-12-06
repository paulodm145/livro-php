-- Exercício 2: todas as tags com a quantidade de posts publicados,
-- inclusive as que ainda não têm nenhum
SELECT t.nome, count(p.id) AS posts
FROM tags t
LEFT JOIN post_tag pt ON pt.tag_id = t.id
LEFT JOIN posts p ON p.id = pt.post_id AND p.status = 'publicado'
GROUP BY t.nome
ORDER BY posts DESC, t.nome;
