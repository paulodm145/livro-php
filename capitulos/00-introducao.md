# Introdução

O PHP é a linguagem por trás da maior parte da web. Segundo a W3Techs, ele aparece em 67,7% dos sites cuja linguagem do lado do servidor é conhecida (W3TECHS, 2026). WordPress, sistemas de gestão, lojas virtuais, plataformas de concursos, portais do governo: há uma boa chance de que a página que você abriu hoje cedo tenha passado por um interpretador PHP antes de chegar ao seu navegador.

Mesmo assim, o PHP carrega uma fama antiga. Muita gente ainda lembra da linguagem dos anos 2000, de arquivos com HTML, SQL e regras de negócio misturados, sem tipos e sem organização. Esse PHP ficou para trás. A linguagem que você vai aprender neste livro tem tipagem forte quando você pede, enums, propriedades somente leitura, property hooks, um ecossistema de pacotes maduro com o Composer e padrões de código definidos pela comunidade nas PSRs (PHP FRAMEWORK INTEROP GROUP, 2026). É uma linguagem moderna, e é esse PHP que este livro ensina.

## Por que este livro

Existem bons materiais sobre PHP, mas a maioria cai em um de dois extremos. Ou ensina a sintaxe com exemplos soltos, que não preparam ninguém para um projeto real, ou parte direto para um framework, e o leitor aprende a usar ferramentas sem entender o que acontece por baixo delas.

Este livro segue outro caminho. Você aprende a linguagem do zero e, a cada capítulo, aplica o que viu em um projeto prático. Ao longo do livro, essas peças se juntam em dois projetos completos, escritos em PHP puro, sem frameworks:

- **Um blog**, com área administrativa, autenticação, categorias, tags, comentários, upload de imagens para a nuvem e um assistente de inteligência artificial que sugere resumos e tags para os posts.
- **Um gerenciador de tarefas multi-tenant**, em que várias organizações usam o mesmo sistema e cada uma enxerga apenas os próprios dados.

Construir tudo sem framework é uma escolha de propósito. Quando você escreve o seu próprio roteador, o seu container de dependências e os seus repositórios, entende de verdade como Laravel, Symfony e outros frameworks funcionam. Depois deste livro, aprender qualquer um deles fica muito mais fácil.

## Para quem é este livro

Este livro foi escrito para dois públicos:

- **Quem está começando a programar.** Não é preciso saber nada de programação. Os primeiros capítulos explicam cada conceito do início, com exemplos curtos que você pode rodar na hora.
- **Quem já programa em outra linguagem e quer conhecer o PHP.** Os capítulos iniciais servem como revisão rápida, e as caixas "Novidade do PHP 8.x" mostram o que a linguagem tem de diferente.

Se você já trabalha com PHP, mas aprendeu com versões antigas, as Partes 3 a 6 vão atualizar a sua forma de escrever código, com orientação a objetos, testes, clean code, design patterns e segurança.

## O que você precisa

Você precisa de um computador com Windows, macOS ou Linux, acesso à internet, um editor de código (o livro usa o Visual Studio Code, que é gratuito) e o Docker.

Você não precisa instalar o PHP nem o PostgreSQL na sua máquina. No Capítulo 2, você monta um ambiente com Docker que já traz o PHP 8.6, o servidor web Nginx e o banco de dados PostgreSQL. Esse mesmo ambiente acompanha você até o último capítulo.

## Qual versão do PHP

O livro usa o PHP 8.6, lançado em 19 de novembro de 2026 (PHP.WATCH, 2026). Muitos servidores em produção ainda rodam versões anteriores da série 8, então, sempre que um recurso surgir em uma versão específica, o texto indica a origem, por exemplo "desde o PHP 8.1". Assim, você sabe o que pode usar em cada servidor.

## Como o livro está organizado

O livro tem 27 capítulos, divididos em 7 partes:

1. **Fundamentos da linguagem** (Capítulos 1 a 8): ambiente com Docker, variáveis, tipos, controle de fluxo, arrays, funções, formulários, sessões, upload de arquivos, datas e JSON.
2. **Banco de dados com PostgreSQL** (Capítulos 9 e 10): SQL, modelagem e acesso ao banco com PDO.
3. **Programação orientada a objetos em PHP** (Capítulos 11 a 15): classes, herança, interfaces, enums, exceções, namespaces, Composer e PSRs.
4. **Qualidade e segurança** (Capítulos 16 a 20): testes automatizados, clean code, SOLID, design patterns, segurança e ferramentas de qualidade.
5. **Integrações** (Capítulos 21 e 22): armazenamento de arquivos no Amazon S3 e integração com modelos de linguagem (LLMs) por meio de APIs.
6. **Projeto final: um blog em PHP puro** (Capítulos 23 a 26): arquitetura MVC com repositórios e serviços, autenticação, funcionalidades completas e deploy.
7. **Projeto multi-tenant** (Capítulo 27): um gerenciador de tarefas para várias organizações, com isolamento de dados no PostgreSQL.

Se você está começando, leia na ordem. Cada capítulo usa o que veio antes. Se você já programa, pode passar mais rápido pela Parte 1, mas não pule o Capítulo 2, porque o ambiente montado nele é usado em todo o livro.

## Como cada capítulo funciona

Todos os capítulos seguem a mesma estrutura:

- **Abertura:** o que você vai aprender e o que vai construir.
- **Conteúdo:** seções curtas, cada uma com explicação, código e o resultado esperado.
- **Projeto prático:** o passo a passo de uma aplicação que usa o que o capítulo ensinou.
- **Resumo e exercícios:** os pontos principais e de três a cinco exercícios, do mais fácil ao mais difícil.
- **Referências:** as fontes usadas no capítulo, para você se aprofundar.

Ao longo do texto, você vai encontrar três tipos de caixa de destaque:

> **Novidade do PHP 8.x:** um recurso recente da linguagem e a versão em que ele surgiu.

> **Cuidado:** um erro comum ou um problema de segurança.

> **Boa prática:** a forma recomendada de resolver um problema no dia a dia.

## Código-fonte

Todo o código do livro está disponível no GitHub, organizado em uma pasta por capítulo, com as respostas dos exercícios. [REVISAR: incluir o endereço do repositório quando ele for criado.]

Recomendo que você digite os exemplos em vez de copiar e colar. Digitar obriga você a ler cada linha, e os erros que aparecem no caminho ensinam tanto quanto o código que funciona de primeira.

Vamos começar.

## Referências

PHP FRAMEWORK INTEROP GROUP. **PHP Standards Recommendations**. [*S. l.*], 2026. Disponível em: https://www.php-fig.org/psr/. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.6 Releases**. [*S. l.*], 2026. Disponível em: https://php.watch/versions/8.6/releases. Acesso em: 5 dez. 2026.

W3TECHS. **Usage statistics of PHP for websites**. [*S. l.*], 2026. Disponível em: https://w3techs.com/technologies/details/pl-php. Acesso em: 5 dez. 2026.
