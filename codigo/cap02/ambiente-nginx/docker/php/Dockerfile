FROM php:8.6-fpm

# Bibliotecas do sistema necessárias para as extensões do PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev libonig-dev libicu-dev unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensões do PHP: PostgreSQL via PDO, ZIP (usado pelo Composer),
# mbstring (textos com acentos) e intl (datas e números no formato brasileiro)
RUN docker-php-ext-install pdo_pgsql zip mbstring intl

# Configurações de desenvolvimento
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/livro.ini"

# Composer, copiado da imagem oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
