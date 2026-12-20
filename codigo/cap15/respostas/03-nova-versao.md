# Exercício 3: uma nova versão do pacote livro-php/utilitarios

## O que mudou

Foi acrescentado o método `Texto::iniciais()`, que devolve as iniciais de um nome:

```php
/**
 * Devolve as iniciais de um nome, em maiúsculas: "maria da silva" vira "MS".
 * Palavras curtas (de, da, do, dos, das, e) são ignoradas.
 */
public static function iniciais(string $nome, int $maximo = 2): string
{
    $ignorar = ['de', 'da', 'do', 'dos', 'das', 'e'];
    $palavras = preg_split('/\s+/', mb_strtolower(trim($nome)), flags: PREG_SPLIT_NO_EMPTY);
    $importantes = array_filter($palavras, fn (string $p): bool => !in_array($p, $ignorar, true));
    $letras = array_map(fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), $importantes);

    return implode('', array_slice($letras, 0, $maximo));
}
```

## Qual é o número da nova versão?

**1.1.0.** Pelas regras do versionamento semântico:

- **PATCH** (1.0.**1**): só correções, sem nada novo;
- **MINOR** (1.**1**.0): funcionalidade nova, e quem usa a 1.0 não precisa mudar nada;
- **MAJOR** (**2**.0.0): alguma mudança quebra quem já usa o pacote, como renomear ou remover um método.

Um método novo não quebra ninguém, então a versão sobe de 1.0.0 para 1.1.0. Quem declarou `"livro-php/utilitarios": "^1.0"` recebe a nova versão no próximo `composer update`.

## O CHANGELOG

```markdown
## 1.1.0 - 2026-12-27

- Novo: `Texto::iniciais()`, para mostrar as iniciais do autor quando ele não tem foto.
```

## Publicando

Em um repositório Git publicado no Packagist, a versão é a tag:

```bash
git tag v1.1.0
git push origin v1.1.0
```

No blog, que usa o pacote por um repositório `path`, basta trocar `"1.0.0"` por `"1.1.0"` em `options.versions` e rodar `composer update livro-php/utilitarios`.
