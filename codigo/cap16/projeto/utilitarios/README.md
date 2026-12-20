# livro-php/utilitarios

Funções de texto e formatação criadas no livro **PHP Moderno do Zero** (Capítulos 6 e 15).

## Instalação

```bash
composer require livro-php/utilitarios
```

Requer PHP 8.4 ou mais novo, com as extensões `intl` e `mbstring`.

## Uso

```php
use LivroPhp\Utilitarios\Formatador;
use LivroPhp\Utilitarios\Texto;

echo Texto::slug('Olá, Mundo do PHP!');               // ola-mundo-do-php
echo Texto::tempoDeLeitura($conteudo);                 // 3
echo new Formatador()->moeda(1234.5);                  // R$ 1.234,50
echo new Formatador('en_US', 'USD')->moeda(1234.5);    // $1,234.50
```

As funções do Capítulo 6 continuam disponíveis no namespace `LivroPhp\Utilitarios`:

```php
use function LivroPhp\Utilitarios\gerarSlug;

echo gerarSlug('Exceções no PHP');                     // excecoes-no-php
```

## Testes

```bash
composer install
composer test             # roda os testes
composer test:cobertura   # mostra a cobertura (precisa de PCOV ou Xdebug)
```

## Versões

Este pacote segue o [versionamento semântico](https://semver.org/lang/pt-BR/). Veja o [CHANGELOG](CHANGELOG.md).

## Licença

MIT.
