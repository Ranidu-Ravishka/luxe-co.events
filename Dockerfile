FROM dunglas/frankenphp:1-php8.3-bookworm

RUN install-php-extensions mysqli curl fileinfo

WORKDIR /app

COPY Caddyfile /etc/caddy/Caddyfile
COPY php-production.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY . /app

RUN mkdir -p /app/uploads/guest_lists /app/uploads/invitations \
    && chown -R www-data:www-data /app/uploads \
    && find /app/uploads -type d -exec chmod 755 {} \;

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
