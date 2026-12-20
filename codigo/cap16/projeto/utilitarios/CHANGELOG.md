# Changelog

## 1.0.1 - 2026-12-20

### Corrigido

- `Texto::resumir()` e `Texto::tempoDeLeitura()` juntavam as palavras de parágrafos seguidos (`<p>Um</p><p>Dois</p>` virava `UmDois`). Encontrado pelos testes automatizados.

### Adicionado

- Testes automatizados com PHPUnit (`composer test`).

## 1.0.0 - 2026-12-20

- Primeira versão como pacote Composer.
- Classes `Texto` (slug, resumo, tempo de leitura) e `Formatador` (datas e moeda, com idioma e moeda configuráveis).
- Funções do Capítulo 6 (`gerarSlug()`, `resumirTexto()`, `tempoDeLeitura()`, `formatarData()`, `formatarMoeda()`) no namespace `LivroPhp\Utilitarios`.
