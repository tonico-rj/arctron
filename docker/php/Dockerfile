# Imagem PHP-FPM usada pela API e pelo worker da fila.
FROM php:8.4-fpm

# Extensões necessárias:
# - pdo_mysql: conexão com o MySQL
# - sockets/bcmath: exigidas pela biblioteca AMQP (RabbitMQ)
# - pcntl: permite ao worker da fila encerrar com segurança (sinais)
# - intl, zip, opcache: padrão de projetos Laravel
# gosu: executa comandos com outro usuário (ver entrypoint.sh)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip gosu libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql sockets bcmath pcntl intl zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-projeto.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
# Remove CR de quebras de linha Windows, por segurança, e torna executável
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html

# O container inicia como root apenas para ajustar permissões no entrypoint;
# o PHP-FPM atende as requisições com o usuário www-data.
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
