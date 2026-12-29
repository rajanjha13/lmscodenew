FROM webdevops/php-apache:7.4
ENV WEB_DOCUMENT_ROOT=/app
WORKDIR /app

# Ensure phpredis is enabled & configure PHP OPcache for fast response times
RUN (php -m | grep -qi '^redis$' || docker-php-ext-enable redis || true) \
    && { \
        echo "opcache.enable=1"; \
        echo "opcache.enable_cli=0"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "opcache.save_comments=1"; \
    } > /usr/local/etc/php/conf.d/99-opcache.ini

COPY . /app
RUN mkdir -p /app/application/cache /app/application/logs /app/uploads /app/uploads/.secrets \
    && chown -R application:application /app \
    && chmod 700 /app/uploads/.secrets
