FROM wordpress:6.4-php8.2-apache

RUN apt-get update && apt-get install -y \
    curl \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

RUN curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
    && chmod +x wp-cli.phar \
    && mv wp-cli.phar /usr/local/bin/wp

COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

COPY wp-content/plugins/crud-usuarios/crud-usuarios.php \
     /var/www/html/wp-content/plugins/crud-usuarios/

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]