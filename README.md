# PHP Moderno do Zero

Texto e código do livro **PHP Moderno do Zero** (título provisório), de Paulo Roberto Bolsanello: um guia de PHP 8.6 para quem está começando em programação, do primeiro script até um blog completo em PHP puro, com Docker, PostgreSQL e boas práticas.

## Organização

```
capitulos/   texto do livro, um arquivo Markdown por capítulo
codigo/      código de cada capítulo (capNN/exemplos, capNN/projeto, capNN/respostas)
```

## Como usar o código

1. Instale o Docker (Capítulo 1).
2. Entre em `codigo/cap02/ambiente-nginx`, copie o modelo de configuração e suba o ambiente:

   ```bash
   cp .env.example .env
   docker compose up -d --build
   ```

3. Copie a pasta do capítulo que você está lendo (por exemplo, `codigo/cap03`) para dentro de `ambiente-nginx` e siga as instruções do capítulo.

## Capítulos publicados

| Nº | Capítulo |
|---|---|
| — | Introdução e Sobre o autor |
| 1 | Primeiros passos |
| 2 | Ambiente com Docker |
| 3 | Variáveis, tipos e operadores |
| 4 | Controle de fluxo |
| 5 | Arrays |
| 6 | Funções |
| 7 | PHP na web: formulários, sessões e upload |

Livro em andamento: novos capítulos são adicionados à medida que são escritos.
