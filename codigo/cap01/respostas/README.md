# Respostas dos exercícios do Capítulo 1

- Exercício 1: `ex1-ola.php`
- Exercício 2: é só editar o CSS e o array `$interesses` em `../projeto/index.php`. Por exemplo, troque `color: #4f5b93` por `color: #c0392b` e use `$interesses = ['PHP', 'Banco de dados', 'Docker', 'Git', 'HTML'];`.
- Exercício 3: `ex3-mes.php`
- Exercício 4: `ex4-saudacao.php`
- Exercício 5: `ex5-dia-do-ano.php`

Para rodar um script no terminal, dentro desta pasta:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.6-cli php ex5-dia-do-ano.php
```
