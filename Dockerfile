FROM dunglas/frankenphp:1-php8.3

RUN install-php-extensions \
    pdo_mysql \
    gd \
    intl \
    zip \
    exif \
    opcache

COPY docker/php-uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini

WORKDIR /app

# Copia a aplicação para /app/public (funciona direto no build Git da Hostinger VPS/Easypanel
# e continua compatível com volume local ./app:/app/public no docker-compose.yml)
COPY app/ /app/public/

RUN mkdir -p /app/public/assets /app/public/protected/runtime/cache /app/public/protected/runtime/logs /app/public/uploads \
    && chown -R www-data:www-data /app/public/assets /app/public/protected/runtime /app/public/uploads \
    && chmod -R 775 /app/public/assets /app/public/protected/runtime /app/public/uploads
