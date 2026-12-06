-- Exercício 3: autores ordenados pela quantidade de posts publicados,
-- com a data do post mais recente de cada um
SELECT
    u.nome,
    count(p.id)                                  AS publicados,
    to_char(max(p.publicado_em), 'DD/MM/YYYY')   AS ultimo_post
FROM usuarios u
LEFT JOIN posts p ON p.autor_id = u.id AND p.status = 'publicado'
GROUP BY u.id, u.nome
ORDER BY publicados DESC, u.nome;
