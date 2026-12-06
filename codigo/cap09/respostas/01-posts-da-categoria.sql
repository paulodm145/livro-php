-- Exercício 1: posts publicados da categoria "PHP", com o nome do autor
SELECT p.titulo, u.nome AS autor, to_char(p.publicado_em, 'DD/MM/YYYY') AS publicado
FROM posts p
JOIN usuarios u ON u.id = p.autor_id
JOIN categorias c ON c.id = p.categoria_id
WHERE c.slug = 'php' AND p.status = 'publicado'
ORDER BY p.publicado_em DESC;
