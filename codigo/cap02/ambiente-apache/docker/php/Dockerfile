FROM php:8.6-apache

# Bibliotecas do sistema necessárias para as extensões do PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev libonig-dev libicu-dev unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensões do PHP: PostgreSQL via PDO, ZIP (usado pelo Composer),
# mbstring (textos com acentos) e intl (datas e números no formato brasileiro)
RUN docker-php-ext-install pdo_pgsql zip mbstring intl

# Aponta o Apache para a pasta public/ em vez da raiz do projeto
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Ativa o mod_rewrite, usado pelo .htaccess
RUN a2enmod rewrite

# Configurações de desenvolvimento
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/livro.ini"

# Composer, copiado da imagem oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
