# PHP Moderno do Zero

Texto e código do livro **PHP Moderno do Zero** (título provisório), de Paulo Roberto Bolsanello: um guia de PHP 8.6 para quem está começando em programação, do primeiro script até um blog completo em PHP puro, com Docker, PostgreSQL e boas práticas.

## Organização

```
capitulos/   texto do livro, um arquivo Markdown por capítulo
codigo/      código de cada capítulo (capNN/exemplos, capNN/projeto, capNN/respostas)
figuras/     ilustrações (capNN/*.png) e as suas fontes (fontes/capNN/*.mmd e *.txt)
ferramentas/ scripts que geram as ilustrações
```

## Ilustrações

Os diagramas são escritos em [Mermaid](https://mermaid.js.org/) e as telas são capturadas com o Chrome em modo headless. Para gerar tudo de novo (requer Node.js e Google Chrome ou Chromium):

```bash
ferramentas/gerar-figuras.sh            # todos os diagramas
ferramentas/gerar-figuras.sh cap07      # só os de um capítulo

cd ferramentas && npm i playwright-core
node capturar-telas.mjs terminal ../figuras/fontes/cap04/terminal-adivinhacao.txt ../figuras/cap04/terminal-adivinhacao.png Terminal 760
node capturar-telas.mjs navegador http://localhost:8000 ../figuras/cap07/tela-contato-vazio.png localhost:8000 640
node capturar-telas.mjs html ../figuras/fontes/cap09/joins.html ../figuras/cap09/joins.png - 1100
```

## Site do livro

A pasta `site/` tem a versão do livro em HTML puro: página inicial com o sumário, um arquivo por capítulo, modo claro e escuro, botão de copiar código e animações passo a passo dos diagramas de fluxo. Não precisa de PHP nem de banco de dados, e todos os links são relativos: basta copiar o conteúdo da pasta `site/` para qualquer pasta de um servidor web (por exemplo, `meublog.com/livro/`).

Para gerar o site de novo depois de alterar ou acrescentar capítulos (requer Python 3.10+ e Pandoc 3):

```bash
python3 ferramentas/gerar-site.py
```

O sumário da página inicial vem de `ferramentas/site/sumario.json`; o visual, de `ferramentas/site/assets/`. Os diagramas de sequência do Mermaid (`figuras/fontes/capNN/*.mmd`) viram animações automaticamente.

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
| 8 | Textos, datas, arquivos e JSON |
| 9 | SQL e PostgreSQL |
| 10 | PHP e PostgreSQL com PDO |
| 11 | Introdução à POO: pensando em objetos |
| 12 | Classes e objetos |
| 13 | Herança, interfaces, traits, enums e atributos |
| 14 | Exceções e tratamento de erros |
| 15 | Namespaces, Composer e PSRs |
| 16 | Testes automatizados com PHPUnit |

Livro em andamento: novos capítulos são adicionados à medida que são escritos.
